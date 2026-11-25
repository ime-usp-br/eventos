#!/bin/sh
# =============================================================================
# healthcheck.sh — valida o endpoint HTTP da aplicação
# =============================================================================
# No host, use HEALTHCHECK_URL=http://127.0.0.1:WEB_PORT/ (se houver acesso).
# Dentro da rede do Compose, use HEALTHCHECK_URL=http://web:WEB_PORT/.
#
# Variáveis:
#   HEALTHCHECK_URL  (opcional; tem precedência)
#   WEB_PORT         (default 80)
#   HEALTHCHECK_PATH (default /)
# =============================================================================
set -eu

WEB_PORT="${WEB_PORT:-80}"
HEALTHCHECK_PATH="${HEALTHCHECK_PATH:-/}"
URL="${HEALTHCHECK_URL:-http://127.0.0.1:${WEB_PORT}${HEALTHCHECK_PATH}}"

fail() {
    printf '[healthcheck] ERRO: %s\n' "$*" >&2
    exit 1
}

printf '[healthcheck] verificando %s\n' "${URL}"

if command -v curl >/dev/null 2>&1; then
    code="$(curl -fsS -o /dev/null -w '%{http_code}' --max-time 10 "${URL}" 2>/dev/null)" || \
        fail "curl falhou ao acessar ${URL}."
else
    if command -v wget >/dev/null 2>&1; then
        wget -q -O /dev/null -T 10 "${URL}" || fail "wget falhou ao acessar ${URL}."
        code="200"
    else
        fail "nem curl nem wget estão disponíveis."
    fi
fi

[ "${code}" = "200" ] || fail "resposta HTTP ${code} em ${URL}; esperado 200."

printf '[healthcheck] OK (%s)\n' "${code}"
