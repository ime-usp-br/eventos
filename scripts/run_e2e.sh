#!/usr/bin/env bash
# =============================================================================
# Executa a suíte E2E de navegador (Playwright) em stack descartável.
# =============================================================================
# Sobe docker-compose.e2e.yml: MySQL efêmero (tmpfs), app php-fpm, web nginx,
# Mailpit e o runner Playwright. O login usa /loginlocal (e-mail + senha) para
# não depender da Senha Única da USP, e o banco é recriado/semeado pelo
# conftest via `php artisan` no serviço `app`.
#
# Variáveis:
#   E2E_ARGS          argumentos extras do pytest (ou passe via "$@")
#   E2E_KEEP_STACK=1  mantém os containers de pé ao final (debug)
#   COMPOSE_PROJECT_NAME  nome do projeto Compose (padrão eventos-e2e)
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"

PROJECT_NAME="${COMPOSE_PROJECT_NAME:-eventos-e2e}"
COMPOSE=(docker compose -p "${PROJECT_NAME}" -f docker-compose.e2e.yml)

cleanup() {
    if [[ "${E2E_KEEP_STACK:-0}" == "1" ]]; then
        echo "==> E2E_KEEP_STACK=1: mantendo a stack ${PROJECT_NAME} de pé"
        return
    fi
    echo "==> Derrubando a stack E2E e o banco descartável"
    "${COMPOSE[@]}" down -v --remove-orphans >/dev/null 2>&1 || true
}
trap cleanup EXIT

echo "==> Subindo a stack E2E isolada (${PROJECT_NAME})"
"${COMPOSE[@]}" down -v --remove-orphans >/dev/null 2>&1 || true
"${COMPOSE[@]}" up -d --build --wait db app web mailpit

echo "==> Executando a suíte E2E (Playwright + Chromium)"
E2E_LOG="$(mktemp -t eventos-e2e.XXXXXX.log)"
set +e
"${COMPOSE[@]}" run --rm --build \
    -e E2E_BASE_URL="http://web" \
    -e E2E_COMPOSE_FILE="/workspace/docker-compose.e2e.yml" \
    -e COMPOSE_PROJECT_NAME="${PROJECT_NAME}" \
    e2e \
    pytest -q -p no:cacheprovider e2e -c e2e/pytest.ini ${E2E_ARGS:-} "$@" \
    2>&1 | tee "${E2E_LOG}"
RESULT=${PIPESTATUS[0]}
# O docker compose pode mascarar o código do pytest; o sumário é a fonte.
if grep -qE "[0-9]+ (failed|error)" "${E2E_LOG}"; then
    RESULT=1
fi
set -e

if [[ ${RESULT} -ne 0 ]]; then
    echo "==> Falha nos E2E (código ${RESULT}). Últimos logs do app:"
    "${COMPOSE[@]}" logs --tail=120 app || true
fi
exit ${RESULT}
