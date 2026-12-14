# Contratos de Integração — Eventos IME

- **Ciclo de referência:** 02
- **Data de revisão:** 2026-12-14
- **Runtime:** PHP 8.5 e Laravel 13
- **Normativa vinculada:** `INV-002`, `INV-005`, `RGN-008`, `DTC-005`, `CTN-008`,
  `RRS-006`

Este documento descreve as fronteiras do Eventos IME: o que o sistema expõe,
consome e como não quebrar cada contrato. Cada ficha traz direção,
autenticação, payload, erros, versionamento, consumidores, testes e dono.

## 1. Contratos de saída

### 1.1 API pública `/api/eventos` e `/api/defesas`

- **Direção:** saída (consumo externo).
- **Método/rota:** `GET /api/eventos`, `GET /api/defesas` (`routes/web.php`).
- **Autenticação:** pública, sem autenticação.
- **Payload:** serializado por `PublicEventResource` e `PublicDefenseResource`,
  com lista de permissão (`RGN-008`, `DTC-005`). Detalhe completo, filtros,
  ordenação, tipos e nulidade em
  [`contracts/api-publica.md`](contracts/api-publica.md).
- **Erros:** resposta vazia (`[]`) quando não há itens; falhas de aplicação
  seguem o tratamento HTTP do Laravel.
- **Versionamento:** mudança de campo, tipo, nome, ordem ou data exige atualizar
  fixtures, esquemas e o consumidor WordPress.
- **Esquemas:** [`contracts/schemas/api-eventos.schema.json`](contracts/schemas/api-eventos.schema.json)
  e [`contracts/schemas/api-defesas.schema.json`](contracts/schemas/api-defesas.schema.json),
  ambos com `additionalProperties: false`.
- **Consumidores:** shortcode WordPress `wordpress/proximas-defesas-shortcode.php`.
- **Testes:** `tests/Feature/Api/ApiContractTest.php`.
- **Dono:** desenvolvimento da aplicação.

### 1.2 Shortcode WordPress

- **Direção:** consumidor da API pública (`GET /api/defesas`).
- **Arquivo:** `wordpress/proximas-defesas-shortcode.php` (versionado).
- **Campos dependentes:** `nivel`, `programa`, `data`, `horario`, `link`,
  `aluno.nome`, `aluno.sexo`, `aluno.orientadores[]`, `trabalho.*`,
  `local.nome`, `banca.membros[]`.
- **Versionamento:** qualquer mudança no payload exige revisão do shortcode e
  nova versão do consumidor.
- **Testes:** contrato coberto por `ApiContractTest`.
- **Dono:** divulgação institucional.

## 2. Contratos de entrada

### 2.1 Replicado USP (importação de defesas)

- **Direção:** entrada (consulta ao sistema acadêmico).
- **Acionamento:** comando agendado `import:defenses` e acionamento manual
  `POST /defenses/import` (autenticado, com trava e tempo limite).
- **Configuração:** `config/import.php`, variáveis `REPLICADO_*`.
- **Validação:** catálogo oficial de cursos e níveis; falha isolada por aluno;
  sem identificador pessoal em logs (`RGN-010`, `DTC-006`).
- **Erros:** registro inválido é rejeitado e reportado sem abortar o lote;
  curso desconhecido gera alerta.
- **Idempotência:** protegida por trava e retentativa configuráveis.
- **Testes:** `tests/Feature/Import/ImportCommandTest.php`,
  `tests/Feature/Import/ImportScheduleTest.php`.
- **Dono:** secretaria de pós-graduação.

### 2.2 Senha Única USP / `senhaunica-socialite`

- **Direção:** entrada (autenticação e sessão).
- **Configuração:** `config/senhaunica.php`, variáveis `SENHAUNICA_*`.
- **Sessão:** `SESSION_ENCRYPT=true`; o payload da sessão é criptografado em
  repouso (`RGN-023`).
- **Erros:** falha da consulta externa no login tem contingência e tempo limite
  (`DTC-006`).
- **Testes:** fluxo de login e atribuição de papéis em
  `tests/Feature/Auth/`, `docs/quality/login-senhaunica.md`.
- **Dono:** autenticação institucional.

### 2.3 E-mail e notificações

