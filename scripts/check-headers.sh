#!/bin/sh
# =============================================================================
# check-headers.sh — valida os cabeçalhos de segurança emitidos pelo proxy
# =============================================================================
# Valida uma resposta HTTP real do nginx da aplicação (ou do NPM, quando a URL
# pública é informada) contra DOS-037/RGN-024/CTN-024.
#
# Uso:
#   sh scripts/check-headers.sh [URL]
#   HEADERS_CHECK_URL=https://homolog.<dominio>/ sh scripts/check-headers.sh
#
# Sem URL, usa http://127.0.0.1:${WEB_PORT:-80}/. O alvo `make headers-check`
# passa http://web:${WEB_PORT}/ quando valida a stack local por dentro do
# Compose, e usa a URL informada quando valida o NPM a partir do host.
#
# Variáveis:
#   HEADERS_CHECK_URL       URL do proxy a validar (precedência sobre o arg).
#   WEB_PORT                porta padrão quando a URL não é informada.
#   HEADERS_CHECK_TIMEOUT   timeout do curl em segundos (padrão 15).
#   HEADERS_CHECK_INSECURE  1 aceita certificado TLS não confiável (uso local).
#   HEADERS_CHECK_VIEWS_DIR diretório das views para reconciliar a CSP
#                           (padrão: ../resources/views relativo ao script).
# =============================================================================
set -eu
LC_ALL=C
export LC_ALL

failures=0

fail() {
    printf '[headers-check] ERRO: %s\n' "$*" >&2
    exit 1
}

pass() {
    printf '[headers-check] PASS: %s\n' "$*"
}

fail_check() {
    printf '[headers-check] FAIL: %s\n' "$*" >&2
    failures=$((failures + 1))
}

URL="${HEADERS_CHECK_URL:-${1:-}}"
if [ -z "$URL" ]; then
    URL="http://127.0.0.1:${WEB_PORT:-80}/"
fi
TIMEOUT="${HEADERS_CHECK_TIMEOUT:-15}"

command -v curl >/dev/null 2>&1 || \
    fail "curl não encontrado; instale curl para validar os cabeçalhos."

printf '[headers-check] URL: %s\n' "$URL"

if [ "${HEADERS_CHECK_INSECURE:-0}" = "1" ]; then
    headers="$(curl -k -sS -I --max-time "$TIMEOUT" \
        -H 'Cache-Control: no-cache' "$URL")" || \
        fail "curl falhou ao consultar ${URL}."
else
    headers="$(curl -sS -I --max-time "$TIMEOUT" \
        -H 'Cache-Control: no-cache' "$URL")" || \
        fail "curl falhou ao consultar ${URL}."
fi

[ -n "$headers" ] || fail "resposta sem cabeçalhos de ${URL}."

header_value() {
    printf '%s\n' "$headers" | awk -v wanted="$1" '
        {
            line = $0
            sub(/\r$/, "", line)
            prefix = tolower(wanted) ":"
            if (substr(tolower(line), 1, length(prefix)) == prefix) {
                sub(/^[^:]*:[ \t]*/, "", line)
                print line
                exit
            }
        }'
}

print_header() {
    value="$(header_value "$1")"
    printf '[headers-check] %s: %s\n' "$1" "${value:-(ausente)}"
}

status_line="$(printf '%s\n' "$headers" | head -n 1 | tr -d '\r')"
printf '[headers-check] status: %s\n' "$status_line"

# -----------------------------------------------------------------------------
# Content-Security-Policy
# -----------------------------------------------------------------------------
csp="$(header_value Content-Security-Policy)"
before="$failures"
if [ -z "$csp" ]; then
    fail_check "Content-Security-Policy ausente."
