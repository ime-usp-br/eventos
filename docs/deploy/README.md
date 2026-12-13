# Deploy — Eventos IME

Este documento descreve o contrato de deploy da aplicação Eventos IME em
**dev**, **homologação** e **produção**. A aplicação é a mesma nos três
ambientes; o que muda são apenas os valores das variáveis configuradas no
Portainer.

> **Regra de ouro:** o repositório não contém `.env`, `.env.dev`,
> `.env.homolog` ou `.env.prod`. O único arquivo versionado é `.env.example`.
> Os valores reais ficam no campo de variáveis da stack no Portainer.

---

## 1. Arquitetura

```
Internet
   |
   v
Nginx Proxy Manager (NPM)  -- único ponto de exposição HTTP/TLS
   |  Proxy Host: dev.<dominio> | homolog.<dominio> | <dominio>
   |  upstream: http://eventos-<env>-web:${WEB_PORT}
   v
rede externa "web"
   |
   v
web (nginx)  -- serviço estável com alias eventos-<env>-web
   |
   v (rede interna do stack)
app (php-fpm)  -- runtime Laravel
   |  worker    (fila database)         -> banco externo por domínio
   |  scheduler (schedule:work)         -> banco externo por domínio
   v
banco externo por domínio (db-dev.<dominio> | db-homolog.<dominio> | db.<dominio>)
   - fora da rede Docker da aplicação
   - gerenciado pela infraestrutura
   - acessado por DB_HOST/DATABASE_URL
```

Princípios:

- Linux + Docker + Docker Compose v2.
- Portainer é o mecanismo de deploy e de configuração de variáveis.
- NPM é o único ponto de exposição HTTP.
- Rede externa `web` compartilhada entre NPM e aplicações.
- Banco sempre externo à stack da aplicação, acessado por domínio.
- Uma única `docker-compose.yml` para dev, homologação e produção.
- Nenhum segredo no repositório.
- Nenhuma porta publicada pela aplicação.
- Logs em stdout/stderr.
- Healthcheck no endpoint real da aplicação.

---

## 2. Ambientes

| Ambiente | Branch alvo | Infra | Stack no Portainer | Alias na rede `web` | NPM (Proxy Host) | Banco (host) | Domínio público |
|---|---|---|---|---|---|---|---|
| dev | `master` | não identificado | `eventos-dev` | `eventos-dev-web` | `dev.<dominio>` | `db-dev.<dominio>` | `https://dev.<dominio>` |
| homologação | `master` | não identificado | `eventos-homolog` | `eventos-homolog-web` | `homolog.<dominio>` | `db-homolog.<dominio>` | `https://homolog.<dominio>` |
| produção | `master` | não identificado | `eventos-prod` | `eventos-prod-web` | `<dominio>` | `db.<dominio>` | `https://<dominio>` |

Observações:

- A branch atual (`master`) é a branch alvo desta infraestrutura. `main`/`master`
  é a referência estável; as demais branches são temporárias.
- Domínios reais, provedor do banco, host do Portainer, host do NPM e TLS são
  **não identificados** neste repositório. Substitua `<dominio>` pelos valores
  fornecidos pela infraestrutura.
- Se a produção atual estiver temporariamente em outra branch/infra, ela não foi
  alterada por esta padronização. Ver seção 12.

---

## 3. Componentes da stack

| Serviço | Imagem | Rede | Papel |
|---|---|---|---|
| `app` | `eventos-app:<APP_VERSION>` (build `Dockerfile`) | interna (`default`) | php-fpm; roda migrations/seeders/warm no boot conforme flags |
| `web` | `eventos-web:<APP_VERSION>` (build `docker/nginx/Dockerfile`) | interna + `web` | nginx; único serviço com alias `eventos-<env>-web` |
| `worker` | mesma `eventos-app` | interna | `queue:work`; sem migrations, sem seeders, sem rede `web` |
| `scheduler` | mesma `eventos-app` | interna | `schedule:work`; sem migrations, sem seeders, sem rede `web` |

Não existem no deploy:

- serviço `db`, `mysql`, `mariadb` ou `postgres`;
- rede Docker `db`;
- alias de container de banco;
- `docker-compose.db.yml`;
- `ports:` publicados;
- bind mount de código-fonte;
- `env_file` obrigatório;
- valores específicos de dev/homologação/produção no compose;
- `container_name` fixo (usa-se o alias de rede estável).

O arquivo `docker-compose.test.yml` é a única exceção: ele possui um MySQL
efêmero e isolado para a suíte de testes, não usa a rede `web` e não toca no
banco central.

Volume `storage-data`: montado em `/var/www/storage`, é compartilhado por
`app`, `worker` e `scheduler` e montado como somente leitura em `web`. Ele
preserva uploads, mídia e logs de integração. Não há bind mount de código. O
nginx serve `/storage/` diretamente do volume; a aplicação também cria o link
`public/storage` para o mesmo destino.

### 3.1 Versão imutável, limites, rotação e saúde por papel

- **Versão imutável:** todas as imagens usam `APP_VERSION` sem padrão mutável.
  O Compose recusa renderizar sem essa variável (`${APP_VERSION:?}`) e o
  entrypoint falha fechado em produção quando o valor é vazio, `latest`,
  `master`, `main`, `dev` ou `edge`. Use `vYYYY.MM.DD.N` e mantenha a imagem
  N-1 retida para rollback (§12.2).
- **Limites de recursos:** cada serviço declara `deploy.resources.limits` com
  `cpus`, `memory` e `pids`, protegendo o host contra esgotamento de memória e
  de processos.
- **Rotação de logs:** todos os serviços usam o driver `json-file` com
  `max-size: 10m` e `max-file: 3`, limitando o consumo de disco.
- **Saúde por papel:** `web` valida `GET /` no Laravel; `app` valida a
  prontidão do php-fpm na porta 9000; `worker` valida a conexão de fila via
  `queue:monitor`; `scheduler` valida o carregamento das rotinas via
  `schedule:list`. Ver §9.

### 3.2 Importação agendada de defesas (`ETP-019`)

O papel `scheduler` executa `php artisan schedule:work`, que lê o agendamento
definido em `routes/console.php`. O agendamento chama o comando
`php artisan import:defenses` (nunca o controller) nos dias úteis, de hora em
hora, entre 08:00 e 18:00, com estas garantias:

- **Não sobreposição:** `withoutOverlapping(60)` no evento agendado e um lock
  (`Cache::lock('import:defenses')`) dentro do comando. Duas execuções
  concorrentes não rodam ao mesmo tempo; a segunda registra alerta e é
  ignorada.
- **Um único servidor:** `onOneServer()` marca o evento para execução em apenas
  um servidor com cache compartilhado.
- **Timeout:** cada execução é interrompida por `SIGALRM` após
  `IMPORT_DEFENSES_TIMEOUT` segundos (padrão `300`) e finaliza com falha e
  alerta.
- **Retry:** `IMPORT_DEFENSES_RETRY_ATTEMPTS` tentativas totais (padrão `3`),
  com `IMPORT_DEFENSES_RETRY_SLEEP_MS` entre elas. O retry está habilitado
  porque a idempotência de `ETP-018` foi comprovada pelo caso
  `ImportCommandTest::test_rerun_does_not_duplicate_records` (verde), que
  exercita o upsert por chave natural e a transação por aluno.
- **Alerta:** falhas, timeout e execuções sobrepostas são gravados no canal
  `alerts` de `config/logging.php`. Por padrão o canal escreve em `stderr`
  (visível nos logs do container); defina `LOG_ALERT_CHANNELS=stderr,slack` e
  `LOG_SLACK_WEBHOOK_URL` para também alertar no Slack. O evento agendado
  registra um alerta adicional em `onFailure`.
- **Fallback manual:** a rota autenticada de importação
  (`DefenseController::importFromReplicado`) permanece disponível e usa o mesmo
  `ReplicadoDefenseImporter`.

Verificação operacional: `php artisan schedule:list` deve exibir
`import:defenses`; os logs do `scheduler` mostram o resultado e os alertas.

### 3.2 Retenção, anonimização e DSAR (`ETP-020`)

A política por entidade está em
[`docs/governance/retencao-e-dsar.md`](../governance/retencao-e-dsar.md) e a
fonte legível por máquina em `config/privacy.php`. Os comandos de expurgo,
anonimização e atendimento a titulares da `ETP-021` leem
`config('privacy.entities.*')` e `config('privacy.dsar.*')`.

- **Inscrições e anexos:** expurgo após o evento
  (`PRIVACY_RETENTION_REGISTRATIONS_DAYS`,
  `PRIVACY_RETENTION_ATTACHMENTS_DAYS`).
- **Dados acadêmicos com guarda:** anonimização após o prazo
  (`PRIVACY_RETENTION_ACADEMIC_DAYS`); nenhum registro acadêmico é apagado
  antes da guarda.
