# Escopo efetivo, exclusões e verificação final do Ciclo 01

- **Etapa:** `ETP-034` — Verificação de exclusão de `DOS-016`/`DOS-029` e regressão global.
- **Ciclo:** 01.
- **Normativa aplicada:** `RGN-001`, `RGN-003`, `CTN-001`, `CTN-003`, `INV-002`.
- **Fonte do escopo:** `docs/auditoria/consolidado/deliberacao-ciclo-01.md` (Seções 2.1 e 4) e `docs/NORMATIVA.md` (Cabeçalho de Vigência e regras ativas).
- **Gate executável:** `make verify-scope` → `scripts/verify-scope.sh`.

Este documento fecha a divergência de escopo do Ciclo 01: registra os **23 itens efetivamente implementados**, comprova que `DOS-016` e `DOS-029` permanecem **fora de vigência e sem homologação** e rastreia a pendência de validação no NPM herdada da `ETP-033`.

---

## 1. Divergência entre cabeçalho, deliberação e NORMATIVA

A lista de trabalho do ciclo foi divulgada com `DOS-016` e `DOS-029` no cabeçalho. A deliberação e a NORMATIVA, porém, não os converteram em regra:

| Fonte | O que declara sobre `DOS-016` e `DOS-029` |
|---|---|
| Cabeçalho do plano do ciclo | Cita os dois itens entre os `DOS` do ciclo. |
| `docs/auditoria/consolidado/deliberacao-ciclo-01.md` (§2.1) | Os 14 itens `DOS-016` a `DOS-029` constam como **“Aguardando homologação em lote”**; não geram `RGN`, `DTC` ou `CTN` vigentes. |
| `docs/NORMATIVA.md` (Cabeçalho de Vigência) | **“Itens pendentes fora da vigência: `DOS-016` a `DOS-029` aguardam homologação técnica em lote e não geram regra vigente neste ciclo.”** |
| `docs/auditoria/consolidado/deliberacao-ciclo-01.md` §4 | A matriz de cobertura da Fase 3 cobre somente os 23 itens homologados. |

**Conclusão:** o escopo obrigatório da Fase 3 e da Fase 4 é de **23 itens** — `DOS-001` a `DOS-015` e `DOS-030` a `DOS-037`. `DOS-016` e `DOS-029` são tratados apenas por **verificação de exclusão** nesta etapa (`ETP-034`); não foram implementados.

---

## 2. Escopo efetivo — 23 itens implementados

