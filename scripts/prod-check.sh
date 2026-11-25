#!/bin/sh
# =============================================================================
# prod-check.sh — valida o contrato de deploy no repositório
# =============================================================================
# Verifica que a stack única não contém banco, rede db, portas, bind mounts,
# env_file, valores específicos de ambiente ou nomes instáveis. Também valida
# a presença dos artefatos canônicos e a ausência de variantes proibidas.
# =============================================================================
set -eu

COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.yml}"
TEST_COMPOSE_FILE="${TEST_COMPOSE_FILE:-docker-compose.test.yml}"
ENV_EXAMPLE=".env.example"
failures=0

pass() {
    printf 'PASS: %s\n' "$*"
}

fail() {
    printf 'FAIL: %s\n' "$*" >&2
    failures=$((failures + 1))
}

check_absent() {
    pattern="$1"
    description="$2"
    if printf '%s\n' "${compose_code}" | grep -nE "${pattern}" >/dev/null 2>&1; then
        fail "${description}"
        printf '%s\n' "${compose_code}" | grep -nE "${pattern}" | sed 's/^/  /' >&2
    else
        pass "${description}"
    fi
}

check_present() {
    path="$1"
    if [ -e "${path}" ]; then
        pass "existe ${path}"
    else
        fail "não existe ${path}"
    fi
}

check_absent_file() {
    path="$1"
    if [ -e "${path}" ]; then
        fail "arquivo proibido no contrato: ${path}"
    else
        pass "ausente ${path}"
    fi
}

[ -f "${COMPOSE_FILE}" ] || { fail "não existe ${COMPOSE_FILE}"; exit 1; }
[ -f "${TEST_COMPOSE_FILE}" ] || fail "não existe ${TEST_COMPOSE_FILE}"
[ -f "${ENV_EXAMPLE}" ] || fail "não existe ${ENV_EXAMPLE}"

compose_code="$(grep -vE '^[[:space:]]*#' "${COMPOSE_FILE}")"

printf '\n== Stack de deploy ==\n'
check_absent '^[[:space:]]{4}(db|mysql|mariadb|postgres|postgresql)[[:space:]]*:' \
    "sem serviço de banco em ${COMPOSE_FILE}"
check_absent 'image:[[:space:]]*["'"'"']?[^"'"'"']*(mysql|mariadb|postgres|postgresql)' \
    "sem imagem de banco em ${COMPOSE_FILE}"
check_absent '^[[:space:]]*ports:' \
    "sem ports: em ${COMPOSE_FILE}"
check_absent '^[[:space:]]*env_file:' \
    "sem env_file em ${COMPOSE_FILE}"
check_absent '^[[:space:]]*container_name:' \
    "sem container_name instável em ${COMPOSE_FILE}"
check_absent '^name:' \
    "sem name hardcoded em ${COMPOSE_FILE}"
check_absent '^[[:space:]]*network_mode:[[:space:]]*host' \
    "sem network_mode host"
check_absent '^[[:space:]]*-[[:space:]]*["'"'"']?\.{1,2}[/:]' \
    "sem bind mount de código em ${COMPOSE_FILE}"
check_absent '^[[:space:]]{4}db:[[:space:]]*$' \
    "sem rede db em ${COMPOSE_FILE}"
check_absent 'DB_HOST:[[:space:]]*["'"'"']?(db|mysql|mariadb|postgres|postgresql|localhost|127\.0\.0\.1|app|web)["'"'"']?[[:space:]]*$' \
    "DB_HOST não aponta para serviço/localhost"
check_absent 'APP_ENV:[[:space:]]*["'"'"']?(dev|homolog|prod)' \
    "sem valor de APP_ENV hardcoded no compose"
check_absent 'mysql-data' \
    "sem volume de banco local"

