#!/bin/sh
# =============================================================================
# verify-scope.sh — gate final de governanca e regressao (Ciclo 02)
# =============================================================================
# Verifica o escopo efetivo do ciclo, a documentacao viva derivada da norma e a
# regressao global:
#
#   1. docs/upgrade/escopo-e-exclusoes.md existe e registra os 23 DOS
#      implementados no Ciclo 01 e os 14 itens pendentes (DOS-016 a DOS-029);
#   2. DOS-016 e DOS-029 permanecem pendentes no escopo e rastreados no nucleo
#      versionado da deliberacao, sem virar origem unica de regra vigente na
#      NORMATIVA, e a NORMATIVA mantem a declaracao dos 14 itens fora de
#      vigencia;
#   3. todo artefato obrigatorio dos 23 DOS implementados existe;
#   4. os seis documentos derivados do Ciclo 02 existem, o README.md da raiz esta
#      marcado como obsoleto e aponta para docs/README.md, a arquitetura e a
#      referencia tecnica refletem PHP 8.5 e Laravel 13, o .styleci.yml esta
#      alinhado ao runtime, o registro de licenca atualiza as versoes resolvidas
#      de dupla licenca e o tema congelado formaliza a revisao trimestral;
#   5. nenhum documento versionado linka diretorio ignorado pelo controle de
#      versao (RRS-006);
#   6. a varredura de airlock nao encontra segredos nem padroes de dados
#      pessoais na documentacao versionada (RGN-022);
#   7. os links internos dos documentos derivados nao estao quebrados;
#   8. a ETP-033 esta em estado (a) completo ou (b) parcial fail-closed, com a
#      pendencia do NPM rastreada em docs/deploy/README.md e no documento de
#      escopo quando o estado (b) estiver vigente;
#   9. make prod-check, composer audit --locked e make test passam.
#
# Variáveis (apenas para contraprovas/automação; o gate oficial não as define):
#   VERIFY_SCOPE_SKIP_EXEC=1     executa somente as checagens estáticas.
#   VERIFY_SCOPE_SCOPE_DOC=...   caminho alternativo do documento de escopo.
#   VERIFY_SCOPE_DEPLOY_README=... caminho alternativo do README de deploy.
#   VERIFY_SCOPE_NORMATIVA=...   caminho alternativo da NORMATIVA.
#   VERIFY_SCOPE_DELIBERACAO=... caminho alternativo da deliberação.
# =============================================================================
set -eu
LC_ALL=C
export LC_ALL

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
REPO_ROOT=$(dirname -- "${SCRIPT_DIR}")
cd "${REPO_ROOT}"

SCOPE_DOC="${VERIFY_SCOPE_SCOPE_DOC:-docs/upgrade/escopo-e-exclusoes.md}"
DEPLOY_README="${VERIFY_SCOPE_DEPLOY_README:-docs/deploy/README.md}"
NORMATIVA="${VERIFY_SCOPE_NORMATIVA:-docs/NORMATIVA.md}"
DELIBERACAO="${VERIFY_SCOPE_DELIBERACAO:-docs/ciclos/ciclo-02/deliberacao.md}"
SKIP_EXEC="${VERIFY_SCOPE_SKIP_EXEC:-0}"

failures=0

pass() {
    printf 'PASS: %s\n' "$*"
}

fail() {
    printf 'FAIL: %s\n' "$*" >&2
    failures=$((failures + 1))
}

info() {
    printf 'INFO: %s\n' "$*"
}

require_file() {
    __dos="$1"
    __path="$2"
    if [ -e "${__path}" ]; then
        pass "DOS ${__dos}: artefato presente: ${__path}"
    else
        fail "DOS ${__dos}: artefato obrigatorio ausente: ${__path}"
    fi
}

require_text() {
    __file="$1"
    __needle="$2"
    __description="$3"
    if [ -f "${__file}" ] && grep -qF "${__needle}" "${__file}"; then
        pass "${__description}"
    else
        fail "${__description}"
    fi
}

