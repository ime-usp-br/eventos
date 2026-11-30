#!/bin/sh
# =============================================================================
# backup-storage.sh — backup padronizado do storage da aplicação
# =============================================================================
# Empacota o conteúdo do storage (anexos, imagens, client_secret.json etc.) em
# um arquivo .tar.gz com checksum SHA-256 e aplica retenção.
#
# A origem é o diretório apontado por STORAGE_PATH ou, na ausência dele,
# APP_STORAGE. Em produção esse diretório vive no volume `storage-data`.
#
# Variáveis:
#   STORAGE_PATH (precede APP_STORAGE), APP_STORAGE (default /var/www/storage/app).
#   BACKUP_DIR (default backups), BACKUP_RETENTION_DAYS (default 7).
#   PROJECT_NAME (default eventos), DEPLOY_ENV/APP_ENV.
#
# Saída: <projeto>-<env>-storage-YYYYmmdd-HHMMSS.tar.gz (+ .sha256)
# =============================================================================
set -eu

PROJECT_NAME="${PROJECT_NAME:-eventos}"
DEPLOY_ENV="${DEPLOY_ENV:-${APP_ENV:-}}"
BACKUP_DIR="${BACKUP_DIR:-backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-7}"
STORAGE_PATH="${STORAGE_PATH:-${APP_STORAGE:-/var/www/storage/app}}"

fail() {
    printf '[backup-storage] ERRO: %s\n' "$*" >&2
    exit 1
}

case "${DEPLOY_ENV}" in
    local|development) DEPLOY_ENV="dev" ;;
    production) DEPLOY_ENV="prod" ;;
    "") DEPLOY_ENV="unknown" ;;
esac

case "${RETENTION_DAYS}" in
    ''|*[!0-9]*) fail "BACKUP_RETENTION_DAYS deve ser numérico." ;;
esac

[ -n "${STORAGE_PATH}" ] || fail "STORAGE_PATH/APP_STORAGE não definido."
[ -d "${STORAGE_PATH}" ] || fail "diretório de storage não encontrado: ${STORAGE_PATH}."

command -v tar >/dev/null 2>&1 || fail "tar não encontrado."
command -v gzip >/dev/null 2>&1 || fail "gzip não encontrado."

mkdir -p "${BACKUP_DIR}"
SOURCE_ABS="$(cd "${STORAGE_PATH}" && pwd)"
BACKUP_ABS="$(cd "${BACKUP_DIR}" && pwd)"
[ "${SOURCE_ABS}" != "${BACKUP_ABS}" ] \
    || fail "BACKUP_DIR não pode ser igual ao storage de origem."

STAMP="$(date +%Y%m%d-%H%M%S)"
BASE_NAME="${PROJECT_NAME}-${DEPLOY_ENV}-storage-${STAMP}.tar.gz"
TARGET="${BACKUP_DIR}/${BASE_NAME}"
TMP_FILE="${BACKUP_DIR}/.${BASE_NAME}.tmp"

cleanup() {
    rm -f "${TMP_FILE}"
}
trap cleanup EXIT INT TERM

printf '[backup-storage] origem: %s\n' "${SOURCE_ABS}" >&2

set --
case "${BACKUP_ABS}/" in
    "${SOURCE_ABS}/"*)
        EXCLUDE_REL="${BACKUP_ABS#"${SOURCE_ABS}/"}"
        set -- --exclude="${EXCLUDE_REL}"
        printf '[backup-storage] excluindo backup aninhado: %s\n' "${EXCLUDE_REL}" >&2
        ;;
esac

tar -C "${STORAGE_PATH}" -czf "${TMP_FILE}" "$@" . \
    || fail "falha ao compactar o storage."
gzip -t "${TMP_FILE}" || fail "arquivo compactado inválido."
tar -tzf "${TMP_FILE}" >/dev/null 2>&1 || fail "arquivo tar inválido."
mv "${TMP_FILE}" "${TARGET}"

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
        -name "${PROJECT_NAME}-${DEPLOY_ENV}-storage-*.tar.gz" \
        -mtime +"${RETENTION_DAYS}" -print -delete >&2 || true
    find "${BACKUP_DIR}" -maxdepth 1 -type f \
        -name "${PROJECT_NAME}-${DEPLOY_ENV}-storage-*.tar.gz.sha256" \
        -mtime +"${RETENTION_DAYS}" -print -delete >&2 || true
}

checksum_file
apply_retention

SIZE="$(wc -c < "${TARGET}" | tr -d ' ')"
printf '[backup-storage] OK: %s (%s bytes)\n' "${TARGET}" "${SIZE}"
printf '[backup-storage] checksum: %s.sha256\n' "${TARGET}"
