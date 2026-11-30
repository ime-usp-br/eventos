#!/bin/sh
# =============================================================================
# backup-db.sh — backup padronizado do banco externo do projeto
# =============================================================================
# Funciona contra o banco externo por domínio (não contra container local).
# Suporta MySQL/MariaDB (mysqldump) e PostgreSQL (pg_dump).
#
# Variáveis:
#   DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE/DB_NAME,
#   DB_USERNAME/DB_USER, DB_PASSWORD/DB_PASS ou DATABASE_URL.
#   BACKUP_DIR (default backups), BACKUP_RETENTION_DAYS (default 7).
#   PROJECT_NAME (default eventos), DEPLOY_ENV/APP_ENV.
#
# Saída: <projeto>-<env>-<db>-YYYYmmdd-HHMMSS.sql.gz (+ .sha256)
# =============================================================================
set -eu

PROJECT_NAME="${PROJECT_NAME:-eventos}"
DEPLOY_ENV="${DEPLOY_ENV:-${APP_ENV:-}}"
BACKUP_DIR="${BACKUP_DIR:-backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-7}"

DB_CONNECTION="${DB_CONNECTION:-}"
DB_HOST="${DB_HOST:-}"
DB_PORT="${DB_PORT:-}"
DB_DATABASE="${DB_DATABASE:-${DB_NAME:-}}"
DB_USERNAME="${DB_USERNAME:-${DB_USER:-}}"
DB_PASSWORD="${DB_PASSWORD:-${DB_PASS:-}}"
DATABASE_URL="${DATABASE_URL:-}"

fail() {
    printf '[backup-db] ERRO: %s\n' "$*" >&2
    exit 1
}

case "${DEPLOY_ENV}" in
    local|development) DEPLOY_ENV="dev" ;;
    production) DEPLOY_ENV="prod" ;;
    "") DEPLOY_ENV="unknown" ;;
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

case "${RETENTION_DAYS}" in
    ''|*[!0-9]*) fail "BACKUP_RETENTION_DAYS deve ser numérico." ;;
esac

DB_LABEL="$(printf '%s' "${DB_DATABASE}" | tr -c 'A-Za-z0-9_.-' '_')"
mkdir -p "${BACKUP_DIR}"

STAMP="$(date +%Y%m%d-%H%M%S)"
BASE_NAME="${PROJECT_NAME}-${DEPLOY_ENV}-${DB_LABEL}-${STAMP}.sql.gz"
TARGET="${BACKUP_DIR}/${BASE_NAME}"
TMP_FILE="${BACKUP_DIR}/.${BASE_NAME%.gz}.tmp"

cleanup() {
    rm -f "${TMP_FILE}"
}
trap cleanup EXIT INT TERM

printf '[backup-db] alvo: %s:%s/%s (%s)\n' "${DB_HOST}" "${DB_PORT}" "${DB_DATABASE}" "${DB_CONNECTION}" >&2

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

dump_database() {
    if [ "${DB_CONNECTION}" = "pgsql" ]; then
        command -v pg_dump >/dev/null 2>&1 || fail "pg_dump não encontrado."
        PGPASSWORD="${DB_PASSWORD}" pg_dump \
            --host="${DB_HOST}" \
            --port="${DB_PORT}" \
            --username="${DB_USERNAME}" \
            --no-password \
            --no-owner \
            --no-privileges \
            --format=plain \
            --file="${TMP_FILE}" \
            "${DB_DATABASE}" \
            || fail "pg_dump falhou."
    else
        command -v mysqldump >/dev/null 2>&1 || fail "mysqldump não encontrado."
        MYSQL_PWD="${DB_PASSWORD}" mysqldump \
            --host="${DB_HOST}" \
            --port="${DB_PORT}" \
            --user="${DB_USERNAME}" \
            --single-transaction \
            --quick \
            --routines \
            --triggers \
            --no-tablespaces \
            "${DB_DATABASE}" > "${TMP_FILE}" \
            || fail "mysqldump falhou."
    fi
}

checksum_file() {
    if command -v sha256sum >/dev/null 2>&1; then
        (cd "${BACKUP_DIR}" && sha256sum "${BASE_NAME}" > "${BASE_NAME}.sha256")
    elif command -v shasum >/dev/null 2>&1; then
        (cd "${BACKUP_DIR}" && shasum -a 256 "${BASE_NAME}" > "${BASE_NAME}.sha256")
    else
        fail "sha256sum/shasum não encontrado para gerar checksum."
    fi
}

apply_retention() {
    [ "${RETENTION_DAYS}" -gt 0 ] || return 0
    find "${BACKUP_DIR}" -maxdepth 1 -type f \
        -name "${PROJECT_NAME}-${DEPLOY_ENV}-${DB_LABEL}-*.sql.gz" \
        -mtime +"${RETENTION_DAYS}" -print -delete >&2 || true
    find "${BACKUP_DIR}" -maxdepth 1 -type f \
        -name "${PROJECT_NAME}-${DEPLOY_ENV}-${DB_LABEL}-*.sql.gz.sha256" \
        -mtime +"${RETENTION_DAYS}" -print -delete >&2 || true
}

validate_connection
dump_database

gzip -9 -c "${TMP_FILE}" > "${TARGET}" || fail "falha ao compactar o backup."
gzip -t "${TARGET}" || fail "arquivo compactado inválido."
checksum_file
apply_retention

SIZE="$(wc -c < "${TARGET}" | tr -d ' ')"
printf '[backup-db] OK: %s (%s bytes)\n' "${TARGET}" "${SIZE}"
printf '[backup-db] checksum: %s.sha256\n' "${TARGET}"
printf '[backup-db] lembrete: o cutover exige também backup de storage (make backup-storage).\n'
