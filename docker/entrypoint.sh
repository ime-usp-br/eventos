#!/bin/sh
# =============================================================================
# Entrypoint único — Eventos IME
# =============================================================================
# O papel do container é definido por CONTAINER_ROLE:
#   web       -> espera o banco, roda migrations/seeders/warm e inicia php-fpm
#   worker    -> espera o banco (e a tabela jobs), inicia queue:work
#   scheduler -> espera o banco (e a tabela migrations), inicia schedule:work
#
# A imagem é a mesma para os três papéis. O código-fonte está embutido na
# imagem; não há bind mount e não há banco dentro desta stack.
#
# Gate de cutover (ETP-015): quando MIGRATION_REQUIRE_BACKUP=true, o papel web
# só executa migrations se houver backup de banco (e de storage, salvo
# MIGRATION_REQUIRE_STORAGE_BACKUP=false) recente e com checksum SHA-256 válido
# em MIGRATION_BACKUP_DIR/BACKUP_DIR. Sem backup válido, o boot falha fechado
# antes de qualquer migration.
# =============================================================================
set -eu

cd /var/www

ROLE="${CONTAINER_ROLE:-web}"
PROJECT_NAME="${PROJECT_NAME:-eventos}"
DEPLOY_ENV="${DEPLOY_ENV:-${APP_ENV:-}}"
WORKER_TIMEOUT="${QUEUE_WORKER_TIMEOUT:-300}"

case "${DEPLOY_ENV}" in
    local|development) DEPLOY_ENV="dev" ;;
    production)       DEPLOY_ENV="prod" ;;
esac

case "${DEPLOY_ENV}" in
    dev|homolog|prod) ;;
    *) printf '[eventos] ERRO: DEPLOY_ENV inválido: "%s" (use dev, homolog ou prod).\n' "${DEPLOY_ENV}" >&2; exit 1 ;;
esac

log() {
    printf '[eventos][%s] %s\n' "${ROLE}" "$*" >&2
}

fail() {
    printf '[eventos][%s] ERRO: %s\n' "${ROLE}" "$*" >&2
    exit 1
}

case "${WORKER_TIMEOUT}" in
    ''|*[!0-9]*) fail "QUEUE_WORKER_TIMEOUT deve ser numérico: ${WORKER_TIMEOUT}" ;;
esac

if [ -n "${QUEUE_RETRY_AFTER:-}" ]; then
    case "${QUEUE_RETRY_AFTER}" in
        ''|*[!0-9]*) fail "QUEUE_RETRY_AFTER deve ser numérico: ${QUEUE_RETRY_AFTER}" ;;
    esac

    if [ "${QUEUE_RETRY_AFTER}" -le "${WORKER_TIMEOUT}" ]; then
        fail "QUEUE_RETRY_AFTER (${QUEUE_RETRY_AFTER}) deve ser estritamente maior que QUEUE_WORKER_TIMEOUT (${WORKER_TIMEOUT})."
    fi
fi

# Em produção, tarefas falhas não podem ser descartadas silenciosamente.
# QUEUE_FAILED_DRIVER=null usa NullFailedJobProvider, que descarta o job sem
# qualquer registro auditável. Falha fechado antes de iniciar o trabalhador.
guard_failed_job_monitoring() {
    [ "${DEPLOY_ENV}" = "prod" ] || return 0

    __failed_driver="${QUEUE_FAILED_DRIVER:-database-uuids}"

    case "${__failed_driver}" in
        null)
            fail "QUEUE_FAILED_DRIVER=null descarta tarefas falhas silenciosamente; use database-uuids em produção."
            ;;
        database-uuids|database)
            ;;
        *)
            log "ALERTA: QUEUE_FAILED_DRIVER=${__failed_driver} não persiste tarefas falhas em banco em produção."
            ;;
    esac
}

guard_failed_job_monitoring