- **Direção:** saída (envio de e-mail).
- **Transporte:** `MAIL_*`; mailables `ShouldQueue`, processados pelo `worker`.
- **Erros:** falhas individuais não bloqueiam a requisição; alerta de tarefas
  falhas.
- **Testes:** `tests/Feature/Mail/NotificationTest.php` (usa `Mail::fake()`).
- **Dono:** operação de infraestrutura.

## 3. Contratos de operação

### 3.1 Nginx Proxy Manager, Portainer e healthchecks

- **Direção:** borda de infraestrutura.
- **Contrato:** NPM é o único ponto HTTP/TLS; Portainer define variáveis por
  ambiente; healthcheck HTTP em `/`.
- **Cabeçalhos:** CSP/HSTS e demais cabeçalhos validados por
  `scripts/check-headers.sh` (`make headers-check`).
- **Testes:** `make health`, `make headers-check`.
- **Dono:** operação de infraestrutura. Detalhes em
  [`deploy/README.md`](deploy/README.md).

### 3.2 Storage de anexos e imagens

- **Direção:** armazenamento local (disco `local`).
- **Contrato:** anexos acompanham a visibilidade do evento (`RGN-027`); download
  anônimo apenas com evento aprovado.
- **Backup/restore:** `scripts/backup-storage.sh`,
  `scripts/restore-storage.sh`.
- **Testes:** `tests/Feature/Attachment/`.
- **Dono:** operação de infraestrutura.

### 3.3 Contratos internos (jobs, filas, scheduler e banco)

- **Fila `database`:** o `worker` processa jobs; o `scheduler` dispara rotinas.
- **Banco externo:** chaves estrangeiras explícitas, sem `CASCADE`
  indiscriminado; vínculos anonimizáveis usam `SET NULL`.
- **Observabilidade:** `AttachCorrelationId` propaga correlação; alerta de
  ausência via `observability:check-scheduler`.
- **Testes:** `tests/Feature/` (filas, privacidade, integridade).
- **Dono:** desenvolvimento da aplicação.

## 4. Integração descontinuada — Google Calendar

- **Estado:** **descontinuada** (`INV-005`).
- **O que não pode existir:** rotas públicas `/google/login` e `/google/callback`;
  refresh token ativo em texto claro; fonte de escrita de credencial.
- **O que permanece:** a remoção física foi concluída em migrations
  (`2026_11_30_003500_*`, `2026_11_30_003501_*`) e coberta por
  `tests/Feature/Google/GoogleDisabledTest.php` e
  `tests/Feature/Google/GoogleSchemaRetiredTest.php`.
- **Reativação:** exige novo ciclo e nova deliberação; vedada sem decisão
  registrada.
- **Dono:** desenvolvimento da aplicação.

## 5. Risco residual de prova externa

Os relatórios brutos de auditoria são mantidos fora do controle de versão
(`RRS-006`). Por isso, nenhum documento versionado deve referenciar um diretório
ignorado como link. A prova externa não é verificável em clones limpos; a
`NORMATIVA` permanece a fonte soberana e este conjunto documental é a síntese
derivada verificável.

## 6. Regra de não quebra

Qualquer mudança em contrato público exige: atualizar o contrato e os esquemas,
atualizar fixtures e testes, versionar o consumidor WordPress e registrar a
decisão. Contrato quebrado sem teste e sem versão do consumidor é vedado por
`INV-002`.

## 7. Como atualizar

Atualize quando mudar um payload, uma autenticação, um consumidor ou uma
integração. Rode `make verify-scope` e os testes de contrato.

## Fontes

- `routes/web.php`, `app/Http/Controllers/ApiController.php`,
  `app/Http/Resources/`, `config/import.php`, `config/senhaunica.php`,
  `config/mail.php`
- `wordpress/proximas-defesas-shortcode.php`
- `tests/Feature/Api/ApiContractTest.php`, `tests/Feature/Import/`,
  `tests/Feature/Google/`, `tests/Feature/Attachment/`,
  `tests/Feature/Mail/NotificationTest.php`
- `docs/contracts/api-publica.md`, `docs/contracts/schemas/`,
  `docs/deploy/README.md`, `docs/privacy/divulgacao-publica.md`
