# Referência Técnica — Eventos IME

- **Ciclo de referência:** 02
- **Data de revisão:** 2026-12-14
- **Runtime:** PHP 8.5 (`Dockerfile`) e Laravel 13 (`composer.lock` `v13.46.0`)
- **Normativa vinculada:** `RGN-022`, `CTN-022`, `DTC-016`, `CTN-034`
- **Natureza:** inventário fiel ao código real. Onde algo não existe no código,
  não é listado.

## 1. Convenções

- Identificadores de máquina em ASCII; conteúdo humano em português do Brasil.
- Rotas e caminhos são citados como código e conferidos contra
  `routes/web.php` e `routes/api.php`.
- Versões são conferidas contra `composer.lock` e `package.json`.
- Nenhum segredo entra neste documento; variáveis sensíveis usam placeholder.

## 2. Alvos do `Makefile`

| Alvo | Finalidade |
|---|---|
| `help` | Lista os alvos disponíveis. |
| `up` / `down` | Sobe/derruba a stack da aplicação. |
| `migrate` | Roda migrations no serviço `app`. |
| `seed` | Roda seeders (somente dev/homologação). |
| `test` | Suíte PHPUnit em `docker-compose.test.yml`. |
| `test-e2e` | Suíte E2E Playwright em `docker-compose.e2e.yml`. |
| `logs` | Acompanha logs (`SERVICE=app` opcional). |
| `ps` | Status dos serviços. |
| `health` | Valida o healthcheck HTTP. |
| `headers-check` | Valida CSP/HSTS e cabeçalhos do proxy. |
| `config` | Valida `docker compose config` (deploy e teste). |
| `prod-check` | Valida o contrato de deploy no repositório. |
| `verify-scope` | Gate de governança documental, airlock de PII e regressão. |
| `deps-baseline` | Registra evidência de dependências do upgrade. |
| `shell` | Shell no container `app`. |
| `db-check` | Valida conexão com o banco externo. |
| `backup-db` / `restore-db` | Backup/restore do banco. |
| `backup-storage` / `restore-storage` | Backup/restore do storage. |

## 3. Variáveis de ambiente por grupo

Fonte única: `.env.example`. Valores abaixo são fictícios. Segredos usam
placeholder.

| Grupo | Variáveis (resumo) |
|---|---|
| Identidade/runtime | `APP_NAME`, `APP_ENV`, `LARAVEL_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL`, `TZ`, `WEB_PORT`, `APP_VERSION`, `APP_STORAGE` |
| Borda segura | `TRUSTED_PROXIES`, `TRUSTED_HOSTS`, `REGISTRATION_RATE_LIMIT_PER_IP`, `REGISTRATION_RATE_LIMIT_PER_EMAIL` |
| Banco externo | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DATABASE_URL`, `MYSQL_ATTR_SSL_CA` |
| Cache/sessão/fila | `CACHE_DRIVER`, `FILESYSTEM_DRIVER`, `QUEUE_CONNECTION`, `SESSION_DRIVER`, `SESSION_ENCRYPT`, `REDIS_*` |
| Logs | `LOG_CHANNEL`, `LOG_LEVEL`, `LOG_ALERT_CHANNELS`, `LOG_SLACK_WEBHOOK_URL` |
| E-mail | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` |
| Senha Única | `SENHAUNICA_KEY`, `SENHAUNICA_SECRET`, `SENHAUNICA_CALLBACK_ID`, `SENHAUNICA_*` |
| Replicado | `REPLICADO_HOST`, `REPLICADO_PORT`, `REPLICADO_DATABASE`, `REPLICADO_USERNAME`, `REPLICADO_PASSWORD`, `REPLICADO_*` |
| Importação | `IMPORT_DEFENSES_LOCK_TTL`, `IMPORT_DEFENSES_TIMEOUT`, `IMPORT_DEFENSES_RETRY_*` |
| Privacidade/DSAR | `PRIVACY_CONTROLLER`, `PRIVACY_DPO_CONTACT`, `PRIVACY_DSAR_CONTACT`, `PRIVACY_RETENTION_*`, `PRIVACY_DSAR_*` |
| Tema | `USP_THEME_SKIN` |
| Entrypoint | `RUN_MIGRATIONS`, `RUN_SEEDERS`, `WARM_CACHE`, `MIGRATION_REQUIRE_*` |
| Backup | `BACKUP_DIR`, `BACKUP_RETENTION_DAYS`, `STORAGE_PATH` |
| Healthcheck | `HEALTHCHECK_PATH`, `HEALTHCHECK_URL` |