else
    for directive in default-src frame-ancestors; do
        case "$csp" in
            *"$directive"*) ;;
            *) fail_check "CSP sem a diretiva ${directive}." ;;
        esac
    done

    # Reconcilia a CSP com os origins externos realmente referenciados pelas
    # views (script src e link rel=stylesheet/preconnect). A lista é derivada
    # de resources/views, não copiada da própria política: uma origin nova na
    # view sem cobertura na CSP falha aqui.
    views_dir="${HEADERS_CHECK_VIEWS_DIR:-}"
    if [ -z "$views_dir" ]; then
        script_dir="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
        for candidate in \
            "${script_dir}/../resources/views" \
            "resources/views" \
            "/var/www/resources/views"
        do
            if [ -d "$candidate" ]; then
                views_dir="$candidate"
                break
            fi
        done
    fi

    if [ -z "$views_dir" ] || [ ! -d "$views_dir" ]; then
        fail_check "diretório de views não encontrado; impossível reconciliar a CSP."
    else
        view_origins="$(
            grep -rh . "$views_dir" 2>/dev/null \
                | tr '\n' ' ' \
                | awk '{ n = split($0, tag, ">"); for (i = 1; i <= n; i++) print tag[i] }' \
                | grep -E '<(script|link)[[:space:]]' \
                | grep -E 'src="https?://|rel="stylesheet"|rel="preconnect"' \
                | grep -oE 'https?://[^/"]+' \
                | sort -u
        )"

        if [ -z "$view_origins" ]; then
            fail_check "nenhuma origin externa encontrada em ${views_dir}; inventário vazio."
        else
            for origin in $view_origins; do
                case "$csp" in
                    *"$origin"*) ;;
                    *) fail_check "CSP não permite a origin ${origin} referenciada nas views." ;;
                esac
            done
        fi
    fi
fi
if [ "$failures" -eq "$before" ]; then
    pass "CSP presente e compatível com os origins externos das views."
fi

# -----------------------------------------------------------------------------
# Strict-Transport-Security
# -----------------------------------------------------------------------------
hsts="$(header_value Strict-Transport-Security)"
if printf '%s' "$hsts" | grep -Eqi 'max-age=[1-9][0-9]*'; then
    pass "HSTS com max-age positivo."
else
    fail_check "Strict-Transport-Security ausente ou sem max-age positivo."
fi

# -----------------------------------------------------------------------------
# X-Content-Type-Options
# -----------------------------------------------------------------------------
xcto="$(header_value X-Content-Type-Options)"
if [ "$(printf '%s' "$xcto" | tr '[:upper:]' '[:lower:]')" = "nosniff" ]; then
    pass "X-Content-Type-Options: nosniff."
else
    fail_check "X-Content-Type-Options ausente ou diferente de nosniff."
fi

# -----------------------------------------------------------------------------
# Referrer-Policy
# -----------------------------------------------------------------------------
referrer="$(header_value Referrer-Policy)"
referrer_lc="$(printf '%s' "$referrer" | tr '[:upper:]' '[:lower:]')"
case "$referrer_lc" in
    no-referrer|no-referrer-when-downgrade|same-origin|origin|strict-origin|origin-when-cross-origin|strict-origin-when-cross-origin)
        pass "Referrer-Policy definida (${referrer})."
        ;;
    *)
        fail_check "Referrer-Policy ausente ou com valor não suportado."
        ;;
esac

# -----------------------------------------------------------------------------
# X-Frame-Options / frame-ancestors
# -----------------------------------------------------------------------------
xfo="$(header_value X-Frame-Options)"
xfo_uc="$(printf '%s' "$xfo" | tr '[:lower:]' '[:upper:]')"
case "$xfo_uc" in
    SAMEORIGIN|DENY)
        pass "X-Frame-Options definido (${xfo})."
        ;;
    *)
        case "$csp" in
            *"frame-ancestors"*)
                pass "frame-ancestors definido na CSP."
                ;;
            *)
                fail_check "X-Frame-Options ausente e CSP sem frame-ancestors."
                ;;
        esac
        ;;
esac

print_header Content-Security-Policy
print_header Strict-Transport-Security
print_header X-Content-Type-Options
print_header Referrer-Policy
print_header X-Frame-Options

if [ "$failures" -ne 0 ]; then
    printf '[headers-check] FALHOU: %s verificação(ões) de cabeçalho.\n' "$failures" >&2
    exit 1
fi

printf '[headers-check] OK: cabeçalhos de segurança do proxy validados em %s\n' "$URL"