printf '== Documento de escopo ==\n'
if [ ! -f "${SCOPE_DOC}" ]; then
    fail "documento de escopo ausente: ${SCOPE_DOC}"
    printf '\nverify-scope: %s falha(s)\n' "${failures}" >&2
    exit 1
fi
pass "documento de escopo presente: ${SCOPE_DOC}"

implemented_section="$(awk '/^## 2\. Escopo efetivo/ { flag = 1; next } /^## 3\./ { flag = 0 } flag' "${SCOPE_DOC}")"
pending_section="$(awk '/^## 3\. Itens fora de vig/ { flag = 1; next } /^## 4\./ { flag = 0 } flag' "${SCOPE_DOC}")"

printf '\n== 23 itens implementados ==\n'
implemented_count=0
for dos in \
    DOS-001 DOS-002 DOS-003 DOS-004 DOS-005 DOS-006 DOS-007 DOS-008 \
    DOS-009 DOS-010 DOS-011 DOS-012 DOS-013 DOS-014 DOS-015 \
    DOS-030 DOS-031 DOS-032 DOS-033 DOS-034 DOS-035 DOS-036 DOS-037
do
    if printf '%s\n' "${implemented_section}" | grep -qF "${dos}"; then
        implemented_count=$((implemented_count + 1))
    else
        fail "DOS implementado ausente da secao de escopo: ${dos}"
    fi
done
if [ "${implemented_count}" -eq 23 ]; then
    pass "documento lista os 23 DOS implementados"
fi
for dos in \
    DOS-016 DOS-017 DOS-018 DOS-019 DOS-020 DOS-021 DOS-022 \
    DOS-023 DOS-024 DOS-025 DOS-026 DOS-027 DOS-028 DOS-029
do
    if printf '%s\n' "${implemented_section}" | grep -qF "${dos}"; then
        fail "DOS fora de vigencia listado como implementado: ${dos}"
    fi
done

printf '\n== 14 itens pendentes de homologacao ==\n'
pending_count=0
for dos in \
    DOS-016 DOS-017 DOS-018 DOS-019 DOS-020 DOS-021 DOS-022 \
    DOS-023 DOS-024 DOS-025 DOS-026 DOS-027 DOS-028 DOS-029
do
    if printf '%s\n' "${pending_section}" | grep -qF "${dos}"; then
        pending_count=$((pending_count + 1))
    else
        fail "DOS pendente ausente da secao de exclusoes: ${dos}"
    fi
done
if [ "${pending_count}" -eq 14 ]; then
    pass "documento lista os 14 DOS fora de vigencia"
fi

printf '\n== Exclusao de DOS-016 e DOS-029 ==\n'
for dos in DOS-016 DOS-029; do
    if printf '%s\n' "${pending_section}" | grep -Eq "${dos}.*Aguardando homologa(c|ç)(a|ã)o em lote"; then
        pass "${dos} registrado como Aguardando homologacao em lote no escopo"
    else
        fail "${dos} nao esta registrado como pendente no documento de escopo"
    fi
    if [ -f "${DELIBERACAO}" ] && grep -qF "${dos}" "${DELIBERACAO}" 2>/dev/null; then
        pass "${dos} rastreado no nucleo versionado da deliberacao"
    else
        fail "${dos} ausente do nucleo versionado da deliberacao"
    fi
    if grep -Eq "DOS de origem:[[:space:]]*\`?${dos}\`?[[:space:]]*$" "${NORMATIVA}" 2>/dev/null; then
        fail "${dos} virou origem unica de regra vigente sem homologacao registrada"
    else
        pass "${dos} nao e origem unica de regra vigente na NORMATIVA"
    fi
done
if grep -qF 'DOS-016` a `DOS-029`' "${NORMATIVA}" 2>/dev/null; then
    pass "NORMATIVA declara DOS-016 a DOS-029 fora de vigencia"