| DOS | Natureza | ETPs | Evidência principal |
|---|---|---|---|
| `DOS-001` | Deliberação de política/negócio | `ETP-004`, `ETP-010` a `ETP-013`, `ETP-017` | `docs/upgrade/matriz-dependencias.md`, `composer.json`, `composer.lock`, `Dockerfile` |
| `DOS-002` | Deliberação de política/negócio | `ETP-001` a `ETP-003` | `phpunit.xml`, `.env.testing`, `docker-compose.test.yml`, `tests/Feature/SmokeTest.php`, suíte P1/P2 |
| `DOS-003` | Deliberação de política/negócio | `ETP-014`, `ETP-015` | `scripts/backup-storage.sh`, `scripts/restore-storage.sh`, `docker/entrypoint.sh`, `docker-compose.yml` |
| `DOS-004` | Deliberação de política/negócio | `ETP-005` | `docs/governance/licenca-e-uso-interno.md`, `NOTICE`, `README.md` |
| `DOS-005` | Deliberação de política/negócio | `ETP-006` | `docs/governance/bibliotecas-usp.md`, `composer.json` |
| `DOS-006` | Deliberação de política/negócio | `ETP-007` | `docs/governance/tema-usp-congelado.md`, `config/laravel-usp-theme.php` |
| `DOS-007` | Deliberação de política/negócio | `ETP-003` | `docs/contracts/api-publica.md`, `tests/Feature/Api/ApiContractTest.php`, `tests/Fixtures/api/*.json`, `wordpress/proximas-defesas-shortcode.php` |
| `DOS-008` | Deliberação de política/negócio | `ETP-016`, `ETP-017` | `tests/Feature/Google/GoogleDisabledTest.php`, `tests/Feature/Google/GoogleSchemaRetiredTest.php`, migrations `2026_11_30_003500`/`2026_11_30_003501` |
| `DOS-009` | Deliberação de política/negócio | `ETP-018`, `ETP-019` | `app/Services/ReplicadoDefenseImporter.php`, `app/Console/Commands/ImportDefensesFromReplicado.php`, `tests/Feature/Import/*`, `routes/console.php` |
| `DOS-010` | Deliberação de política/negócio | `ETP-020`, `ETP-021` | `config/privacy.php`, `docs/governance/retencao-e-dsar.md`, `app/Console/Commands/{PurgeRegistrations,AnonymizeAcademicData,DataSubjectRequest}.php`, `tests/Feature/Privacy/{Dsar,Retention}Test.php` |
| `DOS-011` | Deliberação de política/negócio | `ETP-022` | `docs/privacy/aviso-inscricao.md`, `lang/pt_BR/privacy.php`, migration de consentimento, `tests/Feature/Registration/PrivacyNoticeTest.php` |
| `DOS-012` | Deliberação de política/negócio | `ETP-023` | `docs/privacy/divulgacao-publica.md`, `tests/Feature/Privacy/PublicDisclosureTest.php`, `app/Http/Controllers/ApiController.php` |
| `DOS-013` | Deliberação de política/negócio | `ETP-024` | `app/Models/ImpersonationLog.php`, `app/Http/Middleware/AuditImpersonation.php`, migrations `2026_11_30_010000`/`2026_11_30_010001`, `tests/Feature/Impersonation/*` |
| `DOS-014` | Deliberação de política/negócio | `ETP-026` | `lang/pt_BR/{auth,passwords,pagination,validation}.php`, `tests/Feature/Locale/PortugueseMessagesTest.php` |
| `DOS-015` | Deliberação de política/negócio | `ETP-027`, `ETP-028` | `resources/views/layouts/app.blade.php`, `public/{css,js}/app.*`, `docs/acessibilidade/*`, `tests/Feature/Accessibility/*` |
| `DOS-030` | Correção técnica unânime | `ETP-029` | `app/Http/Requests/StoreRegistrationRequest.php`, `tests/Feature/Registration/ValidationTest.php` |
| `DOS-031` | Correção técnica unânime | `ETP-030` | `resources/views/events/partials/form.blade.php`, `resources/views/users/loginas.blade.php`, `tests/Feature/Ui/SubmitGuardTest.php` |
| `DOS-032` | Correção técnica unânime | `ETP-031` | `resources/views/errors/{403,404,500}.blade.php`, `tests/Feature/Errors/ErrorViewsTest.php` |
| `DOS-033` | Correção técnica unânime | `ETP-017`, `ETP-032` | `app/Models/Thesis.php`, `app/Http/Controllers/AttachmentController.php`, `config/database.php`, `tests/Unit/Models/ThesisTest.php`, `tests/Feature/Attachment/AttachmentPathTest.php` |
| `DOS-034` | Correção técnica unânime | `ETP-008` | `tests/Unit/ExampleTest.php`, `tests/Feature/ExampleTest.php`, `README.md` |
| `DOS-035` | Correção técnica unânime | `ETP-009` | `README.md`, `scripts/prod-check.sh`, `.styleci.yml`, `Dockerfile`, `docs/deploy/README.md` |
| `DOS-036` | Correção técnica unânime | `ETP-025` | `config/session.php`, `tests/Feature/Privacy/SessionPiiTest.php` |
| `DOS-037` | Correção técnica unânime | `ETP-033` | `docker/nginx/default.conf.template`, `scripts/check-headers.sh`, `docs/deploy/README.md`, `.env.example` |

Total: **23 itens** implementados em `ETP-001` a `ETP-033`, todos com status `[x] Concluída` no plano.

---

## 3. Itens fora de vigência — `DOS-016` a `DOS-029`

Os 14 itens abaixo **não** foram implementados neste ciclo. Permanecem com o status da deliberação:

| DOS | Tema | Status |
|---|---|---|
| `DOS-016` | Matriz de dependências, substituições e pinagem | Aguardando homologação em lote |
| `DOS-017` | Esqueleto, configuração, `env()` e cache | Aguardando homologação em lote |
| `DOS-018` | CI, SCA, build fail-closed e gates | Aguardando homologação em lote |
| `DOS-019` | Stack de testes, isolamento e banco canônico | Aguardando homologação em lote |
| `DOS-020` | Schema, temporalidade, slugs e chaves naturais | Aguardando homologação em lote |
| `DOS-021` | Tokens Sanctum e sincronização de identidade | Aguardando homologação em lote |
| `DOS-022` | Outbox, consistência assíncrona e migração de fila/storage | Aguardando homologação em lote |
| `DOS-023` | Testes de contrato e protocolo de API | Aguardando homologação em lote |
| `DOS-024` | Capacidade, paginação, índices e coordenação de jobs | Aguardando homologação em lote |
| `DOS-025` | Observabilidade, healthchecks e DR | Aguardando homologação em lote |
| `DOS-026` | Camada de apresentação, assets, FinOps e cadeia de suprimentos | Aguardando homologação em lote |
| `DOS-027` | Paridade do banco de produção | Aguardando homologação em lote |
| `DOS-028` | Hardening de autorização, OAuth e segredos | Aguardando homologação em lote |
| `DOS-029` | Isolamento de integrações externas por ACL | Aguardando homologação em lote |

