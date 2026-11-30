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
MATRIX_FILE="${MATRIX_FILE:-docs/upgrade/matriz-dependencias.md}"
UPGRADE_README="${UPGRADE_README:-docs/upgrade/README.md}"
IGNORE_PLATFORM_BASELINE_FILE="Dockerfile"
IGNORE_PLATFORM_BASELINE_COUNT=2
LICENSE_REGISTRY="${LICENSE_REGISTRY:-docs/governance/licenca-e-uso-interno.md}"
LICENSE_NOTICE="${LICENSE_NOTICE:-NOTICE}"
LICENSE_README="${LICENSE_README:-README.md}"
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

check_text() {
    file="$1"
    needle="$2"
    description="$3"
    if [ -f "${file}" ] && grep -qF "${needle}" "${file}"; then
        pass "${description}"
    else
        fail "${description}"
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

printf '\n== Registro de uso interno e licença ==\n'
check_present "${LICENSE_REGISTRY}"
check_present "${LICENSE_NOTICE}"

if [ -f "${LICENSE_REGISTRY}" ]; then
    check_text "${LICENSE_REGISTRY}" "uso interno" \
        "registro declara uso interno"
    check_text "${LICENSE_REGISTRY}" "Vedação de distribuição" \
        "registro contém seção de vedação de distribuição"
    check_text "${LICENSE_REGISTRY}" "não pode ser distribuído" \
        "registro veda distribuição"
    check_text "${LICENSE_REGISTRY}" "nova deliberação" \
        "registro exige nova deliberação para distribuição"
    check_text "${LICENSE_REGISTRY}" "DOS-004" \
        "registro cita a decisão de origem DOS-004"
    check_text "${LICENSE_REGISTRY}" "RRS-002" \
        "registro cita o risco RRS-002"
    check_text "${LICENSE_REGISTRY}" "GPL-2.0-or-later" \
        "registro lista dependências GPL-2.0-or-later"
    check_text "${LICENSE_REGISTRY}" "GPL-3.0-or-later" \
        "registro lista dependências GPL-3.0-or-later"
fi

if [ -f "${LICENSE_NOTICE}" ]; then
    check_text "${LICENSE_NOTICE}" "uso interno" \
        "NOTICE declara uso interno"
    check_text "${LICENSE_NOTICE}" "não é distribuído" \
        "NOTICE declara ausência de distribuição"
    check_text "${LICENSE_NOTICE}" "nova deliberação" \
        "NOTICE exige nova deliberação para distribuição"
    check_text "${LICENSE_NOTICE}" "GPL" \
        "NOTICE menciona as dependências GPL"
fi

if [ -f "${LICENSE_README}" ] && grep -qF "${LICENSE_REGISTRY}" "${LICENSE_README}"; then
    pass "${LICENSE_README} aponta para ${LICENSE_REGISTRY}"
else
    fail "${LICENSE_README} deve apontar para ${LICENSE_REGISTRY}"
fi

if [ -f composer.json ] && grep -qE '"license"[[:space:]]*:[[:space:]]*"MIT"' composer.json; then
    pass "composer.json mantém a declaração MIT sem relicença"
else
    fail "composer.json deve manter a declaração MIT (relicença exige nova deliberação)"
fi

if grep -RInE '(pode redistribuir|permiss[aã]o para distribuir|licenciad[oa] sob (a )?(licen[cç]a )?GPL)' \
    "${LICENSE_README}" "${LICENSE_NOTICE}" "${LICENSE_REGISTRY}" >/dev/null 2>&1; then
    fail "declaração de distribuição encontrada nos artefatos de licença"
else
    pass "sem declaração de distribuição/oferta nos artefatos de licença"
fi

gpl_rc=0
gpl_packages="$(php -r '
$json = json_decode(file_get_contents($argv[1]), true);
if (!is_array($json)) { exit(1); }
$packages = array_merge($json["packages"] ?? [], $json["packages-dev"] ?? []);
$names = [];
foreach ($packages as $package) {
    foreach (($package["license"] ?? []) as $license) {
        if (stripos($license, "GPL") === 0) {
            $names[$package["name"]] = true;
            break;
        }
    }
}
ksort($names);
echo implode("\n", array_keys($names));
' composer.lock 2>/dev/null)" || gpl_rc=$?
if [ "${gpl_rc}" -ne 0 ]; then
    fail "não foi possível ler dependências GPL de composer.lock"
else
    gpl_missing=0
    for package in ${gpl_packages}; do
        if grep -qF "${package}" "${LICENSE_REGISTRY}" 2>/dev/null; then
            :
        else
            fail "dependência GPL ausente do registro: ${package}"
            gpl_missing=$((gpl_missing + 1))
        fi
    done
    if [ "${gpl_missing}" -eq 0 ]; then
        pass "todas as dependências GPL do composer.lock estão registradas"
    fi
fi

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

printf '\n== Matriz de dependências e gate de upgrade ==\n'
check_present "${MATRIX_FILE}"
check_present "${UPGRADE_README}"

if [ -f "${MATRIX_FILE}" ]; then
    for section in \
        '## Baseline de runtime e framework' \
        '## Matriz de dependências diretas' \
        '## Evidência de baseline' \
        '## Exceções de auditoria justificadas' \
        '## Linha de base e critério de saída'
    do
        if grep -qF "${section}" "${MATRIX_FILE}"; then
            pass "matriz contém ${section}"
        else
            fail "matriz sem seção obrigatória: ${section}"
        fi
    done

    if [ -f composer.json ]; then
        direct_packages="$(grep -oE '"[a-z0-9][a-z0-9_.-]*/[a-z0-9][a-z0-9_.-]*"[[:space:]]*:' composer.json \
            | sed -E 's/^"//; s/".*$//' \
            | sort -u)"
        direct_missing=0
        if [ -z "${direct_packages}" ]; then
            fail "não foi possível extrair dependências diretas de composer.json"
        else
            for package in ${direct_packages}; do
                if ! grep -qF "${package}" "${MATRIX_FILE}"; then
                    fail "dependência direta sem linha na matriz: ${package}"
                    direct_missing=$((direct_missing + 1))
                    continue
                fi
                baseline_target="$(awk -F'|' -v package="${package}" '
                    {
                        key = $1
                        gsub(/^[ \t]+|[ \t]+$/, "", key)
                        if (key == package) {
                            target = $2
                            gsub(/^[ \t]+|[ \t]+$/, "", target)
                            print target
                            exit
                        }
                    }' "${MATRIX_FILE}")"
                case "${baseline_target}" in
                    ""|"-"|"n/a"|"N/A")
                        fail "dependência direta sem versão-alvo no baseline legível: ${package}"
                        direct_missing=$((direct_missing + 1))
                        ;;
                    *)
                        :
                        ;;
                esac
            done
            if [ "${direct_missing}" -eq 0 ]; then
                pass "todas as dependências diretas estão registradas com versão-alvo no baseline legível"
            fi
        fi
    else
        fail "não existe composer.json"
    fi