else
    fail "NORMATIVA perdeu a declaracao de itens pendentes fora de vigencia"
fi

printf '\n== Governanca documental do Ciclo 02 ==\n'
for doc in \
    docs/README.md \
    docs/DOUTRINA-NORMATIVA.md \
    docs/ARQUITETURA-E-METODOLOGIA.md \
    docs/GUIA-DE-USO.md \
    docs/REFERENCIA-TECNICA.md \
    docs/CONTRATOS-DE-INTEGRACAO.md
do
    if [ -f "${doc}" ]; then
        pass "documento derivado presente: ${doc}"
    else
        fail "documento derivado ausente: ${doc}"
    fi
done

if [ -f README.md ] && grep -qF 'OBSOLETO' README.md && grep -qF 'docs/README.md' README.md; then
    pass "README.md marcado como obsoleto e redireciona para docs/README.md"
else
    fail "README.md deve ser marcado como obsoleto e apontar para docs/README.md"
fi

if [ -f docs/ARQUITETURA-E-METODOLOGIA.md ] \
    && grep -qF 'PHP 8.5' docs/ARQUITETURA-E-METODOLOGIA.md \
    && grep -qF 'Laravel 13' docs/ARQUITETURA-E-METODOLOGIA.md; then
    pass "arquitetura documenta o runtime real PHP 8.5 / Laravel 13"
else
    fail "arquitetura deve documentar PHP 8.5 e Laravel 13"
fi
if [ -f docs/REFERENCIA-TECNICA.md ] \
    && grep -qF 'PHP 8.5' docs/REFERENCIA-TECNICA.md \
    && grep -qF 'Laravel 13' docs/REFERENCIA-TECNICA.md; then
    pass "referencia tecnica documenta o runtime real PHP 8.5 / Laravel 13"
else
    fail "referencia tecnica deve documentar PHP 8.5 e Laravel 13"
fi
if grep -Eq 'version:[[:space:]]*8\.5' .styleci.yml 2>/dev/null; then
    pass ".styleci.yml alinhado ao runtime PHP 8.5"
else
    fail ".styleci.yml deve declarar version 8.5"
fi

if [ -f docs/governance/licenca-e-uso-interno.md ] \
    && grep -qF 'v4.1.6' docs/governance/licenca-e-uso-interno.md \
    && grep -qF 'v1.4.0' docs/governance/licenca-e-uso-interno.md; then
    pass "registro de licenca atualiza as versoes resolvidas de dupla licenca"
else
    fail "registro de licenca deve atualizar nette/utils v4.1.6 e nette/schema v1.4.0"
fi
if [ -f docs/governance/tema-usp-congelado.md ] \
    && grep -qF 'Revisão trimestral' docs/governance/tema-usp-congelado.md; then
    pass "tema congelado formaliza a revisao trimestral"
else
    fail "tema congelado deve formalizar a revisao trimestral"
fi

printf '\n== Links para diretorios ignorados ==\n'
ignored_link_found=0
ignored_files="$(mktemp "${TMPDIR:-/tmp}/eventos-ignored-links.XXXXXX")"
git ls-files --cached --others --exclude-standard -- '*.md' | sort -u > "${ignored_files}"
while IFS= read -r doc; do
    [ -n "${doc}" ] || continue
    [ -f "${doc}" ] || continue
    if grep -nE '\]\(([^)]*/)?auditoria/' "${doc}" >/dev/null 2>&1; then
        fail "link para diretorio ignorado em ${doc}"
        ignored_link_found=$((ignored_link_found + 1))
    fi
done < "${ignored_files}"
rm -f "${ignored_files}"
if [ "${ignored_link_found}" -eq 0 ]; then
    pass "nenhum link markdown para diretorios ignorados"
fi