- **Usuários, logs e jobs falhos:** prazos próprios por entidade; a retenção
  de backup (`BACKUP_RETENTION_DAYS`) é o mecanismo de expiração das cópias,
  não a política de retenção dos dados ativos.
- **DSAR:** SLA de `PRIVACY_DSAR_SLA_DAYS` (padrão 15 dias), prorrogação
  justificada de `PRIVACY_DSAR_EXTENSION_DAYS` e trilha em
  `privacy_audit_logs`/`data_subject_requests` (entregues na `ETP-021`). O
  escopo inclui registros, anexos, logs, filas, backups e `google_calendar`
  (este já eliminado).
- **Google Calendar:** integração descontinuada; não há retenção vigente e a
  reativação exige nova deliberação (`INV-005`).

Verificação rápida: `php artisan config:show privacy` deve listar as entidades
e o bloco `dsar`; `make prod-check` valida o contrato de deploy.

Comandos operacionais (`ETP-021`):

- `php artisan privacy:purge-registrations [--dry-run]` — expurga inscrições e
  anexos vencidos, remove arquivos do storage e higieniza payloads de fila;
  agendado diariamente às `03:15` com `withoutOverlapping` e `onOneServer`.
- `php artisan privacy:anonymize-academic [--dry-run]` — anonimiza de forma
  irreversível dados acadêmicos e usuários após o prazo de guarda; agendado
  semanalmente (segunda-feira) às `04:15`.
- `php artisan privacy:dsar --type=export|delete --subject=<id>
  [--subject-type=auto] [--dry-run]` — atende pedido de titular cobrindo
  registros, anexos, eventos, dados acadêmicos, usuários, logs, filas, backups
  e `google_calendar`; grava `data_subject_requests`, `privacy_audit_logs` e a
  evidência em `storage/app/privacy/dsar/`. `delete` é aceito como sinônimo de
  `deletion`; o `--dry-run` não persiste trilha nem altera dados.

O scheduler (`schedule:work`) executa os dois comandos de retenção; o DSAR é
operado manualmente pelo DPO/Administrador com autenticação prévia.

---

## 4. Variáveis

O contrato completo está em [`.env.example`](../../.env.example). Copie o
conteúdo para o campo **Environment variables** da stack no Portainer.

### 4.1 Mapeamento de ambiente

O nome `APP_ENV` é usado como identidade de deploy (`dev|homolog|prod`).
O Laravel usa o nome nativo `APP_ENV` (`local|production`); por isso a stack
expõe `LARAVEL_ENV` e o compose injeta esse valor como `APP_ENV` no container.
O valor de deploy chega ao entrypoint como `DEPLOY_ENV`.

| `APP_ENV` (deploy) | `LARAVEL_ENV` (nativo) | `APP_DEBUG` | `RUN_SEEDERS` | `RUN_MIGRATIONS` | `WARM_CACHE` |
|---|---|---|---|---|---|
| `dev` | `local` | `true` | `true` | `true` | `false` |
| `homolog` | `production` | `false` | `false` | `true` | `true` |
| `prod` | `production` | `false` | `false` | `true` | `true` |

### 4.2 Tabela de variáveis

