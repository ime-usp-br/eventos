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
# =============================================================================
set -eu

cd /var/www

ROLE="${CONTAINER_ROLE:-web}"
DEPLOY_ENV="${DEPLOY_ENV:-${APP_ENV:-}}"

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
            --timeout=300 \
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