# Em produção a imagem precisa de identificador imutável: "latest" (ou versão
# vazia) impede rastrear o que está em execução e inviabiliza o rollback por
# tag. Falha fechado antes de qualquer migration.
guard_immutable_version() {
    [ "${DEPLOY_ENV}" = "prod" ] || return 0

    __version="${APP_VERSION:-}"

    case "${__version}" in
        "")
            fail "APP_VERSION não definida em produção; use uma tag imutável (ex. v2026.11.29.1)."
            ;;
        latest|master|main|dev|edge)
            fail "APP_VERSION=${__version} é mutável; em produção use uma tag imutável (ex. v2026.11.29.1)."
            ;;
    esac
}

guard_immutable_version

# Retorna o arquivo mais recente de um diretório para o glob informado.
latest_backup_file() {
    __dir="$1"
    __pattern="$2"
    __latest=""
    for __candidate in "${__dir}"/${__pattern}; do
        [ -f "${__candidate}" ] || continue
        case "${__candidate}" in
            *.sha256) continue ;;
        esac
        if [ -z "${__latest}" ] || [ "${__candidate}" -nt "${__latest}" ]; then
            __latest="${__candidate}"
        fi
    done
    printf '%s' "${__latest}"
}

# Valida existência, checksum SHA-256 e frescor do artefato de backup.
verify_backup_artifact() {
    __file="$1"
    __kind="$2"
    __max_age_hours="$3"

    [ -n "${__file}" ] || fail "${__kind}: arquivo de backup não informado."
    [ -f "${__file}" ] || fail "${__kind}: arquivo de backup não encontrado: ${__file}."
    [ -f "${__file}.sha256" ] \
        || fail "${__kind}: checksum ausente: ${__file}.sha256 (gere o backup com os scripts oficiais)."

    __file_dir="$(dirname "${__file}")"
    __file_base="$(basename "${__file}")"
    if command -v sha256sum >/dev/null 2>&1; then
        (cd "${__file_dir}" && sha256sum -c "${__file_base}.sha256") >/dev/null 2>&1 \
            || fail "${__kind}: checksum SHA-256 não confere para ${__file}."
    elif command -v shasum >/dev/null 2>&1; then
        __expected="$(awk '{print $1}' "${__file}.sha256")"
        __actual="$(shasum -a 256 "${__file}" | awk '{print $1}')"
        [ "${__expected}" = "${__actual}" ] \
            || fail "${__kind}: checksum SHA-256 não confere para ${__file}."
    else
        fail "${__kind}: sha256sum/shasum não encontrado para validar o backup."
    fi

    if [ "${__max_age_hours}" -gt 0 ]; then
        if [ -n "$(find "${__file}" -mmin +"$((__max_age_hours * 60))" -print -quit 2>/dev/null)" ]; then
            fail "${__kind}: backup ${__file} tem mais de ${__max_age_hours}h; gere um backup novo antes da migration."
        fi
    fi

    log "${__kind}: backup validado (${__file})"
}

