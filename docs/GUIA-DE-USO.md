# Guia de Uso — Eventos IME

- **Ciclo de referência:** 02
- **Data de revisão:** 2026-12-14
- **Runtime:** PHP 8.5 e Laravel 13, em containers Docker
- **Normativa vinculada:** `INV-001`, `INV-002`, `INV-003`, `DTC-016`, `CTN-034`

Este guia reúne os playbooks operacionais do Eventos IME. Ele assume os alvos do
[`Makefile`](../Makefile) e os scripts reais em `scripts/`. Para detalhes de
deploy e variáveis, consulte [`deploy/README.md`](deploy/README.md).

> **Regra de ouro:** valores reais de ambiente ficam no Portainer. O repositório
> versiona apenas `.env.example`. Nunca grave segredos em arquivos versionados.

## Playbook 0 — Preparação do ambiente

Pré-requisitos: Docker Engine com Compose v2, `make` e `sh`. Composer e PHP no
host só são necessários para `make prod-check` e `make deps-baseline`.

```sh
make help          # lista os alvos disponíveis
make config        # valida docker compose config (deploy e teste)
```

Leia `.env.example` para conhecer o contrato de variáveis. Não crie
`.env.dev`, `.env.homolog` ou `.env.prod` no repositório.

## Playbook 1 — Desenvolvimento local

```sh
make up            # sobe a stack (build + up -d)
make migrate       # aplica migrations no serviço app
make seed          # somente dev/homologação
make logs SERVICE=app
make ps
make health        # valida o healthcheck HTTP real
```

A stack local usa `docker-compose.yml` e o projeto Compose `eventos-local`.

## Playbook 2 — Testes

```sh
make test          # PHPUnit 12.5 na stack Docker isolada
make test-e2e      # Playwright contra a aplicação HTTP real
```

- `make test` sobe `docker-compose.test.yml` (MySQL 8.0 efêmero em `tmpfs`),
  aplica migrations e executa o PHPUnit no container `app`, com
  `--abort-on-container-exit` e coleta do código de saída.
- A execução direta do PHPUnit fora do container **não** é suportada.
- `make test-e2e` usa `docker-compose.e2e.yml` com Mailpit e runner Playwright;
  `E2E_KEEP_STACK=1 make test-e2e` mantém a stack para depuração.

## Playbook 3 — Deploy e operação

O deploy real é feito pelo Portainer; o NPM é o único ponto de exposição
HTTP/TLS. O contrato completo, as variáveis por ambiente e os runbooks estão em
[`deploy/README.md`](deploy/README.md).

```sh
make headers-check  # valida CSP/HSTS e cabeçalhos do proxy
make health         # valida disponibilidade
```

Migrations em homologação/produção passam pelo gate de backup do entrypoint
(`MIGRATION_REQUIRE_BACKUP`, `MIGRATION_REQUIRE_STORAGE_BACKUP`).

## Playbook 4 — Backup e restore

```sh
make backup-db
make restore-db FILE=backups/<arquivo>.sql.gz
make backup-storage
make restore-storage FILE=backups/<arquivo>.tar.gz DEST=/tmp/eventos-restore
```

Os scripts não imprimem senha nem connection string completa. Restauração exige
checksum e salvaguarda prévia; em produção, a sobreposição exige confirmação
explícita (`CONFIRM_PROD=1`).

## Playbook 5 — Upgrade e verificação de prontidão

```sh
make prod-check     # contrato de deploy, licença, runtime e advisories
make deps-baseline  # evidência de dependências do upgrade
```

O programa faseado de atualização está em [`upgrade/README.md`](upgrade/README.md)
e na [`upgrade/matriz-dependencias.md`](upgrade/matriz-dependencias.md). O
runtime real é PHP 8.5 e Laravel 13; etapas ainda pendentes não são declaradas
concluídas sem evidência.

## Playbook 6 — Acessibilidade e E2E

- Checklist e dívida: [`acessibilidade/checklist-ctn-016.md`](acessibilidade/checklist-ctn-016.md)
  e [`acessibilidade/divida-e-prazos.md`](acessibilidade/divida-e-prazos.md).
- A suíte E2E cobre fluxos reais e acessibilidade; screenshots e texto de falhas
  vão para `e2e/artifacts/defects/` (não versionado).

## Playbook 7 — Incidentes e rollback

1. Diagnostique com `make ps`, `make logs SERVICE=app` e `make health`.
2. Verifique o healthcheck e os cabeçalhos (`make headers-check`).
3. Em falha de migration, use o backup recente e o runbook de restore.
4. Rollback de imagem: mantenha a versão N-1 retida no Portainer (tag imutável).
5. Registre a causa e a ação; incidentes de privacidade seguem
   [`governance/retencao-e-dsar.md`](governance/retencao-e-dsar.md).

## Playbook 8 — Governança documental

- A porta de entrada é [`README.md`](README.md).
- O rito de decisão está em [`DOUTRINA-NORMATIVA.md`](DOUTRINA-NORMATIVA.md).
- Antes de concluir uma etapa documental:

```sh
make prod-check
make verify-scope
make test
```

`make verify-scope` executa a varredura de dados pessoais e credenciais em toda a
documentação versionada e confere links e artefatos derivados.

## Erros comuns

| Sintoma | Causa provável | Ação segura |
|---|---|---|
| `APP_VERSION é obrigatória` | Compose sem tag de imagem | Defina uma tag imutável no Portainer |
| `DB_HOST` inválido | Aponta para serviço/localhost | Use o domínio do banco externo do ambiente |
| `make test` falha ao conectar | Stack de teste não subiu | Verifique Docker e `docker-compose.test.yml` |
| `composer audit` reprovado | Advisory de segurança | Avalie a dependência; não force a instalação |
| Link quebrado na doc | Referência a diretório ignorado | Corrija; não linke `docs/auditoria/` |
| Airlock acusa PII | Dado pessoal ou credencial no texto | Substitua por placeholder |

## Como atualizar

Atualize este guia quando mudar um alvo do `Makefile`, um script de operação ou
um contrato de deploy. Rode `make verify-scope` depois.

## Fontes

- `Makefile`, `scripts/`, `docker-compose.yml`, `docker-compose.test.yml`,
  `docker-compose.e2e.yml`, `.env.example`
- `docs/deploy/README.md`, `docs/upgrade/README.md`,
  `docs/governance/retencao-e-dsar.md`,
  `docs/acessibilidade/checklist-ctn-016.md`