| Variável | Obrigatória | dev | homologação | produção | Secreta | Observações |
|---|---|---|---|---|---|---|
| `APP_NAME` | não | `Eventos IME` | `Eventos IME` | `Eventos IME` | não | Nome exibido. |
| `APP_ENV` | sim | `dev` | `homolog` | `prod` | não | Identidade de deploy; usada no alias/labels. |
| `LARAVEL_ENV` | sim | `local` | `production` | `production` | não | Valor nativo do Laravel. |
| `APP_DEBUG` | sim | `true` | `false` | `false` | não | Nunca `true` em homolog/prod. |
| `APP_KEY` | sim | segredo | segredo | segredo | **sim** | Gere com `php artisan key:generate --show`. Não versione. |
| `APP_URL` | sim | `https://dev.<dominio>` | `https://homolog.<dominio>` | `https://<dominio>` | não | URL pública. |
| `ASSET_URL` | não | vazio | vazio | vazio | não | Só se assets forem servidos por outro host. |
| `FORCE_HTTPS` | sim | `true` | `true` | `true` | não | NPM termina TLS. |
| `TRUSTED_PROXIES` | não | vazio | IP/CIDR do NPM | IP/CIDR do NPM | não | Proxies confiáveis para `X-Forwarded-*`; vazio não confia em nenhum. Nunca use `*`. |
| `TRUSTED_HOSTS` | não | vazio | domínios extras | domínios extras | não | Hosts adicionais aceitos; `APP_URL`, subdomínios e hosts internos já são aceitos. |
| `REGISTRATION_RATE_LIMIT_PER_IP` | não | `20` | `20` | `20` | não | Submissões por minuto por origem. |
| `REGISTRATION_RATE_LIMIT_PER_EMAIL` | não | `5` | `5` | `5` | não | Submissões por minuto por e-mail. |
| `TZ` | sim | `America/Sao_Paulo` | `America/Sao_Paulo` | `America/Sao_Paulo` | não | Fuso do runtime. |
| `WEB_PORT` | sim | `80` | `80` | `80` | não | Porta interna do nginx; o NPM aponta para ela. |
| `APP_VERSION` | sim | tag da imagem | tag imutável | tag imutável | não | Obrigatória e imutável em homolog/prod (`vYYYY.MM.DD.N`); `latest` é recusado em produção. |
| `APP_STORAGE` | não | `/var/www/storage/app` | idem | idem | não | Caminho interno do storage. |
| `LOG_CHANNEL` | sim | `stderr` | `stderr` | `stderr` | não | Logs em stdout/stderr. |
| `LOG_LEVEL` | não | `debug` | `warning` | `warning` | não | Ajuste conforme operação. |
| `LOG_ALERT_CHANNELS` | não | `stderr` | `stderr` | `stderr` | não | Canais do alerta da importação (lista por vírgula). Use `stderr,slack` com `LOG_SLACK_WEBHOOK_URL` para Slack. |
| `LOG_SLACK_WEBHOOK_URL` | não | vazio | webhook | webhook | **sim** | Webhook do canal `slack` de `config/logging.php`. Não versione o valor. |
| `DB_CONNECTION` | sim | `mysql` | `mysql` | `mysql` | não | `mysql`/`mariadb` ou `pgsql`. |
| `DB_HOST` | sim | `db-dev.<dominio>` | `db-homolog.<dominio>` | `db.<dominio>` | não | **Domínio**, nunca `db`/serviço/localhost. |
| `DB_PORT` | sim | `3306` | `3306` | `3306` | não | Porta do banco externo. |
| `DB_DATABASE` | sim | `eventos_dev` | `eventos_homolog` | `eventos_prod` | não | Nome fornecido pela infra. |
| `DB_USERNAME` | sim | usuário do projeto | usuário do projeto | usuário do projeto | não | Fornecido pela infra. |
| `DB_PASSWORD` | sim | segredo | segredo | segredo | **sim** | Fornecido pela infra. |
| `DATABASE_URL` | não | vazio | vazio | vazio | **sim** | Se usado, tem precedência sobre `DB_*`. |
| `MYSQL_ATTR_SSL_CA` | não | vazio | caminho do CA | caminho do CA | não | Certificado CA da conexão TLS com o banco MySQL/MariaDB dentro do contêiner. |
| `BROADCAST_DRIVER` | não | `log` | `log` | `log` | não | — |
| `CACHE_DRIVER` | não | `file` | `file` | `file` | não | — |
| `FILESYSTEM_DRIVER` | não | `local` | `local` | `local` | não | — |
| `QUEUE_CONNECTION` | sim | `database` | `database` | `database` | não | Worker usa a mesma conexão. |
| `SESSION_DRIVER` | não | `file` | `file` | `file` | não | — |
| `SESSION_LIFETIME` | não | `120` | `120` | `120` | não | Minutos. |
| `SESSION_SECURE_COOKIE` | sim | `true` | `true` | `true` | não | TLS no NPM. |
| `SESSION_ENCRYPT` | sim | `true` | `true` | `true` | não | Criptografa o payload de sessão (inclui old input da inscrição) em repouso. |
| `REDIS_URL` | não | vazio | vazio | vazio | não | Só se adotar Redis. |
| `MAIL_MAILER` | sim | `log`/`smtp` | `smtp` | `smtp` | não | Em dev, `log` evita envio real. |
| `MAIL_HOST` | não | — | SMTP | SMTP | não | — |
| `MAIL_PORT` | não | `587` | `587` | `587` | não | — |
| `MAIL_USERNAME` | não | — | SMTP | SMTP | não | — |
| `MAIL_PASSWORD` | não | — | segredo | segredo | **sim** | — |
| `MAIL_ENCRYPTION` | não | `tls` | `tls` | `tls` | não | — |
| `MAIL_FROM_ADDRESS` | não | `noreply@ime.usp.br` | idem | idem | não | — |
| `MAIL_FROM_NAME` | não | `Eventos IME` | idem | idem | não | — |
| `MAIL_DEV_TEST` | não | `dev@example.org` | vazio | vazio | não | Em `LARAVEL_ENV=local`, o app força envio para este endereço. |
| `SENHAUNICA_KEY` | não | chave | chave | chave | **sim** | Senha Única USP. |
| `SENHAUNICA_SECRET` | não | segredo | segredo | segredo | **sim** | Senha Única USP. |
| `SENHAUNICA_CALLBACK_ID` | não | id | id | id | não | — |
| `SENHAUNICA_ADMINS` | não | lista | lista | lista | não | Super-admins de ambiente. |
| `SENHAUNICA_GERENTES` | não | lista | lista | lista | não | — |
| `SENHAUNICA_USERS` | não | lista | lista | lista | não | — |
| `REPLICADO_HOST` | não | host | host | host | não | Replicado USP. |
| `REPLICADO_PORT` | não | `1433` | `1433` | `1433` | não | — |
| `REPLICADO_DATABASE` | não | `replicado` | idem | idem | não | — |
| `REPLICADO_USERNAME` | não | usuário | usuário | usuário | não | — |
| `REPLICADO_PASSWORD` | não | segredo | segredo | segredo | **sim** | — |
| `IMPORT_DEFENSES_LOCK_TTL` | não | `3600` | `3600` | `3600` | não | TTL do lock da importação em segundos. |
| `IMPORT_DEFENSES_TIMEOUT` | não | `300` | `300` | `300` | não | Timeout por execução da importação em segundos. |
| `IMPORT_DEFENSES_RETRY_ATTEMPTS` | não | `3` | `3` | `3` | não | Tentativas totais; retry habilitado pela idempotência comprovada em `ETP-018`. |
| `IMPORT_DEFENSES_RETRY_SLEEP_MS` | não | `1000` | `1000` | `1000` | não | Espera entre tentativas em milissegundos. |
| `PRIVACY_CONTROLLER` | não | `IME-USP` | idem | idem | não | Controlador indicado na política. |
| `PRIVACY_DPO_CONTACT` | não | `dpo@ime.usp.br` | idem | idem | não | Contato do DPO. |
| `PRIVACY_DSAR_CONTACT` | não | `privacidade@ime.usp.br` | idem | idem | não | Canal do titular para DSAR. |
| `PRIVACY_POLICY_VERSION` | não | `2026.1` | idem | idem | não | Versão da política de retenção/DSAR. |
| `PRIVACY_POLICY_REVIEWED_AT` | não | `2026-11-30` | idem | idem | não | Data da revisão vigente. |
| `PRIVACY_RETENTION_REGISTRATIONS_DAYS` | não | `365` | `365` | `365` | não | Expurgo de inscrições após o evento. |
| `PRIVACY_RETENTION_ATTACHMENTS_DAYS` | não | `365` | `365` | `365` | não | Expurgo de anexos após o evento. |
| `PRIVACY_RETENTION_EVENTS_DAYS` | não | `1825` | `1825` | `1825` | não | Anonimização de PII de eventos após a guarda. |
| `PRIVACY_RETENTION_ACADEMIC_DAYS` | não | `1825` | `1825` | `1825` | não | Anonimização de dados acadêmicos após a guarda. |
| `PRIVACY_RETENTION_USERS_DAYS` | não | `365` | `365` | `365` | não | Anonimização após revogação do acesso. |
| `PRIVACY_RETENTION_LOGS_DAYS` | não | `90` | `90` | `90` | não | Expurgo de logs da aplicação. |
| `PRIVACY_RETENTION_FAILED_JOBS_DAYS` | não | `30` | `30` | `30` | não | Expurgo de jobs falhos. |
| `PRIVACY_DSAR_SLA_DAYS` | não | `15` | `15` | `15` | não | SLA do DSAR em dias. |
| `PRIVACY_DSAR_EXTENSION_DAYS` | não | `15` | `15` | `15` | não | Prorrogação máxima justificada do DSAR. |
| `PRIVACY_DSAR_EVIDENCE_RETENTION_DAYS` | não | `30` | `30` | `30` | não | Descarte de evidências de DSAR com dados pessoais. |
| `PRIVACY_DSAR_ASSISTED_RESPONSIBLE` | não | nome | nome | nome | não | Responsável pelo canal assistido de DSAR. |
| `PRIVACY_DSAR_ASSISTED_EMAIL` | não | `privacidade@ime.usp.br` | idem | idem | não | Contato do canal assistido. |
| `RUN_MIGRATIONS` | sim | `true` | `true` | `true` | não | Só o papel `web` executa. |
| `RUN_SEEDERS` | sim | `true` | `false` | `false` | não | Bloqueado em `prod` pelo entrypoint. |
| `WARM_CACHE` | sim | `false` | `true` | `true` | não | Aquece eventos/views. |
| `MIGRATION_REQUIRE_BACKUP` | sim | `false` | `true` | `true` | não | Gate de cutover: bloqueia migration sem backup validado. Ver §12. |
| `MIGRATION_REQUIRE_STORAGE_BACKUP` | não | `true` | `true` | `true` | não | Exige também backup de storage; vazio herda `MIGRATION_REQUIRE_BACKUP`. |
| `MIGRATION_BACKUP_DIR` | não | vazio | `/var/www/storage/backups` | idem | não | Diretório dos backups avaliados; vazio usa `BACKUP_DIR`. |
| `MIGRATION_BACKUP_FILE` | não | vazio | vazio | vazio | não | Caminho explícito do backup de banco; vazio usa o mais recente. |
| `MIGRATION_STORAGE_BACKUP_FILE` | não | vazio | vazio | vazio | não | Caminho explícito do backup de storage. |
| `MIGRATION_BACKUP_MAX_AGE_HOURS` | não | `24` | `24` | `24` | não | Frescor máximo do backup; `0` desabilita. |
| `CONTAINER_ROLE` | — | `web`/`worker`/`scheduler` | idem | idem | não | Definido pelo compose; **não** configure no Portainer. |
| `BACKUP_DIR` | não | `backups` | `backups` | `backups` | não | No container, use `/var/www/storage/backups`. |
| `BACKUP_RETENTION_DAYS` | não | `7` | `7` | `7` | não | Retenção dos backups do projeto. |
| `STORAGE_PATH` | não | vazio | vazio | vazio | não | Origem do backup de storage; se vazio, usa `APP_STORAGE`. |

---

## 5. Checklist do Portainer

1. Criar a rede externa `web` no host, se ainda não existir:

   ```bash
   docker network create web
   ```

2. Criar a stack da aplicação usando `docker-compose.yml`.
3. Nomear a stack conforme o ambiente (`eventos-dev`, `eventos-homolog`,
   `eventos-prod`).
4. Configurar as variáveis no campo **Environment variables** da stack,
   copiando as chaves de `.env.example`. **Não** subir `.env` para o servidor.
5. Configurar `DB_HOST` com o domínio do banco daquele ambiente
   (`db-dev.<dominio>`, `db-homolog.<dominio>` ou `db.<dominio>`).
6. Configurar `APP_URL`, `APP_KEY`, `LARAVEL_ENV`, `APP_DEBUG`, `RUN_SEEDERS`,
   `WARM_CACHE` e `APP_VERSION` conforme a tabela da seção 4.
7. Configurar o Proxy Host no NPM (seção 6).
8. Validar o healthcheck e executar as migrations.
9. Fazer smoke test (home, login, API pública, TV) e registrar stack, domínio,
   branch, imagem e tag.

Comandos úteis dentro do container `app` (Portainer Console ou `docker compose
exec`):

```bash
php artisan migrate --force
php artisan about
php artisan queue:restart
sh scripts/wait-for-db.sh
sh scripts/healthcheck.sh
```

---

## 6. Checklist do NPM

Para cada ambiente, criar um **Proxy Host**:

| Campo | Valor |
|---|---|
| Domain Names | `dev.<dominio>` / `homolog.<dominio>` / `<dominio>` |
| Scheme | `http` |
| Forward Hostname / IP | `eventos-<env>-web` |
| Forward Port | `${WEB_PORT}` (padrão `80`) |
| Block Common Exploits | habilitar |
| Websockets Support | habilitar se a aplicação usar WebSocket |
| Access List | conforme política da infra |

Aba SSL:

