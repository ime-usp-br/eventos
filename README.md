# Eventos IME

Sistema web do IME-USP para divulgação de eventos e de defesas, inscrição
pública em eventos, importação de defesas do Replicado USP, notificações por
e-mail, API pública somente de leitura e painéis de TV.

## Stack real

| Item | Valor atual | Evidência |
|---|---|---|
| Runtime PHP | `php:8.4-fpm-bookworm` | `Dockerfile` (`FROM`) |
| Framework | Laravel `v13.44.1` (salto `ETP-011`) | `composer.lock` |
| Banco | MySQL externo por domínio (dev/homologação/produção) | `docker-compose.yml`, `docs/deploy/README.md` |
| Deploy | Portainer + Nginx Proxy Manager | `docs/deploy/README.md` |
| Testes | PHPUnit 12.5 em stack Docker isolada com MySQL 8.0 efêmero | `phpunit.xml`, `docker-compose.test.yml` |

O código está na linha do salto `ETP-011`, com PHP 8.4 e Laravel 13.44.1. O
fechamento em PHP 8.5 (`ETP-013`) continua planejado e documentado em
[`docs/upgrade/README.md`](docs/upgrade/README.md); este repositório não
declara a atualização final concluída.

Não há pipeline de CI/CD, SCA ou SAST no repositório. Testes e verificações são
executados manualmente pelos alvos do `Makefile`; não existem badges de build.

## Requisitos

- Docker Engine com Docker Compose v2.
- `make` e `sh`.
- Composer e PHP no host apenas para os alvos que os exigem (`prod-check`,
  `deps-baseline`); a aplicação e a suíte rodam em containers.

## Desenvolvimento e operação

O deploy real é feito pelo Portainer. O `Makefile` padroniza as operações locais:

```sh
make help        # lista os alvos
make config      # valida docker compose config (deploy e teste)
make up          # sobe a stack local (build + up -d)
make migrate     # executa migrations no container app
make health      # valida o healthcheck HTTP real
make backup-db   # backup do banco com checksum
make restore-db FILE=backups/<arquivo>.sql.gz
```

O contrato de deploy, as variáveis de ambiente, o Portainer, o Nginx Proxy
Manager, o banco externo e os runbooks de backup/restore estão em
[`docs/deploy/README.md`](docs/deploy/README.md).

## Testes

A suíte roda em uma stack Docker isolada definida em
[`docker-compose.test.yml`](docker-compose.test.yml), sob o projeto Compose
`eventos-test`. Ela não reutiliza o banco de dev, homologação ou produção: sobe
um MySQL 8.0 efêmero (volume `tmpfs`), aplica as migrations e executa o PHPUnit
da aplicação dentro do container `app` (`vendor/bin/phpunit`).

```sh
make test
```

O comando sobe a stack de teste com `--abort-on-container-exit`, coleta o
código de saída do container `app` e remove os volumes ao final. A execução
direta do PHPUnit fora do container não é suportada, porque a suíte espera o
MySQL efêmero fornecido pela stack de teste.

### Testes E2E de navegador (Playwright)

A suíte E2E roda contra a aplicação HTTP real (nginx + php-fpm) em uma stack
descartável definida em [`docker-compose.e2e.yml`](docker-compose.e2e.yml),
com MySQL efêmero, Mailpit e um runner Playwright:

```sh
make test-e2e            # sobe a stack, recria o banco, executa e derruba
E2E_KEEP_STACK=1 make test-e2e   # mantém os containers de pé para debug
```

O conftest recria o schema e aplica o
[`E2eSeeder`](database/seeders/E2eSeeder.php) via `php artisan` no serviço
`app`. A autenticação usa a rota `/loginlocal` da `senhaunica-socialite`
(e-mail/senha), evitando dependência do OAuth real da USP; usuários e evento
público semeados estão documentados no próprio seeder. Screenshots e texto da
página de cenários que falham vão para `e2e/artifacts/defects/`. Nada aqui
depende de SMTP externo, Replicado ou rede "web" de produção.

## Prontidão (`make prod-check`)

```sh
make prod-check
```

O alvo executa [`scripts/prod-check.sh`](scripts/prod-check.sh), que valida o
contrato de deploy (Compose, artefatos, segredos óbvios, licença e matriz de
dependências), a versão de PHP declarada no `Dockerfile`, a coerência dessa
versão com a matriz de upgrade e, quando o PHP do host for o mesmo do runtime,
`composer check-platform-reqs`. O gate de advisories usa
`composer audit --locked --format=json`.

O script declara explicitamente o que **não** valida: não gera SBOM, não executa
SCA/SAST externos, não substitui o build da imagem e não executa `make test`.
A ausência de cada verificação é impressa na saída do comando; consulte também
[`docs/deploy/README.md`](docs/deploy/README.md).

## Uso interno e licenciamento

Este sistema é mantido exclusivamente para **uso interno** no IME-USP e não é
distribuído. A declaração MIT do `composer.json` convive com dependências GPL;
qualquer distribuição ou oferta como serviço exige parecer jurídico e nova
deliberação formal.

Consulte o registro oficial em
[`docs/governance/licenca-e-uso-interno.md`](docs/governance/licenca-e-uso-interno.md)
e o arquivo [`NOTICE`](NOTICE) antes de qualquer publicação.

## Documentação

- [`docs/deploy/README.md`](docs/deploy/README.md) — contrato de deploy e operação.
- [`docs/upgrade/README.md`](docs/upgrade/README.md) — atualização para Laravel 13 / PHP 8.5.
- [`docs/governance/licenca-e-uso-interno.md`](docs/governance/licenca-e-uso-interno.md) — uso interno e licença.
- [`docs/governance/bibliotecas-usp.md`](docs/governance/bibliotecas-usp.md) — pinagem das bibliotecas USP.