printf '\n== Artefatos canônicos ==\n'
for path in \
    "${TEST_COMPOSE_FILE}" \
    "${ENV_EXAMPLE}" \
    Makefile \
    docs/deploy/README.md \
    Dockerfile \
    docker/entrypoint.sh \
    docker/nginx/Dockerfile \
    scripts/wait-for-db.sh \
    scripts/healthcheck.sh \
    scripts/backup-db.sh \
    scripts/restore-db.sh \
    .dockerignore \
    .gitignore
do
    check_present "${path}"
done

for path in \
    scripts/wait-for-db.sh \
    scripts/healthcheck.sh \
    scripts/backup-db.sh \
    scripts/restore-db.sh
do
    if [ -x "${path}" ]; then
        pass "executável ${path}"
    else
        fail "não executável: ${path}"
    fi
done

printf '\n== Variantes proibidas ==\n'
check_absent_file docker-compose.db.yml
check_absent_file docker-compose.dev.yml
check_absent_file docker-compose.prod.yml
check_absent_file docker-compose.homolog.yml
check_absent_file .env.dev
check_absent_file .env.homolog
check_absent_file .env.prod
check_absent_file docs/deploy/BRANCHES.md

printf '\n== .env.example ==\n'
for key in \
    APP_ENV LARAVEL_ENV APP_DEBUG APP_KEY APP_URL TZ WEB_PORT \
    DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD \
    RUN_MIGRATIONS RUN_SEEDERS WARM_CACHE LOG_CHANNEL \
    BACKUP_DIR BACKUP_RETENTION_DAYS
do
    if grep -qE "^${key}=" "${ENV_EXAMPLE}"; then
        pass "chave ${key} em ${ENV_EXAMPLE}"
    else
        fail "chave ${key} ausente em ${ENV_EXAMPLE}"
    fi
done

if grep -qE '^DB_PASSWORD=CHANGE_ME' "${ENV_EXAMPLE}" && grep -qE '^APP_KEY=CHANGE_ME' "${ENV_EXAMPLE}"; then
    pass "segredos de exemplo são placeholders"
else
    fail "APP_KEY/DB_PASSWORD devem ser placeholders CHANGE_ME em ${ENV_EXAMPLE}"
fi

env_for_db_check="${ENV_EXAMPLE}"
if [ -f .env ]; then
    env_for_db_check=".env"
fi
db_host="$(grep -E '^DB_HOST=' "${env_for_db_check}" | tail -n 1 | cut -d= -f2- | tr -d "\"'")"
case "${db_host}" in
    ""|db|mysql|mariadb|postgres|postgresql|localhost|127.0.0.1|app|web)
        fail "DB_HOST inválido em ${env_for_db_check}: '${db_host}'"
        ;;
    *)
        pass "DB_HOST é um domínio em ${env_for_db_check}: ${db_host}"
        ;;
esac

printf '\n== .gitignore / .dockerignore ==\n'
if grep -qE '^\.env$' .gitignore && grep -qE '^\.env\.\*' .gitignore; then
    pass ".gitignore cobre .env e variantes"
else
    fail ".gitignore deve cobrir .env e .env.*"
fi
if grep -qE '^/?backups/?$' .gitignore; then
    pass ".gitignore cobre backups/"
else
    fail ".gitignore deve cobrir backups/"
fi
if grep -qE '^\.env\*' .dockerignore; then
    pass ".dockerignore exclui .env*"
else
    fail ".dockerignore deve excluir .env*"
fi

printf '\n== Segredos óbvios ==\n'
if grep -RInE 'BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY|AKIA[0-9A-Z]{16}|ghp_[A-Za-z0-9]{36}' \
    --exclude-dir=.git \
    --exclude-dir=vendor \
    --exclude-dir=node_modules \
    --exclude-dir=storage \
    --exclude-dir=.deploy-backup \
    . >/dev/null 2>&1; then
    fail "possível segredo em arquivo versionado (revise o resultado do grep)"
else
    pass "nenhum padrão óbvio de segredo encontrado"
fi

printf '\n'
if [ "${failures}" -gt 0 ]; then
    printf 'prod-check: %s falha(s)\n' "${failures}" >&2
    exit 1
fi

printf 'prod-check: OK\n'