- Emitir/renovar certificado TLS (Let's Encrypt ou institucional).
- Forçar HTTPS.
- Manter HSTS: o `web` já emite `Strict-Transport-Security`; no NPM, não
  remova o cabeçalho e evite duplicá-lo (ver §6.1).
- Ajustar `client_max_body_size` no NPM para pelo menos `25M` (o nginx da
  aplicação também usa `25M`; uploads de anexos têm limite de 10 MB).
- Ajustar timeouts de leitura para pelo menos `300s`, se necessário.
- Garantir o envio de `X-Forwarded-For`, `X-Forwarded-Proto`,
  `X-Forwarded-Host` e `X-Forwarded-Port`. A aplicação confia no proxy
  (`TrustProxies`) e usa `FORCE_HTTPS=true`.

O NPM **não** expõe banco. O banco tem domínio e porta próprios, fora do NPM e
fora da rede Docker da aplicação.

Nunca aponte o Proxy Host para nome de container instável. Use o alias estável
`eventos-<env>-web`.

### 6.1 Cabeçalhos de segurança (`ETP-033`)

O serviço `web` emite, em toda resposta (inclusive 4xx/5xx), os cabeçalhos
exigidos por `DOS-037`/`RGN-024`/`CTN-024`. A fonte é
[`docker/nginx/default.conf.template`](../../docker/nginx/default.conf.template):

| Cabeçalho | Valor emitido |
|---|---|
| `Content-Security-Policy` | Política abaixo, com `frame-ancestors 'self'` |
| `Strict-Transport-Security` | `max-age=31536000` |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `X-Frame-Options` | `SAMEORIGIN` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` |

```text
default-src 'self';
base-uri 'self';
object-src 'none';
frame-ancestors 'self';
form-action 'self';
script-src 'self' 'unsafe-inline'
  https://cdnjs.cloudflare.com https://cdn.jsdelivr.net
  https://cdn.datatables.net https://cdn.tiny.cloud https://*.tiny.cloud;
style-src 'self' 'unsafe-inline'
  https://cdnjs.cloudflare.com https://cdn.jsdelivr.net
  https://cdn.datatables.net https://cdn.tiny.cloud https://*.tiny.cloud
  https://fonts.googleapis.com;
img-src 'self' data: blob: https:;
font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com;
connect-src 'self' https://cdn.tiny.cloud https://*.tiny.cloud;
frame-src 'self' blob: https://cdn.tiny.cloud https://*.tiny.cloud;
worker-src 'self' blob:;
media-src 'self';
manifest-src 'self'
```

A política libera apenas os CDNs usados pelo layout e pelo tema congelado:
`cdnjs.cloudflare.com` (jQuery, jQuery UI, FontAwesome, Select2, DataTables,
moment, validação, datetimepicker e inputmask), `cdn.jsdelivr.net` (Bootstrap 4),
`cdn.datatables.net`, `cdn.tiny.cloud`/`*.tiny.cloud` (TinyMCE 6) e
`fonts.googleapis.com`/`fonts.gstatic.com` (Google Fonts). `'unsafe-inline'`
em `script-src`/`style-src` é necessário porque o tema congelado usa `<style>`
e `onclick` inline e o layout possui scripts inline; as origens de rede seguem
restritas.

`scripts/check-headers.sh` **não** usa uma lista fixa de CDNs: ele deriva as
origens externas de `resources/views` (atributos `src` de `<script>` e
`rel="stylesheet"`/`rel="preconnect"` de `<link>`) e falha se qualquer uma
delas não estiver coberta pela CSP devolvida pelo proxy. Assim, uma view nova
que referencie um host ausente da política quebra o `make headers-check` em
vez de passar silenciosamente. O diretório pode ser sobrescrito com
`HEADERS_CHECK_VIEWS_DIR`.

No NPM:

- mantenha TLS e “Forçar HTTPS” habilitados; o `web` já emite HSTS;
- não remova nem substitua `Content-Security-Policy`, HSTS ou os demais
  cabeçalhos ao encaminhar para `eventos-<env>-web`;
- se o NPM também injetar cabeçalhos, garanta um único valor final coerente
  (o esperado é o do `web`);
- valide pelo domínio público: `make headers-check
  HEADERS_CHECK_URL=https://homolog.<dominio>/`.

HSTS é emitido também em HTTP; navegadores ignoram HSTS fora de TLS, portanto
o efeito real depende do NPM terminar TLS. Domínios ainda não estáveis não
devem ter HSTS removido sem exceção registrada; o valor atual é o padrão do
proxy e pode ser revisto em `docker/nginx/default.conf.template` com registro
formal.

### 6.2 Registro de validação da `ETP-033` — estado (b) parcial fail-closed

- **Data:** `2026-11-30`.
- **Responsável:** Agente Implementador `ETP-033`.
- **Ambiente da validação local:** host local, imagem real do proxy construída
  de `docker/nginx/Dockerfile` (`eventos-web:etp033-c2`). A resposta de `/` foi
  `502` porque não havia php-fpm à frente; os cabeçalhos de segurança são
  emitidos pelo proxy em qualquer status. `GET /health` responderia `200` com
  os mesmos cabeçalhos.
- **Comandos executados:** `sh -n scripts/check-headers.sh` (exit `0`),
  `docker build -f docker/nginx/Dockerfile -t eventos-web:etp033-c2 .`
  (exit `0`) e
  `make headers-check HEADERS_CHECK_URL=http://127.0.0.1:18080/` (exit `0`).
- **Saída local (resumo real):**

  ```text
  [headers-check] URL: http://127.0.0.1:18080/
  [headers-check] status: HTTP/1.1 502 Bad Gateway
  [headers-check] PASS: CSP presente e compatível com os origins externos das views.
  [headers-check] PASS: HSTS com max-age positivo.
  [headers-check] PASS: X-Content-Type-Options: nosniff.
  [headers-check] PASS: Referrer-Policy definida (strict-origin-when-cross-origin).
  [headers-check] PASS: X-Frame-Options definido (SAMEORIGIN).
  [headers-check] OK: cabeçalhos de segurança do proxy validados em http://127.0.0.1:18080/
  ```

- **Reconciliação de origins (FIS-001):** a view pública
  `resources/views/registration/create.blade.php` carregava o inputmask de
  `https://rawgithub.com`, origin ausente da CSP. O carregamento passou a usar
  `https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.8/jquery.inputmask.min.js`,
  já coberto por `script-src`. O teste deixou de validar uma lista fixa: deriva
  as origens de `resources/views` e falha se a CSP não as cobrir. A contraprova
  com uma view apontando para `https://evil.example` retornou exit `1` com
  `FAIL: CSP não permite a origin https://evil.example referenciada nas views.`
- **NPM:** **não validado**. **Pendência NPM:** endpoint ausente — o domínio
  público e o Proxy Host de homologação não foram fornecidos pela
  infraestrutura e não existem neste repositório. **Data:** `2026-11-30`.
  **Responsável:** Agente Implementador `ETP-033`. **Próxima ação:** a
  infraestrutura deve fornecer a URL do NPM em homologação; em seguida,
  executar `make headers-check HEADERS_CHECK_URL=https://homolog.<dominio>/`
  (com `HEADERS_CHECK_INSECURE=1` apenas se o certificado ainda não for
  confiável) e substituir este registro pelo estado (a) com a saída real.
- **Fechamento:** a etapa fecha em **estado (b) parcial fail-closed**: a
  validação local está completa, mas a política **não** é declarada homologada
  no NPM até a execução acima. O `ETP-034` deve aceitar este estado somente
  com esta pendência rastreada.

---

## 7. Banco externo por domínio

### 7.1 Responsabilidade

O banco **não pertence** à stack da aplicação nem ao projeto. Em cada ambiente
existe uma stack de banco dedicada, compartilhada pelos projetos daquele
ambiente, gerenciada pela infraestrutura, com:

- domínio DNS próprio;
- porta própria;
- banco, usuário e permissões por projeto;
- backup central;
- monitoramento.

O projeto conhece apenas host, porta, nome do banco, usuário e senha.

### 7.2 Como solicitar banco/usuário à infra

Abra uma solicitação com:

- projeto: `eventos`;
- ambiente: `dev`, `homolog` ou `prod`;
- nome desejado do banco (ex.: `eventos_dev`);
- nome desejado do usuário (ex.: `eventos_dev`);
- permissões: DDL/DML no banco do projeto (necessário para migrations);
- origem permitida: rede/servidor da aplicação;
- domínio DNS esperado (`db-dev.<dominio>`, etc.);
- confirmação de que o backup central cobre o banco;
- prazo/validade da credencial e processo de rotação.

Não envie senha por issue, chat ou repositório. A infra deve entregar o segredo
por canal seguro; o valor é configurado diretamente no Portainer.

### 7.3 Validar a resolução do domínio dentro do container

```bash
docker compose -p eventos-dev exec app getent hosts db-dev.<dominio>
```

Alternativa com PHP:

```bash
docker compose -p eventos-dev exec app php -r 'var_dump(gethostbyname("db-dev.<dominio>"));'
```

Se o domínio não resolver, a infraestrutura deve fornecer DNS interno ou um
endereço acessível. **Não use `extra_hosts` em produção.**

### 7.4 Regras

- `DB_HOST` é um domínio, nunca `db`, `mysql`, `mariadb`, `postgres`,
  `localhost` ou nome de serviço Compose.
- A aplicação não tem `depends_on` de banco.
- Não há rede Docker compartilhada com o banco.
- Não há alias de container de banco.
- O entrypoint espera o banco por domínio, com retry e timeout
  (`DB_WAIT_TIMEOUT`, `DB_WAIT_INTERVAL`), e falha com mensagem clara.
- Worker e scheduler aguardam a tabela `migrations` antes de iniciar, para não
  rodarem antes do schema criado pelo papel `web`.

---

## 8. Migrations

As migrations rodam no container `app` no boot, quando `RUN_MIGRATIONS=true`.
Elas **não** rodam no worker nem no scheduler. O entrypoint falha se a migration
falhar.

Com `MIGRATION_REQUIRE_BACKUP=true` (obrigatório na janela de cutover e no
primeiro deploy Laravel 13), o entrypoint executa o gate de backup descrito em
§12.4 **antes** de `php artisan migrate`: sem backup de banco — e de storage,
salvo `MIGRATION_REQUIRE_STORAGE_BACKUP=false` — recente, com `.sha256` válido,
o boot é abortado sem tocar no schema.

Execução manual:

```bash
make migrate
# ou
docker compose -p eventos-dev exec app php artisan migrate --force
```

Seeders:

- `RUN_SEEDERS=true` apenas em dev (e, se necessário, homologação).
- O entrypoint bloqueia seeders quando `DEPLOY_ENV=prod`.
- Execução manual: `make seed` (bloqueado fora de dev/homologação).

Warm cache:

- `WARM_CACHE=true` em homologação/produção.
- Aquece `event:cache` e `view:cache`.
- Não usamos `config:cache`/`route:cache`: o projeto lê `env()` diretamente e
  possui rotas com Closure.

---

## 9. Healthcheck

Cada papel tem verificação de saúde própria, com `start_period` de 120s para
acomodar migrations e inicialização:

| Serviço | Verificação | O que comprova |
|---|---|---|
| `web` | `GET /` via `wget` | proxy e aplicação Laravel respondem `200` |
| `app` | conexão FastCGI em `127.0.0.1:9000` | php-fpm aceita conexões |
| `worker` | `php artisan queue:monitor default --max=100000` | conexão de fila responde e não há acúmulo acima do teto |
| `scheduler` | `php artisan schedule:list` | as rotinas agendadas carregam sem erro |

O serviço `web` usa o endpoint real da aplicação (`/`).

Validação manual:

```bash
make health
# ou
docker compose -p eventos-dev exec -T \
  -e HEALTHCHECK_URL="http://web:80/" app sh scripts/healthcheck.sh
```

Resposta esperada: HTTP `200`.

O nginx também expõe `GET /health` como liveness simples do proxy. O
healthcheck do Compose usa `/` para exercitar o Laravel de verdade.

---

## 10. Backup e restore

### 10.1 Scripts

- `scripts/backup-db.sh`
- `scripts/restore-db.sh`
- `scripts/backup-storage.sh`
- `scripts/restore-storage.sh`

Os scripts de banco leem `DB_CONNECTION`, `DB_HOST`, `DB_PORT`,
`DB_DATABASE`/`DB_NAME`, `DB_USERNAME`/`DB_USER`, `DB_PASSWORD`/`DB_PASS` ou
`DATABASE_URL`. Não há segredo hardcoded e a senha vai por
`MYSQL_PWD`/`PGPASSWORD`, não por argumento de linha de comando. Os scripts de
storage leem `STORAGE_PATH`/`APP_STORAGE`, `BACKUP_DIR` e
`BACKUP_RETENTION_DAYS`.

### 10.2 Backup

```bash
make backup-db
# ou, no container:
docker compose -p eventos-dev exec -T \
  -e BACKUP_DIR=/var/www/storage/backups app sh scripts/backup-db.sh
```

Formato do arquivo:

```
<projeto>-<env>-<db>-YYYYmmdd-HHMMSS.sql.gz
<projeto>-<env>-<db>-YYYYmmdd-HHMMSS.sql.gz.sha256
```

Características:

- valida a conexão antes de iniciar;
- compacta com gzip e valida o arquivo;
- gera checksum SHA-256;
- aplica retenção por `BACKUP_RETENTION_DAYS` (padrão `7`);
- não imprime senha nem connection string completa;
- o cutover exige também o backup de storage (seção 10.5).

### 10.3 Restore

```bash
make restore-db FILE=backups/eventos-dev-eventos_dev-20260101-120000.sql.gz
```

O script:

- exige o arquivo `.sha256` e recusa a restauração quando a soma de verificação
  está ausente ou não confere (CTN-004/RGN-031);
- captura uma **salvaguarda prévia** do estado atual do banco (dump com
  `.sha256` em `BACKUP_DIR`) antes de sobrescrever; se a captura falhar, aborta;
- neutraliza a retenção durante a salvaguarda (`BACKUP_RETENTION_DAYS=0`):
  o filho `backup-db.sh` não aplica a varredura de retenção, preservando tanto
  o arquivo em restauração quanto a nova salvaguarda. Isso permite restaurar
  com segurança cópias mais antigas que `BACKUP_RETENTION_DAYS` — o caso normal
  de rollback e do ensaio de expurgo pós-restore (§10.8) — sem que a retenção
  apague o artefato antes de o restore consumi-lo;
- avisa que a operação é destrutiva;
- exige confirmação digitada (`RESTORE`);
- em produção, exige também `--confirm-prod` e a frase `RESTORE-PROD`;
- não apaga o backup após o restore;
- **não** libera o ambiente antes da reaplicação de expurgo/anonimização
  descrita em §10.8.

Exemplo em produção:

```bash
make restore-db \
  CONFIRM_PROD=1 \
  FILE=backups/eventos-prod-eventos_prod-20260101-120000.sql.gz
```

### 10.4 Retenção, RPO e RTO

- Retenção do projeto (banco e storage): `BACKUP_RETENTION_DAYS` (padrão `7`).
- A retenção de backup **não substitui** a política de retenção de dados
  pessoais: prazos por entidade e DSAR estão em
  [`docs/governance/retencao-e-dsar.md`](../governance/retencao-e-dsar.md) e
  `config/privacy.php`. Cópias em backup expiram por
  `BACKUP_RETENTION_DAYS`. Qualquer restore exige reaplicar expurgo e
  anonimização antes de liberar o ambiente (§10.8).
- RPO/RTO propostos: RPO de até 24h e RTO de até 4h, **a confirmar com a
  infraestrutura**. O backup do projeto **complementa** o backup central da
  infra; não o substitui. O regime é de cópia manual sob demanda (§10.7).
- Teste de restore: trimestralmente, em ambiente de teste/homologação, com um
  backup recente, seguido de smoke test, expurgo pós-restore e validação de
  contagens. Registre data, arquivo, checksum e responsável.

### 10.5 Backup de storage

O storage (`APP_STORAGE`, dentro do volume `storage-data`) guarda anexos, mídia
e `client_secret.json`. Ele precisa de backup próprio, independente do banco.

```bash
make backup-storage
# ou, no container:
docker compose -p eventos-dev exec -T \
  -e BACKUP_DIR=/var/www/storage/backups app sh scripts/backup-storage.sh
```

Formato do arquivo:

```
<projeto>-<env>-storage-YYYYmmdd-HHMMSS.tar.gz
<projeto>-<env>-storage-YYYYmmdd-HHMMSS.tar.gz.sha256
```

Características:

- origem em `STORAGE_PATH` ou, se vazio, `APP_STORAGE` (padrão
  `/var/www/storage/app`);
- compacta com gzip e valida o arquivo tar antes de publicá-lo;
- gera checksum SHA-256;
- aplica retenção por `BACKUP_RETENTION_DAYS`;
- exclui `BACKUP_DIR` quando ele estiver dentro da origem, evitando recursão;
- não imprime segredo nem conteúdo de `client_secret.json`.

### 10.6 Restore de storage (ensaio e rollback)

O restore é sempre para um destino explícito, o que permite ensaiar sem tocar
no storage em uso:

```bash
make restore-storage \
  FILE=backups/eventos-dev-storage-20260101-120000.tar.gz \
  DEST=/tmp/eventos-restore
```

O script:

- valida existência, extensão (`.tar.gz`/`.tgz`) e checksum quando disponível;
- recusa destino não vazio ou igual ao storage em uso sem `--force`
  (`make restore-storage FORCE=1 ...`);
- preserva o arquivo de backup após o restore;
- não restaura diretamente em produção nesta etapa.

Ensaio registrado (`CTN-004`):

- Data: `2026-11-29`.
- Comando de backup: `APP_STORAGE=/tmp/eventos-storage-test sh scripts/backup-storage.sh`.
- Arquivo: `backups/eventos-unknown-storage-20261129-235249.tar.gz`.
- Checksum SHA-256: `d8170451f1d0176766d6331ef9fbc694e8549cbcc4c62a2f38f0243bd6662318`.
- Comando de restore: `sh scripts/restore-storage.sh backups/eventos-unknown-storage-20261129-235249.tar.gz /tmp/eventos-restore`.
- Resultado: backup e restore com exit `0`; conteúdo restaurado idêntico à
  origem (`diff -r` exit `0`).
- Responsável: implementador `ETP-014`.

### 10.7 Política de backup manual sob demanda e risco residual

As cópias de segurança deste projeto são **manuais e sob demanda**: são
executadas antes de atualizações relevantes e em ensaios, sem agendamento
automático e sem armazenamento externo ao servidor. Não há cron, timer nem job
de backup nesta stack, e nenhum storage remoto é provisionado por ela.

O risco residual `RRS-005` é formalmente aceito: dados produzidos fora das
janelas de atualização ficam sujeitos a perda, e a falha integral do servidor
pode indisponibilizar o sistema até a intervenção da infraestrutura. A
mitigação remanescente é: backup obrigatório antes de atualizações, validação
de soma de verificação e captura de estado prévio antes de qualquer restore,
além da verificação periódica do backup central da infraestrutura. O backup
deste projeto complementa — não substitui — o backup central.

Declarar continuidade automatizada externa sem infraestrutura contratada e
comprovada é vedado.

### 10.8 Expurgo e anonimização obrigatórios pós-restore (INV-004)

Restaurar um banco antigo pode reintroduzir dados pessoais que já haviam sido
expurgados antes da cópia. Por isso, após **qualquer** restauração de banco e
**antes de liberar o ambiente**, é obrigatório reexecutar as rotinas de
retenção/DSAR cobrindo todo o período anterior à data do backup:

1. Expurgo de inscrições e anexos vencidos:

   ```bash
   php artisan privacy:purge-registrations
   ```

2. Anonimização de dados acadêmicos e usuários fora do prazo de guarda:

   ```bash
   php artisan privacy:anonymize-academic
   ```

3. Reaplicação dos atendimentos a titulares (DSAR) concluídos após a data da
   cópia, com a trilha de auditoria como referência:

   ```bash
   php artisan privacy:dsar --type=deletion --subject=<identificador> --subject-type=auto
   php artisan privacy:dsar --type=anonymization --subject=<identificador> --subject-type=auto
   ```

4. Confirmar que os registros expurgados não retornaram (consultas de contagem
   ou `--dry-run` das rotinas) e registrar arquivo, checksum, comandos, horários
   e responsável.

O restore **não é considerado concluído** enquanto os passos acima não forem
reexecutados e comprovados. O ensaio de restauração sobre uma cópia que contém
dado pessoal já expurgado deve comprovar que, após as rotinas, o dado não
permanece presente.

Ensaio registrado (`INV-004`, expurgo pós-restore):

- Data: `2026-12-13`, MySQL 8.0 efêmero isolado e imagem PHP 8.5 da suíte de
  testes.
- Inscrição com PII (`pii-rehearsal@example.test`) vinculada a evento com data
  final há 500 dias.
- Backup pré-expurgo: `eventos-homolog-eventos_rehearsal-20261213-091150.sql.gz`
  (5860 bytes; SHA-256
  `89d891c975e0f33cff50e0ce95ac6140fe41b332f34809163d30c1f08da57d71`).
- `php artisan privacy:purge-registrations` → 1 inscrição expurgada; consulta
  por e-mail → `0`.
- `scripts/restore-db.sh` do backup acima → checksum OK, salvaguarda prévia
  `eventos-homolog-eventos_rehearsal-20261213-091208.sql.gz` (5924 bytes;
  SHA-256
  `de82507c1a68e3dab7b02285b6621f9c964ae8fc9bae6f33e6033edc1d9340d8`),
  restore com exit `0`; consulta por e-mail → `1` (PII reintroduzida).
- `php artisan privacy:purge-registrations` novamente → 1 inscrição expurgada;
  consulta por e-mail → `0`.
- Resultado: comprova que a cópia antiga reintroduz a PII e que a reaplicação
  obrigatória pós-restore a remove antes de liberar o ambiente.

---

## 11. Segredos e rotação

- Segredos ficam no Portainer por enquanto.
- A estrutura permite migrar para um secret manager sem mudar os nomes das
  variáveis.
- Para rotacionar: gere o novo valor, atualize a variável no Portainer, faça
  redeploy da stack e valide healthcheck, login, banco, e-mail e integrações.
- Rotacionar `APP_KEY` invalida sessões, cookies criptografados e links
  assinados; planeje janela e comunicação.
- Nunca logar segredos, tokens, senhas, PII ou connection strings completas.

---

## 12. Branches e cutover

- A branch atual (`master`) é a branch alvo da infraestrutura.
- `main`/`master` é a referência estável; as demais branches são temporárias.
- Não existe `docs/deploy/BRANCHES.md` nem documento vivo de mapeamento.
- A produção atual e a infraestrutura de produção são **não identificadas** neste
  repositório. Não foi possível confirmar se a produção já usa `master` e esta
  infraestrutura.
- Se a produção estiver temporariamente em outra branch/infra: ela **não foi
  alterada**. O cutover deve ser planejado com dados, DNS, NPM, segredos,
  migrations, janela e rollback. A produção temporária não é a produção
  canônica.
- Se a produção já for a branch alvo e esta infraestrutura, não há cutover: basta
  padronizar e validar.

Esta seção é o runbook obrigatório de cutover (`DOS-003`, `RGN-004`, `DTC-003`,
`CTN-004`). Executar o cutover fora dela é vedado.

### 12.1 Janela de cutover

- A janela é agendada e comunicada com antecedência mínima de 48h para a
  operação e os usuários afetados.
- A janela padrão é fora do horário de pico, com duração reservada de 2h para
  implantação, observação e decisão de promoção ou aborto.
- Antes de abrir a janela: branch congelada, tag candidata publicada, imagem N-1
  identificada, backups gerados e restore ensaiado.
- Durante a janela não se faz deploy direto sem backup, não se altera schema
  fora das migrations versionadas e não se promove canário sem as métricas de
  §12.5.
- Encerrada a janela: registrar em `docs/deploy/README.md` a data, a tag
  implantada, os arquivos de backup/checksums, o resultado e a decisão
  (promover, abortar ou reter N-1).

### 12.2 Retenção da imagem N-1 por tag

- Toda versão implantada usa uma tag imutável em `APP_VERSION`, no formato
  `vYYYY.MM.DD.N` (ex.: `v2026.11.29.1`). `latest` não é tag de cutover.
- A imagem N-1 é a tag anterior estável, mantida no registry e no host do
  Portainer enquanto durar a janela de estabilização.
- A N-1 **não** é removida (`docker image prune`, limpeza de registry ou
  sobrescrita de tag) antes de: canário estabilizado, janela de observação
  concluída, backup pós-release validado e decisão registrada.
- O rollback mais rápido é trocar `APP_VERSION` pela tag da N-1 e redeployar a
  stack; ver §12.6.
- Enquanto a N-1 estiver retida, o schema precisa continuar compatível com ela:
  migrations destrutivas do Google seguem a ordem de §12.7.

### 12.3 Pré-condições obrigatórias (backup, restore e aborto)

O cutover só começa se **todos** os itens abaixo estiverem comprovados:

| # | Pré-condição | Evidência exigida |
|---|---|---|
| 1 | Backup de banco | `make backup-db` com arquivo `.sql.gz` e `.sha256` validado; caminho e checksum registrados. |
| 2 | Backup de storage | `make backup-storage` com `.tar.gz` e `.sha256` validado; caminho e checksum registrados. |
| 3 | Restore ensaiado | Restore de banco/storage em ambiente de ensaio, com `sha256sum -c` exit `0` e smoke test (§10.3 e §10.6). |
| 4 | Imagem N-1 retida | Tag anterior identificada e presente no registry/host, pronta para `APP_VERSION` de rollback. |
| 5 | Métricas de canário | Healthcheck, 5xx, login, inscrição, API pública e fila observáveis (§12.5). |
| 6 | Critério de aborto | Critérios de §12.6 aceitos e comunicados antes da janela. |

Dentro do container, os backups ficam no volume persistente:

```bash
docker compose -p eventos-prod exec -T \
  -e BACKUP_DIR=/var/www/storage/backups app sh scripts/backup-db.sh
docker compose -p eventos-prod exec -T \
  -e BACKUP_DIR=/var/www/storage/backups app sh scripts/backup-storage.sh
```

Registrar arquivo, checksum SHA-256, data, responsável e a saída do restore
ensaido. Backup sem checksum validado ou sem restore ensaiado não conta como
caminho de volta.

### 12.4 Gate de backup do entrypoint

O papel `web` só executa `php artisan migrate` depois do gate
`require_backup_before_migrations` (`docker/entrypoint.sh`). O gate é controlado
por:

| Variável | Efeito |
|---|---|
| `MIGRATION_REQUIRE_BACKUP=true` | Liga o gate; sem backup válido o boot falha antes da migration. |
| `MIGRATION_REQUIRE_STORAGE_BACKUP` | `true` exige backup de storage; vazio herda `MIGRATION_REQUIRE_BACKUP`; `false` dispensa o storage conscientemente. |
| `MIGRATION_BACKUP_DIR` | Diretório avaliado; vazio usa `BACKUP_DIR` (no container, `/var/www/storage/backups`). |
| `MIGRATION_BACKUP_FILE` | Caminho explícito do backup de banco; vazio escolhe o mais recente do ambiente/banco. |
| `MIGRATION_STORAGE_BACKUP_FILE` | Caminho explícito do backup de storage. |
| `MIGRATION_BACKUP_MAX_AGE_HOURS` | Frescor máximo em horas (padrão `24`); `0` desabilita a idade. |

O gate valida, para cada artefato: existência, `.sha256` correspondente,
checksum SHA-256 e idade máxima. Qualquer falha produz exit code diferente de
zero e mensagem `migration bloqueada`/`ERRO`, sem executar `migrate`. Worker e
scheduler não passam pelo gate porque têm `RUN_MIGRATIONS=false`. Na janela de
cutover, não usar `make migrate` manual para contornar o gate: as migrations
entram pelo boot do papel `web` com `MIGRATION_REQUIRE_BACKUP=true`.

Na janela de cutover e no primeiro deploy Laravel 13, configurar no Portainer:

```text
MIGRATION_REQUIRE_BACKUP=true
MIGRATION_REQUIRE_STORAGE_BACKUP=true
MIGRATION_BACKUP_DIR=/var/www/storage/backups
MIGRATION_BACKUP_MAX_AGE_HOURS=24
```

Ensaio do comportamento do gate (homologação controlada, sem banco de
homologação real; ver §12.8):

```bash
sh -n docker/entrypoint.sh
```

### 12.5 Canário ou azul/verde no primeiro deploy Laravel 13

O primeiro deploy Laravel 13 **não** substitui a produção diretamente. Usar uma
das duas estratégias, com métricas antes de promover:

1. **Azul/verde (padrão recomendado):** subir uma stack candidata
   (`eventos-prod-green`) com a tag nova, apontar o Proxy Host do NPM para o
   alias da stack nova, observar e, se aprovado, manter; a stack azul (N-1)
   permanece intacta e pronta para o retorno.
2. **Canário:** expor a stack candidata em um Proxy Host separado (ex.:
   `canario.<dominio>`) ou com peso reduzido no NPM, validar com usuários/chamadas
   controladas e só então migrar o domínio principal.

Métricas mínimas antes de promover:

- healthcheck `GET /` em `200` de forma contínua na janela de observação;
- taxa de 5xx abaixo de 1% e ausência de 5xx sustentado por 5 minutos;
- login, inscrição, listagem de eventos/defesas, API pública (`/api/defesas`,
  `/api/eventos`), TV e download de anexo validados;
- worker processando a fila sem crescimento contínuo nem falhas repetidas;
- logs sem erro crítico novo (migration, banco, storage, permissão, OAuth
  residual);
- comparação de contagens essenciais (eventos, inscrições, defesas, anexos)
  antes/depois.

Promover sem essas métricas confiáveis é vedado (`RGN-004`).

### 12.6 Critério explícito de aborto e rollback por tag

Abortar imediatamente — sem promover a candidata — se ocorrer **qualquer** item:

- healthcheck de `/` falhar 3 vezes consecutivas ou ficar não-`200` por 5 min;
- 5xx acima de 1% por 5 min ou erro 5xx sustentado;
- login, inscrição, evento, defesa, API pública, TV ou anexo falharem duas vezes
  no smoke test;
- fila crescer sem drenar por 15 min ou jobs falharem repetidamente;
- migration falhar, checksum/backup estiver ausente/inválido ou o restore
  ensaiado não puder ser comprovado;
- erro crítico de banco, storage, permissão ou credencial aparecer nos logs.

Rollback por tag:

1. Interromper a promoção; não remover a stack/imagem candidata até coletar
   evidência.
2. Reapontar o NPM para a stack azul **ou** definir `APP_VERSION` com a tag da
   imagem N-1 no Portainer e redeployar o stack de produção.
3. Confirmar healthcheck, login, inscrição e API na N-1.
4. Se a N-1 não operar por incompatibilidade de schema, restaurar banco e
   storage a partir dos backups de §12.3 (`scripts/restore-db.sh` exige
   checksum válido, salvaguarda prévia e `--confirm-prod` em produção; depois
   do restore, executar §10.8 antes de liberar o ambiente); o rollback por
   imagem é sempre a primeira opção.
5. Registrar tag de origem, tag de retorno, horários, arquivos/checksums e causa
   do aborto.

### 12.7 Ordem das migrations de drop do Google (`ETP-017`)

As migrations de drop de `google_calendars` e das colunas `googleAgendaId`/
`googleEventoId` de `events` são **destrutivas e irreversíveis**. Elas não
compõem o release canário de Laravel 13 desta etapa de cutover.

Regra de release:

- o release canário (primeiro Laravel 13) mantém tabela e colunas Google para
  que a imagem N-1 continue operando em rollback;
- os drops só entram em release **posterior** à estabilização do canário, à
  janela de observação concluída e à aposentadoria da imagem N-1;
- antes do release de drop, `make backup-db` deve gerar backup com checksum
  SHA-256 validado e a tabela `google_calendars` deve ser exportada
  separadamente; falha de checksum aborta;
- o rollback após o drop é backup + imagem compatível, não `migrate:rollback`
  (o `down()` não recria o schema).

Migrations de drop desta etapa:

- `database/migrations/2026_11_30_003500_drop_google_calendars_table.php`
  (`up()` condicionado a `Schema::hasTable('google_calendars')`);
- `database/migrations/2026_11_30_003501_drop_google_columns_from_events_table.php`
  (`up()` condicionado a `Schema::hasColumn('events', 'googleAgendaId')` e
  `Schema::hasColumn('events', 'googleEventoId')`).
- ambas têm `down()` sem recriação de schema e declaram a irreversibilidade.

**Registro do ensaio de expurgo e revogação (`ETP-017`, volta 1):**

- Data: `2026-11-30` (janela controlada, host local).
- Responsável: Agente Implementador (`ETP-017`).
- Limitação declarada: o repositório não possui banco nem credencial Google
  reais. O ensaio usou MySQL 8.0 efêmero (`eventos_test`, isolado) e uma
  credencial fictícia (`agenda@example.test`) para exercitar o caminho real de
  revogação/expurgo; não houve chamada bem-sucedida ao endpoint do Google.
- Backup de banco real (`make backup-db` →
  `scripts/backup-db.sh`):
  `backups/eventos-etp017-eventos_test-20261130-003444.sql.gz`
  (3569 bytes; `.sha256` validado com `sha256sum -c` exit `0`;
  `aad7e77c87c4f831c2e9a0cb808f4dbc9b2dd9a318ce12a4d6bf6ebe330f89e2`).
- Export separado de `google_calendars`:
  `backups/etp017-google_calendars-20261130-003449.sql.gz`
  (889 bytes; 1 `INSERT`; `.sha256` validado;
  `7d310c88da284501b868aee40e49182f5cdb3f481a6ed88039a0f47bb096c558`).
- `php artisan google:revoke --dry-run` → exit `0`, 1 credencial relatada,
  sem revogação/expurgo (comando temporário, removido ao final da etapa).
- `php artisan google:revoke` → exit `0`, revogação remota não confirmada para
  a credencial fictícia, 1 credencial expurgada localmente; consulta posterior
  a `google_calendars` retornou `0` registros.
- `docker compose -p eventos-test -f docker-compose.test.yml run --rm --build
  app "php artisan migrate:fresh --force --no-interaction"` → exit `0`; schema
  final sem `google_calendars` e sem `googleAgendaId`/`googleEventoId`.
- Regra mantida: as duas migrations de drop **não** compõem o release canário;
  só entram no release posterior à estabilização e à aposentadoria da N-1.

### 12.8 Ensaio em homologação registrado (`ETP-015`)

Ensaio controlado do runbook e do gate de backup. **Limitação declarada:** o
repositório não possui banco/DNS/NPM de homologação; o ensaio usa MySQL 8.0
efêmero isolado, a imagem real PHP 8.5/Laravel 13 e backups gerados pelos
próprios `scripts/backup-db.sh` e `scripts/backup-storage.sh` contra esse banco
e storage. O restore real deve ser repetido na infraestrutura de homologação
conforme §10; este registro não substitui esse ensaio.

- Data: `2026-11-30` (janela controlada, host local).
- Imagem candidata: `eventos-app:etp015-ensaio`
  (`sha256:0e129893c94e985986b800baa5565851a96c1a6960b357baa25e39eaa4901a85`).
- Tag candidata: `etp015-ensaio` (`APP_VERSION` equivalente no ensaio).
- Tag N-1 retida: `eventos-app:php85`
  (`sha256:542bc61bb832ba40767cc41af8d8557dbfc517bbf467fcdab4944b311853ebe0`).
- Ambiente do ensaio: MySQL 8.0 efêmero (`eventos_homolog`), volume de storage
  isolado, `DEPLOY_ENV=homolog`, `RUN_MIGRATIONS=true`,
  `MIGRATION_REQUIRE_BACKUP=true`, `MIGRATION_REQUIRE_STORAGE_BACKUP=true`,
  `MIGRATION_BACKUP_DIR=/var/www/storage/backups`,
  `MIGRATION_BACKUP_MAX_AGE_HOURS=24`.
- Backup de banco (real, `scripts/backup-db.sh`):
  `eventos-homolog-eventos_homolog-20261130-002149.sql.gz` (3493 bytes;
  `.sha256` validado;
  `07cd5e7a99fd30f642360e899f06db704e53a92d3b65a8f4400e536e206e3830`).
- Backup de storage (real, `scripts/backup-storage.sh`):
  `eventos-homolog-storage-20261130-002150.tar.gz` (178 bytes;
  `.sha256` validado;
  `739561974264dd475b50be793b0200b9a13fdf20748ed2410645359dfd88f477`).
- Critério de aborto do ensaio: qualquer falha de checksum, de frescor, de
  healthcheck ou de migration aborta a promoção e mantém a N-1; ausência de
  backup de banco ou storage bloqueia o boot.
- Cenários executados e resultado real:
  - `sh -n docker/entrypoint.sh` → exit `0`.
  - backups reais de banco e storage (gerados pelos scripts oficiais) → `banco:
    backup validado`, `storage: backup validado`, `executando migrations`,
    `Nothing to migrate`, 27 tabelas presentes e `iniciando php-fpm`
    (exit `0`).
  - sem backup → exit `1`, `migration bloqueada ... nenhum backup de banco`,
    `migrate` não executado.
  - apenas backup de banco → exit `1`, `migration bloqueada ... nenhum backup
    de storage`.
  - checksum adulterado → exit `1`, `checksum SHA-256 não confere`.
  - backup com 3 dias e limite de 24h → exit `1`, `tem mais de 24h`.
  - `MIGRATION_REQUIRE_BACKUP=false` sem backup → `gate de backup desabilitado`,
    migration e `php-fpm` iniciados.
  - rollback por tag para `eventos-app:php85` sobre o schema do canário →
    migrations sem alteração destrutiva e `php-fpm` iniciado (N-1 compatível,
    pois os drops do Google não compõem este release).
- Resultado: gate e runbook exercitados com sucesso; promoção do ensaio
  aprovada condicionada à repetição do restore real e ao registro na janela da
  infraestrutura.

---

## 13. Troubleshooting

| Sintoma | Verificação | Ação |
|---|---|---|
| `wait-for-db` falha | `getent hosts DB_HOST`; firewall; credenciais | Solicitar DNS/liberacao à infra; conferir variáveis no Portainer. |
| `502 Bad Gateway` no NPM | `docker compose ps`; logs de `app` e `web` | Verificar se `app` está healthy e se o alias `eventos-<env>-web` existe. |
| Healthcheck falha | `make health`; logs de `app` | Ver migrations, `APP_KEY`, banco e permissões de storage. |
| `419 Page Expired` | `APP_URL`, `FORCE_HTTPS`, `SESSION_SECURE_COOKIE`, `X-Forwarded-*` | Conferir TLS/HSTS no NPM e `TrustProxies`. |
| Upload falha | limite do nginx/NPM/PHP | Ajustar `client_max_body_size` e `upload_max_filesize`; rebuild da imagem se necessário. |
| Permissão em storage | dono do volume | Recriar o volume ou ajustar ownership para `www-data`; não use bind mount. |
| Worker não processa | logs de `worker`; tabela `jobs`; `QUEUE_CONNECTION` | Garantir migrations e conexão; `php artisan queue:restart`. |
| Scheduler não importa | logs de `scheduler`; Replicado | Verificar `REPLICADO_*`, conectividade e logs. |
| Alerta da importação não aparece | canal `alerts`; `LOG_ALERT_CHANNELS` | Conferir se o canal existe em `config/logging.php` e se `LOG_SLACK_WEBHOOK_URL` está definido ao usar `slack`. |
| Migration falha | logs de `app` | Corrigir schema/credenciais; o entrypoint falha de propósito. |
| Imagem antiga em uso | tag `APP_VERSION` | Registrar e fixar a tag; redeploy no Portainer. |

---

## 14. Legado

Artefatos anteriores (compõe com MySQL local, bind mounts e entrypoints
separados) foram arquivados em
[`docs/deploy/_legacy/`](_legacy/README.md). Nada em `_legacy` faz parte do
contrato e nada deve ser implantado.

O antigo volume `eventos-mysql-data` não é o banco canônico. Se houver dados
apenas nele, siga o procedimento de migração descrito no README do legado.

---

## 15. O que é manual

- Criar stacks no Portainer.
- Configurar Proxy Hosts, TLS, HSTS, WebSocket e limites no NPM.
- Criar rede externa `web`, se necessário.
- Criar DNS, banco, usuário, permissões e backup central na infraestrutura.
- Configurar segredos no Portainer.
- Monitoramento e alertas.
- Janela e execução de cutover, se houver produção temporária.

---

## 16. Validação local

```bash
docker compose --env-file .env.example config
docker compose -f docker-compose.test.yml config
make prod-check
make headers-check
```

`make headers-check` valida os cabeçalhos de segurança do proxy local por
dentro da rede do Compose. Para validar o NPM, informe a URL pública:
`make headers-check HEADERS_CHECK_URL=https://homolog.<dominio>/`.

### 16.1 O que `make prod-check` valida

`make prod-check` executa `scripts/prod-check.sh` no host. Ele valida:

- o contrato da stack em `docker-compose.yml` e a presença dos artefatos
  canônicos;
- a propagação integral das variáveis de `.env.example` ao Compose, a
  obrigatoriedade de `APP_VERSION` imutável, os limites de recursos, a rotação
  de logs e as verificações de saúde por papel;
- o gate de restauração: recusa de backup sem checksum e captura de
  salvaguarda prévia em `scripts/restore-db.sh`;
- a política manual de backup sob demanda (`RRS-005`) e a exigência de
  reexpurgo/anonimização/DSAR pós-restore no playbook (§10.8);
- a ausência de segredos óbvios versionados;
- o registro de uso interno, o `NOTICE` e a coerência da declaração MIT;
- a matriz de dependências e o baseline de `--ignore-platform-reqs`;
- a versão de PHP declarada no `FROM` do `Dockerfile`, comparada ao runtime
  registrado na matriz, ao piso de `require.php` do `composer.json` e ao grafo
  travado via `composer why-not php <versão> --locked`;
- `composer check-platform-reqs --lock --no-dev` **somente** quando o PHP do
  host coincide com a versão do `FROM`; caso contrário, imprime `SKIP` com o
  motivo;
- `composer audit --locked --format=json` e exige justificativa na matriz para
  cada advisory ou pacote abandonado.

O runtime atual da imagem é PHP 8.4 (`Dockerfile`), e o framework travado no
lock é Laravel `v13.44.1` (salto `ETP-011`). O fechamento em PHP 8.5 é faseado
e documentado em [`docs/upgrade/README.md`](../upgrade/README.md).

### 16.2 O que `make prod-check` não valida

O próprio script imprime estes limites na seção **Limites declarados desta
verificação**:

- não gera SBOM nem mantém inventário de componentes;
- não executa SCA/SAST externos, secret scanning dedicado ou análise de código
  além do `composer audit`;
- não constrói a imagem Docker, não executa `make test` e não comprova a
  compatibilidade real das extensões fora do runtime do `Dockerfile`.

A validação de plataforma no runtime exige um host (ou container) com a mesma
versão de PHP do `FROM`; fora disso, o check é declaradamente pulado.

Buscas de contrato:

```bash
grep -nE '^[[:space:]]*ports:' docker-compose.yml
grep -nE '^[[:space:]]*env_file:' docker-compose.yml
grep -nE '^[[:space:]]*container_name:' docker-compose.yml
grep -nE '^[[:space:]]*(db|mysql|mariadb|postgres|postgresql):' docker-compose.yml
grep -nE 'image:.*(mysql|mariadb|postgres|postgresql)' docker-compose.yml
grep -nE 'DB_HOST:.*(db|mysql|mariadb|postgres|postgresql|localhost)' docker-compose.yml
```

Todas devem retornar vazio (exceto as que verificam presença de artefatos).
