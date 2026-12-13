#!/bin/sh
# =============================================================================
# restore-db.sh — restore padronizado do banco externo do projeto
# =============================================================================
# Operação destrutiva. Exige confirmação explícita e, em produção, a flag
# --confirm-prod. Não apaga o backup depois do restore.
#
# Uso:
#   scripts/restore-db.sh backups/eventos-dev-eventos_dev-20260101-120000.sql.gz
#   scripts/restore-db.sh --confirm-prod backups/eventos-prod-eventos_prod-...sql.gz
# =============================================================================
set -eu

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

FILE=""
CONFIRM_PROD="false"
DEPLOY_ENV="${DEPLOY_ENV:-${APP_ENV:-}}"
DB_CONNECTION="${DB_CONNECTION:-}"
DB_HOST="${DB_HOST:-}"
DB_PORT="${DB_PORT:-}"
DB_DATABASE="${DB_DATABASE:-${DB_NAME:-}}"
DB_USERNAME="${DB_USERNAME:-${DB_USER:-}}"
DB_PASSWORD="${DB_PASSWORD:-${DB_PASS:-}}"
DATABASE_URL="${DATABASE_URL:-}"
BACKUP_DIR="${BACKUP_DIR:-backups}"

usage() {
    printf 'Uso: %s [--confirm-prod] <arquivo.sql|arquivo.sql.gz>\n' "$0"
}

fail() {
    printf '[restore-db] ERRO: %s\n' "$*" >&2
    exit 1
}

for arg in "$@"; do
    case "${arg}" in
        --confirm-prod) CONFIRM_PROD="true" ;;
        -h|--help) usage; exit 0 ;;
        -*) fail "opção desconhecida: ${arg}" ;;
        *)
            [ -z "${FILE}" ] || fail "informe apenas um arquivo de backup."
            FILE="${arg}"
            ;;
    esac
done

[ -n "${FILE}" ] || { usage; exit 1; }
[ -f "${FILE}" ] || fail "arquivo não encontrado: ${FILE}"

case "${FILE}" in
    *.sql|*.sql.gz) ;;
    *) fail "extensão inválida; use .sql ou .sql.gz." ;;
esac

if [ -n "${DATABASE_URL}" ]; then
    parsed="$(php -r '
        $url = getenv("DATABASE_URL");
        $p = parse_url($url);
        if ($p === false || empty($p["host"])) {
            fwrite(STDERR, "DATABASE_URL inválida\n");
            exit(1);
        }
        $scheme = strtolower($p["scheme"] ?? "");
        $conn = in_array($scheme, ["postgres", "postgresql", "pgsql"], true) ? "pgsql" : "mysql";
        $out = [
            "DB_CONNECTION" => $conn,
            "DB_HOST" => $p["host"],
            "DB_PORT" => isset($p["port"]) ? (string) $p["port"] : "",
            "DB_DATABASE" => ltrim($p["path"] ?? "", "/"),
            "DB_USERNAME" => isset($p["user"]) ? urldecode($p["user"]) : "",
            "DB_PASSWORD" => isset($p["pass"]) ? urldecode($p["pass"]) : "",
        ];
        foreach ($out as $k => $v) {
            printf("%s=%s\n", $k, escapeshellarg($v));
        }
    ')" || fail "não foi possível interpretar DATABASE_URL."
    eval "${parsed}"
fi

[ -n "${DB_HOST}" ] || fail "DB_HOST não definida."
[ -n "${DB_DATABASE}" ] || fail "DB_DATABASE/DB_NAME não definida."
[ -n "${DB_USERNAME}" ] || fail "DB_USERNAME/DB_USER não definida."
[ -n "${DB_PASSWORD}" ] || fail "DB_PASSWORD/DB_PASS não definida."

case "${DB_CONNECTION:-mysql}" in
    mysql|mariadb) DB_CONNECTION="mysql" ;;
    pgsql|postgres|postgresql) DB_CONNECTION="pgsql" ;;
    *) fail "DB_CONNECTION não suportada: ${DB_CONNECTION} (use mysql ou pgsql)." ;;
esac

if [ -z "${DB_PORT}" ]; then
    case "${DB_CONNECTION}" in
        mysql) DB_PORT="3306" ;;
        pgsql) DB_PORT="5432" ;;
    esac
fi

case "${DEPLOY_ENV}" in
    local|development) DEPLOY_ENV="dev" ;;
    production) DEPLOY_ENV="prod" ;;
    "") DEPLOY_ENV="unknown" ;;
esac

# Integridade obrigatória (CTN-004/RGN-031): sem .sha256 válido a restauração
# destrutiva é recusada. O arquivo é gerado pelos scripts oficiais de backup.
[ -f "${FILE}.sha256" ] \
    || fail "checksum ausente: ${FILE}.sha256 (gere o backup com scripts/backup-db.sh)."

file_dir="$(dirname "${FILE}")"
file_base="$(basename "${FILE}")"
if command -v sha256sum >/dev/null 2>&1; then
    (cd "${file_dir}" && sha256sum -c "${file_base}.sha256") \
        || fail "checksum não confere: ${FILE}.sha256"
elif command -v shasum >/dev/null 2>&1; then
    expected="$(awk '{print $1}' "${FILE}.sha256")"
    actual="$(shasum -a 256 "${FILE}" | awk '{print $1}')"
    [ "${expected}" = "${actual}" ] || fail "checksum não confere: ${FILE}.sha256"
else
    fail "sha256sum/shasum não encontrado para validar o checksum."
fi
printf '[restore-db] checksum OK\n' >&2