### 3.1 Comprovação de que `DOS-016` e `DOS-029` não foram implementados

1. `docs/NORMATIVA.md` mantém explicitamente: “Itens pendentes fora da vigência: `DOS-016` a `DOS-029` aguardam homologação técnica em lote e não geram regra vigente neste ciclo.”
2. Nenhuma regra vigente (`INV`/`RGN`/`DTC`/`CTN`) declara `DOS de origem` igual a `DOS-016` ou `DOS-029`; a NORMATIVA não possui seção com esses identificadores como origem.
3. A deliberação §2.1 mantém as duas linhas com “Aguardando homologação em lote”.
4. A matriz de dependências usada na `ETP-004` é **evidência técnica** do fechamento do runtime; ela **não** homologa `DOS-016` (ver `docs/upgrade/matriz-dependencias.md`, “Limite de governança”).
5. A remoção do SDK/credenciais Google (`ETP-016`/`ETP-017`) atende `DOS-008`; não cria ACL de integrações externas nem implementa `DOS-029`.

O gate `make verify-scope` reprova se qualquer uma dessas condições deixar de valer (por exemplo, se uma regra vigente passar a citar `DOS-016`/`DOS-029` sem homologação registrada).

---

## 4. `ETP-033` — estado aceito pelo gate

O gate aceita **dois estados** para a `ETP-033`:

- **Estado (a) completo:** validação local **e** validação no NPM registradas com saída real em `docs/deploy/README.md` (§6.1/§6.2).
- **Estado (b) parcial fail-closed:** validação local completa e NPM explicitamente **não validado**, com a pendência registrada. Este é o estado atual.

### 4.1 Estado atual — (b) parcial fail-closed

- **Registro canônico:** `docs/deploy/README.md`, §6.2 — **Pendência NPM**.
- **Motivo:** o domínio público e o Proxy Host de homologação não foram fornecidos pela infraestrutura e não existem neste repositório.
- **Responsável:** Agente Implementador `ETP-033`. **Data:** `2026-11-30`.
- **Próxima ação:** a infraestrutura fornecer a URL do NPM em homologação; executar `make headers-check HEADERS_CHECK_URL=https://homolog.<dominio>/` e substituir o registro pelo estado (a).
- **Limite:** o estado (b) **não** autoriza declarar a validação no NPM como concluída. A `ETP-034` não declara essa validação.

O gate verifica que, enquanto o estado (b) estiver registrado, a string **“Pendência NPM”** existe em `docs/deploy/README.md` e neste documento. Se o estado (b) for removido, o documento deve registrar o estado (a) com a saída real do NPM.

---

## 5. Gate `make verify-scope`

`make verify-scope` executa `scripts/verify-scope.sh`, que é o gate final do ciclo. Ele falha (exit não-zero) quando:

1. este documento (`docs/upgrade/escopo-e-exclusoes.md`) não existe;
2. algum artefato obrigatório de um dos 23 `DOS` implementados está ausente (lista em `scripts/verify-scope.sh`);
3. a NORMATIVA ou a deliberação deixam de registrar `DOS-016`/`DOS-029` como pendentes, ou uma regra vigente passa a citá-los como origem sem homologação;
4. a `ETP-033` está em estado (b) sem **“Pendência NPM”** em `docs/deploy/README.md` e neste documento, ou sem estado (a)/(b) registrado;
5. `make prod-check`, `composer audit --locked` ou `make test` falham;
6. o documento não lista os 23 `DOS` implementados e os 14 pendentes.

Além das checagens estáticas, o script encadeia:

```sh
make prod-check
composer audit --locked
make test
```

`composer check-platform-reqs` é executado no runtime PHP 8.5 da imagem de teste (o host pode ter PHP diferente do `config.platform.php`); o `make prod-check` também aplica a checagem fail-closed de plataforma quando o PHP do host coincide com o runtime, e é fail-closed quanto a advisories.

### 5.1 Regressão global

A regressão global P1/P2 é a suíte real do projeto em `docker-compose.test.yml` (`make test`). O gate só retorna sucesso com a suíte verde e `prod-check: OK`; a saída real desta etapa está em `docs/auditoria/consolidado/execucao/ETP-034-volta-1-testes.log`.

---

## 6. Evidência de execução

| Verificação | Comando | Resultado registrado |
|---|---|---|
| Gate final | `make verify-scope` | `docs/auditoria/consolidado/execucao/ETP-034-volta-1-testes.log` |
| Regressão P1/P2 | `make test` | mesmo log |
| Contrato de deploy | `make prod-check` | mesmo log |
| Advisories | `composer audit --locked` | mesmo log |
| Plataforma | `composer check-platform-reqs` (runtime 8.5) | mesmo log |
