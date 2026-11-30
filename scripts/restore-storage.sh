#!/bin/sh
# =============================================================================
# restore-storage.sh — restaura um backup de storage em diretório de destino
# =============================================================================
# Não restaura diretamente no storage em uso sem --force: o destino é um
# diretório explícito (por exemplo, /tmp/eventos-restore) para ensaio.
#
# Uso:
#   scripts/restore-storage.sh <arquivo.tar.gz> <diretório-destino>
#   scripts/restore-storage.sh --force <arquivo.tar.gz> <diretório-destino>
#
# Valida o checksum quando <arquivo>.sha256 existe e preserva o arquivo.
# =============================================================================
set -eu

FILE=""
DEST=""
FORCE="false"
LIVE_STORAGE="${STORAGE_PATH:-${APP_STORAGE:-}}"

usage() {
    printf 'Uso: %s [--force] <arquivo.tar.gz|arquivo.tgz> <diretório-destino>\n' "$0"
}

fail() {
    printf '[restore-storage] ERRO: %s\n' "$*" >&2
    exit 1
}

for arg in "$@"; do
    case "${arg}" in
        --force) FORCE="true" ;;
        -h|--help) usage; exit 0 ;;
        -*) fail "opção desconhecida: ${arg}" ;;
        *)
            if [ -z "${FILE}" ]; then
                FILE="${arg}"
            elif [ -z "${DEST}" ]; then
                DEST="${arg}"
            else
                fail "argumentos demais; informe apenas um arquivo e um destino."
            fi
            ;;
    esac
done

[ -n "${FILE}" ] || { usage; exit 1; }
[ -n "${DEST}" ] || { usage; exit 1; }
[ -f "${FILE}" ] || fail "arquivo não encontrado: ${FILE}"

case "${FILE}" in
    *.tar.gz|*.tgz) ;;
    *) fail "extensão inválida; use .tar.gz ou .tgz." ;;
esac

case "${DEST}" in
    /|'') fail "destino inválido: ${DEST}" ;;
esac

command -v tar >/dev/null 2>&1 || fail "tar não encontrado."
command -v gzip >/dev/null 2>&1 || fail "gzip não encontrado."

if [ "${FILE%/*}" = "${FILE}" ]; then
    file_dir="."
    file_base="${FILE}"
else
    file_dir="${FILE%/*}"
    file_base="${FILE##*/}"
fi

if [ -f "${FILE}.sha256" ]; then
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
    printf '[restore-storage] checksum OK\n' >&2
else
    printf '[restore-storage] aviso: %s.sha256 não encontrado; seguindo sem checksum.\n' "${FILE}" >&2
fi

gzip -t "${FILE}" || fail "arquivo compactado inválido."
tar -tzf "${FILE}" >/dev/null 2>&1 || fail "arquivo tar inválido."

if [ -d "${DEST}" ] && [ "${FORCE}" != "true" ]; then
    if [ -n "$(find "${DEST}" -mindepth 1 -maxdepth 1 -print -quit 2>/dev/null)" ]; then
        fail "destino não vazio: ${DEST} (use --force para sobrescrever)."
    fi
fi

mkdir -p "${DEST}"
DEST_ABS="$(cd "${DEST}" && pwd)"
[ "${DEST_ABS}" != "/" ] || fail "destino resolvido para a raiz: /"

if [ -n "${LIVE_STORAGE}" ] && [ -d "${LIVE_STORAGE}" ] && [ "${FORCE}" != "true" ]; then
    LIVE_ABS="$(cd "${LIVE_STORAGE}" && pwd)"
    [ "${DEST_ABS}" != "${LIVE_ABS}" ] \
        || fail "destino é o storage em uso: ${DEST_ABS} (use --force para sobrescrever)."
fi

printf '[restore-storage] arquivo: %s\n' "${FILE}" >&2
printf '[restore-storage] destino: %s\n' "${DEST_ABS}" >&2

tar -xzf "${FILE}" -C "${DEST}" || fail "falha ao restaurar o storage."
printf '[restore-storage] restore concluído. O arquivo de backup foi preservado.\n' >&2