printf '\n== Airlock de dados pessoais e credenciais ==\n'
doc_files="$(mktemp "${TMPDIR:-/tmp}/eventos-doc-files.XXXXXX")"
pii_findings="$(mktemp "${TMPDIR:-/tmp}/eventos-pii.XXXXXX")"
git ls-files --cached --others --exclude-standard -- '*.md' 'README.md' | sort -u > "${doc_files}"
while IFS= read -r doc; do
    [ -n "${doc}" ] || continue
    [ -f "${doc}" ] || continue
    if grep -nE 'BEGIN (RSA|OPENSSH|EC|DSA|PGP) PRIVATE KEY' "${doc}" 2>/dev/null | grep -q .; then
        printf 'chave privada: %s\n' "${doc}" >> "${pii_findings}"
    fi
    if grep -nE '(AKIA[0-9A-Z]{16}|gh[pousr]_[A-Za-z0-9]{20,}|xox[baprs]-[A-Za-z0-9-]{10,}|AIza[0-9A-Za-z_-]{35})' "${doc}" 2>/dev/null | grep -q .; then
        printf 'token de servico: %s\n' "${doc}" >> "${pii_findings}"
    fi
    if grep -nE '([0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2}|[0-9]{2}\.[0-9]{3}\.[0-9]{3}/[0-9]{4}-[0-9]{2})' "${doc}" 2>/dev/null | grep -q .; then
        printf 'documento fiscal (CPF/CNPJ): %s\n' "${doc}" >> "${pii_findings}"
    fi
    if grep -nE '(\+55[[:space:]]?\(?[1-9]{2}\)?[[:space:]]?9?[0-9]{4}[-. ]?[0-9]{4}|\([1-9]{2}\)[[:space:]]?9?[0-9]{4}[-. ]?[0-9]{4})' "${doc}" 2>/dev/null | grep -q .; then
        printf 'telefone: %s\n' "${doc}" >> "${pii_findings}"
    fi
    if grep -niE '[A-Za-z0-9._%+-]+@(gmail|hotmail|outlook|yahoo|bol|uol|live|icloud|protonmail)\.[A-Za-z]{2,}' "${doc}" 2>/dev/null | grep -q .; then
        printf 'endereco eletronico pessoal: %s\n' "${doc}" >> "${pii_findings}"
    fi
    if grep -Eni '(password|passwd|senha|secret|api[_-]?key|access[_-]?token|auth[_-]?token|client[_-]?secret|private[_-]?key)[[:space:]]*[:=][[:space:]]*"?[A-Za-z0-9._/+@-]{8,}' "${doc}" 2>/dev/null | grep -viE '(CHANGE_ME|<REDACTED|example|exemplo|placeholder|segredo|redacted|REPLACE|your-)' | grep -q .; then
        printf 'credencial atribuida: %s\n' "${doc}" >> "${pii_findings}"
    fi
    if grep -nEi '(codpes|nusp|numero[[:space:]]+usp)[^0-9]{0,12}[0-9]{6,8}' "${doc}" 2>/dev/null | grep -q .; then
        printf 'numero institucional: %s\n' "${doc}" >> "${pii_findings}"
    fi
done < "${doc_files}"
rm -f "${doc_files}"
if [ -s "${pii_findings}" ]; then
    fail "airlock encontrou padroes sensiveis na documentacao"
    sed 's/^/  /' "${pii_findings}" >&2
else
    pass "nenhum segredo nem padrao de dado pessoal na documentacao versionada"
fi
rm -f "${pii_findings}"

printf '\n== Integridade de links dos documentos derivados ==\n'
link_broken="$(mktemp "${TMPDIR:-/tmp}/eventos-links.XXXXXX")"
for doc in \
    README.md \
    docs/README.md \
    docs/DOUTRINA-NORMATIVA.md \
    docs/ARQUITETURA-E-METODOLOGIA.md \
    docs/GUIA-DE-USO.md \
    docs/REFERENCIA-TECNICA.md \
    docs/CONTRATOS-DE-INTEGRACAO.md