# Gate de cutover: falha fechado antes de qualquer migration.
require_backup_before_migrations() {
    if [ "${MIGRATION_REQUIRE_BACKUP:-false}" != "true" ]; then
        log "gate de backup desabilitado (MIGRATION_REQUIRE_BACKUP=${MIGRATION_REQUIRE_BACKUP:-false})"
        return 0
    fi

    __backup_dir="${MIGRATION_BACKUP_DIR:-${BACKUP_DIR:-backups}}"
    __max_age_hours="${MIGRATION_BACKUP_MAX_AGE_HOURS:-24}"
    case "${__max_age_hours}" in
        ''|*[!0-9]*) fail "MIGRATION_BACKUP_MAX_AGE_HOURS deve ser numérico: ${__max_age_hours}" ;;
    esac

    __db_label=""
    if [ -n "${DB_DATABASE:-}" ]; then
        __db_label="$(printf '%s' "${DB_DATABASE}" | tr -c 'A-Za-z0-9_.-' '_')"
    fi

    __db_file="${MIGRATION_BACKUP_FILE:-}"
    if [ -z "${__db_file}" ]; then
        if [ -n "${__db_label}" ]; then
            __db_file="$(latest_backup_file "${__backup_dir}" "${PROJECT_NAME}-${DEPLOY_ENV}-${__db_label}-*.sql.gz")"
        else
            __db_file="$(latest_backup_file "${__backup_dir}" '*.sql.gz')"
        fi
    fi
    [ -n "${__db_file}" ] \
        || fail "migration bloqueada: MIGRATION_REQUIRE_BACKUP=true e nenhum backup de banco em ${__backup_dir}. Execute make backup-db antes do redeploy."
    verify_backup_artifact "${__db_file}" "banco" "${__max_age_hours}"

    __storage_required="${MIGRATION_REQUIRE_STORAGE_BACKUP:-${MIGRATION_REQUIRE_BACKUP}}"
    if [ "${__storage_required}" = "true" ]; then
        __storage_file="${MIGRATION_STORAGE_BACKUP_FILE:-}"
        if [ -z "${__storage_file}" ]; then
            __storage_file="$(latest_backup_file "${__backup_dir}" "${PROJECT_NAME}-${DEPLOY_ENV}-storage-*.tar.gz")"
        fi
        [ -n "${__storage_file}" ] \
            || fail "migration bloqueada: MIGRATION_REQUIRE_BACKUP=true e nenhum backup de storage em ${__backup_dir}. Execute make backup-storage antes do redeploy."
        verify_backup_artifact "${__storage_file}" "storage" "${__max_age_hours}"
    fi
}

[ -n "${APP_KEY:-}" ] || fail "APP_KEY não definida. Configure no Portainer (ou no ambiente local)."

# Estrutura de runtime que pode não existir em um volume recém-criado.
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/testing \
    storage/logs \
    storage/app/public/tv/imagens \
    bootstrap/cache

# Link público de storage. O nginx também serve /storage direto do volume.
ln -sfn "${APP_STORAGE:-/var/www/storage/app}/public" public/storage

touch storage/logs/replicado.log 2>/dev/null || true

# Espera o banco externo por domínio. DB_WAIT_TABLE é opcional e serve para
# worker/scheduler aguardarem o schema criado pelas migrations do papel web.
sh scripts/wait-for-db.sh

run_migrations() {
    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        require_backup_before_migrations
        log "executando migrations"
        php artisan migrate --force --no-interaction
    else
        log "migrations desabilitadas (RUN_MIGRATIONS=${RUN_MIGRATIONS:-true})"
    fi
}

run_seeders() {
    if [ "${RUN_SEEDERS:-false}" != "true" ]; then
        log "seeders desabilitados (RUN_SEEDERS=${RUN_SEEDERS:-false})"
        return 0
    fi

    if [ "${DEPLOY_ENV}" = "prod" ]; then
        log "seeders bloqueados em produção"
        return 0
    fi

    log "executando seeders"
    php artisan db:seed --force --no-interaction
}

warm_cache() {
    if [ "${WARM_CACHE:-false}" != "true" ]; then
        log "warm cache desabilitado (WARM_CACHE=${WARM_CACHE:-false})"
        return 0
    fi

    # Não usamos config:cache/route:cache: o projeto lê env() diretamente e
    # possui rotas com Closure. Eventos e views são seguros de aquecer.
    log "aquecendo cache de eventos e views"
    php artisan event:cache || log "aviso: event:cache falhou"
    php artisan view:cache || log "aviso: view:cache falhou"
}

case "${ROLE}" in
    web|app)
        run_migrations
        run_seeders
        php artisan optimize:clear || true
        warm_cache
        log "iniciando php-fpm"
        exec php-fpm
        ;;
    worker)
        log "iniciando queue:work"
        exec php artisan queue:work \
            --sleep=3 \
            --tries=3 \
            --timeout="${WORKER_TIMEOUT}" \
            --max-time=3600
        ;;
    scheduler)
        log "iniciando schedule:work"
        exec php artisan schedule:work
        ;;
    *)
        fail "CONTAINER_ROLE inválido: ${ROLE} (use web, worker ou scheduler)"
        ;;
esac