fi

printf '\n== Gate fail-closed de --ignore-platform-reqs ==\n'
ignore_scan_paths=""
for path in Dockerfile Makefile composer.json composer.lock package.json; do
    if [ -f "${path}" ]; then
        ignore_scan_paths="${ignore_scan_paths} ${path}"
    fi
done
for path in scripts docker .github; do
    if [ -d "${path}" ]; then
        ignore_scan_paths="${ignore_scan_paths} ${path}"
    fi
done

if [ -z "${ignore_scan_paths}" ]; then
    fail "nenhum caminho de build encontrado para o gate de plataforma"
else
    ignore_matches="$(grep -RIn --exclude=prod-check.sh -- '--ignore-platform-reqs' ${ignore_scan_paths} 2>/dev/null || true)"
    if [ -z "${ignore_matches}" ]; then
        pass "sem --ignore-platform-reqs nos artefatos de build"
    else
        ignore_outside="$(printf '%s\n' "${ignore_matches}" | grep -v "^${IGNORE_PLATFORM_BASELINE_FILE}:" || true)"
        ignore_baseline="$(printf '%s\n' "${ignore_matches}" | grep -c "^${IGNORE_PLATFORM_BASELINE_FILE}:" || true)"
        [ -n "${ignore_baseline}" ] || ignore_baseline=0
        if [ -n "${ignore_outside}" ]; then
            fail "--ignore-platform-reqs fora do baseline permitido (${IGNORE_PLATFORM_BASELINE_FILE})"
            printf '%s\n' "${ignore_outside}" | sed 's/^/  /' >&2
        fi
        if [ "${ignore_baseline}" -gt "${IGNORE_PLATFORM_BASELINE_COUNT}" ]; then
            fail "--ignore-platform-reqs acima do baseline (${ignore_baseline} > ${IGNORE_PLATFORM_BASELINE_COUNT}) em ${IGNORE_PLATFORM_BASELINE_FILE}"
        fi
        if [ -z "${ignore_outside}" ] && [ "${ignore_baseline}" -le "${IGNORE_PLATFORM_BASELINE_COUNT}" ]; then
            pass "--ignore-platform-reqs limitado ao baseline de ${ignore_baseline} ocorrência(s) no estágio vendor do ${IGNORE_PLATFORM_BASELINE_FILE}"
        fi
    fi