## 4. Rotas web e endpoints da API

Fonte: `routes/web.php`. Autenticação declarada na própria rota.

### Públicas

| Método | Rota | Nome/handler |
|---|---|---|
| GET | `/` | `home` |
| GET | `/proximas-defesas` | `proximas-defesas` |
| GET | `/proximos-eventos` | `proximos-eventos` |
| GET | `/events/{event}` | `events.show` (valida link assinado no controlador) |
| GET | `/attachment/download/{attachment}` | `attachments.download` |
| GET | `/api/eventos` | `ApiController::getAllEvents` |
| GET | `/api/defesas` | `ApiController::getAllDefenses` |
| GET | `/inscricao/{slug}` | `registration.create` |
| POST | `/inscricao/{slug}` | `registration.store` (`throttle:registration`) |
| GET | `/tv/defesas` | `TVController::defesas` |
| GET | `/tv/defesas-imagens` | `TVController::defesasEImagens` |
| GET | `/defenses/import` | `DefenseController::rejectImportGet` |

### Autenticadas e autorizadas

| Método | Rota | Nome | Autorização |
|---|---|---|---|
| GET | `/users/loginas` | `users.loginas` | `can:impersonate` |
| GET | `/users` | `users.index` | `can:viewAny` |
| GET | `/users/create` | `users.create` | `can:viewAny` |
| POST | `/users` | `users.store` | `can:viewAny` |
| GET | `/users/{user}` | `users.show` | `can:view` |
| GET | `/users/{user}/edit` | `users.edit` | `can:update` |
| PATCH/PUT | `/users/{user}` | `users.update` | `can:update` |
| DELETE | `/users/{user}` | `users.destroy` | `can:delete` |
| GET | `/roles/assignments` | `role-assignments.index` | `auth` |
| POST | `/roles/assignments/{assignment}/contest` | `role-assignments.contest` | `auth` |
| PUT | `/events/validate/{event}` | `events.validate` | `can:moderate` |
| PUT | `/events/invalidate/{event}` | `events.invalidate` | `can:moderate` |
| GET | `/events` | `events.index` | `can:viewAny` |
| GET | `/events/create` | `events.create` | `can:create` |
| POST | `/events` | `events.store` | `can:create` |
| GET | `/events/{event}/edit` | `events.edit` | `can:update` |
| PATCH/PUT | `/events/{event}` | `events.update` | `can:update` |
| DELETE | `/events/{event}` | `events.destroy` | `can:delete` |
| DELETE | `/attachment/{attachment}` | `attachments.destroy` | `can:delete` |
| POST | `/defenses/import` | `defenses.import` | `can:import` |
| GET | `/defenses` | `defenses.index` | `can:viewAny` |
| GET | `/defenses/create` | `defenses.create` | `can:viewAny` |
| POST | `/defenses` | `defenses.store` | `can:viewAny` |
| GET | `/defenses/{defense}` | `defenses.show` | `can:view` |
| GET | `/defenses/{defense}/edit` | `defenses.edit` | `can:update` |
| PATCH/PUT | `/defenses/{defense}` | `defenses.update` | `can:update` |
| DELETE | `/defenses/{defense}` | `defenses.destroy` | `can:delete` |
| GET | `/events/{event}/subscriptions` | `registration.index` | `can:viewRegistrations` |
| GET | `/subscription/{registration}` | `registration.show` | `can:view` |
| DELETE | `/subscription/{registration}` | `registration.destroy` | `can:delete` |

Fonte da API de aplicação: `routes/api.php` (`GET /user` com `auth:sanctum`).
O contrato público detalhado está em
[`contracts/api-publica.md`](contracts/api-publica.md).

## 5. Modelos, tabelas e relações

| Modelo | Tabela (convenção) | Relações principais |
|---|---|---|
| `Event` | `events` | `anexos` (hasMany Attachment), `local`, `tipo`, `idioma`, `modalidade` |
| `Registration` | `registrations` | `evento` (belongsTo Event) |
| `Defense` | `defenses` | `aluno` (Student), `trabalho` (hasOne Thesis), `banca` (hasOne Committee), `local` |
| `Student` | `students` | `orientadores` (belongsToMany Advisor com pivô `anonymized_at`), `defesas`, `trabalhos` |
| `Advisor` | `advisors` | `orientandos` (belongsToMany Student com pivô `anonymized_at`) |
| `Committee` | `committees` | `defesa`, `membros` (hasMany CommitteeMember) |
| `CommitteeMember` | `committee_members` | `banca`, `instituicao` |
| `Thesis` | `theses` | `aluno`, `defesa` |
| `Attachment` | `attachments` | `evento` |
| `User` | `users` | papéis e impersonação |
| `EventModerationLog` | `event_moderation_logs` | trilha de moderação |
| `DefenseAuditLog` | `defense_audit_logs` | trilha de exclusão de defesa |
| `PrivacyAuditLog` | `privacy_audit_logs` | trilha de privacidade |
| `ImpersonationLog` | `impersonation_logs` | trilha de impersonação |
| `RoleAssignment`, `DataSubjectRequest`, `Institution`, `Kind`, `Language`, `Location`, `Modality` | tabelas homônimas | apoio ao domínio |