validate_connection() {
    if [ "${DB_CONNECTION}" = "pgsql" ]; then
        command -v psql >/dev/null 2>&1 || fail "psql não encontrado."
        PGPASSWORD="${DB_PASSWORD}" psql \
            --host="${DB_HOST}" \
            --port="${DB_PORT}" \
            --username="${DB_USERNAME}" \
            --dbname="${DB_DATABASE}" \
            --no-password \
            --command='SELECT 1' >/dev/null 2>&1 \
            || fail "não foi possível conectar ao banco PostgreSQL."
    else
        command -v mysql >/dev/null 2>&1 || fail "mysql não encontrado."
        MYSQL_PWD="${DB_PASSWORD}" mysql \
            --host="${DB_HOST}" \
            --port="${DB_PORT}" \
            --user="${DB_USERNAME}" \
            --database="${DB_DATABASE}" \
            --execute='SELECT 1' >/dev/null 2>&1 \
            || fail "não foi possível conectar ao banco MySQL/MariaDB."
    fi
}

validate_connection

if [ "${DEPLOY_ENV}" = "prod" ] && [ "${CONFIRM_PROD}" != "true" ]; then
    fail "restore em produção exige a flag --confirm-prod."
fi

printf '\n' >&2
printf '[restore-db] ATENÇÃO: operação DESTRUTIVA.\n' >&2
printf '[restore-db] banco: %s:%s/%s (%s)\n' "${DB_HOST}" "${DB_PORT}" "${DB_DATABASE}" "${DB_CONNECTION}" >&2
printf '[restore-db] arquivo: %s\n' "${FILE}" >&2
printf '[restore-db] O conteúdo atual do banco será sobrescrito.\n' >&2

if [ "${DEPLOY_ENV}" = "prod" ]; then
    printf 'Digite RESTORE-PROD para confirmar: ' >&2
    if ! read -r answer; then
        fail "confirmação não fornecida."
    fi
    [ "${answer}" = "RESTORE-PROD" ] || fail "confirmação inválida; nada foi alterado."
else
    printf 'Digite RESTORE para confirmar: ' >&2
    if ! read -r answer; then
        fail "confirmação não fornecida."
    fi
    [ "${answer}" = "RESTORE" ] || fail "confirmação inválida; nada foi alterado."
fi

# Salvaguarda prévia obrigatória (CTN-004/RGN-031): captura o estado atual do
# banco, com checksum, antes de sobrescrever. Se a captura falhar, aborta.
# A retenção do filho é neutralizada (BACKUP_RETENTION_DAYS=0): sem isso, a
# varredura de retenção disparada dentro da salvaguarda apagaria o próprio
# arquivo em restauração quando ele for mais antigo que BACKUP_RETENTION_DAYS,
# cenário típico de rollback para uma cópia antiga (FIS-001).
capture_safeguard() {
    SCRIPT_DIR="${SCRIPT_DIR:-$(dirname "$0")}"
    SAFEGUARD_DIR="${RESTORE_SAFEGUARD_DIR:-${BACKUP_DIR:-backups}}"
    mkdir -p "${SAFEGUARD_DIR}"
    printf '[restore-db] capturando salvaguarda prévia em %s\n' "${SAFEGUARD_DIR}" >&2
    if ! BACKUP_DIR="${SAFEGUARD_DIR}" \
        BACKUP_RETENTION_DAYS=0 \
        DB_CONNECTION="${DB_CONNECTION}" \
        DB_HOST="${DB_HOST}" \
        DB_PORT="${DB_PORT}" \
        DB_DATABASE="${DB_DATABASE}" \
        DB_USERNAME="${DB_USERNAME}" \
        DB_PASSWORD="${DB_PASSWORD}" \
        DEPLOY_ENV="${DEPLOY_ENV}" \
        sh "${SCRIPT_DIR}/backup-db.sh" >&2; then
        fail "não foi possível capturar a salvaguarda prévia; restauração abortada."
    fi
}

capture_safeguard

TMP_RESTORE="$(mktemp "${TMPDIR:-/tmp}/eventos-restore.XXXXXX.sql")"
cleanup() {
    rm -f "${TMP_RESTORE}"
}
trap cleanup EXIT INT TERM

if [ "${FILE##*.}" = "gz" ]; then
    gzip -dc "${FILE}" > "${TMP_RESTORE}" || fail "falha ao descompactar o backup."
else
    cp "${FILE}" "${TMP_RESTORE}" || fail "falha ao preparar o backup."
fi

if [ "${DB_CONNECTION}" = "pgsql" ]; then
    PGPASSWORD="${DB_PASSWORD}" psql \
        --host="${DB_HOST}" \
        --port="${DB_PORT}" \
        --username="${DB_USERNAME}" \
        --dbname="${DB_DATABASE}" \
        --no-password \
        --set=ON_ERROR_STOP=on \
        --file="${TMP_RESTORE}" \
        || fail "psql falhou durante o restore."
else
    MYSQL_PWD="${DB_PASSWORD}" mysql \
        --host="${DB_HOST}" \
        --port="${DB_PORT}" \
        --user="${DB_USERNAME}" \
        --database="${DB_DATABASE}" \
        < "${TMP_RESTORE}" \
        || fail "mysql falhou durante o restore."
fi

printf '[restore-db] restore do banco concluído. O arquivo de backup foi preservado.\n' >&2
printf '[restore-db] OBRIGATÓRIO: antes de liberar o ambiente, reexecute o expurgo/anonimização pós-restore (privacy:purge-registrations, privacy:anonymize-academic e privacy:dsar) e comprove o resultado. Ver docs/deploy/README.md §10.8.\n' >&2