do
    [ -f "${doc}" ] || continue
    base="$(dirname "${doc}")"
    grep -oE '\]\([^)]+\)' "${doc}" 2>/dev/null | sed -e 's/^](//' -e 's/)$//' | while IFS= read -r target; do
        case "${target}" in
            http://*|https://*|mailto:*|'#'*) continue ;;
        esac
        path="${target%%#*}"
        [ -n "${path}" ] || continue
        case "${path}" in
            /*) resolved="${path}" ;;
            *) resolved="${base}/${path}" ;;
        esac
        if [ ! -e "${resolved}" ]; then
            printf '%s -> %s\n' "${doc}" "${target}" >> "${link_broken}"
        fi
    done
done
if [ -s "${link_broken}" ]; then
    fail "links internos quebrados nos documentos derivados"
    sed 's/^/  /' "${link_broken}" >&2
else
    pass "documentos derivados sem links internos quebrados"
fi
rm -f "${link_broken}"

printf '\n== Artefatos obrigatorios dos 23 DOS ==\n'
require_file DOS-001 docs/upgrade/matriz-dependencias.md
require_file DOS-001 docs/upgrade/README.md
require_file DOS-001 composer.json
require_file DOS-001 composer.lock
require_file DOS-001 Dockerfile

require_file DOS-002 phpunit.xml
require_file DOS-002 .env.testing
require_file DOS-002 docker-compose.test.yml
require_file DOS-002 tests/TestCase.php
require_file DOS-002 tests/Feature/SmokeTest.php
require_file DOS-002 tests/Feature/Auth/AccessControlTest.php
require_file DOS-002 tests/Feature/Event/EventCrudTest.php
require_file DOS-002 tests/Feature/Registration/RegistrationFlowTest.php
require_file DOS-002 tests/Feature/Defense/DefenseIndexTest.php
require_file DOS-002 tests/Feature/Attachment/AttachmentDownloadTest.php
require_file DOS-002 tests/Feature/Mail/NotificationTest.php
require_file DOS-002 tests/Feature/Home/HomePageTest.php

require_file DOS-003 scripts/backup-storage.sh
require_file DOS-003 scripts/restore-storage.sh
require_file DOS-003 scripts/backup-db.sh
require_file DOS-003 docker/entrypoint.sh
require_file DOS-003 docker-compose.yml

require_file DOS-004 docs/governance/licenca-e-uso-interno.md
require_file DOS-004 NOTICE
require_file DOS-004 README.md

require_file DOS-005 docs/governance/bibliotecas-usp.md
require_file DOS-005 composer.json

require_file DOS-006 docs/governance/tema-usp-congelado.md
require_file DOS-006 config/laravel-usp-theme.php
require_file DOS-006 resources/views/layouts/app.blade.php

require_file DOS-007 docs/contracts/api-publica.md
require_file DOS-007 tests/Feature/Api/ApiContractTest.php
require_file DOS-007 tests/Fixtures/api/defesas.json
require_file DOS-007 tests/Fixtures/api/eventos.json
require_file DOS-007 wordpress/proximas-defesas-shortcode.php

require_file DOS-008 tests/Feature/Google/GoogleDisabledTest.php
require_file DOS-008 tests/Feature/Google/GoogleSchemaRetiredTest.php
require_file DOS-008 database/migrations/2026_11_30_003500_drop_google_calendars_table.php
require_file DOS-008 database/migrations/2026_11_30_003501_drop_google_columns_from_events_table.php
require_file DOS-008 routes/web.php

require_file DOS-009 app/Services/ReplicadoDefenseImporter.php
require_file DOS-009 app/Console/Commands/ImportDefensesFromReplicado.php
require_file DOS-009 tests/Feature/Import/ImportCommandTest.php
require_file DOS-009 tests/Feature/Import/ImportScheduleTest.php
require_file DOS-009 routes/console.php

require_file DOS-010 config/privacy.php
require_file DOS-010 docs/governance/retencao-e-dsar.md
require_file DOS-010 app/Console/Commands/PurgeRegistrations.php
require_file DOS-010 app/Console/Commands/AnonymizeAcademicData.php
require_file DOS-010 app/Console/Commands/DataSubjectRequest.php
require_file DOS-010 app/Services/DataSubjectRequestService.php
require_file DOS-010 tests/Feature/Privacy/DsarTest.php
require_file DOS-010 tests/Feature/Privacy/RetentionTest.php

require_file DOS-011 docs/privacy/aviso-inscricao.md
require_file DOS-011 lang/pt_BR/privacy.php
require_file DOS-011 database/migrations/2026_11_30_005000_add_consent_to_registrations_table.php
require_file DOS-011 tests/Feature/Registration/PrivacyNoticeTest.php

require_file DOS-012 docs/privacy/divulgacao-publica.md
require_file DOS-012 tests/Feature/Privacy/PublicDisclosureTest.php
require_file DOS-012 app/Http/Controllers/ApiController.php

require_file DOS-013 app/Models/ImpersonationLog.php
require_file DOS-013 app/Http/Middleware/AuditImpersonation.php
require_file DOS-013 database/migrations/2026_11_30_010000_create_impersonation_logs_table.php
require_file DOS-013 tests/Feature/Impersonation/ImpersonationAuditTest.php
require_file DOS-013 tests/Feature/Impersonation/RoleAssignmentTest.php

require_file DOS-014 lang/pt_BR/auth.php
require_file DOS-014 lang/pt_BR/validation.php
require_file DOS-014 tests/Feature/Locale/PortugueseMessagesTest.php

require_file DOS-015 resources/views/layouts/app.blade.php
require_file DOS-015 public/css/app.css
require_file DOS-015 public/js/app.js
require_file DOS-015 docs/acessibilidade/checklist-ctn-016.md
require_file DOS-015 docs/acessibilidade/divida-e-prazos.md
require_file DOS-015 tests/Feature/Accessibility/FormA11yTest.php
require_file DOS-015 tests/Feature/Accessibility/LayoutA11yTest.php

require_file DOS-030 app/Http/Requests/StoreRegistrationRequest.php
require_file DOS-030 tests/Feature/Registration/ValidationTest.php

require_file DOS-031 resources/views/events/partials/form.blade.php
require_file DOS-031 resources/views/users/loginas.blade.php
require_file DOS-031 tests/Feature/Ui/SubmitGuardTest.php

require_file DOS-032 resources/views/errors/403.blade.php
require_file DOS-032 resources/views/errors/404.blade.php
require_file DOS-032 resources/views/errors/500.blade.php
require_file DOS-032 tests/Feature/Errors/ErrorViewsTest.php

require_file DOS-033 app/Models/Thesis.php
require_file DOS-033 app/Http/Controllers/AttachmentController.php
require_file DOS-033 config/database.php
require_file DOS-033 tests/Unit/Models/ThesisTest.php
require_file DOS-033 tests/Feature/Attachment/AttachmentPathTest.php

require_file DOS-034 tests/Unit/ExampleTest.php
require_file DOS-034 tests/Feature/ExampleTest.php
require_file DOS-034 README.md

require_file DOS-035 README.md
require_file DOS-035 scripts/prod-check.sh
require_file DOS-035 .styleci.yml
require_file DOS-035 Dockerfile
require_file DOS-035 docs/deploy/README.md

require_file DOS-036 config/session.php
require_file DOS-036 tests/Feature/Privacy/SessionPiiTest.php

require_file DOS-037 docker/nginx/default.conf.template
require_file DOS-037 scripts/check-headers.sh
require_file DOS-037 docs/deploy/README.md
require_file DOS-037 .env.example

printf '\n== Estado da ETP-033 e pendencias do NPM ==\n'
etp033_state=""
if [ -f "${DEPLOY_README}" ] && grep -qF 'estado (b) parcial fail-closed' "${DEPLOY_README}"; then
    etp033_state="b"
elif [ -f "${DEPLOY_README}" ] && grep -qF 'estado (a)' "${DEPLOY_README}"; then
    etp033_state="a"
fi

case "${etp033_state}" in
    b)
        pass "ETP-033 registrada em estado (b) parcial fail-closed"
        require_text "${DEPLOY_README}" "Pendência NPM" \
            "docs/deploy/README.md registra a Pendência NPM do estado (b)"
        require_text "${SCOPE_DOC}" "Pendência NPM" \
            "documento de escopo rastreia a Pendência NPM do estado (b)"
        if grep -qF '**NPM:** **não validado**' "${DEPLOY_README}"; then
            pass "README nao declara o NPM como validado no estado (b)"
        else
            fail "estado (b) exige o NPM explicitamente nao validado em docs/deploy/README.md"
        fi
        ;;
    a)
        pass "ETP-033 registrada em estado (a) completo"
        require_text "${SCOPE_DOC}" "estado (a)" \
            "documento de escopo registra a ETP-033 em estado (a)"
        require_text "${SCOPE_DOC}" "NPM" \
            "documento de escopo registra a validacao do NPM no estado (a)"
        ;;
    *)
        fail "ETP-033 sem estado (a) ou (b) registrado em docs/deploy/README.md"
        ;;
esac

if [ "${failures}" -gt 0 ]; then
    printf '\nverify-scope: %s falha(s) nas checagens estaticas\n' "${failures}" >&2
    exit 1
fi

if [ "${SKIP_EXEC}" = "1" ]; then
    info "VERIFY_SCOPE_SKIP_EXEC=1: checagens estaticas OK; execucao de testes ignorada (contraprova)"
    printf '\nverify-scope: checagens estaticas OK\n'
    exit 0
fi

printf '\n== make prod-check ==\n'
if make --no-print-directory prod-check; then
    pass "make prod-check"
else
    fail "make prod-check"
fi

printf '\n== composer audit --locked ==\n'
if ! command -v composer >/dev/null 2>&1; then
    fail "composer nao encontrado: composer audit --locked e fail-closed"
else
    audit_log="$(mktemp "${TMPDIR:-/tmp}/eventos-verify-audit.XXXXXX")"
    if composer audit --locked >"${audit_log}" 2>&1; then
        pass "composer audit --locked sem advisory"
    else
        fail "composer audit --locked reprovado"
        tail -n 20 "${audit_log}" | sed 's/^/  /' >&2 || true
    fi
    rm -f "${audit_log}"
fi

printf '\n== composer check-platform-reqs ==\n'
host_php="$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;' 2>/dev/null || true)"
platform_php="$(php -r '
$json = json_decode(file_get_contents($argv[1]), true);
echo is_array($json) ? ($json["config"]["platform"]["php"] ?? "") : "";
' composer.json 2>/dev/null || true)"
if [ -z "${host_php}" ]; then
    fail "php nao encontrado: composer check-platform-reqs e fail-closed"
elif [ -z "${platform_php}" ]; then
    fail "config.platform.php ausente: nao ha como comparar o runtime"
elif [ "${host_php}" != "${platform_php}" ]; then
    info "composer check-platform-reqs nao executado no host (PHP ${host_php} != plataforma ${platform_php}); validado no runtime PHP ${platform_php} da imagem de teste"
elif composer check-platform-reqs --lock --no-dev >/dev/null 2>&1; then
    pass "composer check-platform-reqs no PHP ${host_php}"
else
    fail "composer check-platform-reqs reprovado no PHP ${host_php}"
fi

printf '\n== make test (regressao global P1/P2) ==\n'
if make --no-print-directory test; then
    pass "make test"
else
    fail "make test"
fi

printf '\n'
if [ "${failures}" -gt 0 ]; then
    printf 'verify-scope: %s falha(s)\n' "${failures}" >&2
    exit 1
fi

printf 'verify-scope: OK — escopo, exclusoes, documentacao viva, airlock de PII, links e regressao global verificados\n'