As migrations vivem em `database/migrations/` e impõem chaves estrangeiras
explícitas, unicidade de inscrição e colunas temporais nativas (`RGN-029`,
`DTC-011`).

## 6. Filas, agendador e e-mail

- **Fila:** `database` (`QUEUE_CONNECTION`), processada pelo serviço `worker`.
- **Mailables:** `NotifyAboutRegistration`, `NotifyModeratorAboutEvent`,
  `NotifyUserAboutEvent`, `ImpersonationStarted` — todos `ShouldQueue`.
- **Agendamentos** (`routes/console.php`):
  - `import:defenses` — dias úteis, horário comercial;
  - `privacy:purge-registrations` — diário;
  - `privacy:anonymize-academic` — semanal;
  - `privacy:prune-artifacts` — diário;
  - `observability:check-scheduler` — a cada 15 minutos.
- **Storage:** disco `local`; anexos de eventos e imagens de TV.

## 7. Serviços Docker e scripts

- **Serviços:** `app` (php-fpm), `web` (nginx), `worker`, `scheduler`.
- **Entrypoint:** `docker/entrypoint.sh` por `CONTAINER_ROLE`.
- **Nginx:** `docker/nginx/default.conf.template`.
- **Scripts:** `scripts/prod-check.sh`, `scripts/verify-scope.sh`,
  `scripts/check-headers.sh`, `scripts/healthcheck.sh`,
  `scripts/wait-for-db.sh`, `scripts/backup-db.sh`, `scripts/restore-db.sh`,
  `scripts/backup-storage.sh`, `scripts/restore-storage.sh`,
  `scripts/run_e2e.sh`, `scripts/arquivar-relatorios-auditoria.sh`.

## 8. Comandos de diagnóstico

```sh
make config          # docker compose config
make ps              # status
make health          # healthcheck HTTP
make headers-check   # cabeçalhos do proxy
make prod-check      # contrato de deploy/licença/runtime
make verify-scope    # governança documental e regressão
make deps-baseline   # baseline de dependências
```

Comandos Artisan relevantes (via container): `import:defenses`,
`privacy:purge-registrations`, `privacy:anonymize-academic`, `privacy:dsar`,
`privacy:prune-artifacts`, `observability:check-scheduler`,
`integrity:audit` (auditoria de integridade somente de leitura).

## 9. Governança (`codar`)

O motor de governança não é a aplicação. Comandos típicos registrados no ciclo:
`auditar`, `deliberar`, `validar`, `planejar`, `executar`, `rastrear`, `fechar`.
Eles operam sobre `docs/ciclos/` e os artefatos de auditoria, nunca sobre o
runtime da aplicação.

## 10. Artefatos: durável versus descartável

| Caminho | Natureza |
|---|---|
| `docs/NORMATIVA.md` | DURÁVEL — lei vigente. |
| `docs/ciclos/ciclo-02/` | DURÁVEL — núcleo decisório do ciclo. |
| `docs/` derivados | DURÁVEL — documentação viva. |
| `docs/auditoria/` | DESCARTÁVEL — evidência bruta, fora do controle de versão. |
| `docs/auditoria/_logs/`, `_temp_prompts/` | DESCARTÁVEL — logs e prompts de execução. |

## 11. Como atualizar

Atualize este documento quando mudar rota, modelo, comando, variável, serviço ou
alvo do `Makefile`. Rode `make verify-scope` ao final.

## Fontes

- `Dockerfile`, `composer.json`, `composer.lock`, `package.json`
- `routes/web.php`, `routes/api.php`, `routes/console.php`
- `app/Models/`, `app/Console/Commands/`, `app/Mail/`, `app/Services/`
- `database/migrations/`, `config/`, `.env.example`
- `docker-compose.yml`, `docker-compose.test.yml`, `docker-compose.e2e.yml`
- `Makefile`, `scripts/`, `docker/`
- `docs/contracts/api-publica.md`, `docs/contracts/schemas/`