fi

printf '\n== Gate de advisories (composer audit --locked) ==\n'
if ! command -v composer >/dev/null 2>&1; then
    fail "composer não encontrado: o gate de advisories exige composer (fail-closed)"
elif ! command -v php >/dev/null 2>&1; then
    fail "php não encontrado: o gate de advisories exige php para ler o JSON (fail-closed)"
elif [ ! -f "${MATRIX_FILE}" ]; then
    fail "matriz ausente: não há como validar justificativas de advisory"
else
    audit_json="$(mktemp "${TMPDIR:-/tmp}/eventos-audit.XXXXXX")"
    composer audit --locked --format=json >"${audit_json}" 2>/dev/null || true
    if ! php -r 'json_decode(file_get_contents($argv[1]), true); exit(json_last_error() === JSON_ERROR_NONE ? 0 : 1);' "${audit_json}" >/dev/null 2>&1; then
        fail "composer audit não produziu JSON válido; gate não pode ser avaliado"
    else
        audit_packages="$(php -r '$j = json_decode(file_get_contents($argv[1]), true); $a = array_keys($j["advisories"] ?? []); $b = array_keys($j["abandoned"] ?? []); $all = array_unique(array_merge($a, $b)); sort($all); echo implode("\n", $all);' "${audit_json}" 2>/dev/null || true)"
        if [ -z "${audit_packages}" ]; then
            pass "composer audit sem advisory e sem dependência abandonada"
        else
            matrix_justifications="$(awk 'index($0, "## Exceções de auditoria justificadas") == 1 {flag = 1; next} /^## / {flag = 0} flag' "${MATRIX_FILE}")"
            audit_missing=0
            for package in ${audit_packages}; do
                if printf '%s\n' "${matrix_justifications}" | grep -qF "${package}"; then
                    :
                else
                    fail "advisory/abandonado sem justificativa registrada: ${package}"
                    audit_missing=$((audit_missing + 1))
                fi
            done
            if [ "${audit_missing}" -eq 0 ]; then
                pass "todos os advisories/abandonados do audit estão justificados na matriz"
            fi
        fi
    fi
    rm -f "${audit_json}"
fi

printf '\n'
if [ "${failures}" -gt 0 ]; then
    printf 'prod-check: %s falha(s)\n' "${failures}" >&2
    exit 1
fi

printf 'prod-check: OK\n'
