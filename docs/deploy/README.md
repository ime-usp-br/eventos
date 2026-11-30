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
| `TZ` | sim | `America/Sao_Paulo` | `America/Sao_Paulo` | `America/Sao_Paulo` | não | Fuso do runtime. |
| `WEB_PORT` | sim | `80` | `80` | `80` | não | Porta interna do nginx; o NPM aponta para ela. |
| `APP_VERSION` | não | tag da imagem | tag da imagem | tag da imagem | não | Registre a tag implantada. |
| `APP_STORAGE` | não | `/var/www/storage/app` | idem | idem | não | Caminho interno do storage. |
| `LOG_CHANNEL` | sim | `stderr` | `stderr` | `stderr` | não | Logs em stdout/stderr. |
| `LOG_LEVEL` | não | `debug` | `warning` | `warning` | não | Ajuste conforme operação. |
| `DB_CONNECTION` | sim | `mysql` | `mysql` | `mysql` | não | `mysql`/`mariadb` ou `pgsql`. |
| `DB_HOST` | sim | `db-dev.<dominio>` | `db-homolog.<dominio>` | `db.<dominio>` | não | **Domínio**, nunca `db`/serviço/localhost. |
| `DB_PORT` | sim | `3306` | `3306` | `3306` | não | Porta do banco externo. |
| `DB_DATABASE` | sim | `eventos_dev` | `eventos_homolog` | `eventos_prod` | não | Nome fornecido pela infra. |
| `DB_USERNAME` | sim | usuário do projeto | usuário do projeto | usuário do projeto | não | Fornecido pela infra. |
| `DB_PASSWORD` | sim | segredo | segredo | segredo | **sim** | Fornecido pela infra. |
| `DATABASE_URL` | não | vazio | vazio | vazio | **sim** | Se usado, tem precedência sobre `DB_*`. |
| `BROADCAST_DRIVER` | não | `log` | `log` | `log` | não | — |
| `CACHE_DRIVER` | não | `file` | `file` | `file` | não | — |
| `FILESYSTEM_DRIVER` | não | `local` | `local` | `local` | não | — |
| `QUEUE_CONNECTION` | sim | `database` | `database` | `database` | não | Worker usa a mesma conexão. |
| `SESSION_DRIVER` | não | `file` | `file` | `file` | não | — |
| `SESSION_LIFETIME` | não | `120` | `120` | `120` | não | Minutos. |
| `SESSION_SECURE_COOKIE` | sim | `true` | `true` | `true` | não | TLS no NPM. |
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
| `GOOGLE_CLIENT_SECRET` | não | caminho do JSON | idem | idem | não | Caminho dentro do container, não o conteúdo. |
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
| `RUN_MIGRATIONS` | sim | `true` | `true` | `true` | não | Só o papel `web` executa. |
| `RUN_SEEDERS` | sim | `true` | `false` | `false` | não | Bloqueado em `prod` pelo entrypoint. |
| `WARM_CACHE` | sim | `false` | `true` | `true` | não | Aquece eventos/views. |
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
- Habilitar HSTS quando o domínio estiver estável.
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

O serviço `web` tem healthcheck no endpoint real da aplicação (`/`), com
`start_period` de 120s para acomodar migrations.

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

- valida existência, extensão (`.sql`/`.sql.gz`) e checksum quando disponível;
- avisa que a operação é destrutiva;
- exige confirmação digitada (`RESTORE`);
- em produção, exige também `--confirm-prod` e a frase `RESTORE-PROD`;
- não apaga o backup após o restore.

Exemplo em produção:

```bash
make restore-db \
  CONFIRM_PROD=1 \
  FILE=backups/eventos-prod-eventos_prod-20260101-120000.sql.gz
```

### 10.4 Retenção, RPO e RTO

- Retenção do projeto (banco e storage): `BACKUP_RETENTION_DAYS` (padrão `7`).
- RPO/RTO propostos: RPO de até 24h e RTO de até 4h, **a confirmar com a
  infraestrutura**. O backup do projeto **complementa** o backup central da
  infra; não o substitui.
- Teste de restore: trimestralmente, em ambiente de teste/homologação, com um
  backup recente, seguido de smoke test e validação de contagens. Registre data,
  arquivo, checksum e responsável.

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
```

### 16.1 O que `make prod-check` valida

`make prod-check` executa `scripts/prod-check.sh` no host. Ele valida:

- o contrato da stack em `docker-compose.yml` e a presença dos artefatos
  canônicos;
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
