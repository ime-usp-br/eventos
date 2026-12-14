# Matriz de dependências e baseline do upgrade — Laravel 13 / PHP 8.5

- **Etapa:** `ETP-013` — PHP 8.5 final e verificação de plataforma fail-closed (baseline de dependências herdado da `ETP-011`)
- **Ciclo:** 01
- **Fonte do baseline:** `composer.json`, `composer.lock`, `Dockerfile`, `docker/php/*` e `docker/freetds.conf` no estado do repositório após a execução de `ETP-013`.
- **Normativa aplicada:** `RGN-001`, `RGN-002`, `DTC-001`, `CTN-001`, `CTN-002`, `INV-001`, `INV-002`.
- **Limite de governança:** `DOS-016` continua **sem homologação**. Esta matriz é evidência técnica do fechamento de `ETP-013`; não substitui a homologação formal nem autoriza substituições fora do que `RGN-002` define. O escopo efetivo do ciclo e a comprovação da exclusão de `DOS-016`/`DOS-029` estão em `docs/upgrade/escopo-e-exclusoes.md` e são verificados por `make verify-scope` (`ETP-034`).

## Baseline de runtime e framework

| Item | Valor atual | Evidência |
|---|---|---|
| PHP declarado no manifesto | `^8.5` | `composer.json` (`require.php`) |
| Plataforma de resolução do Composer | `8.5.13` | `composer.json` (`config.platform.php`) e `composer.lock` (`platform-overrides`) |
| Runtime da imagem | `php:8.5-fpm-bookworm` (`8.5.13`) | `Dockerfile` (`FROM`); `php -v` na imagem `eventos-app:php85` |
| PHP do ambiente de execução desta matriz | `8.4.27 (cli)` no host; `8.5.13` na imagem de teste | `php -v` e `make test` |
| Framework travado no lock | `laravel/framework v13.46.0` | `composer.lock` |
| Linha do salto (`ETP-011`) | Laravel 13.44.1, esqueleto 11+ (`bootstrap/app.php`, `bootstrap/providers.php`, `routes/console.php`) | `composer.json`, `composer.lock`, `Dockerfile`, `bootstrap/app.php` |
| Alvo final | PHP 8.5 + Laravel 13 | `INV-001`, `RGN-001` |
| Linha intermediária condicional de PHP | PHP 8.4 foi usada apenas como etapa de separação e não é destino | `DTC-001` |

`CTN-001` exige linha de base por salto. A `ETP-011` fechou o salto para Laravel 13 com a última patch disponível (`v13.44.1`). A `ETP-012` validou a matriz de extensões no runtime `php:8.4-fpm-bookworm` (`8.4.28`), incluindo `pdo_dblib`/FreeTDS, e adicionou guarda fail-closed no build. A `ETP-013` promove o manifesto, a plataforma do Composer e o runtime para PHP 8.5 (`8.5.13`), revalida as mesmas 10 extensões nessa linha e torna o build fail-closed com `composer check-platform-reqs` no runtime real, sem nenhum uso de `--ignore-platform-reqs` (`DTC-001`, `INV-001`).

## Matriz de dependências diretas

Legenda das decisões: **Atualizar** = manter o mesmo fornecedor e subir para a última patch da major compatível; **Substituir/Remover** = eliminar dependência abandonada ou sem major compatível, usando recurso nativo do framework ou substituto mantido; **Congelar** = fixar referência determinística sem declarar compatibilidade. **Atualizado em ETP-011** indica o valor efetivamente resolvido no lock desta etapa.

| Dependência | Versão atual (lock ETP-011) | Bloqueio para Laravel 13 / PHP 8.5 | Versão-alvo (última patch da major compatível) | Patch de segurança | Decisão de substituição |
|---|---|---|---|---|---|
| `cviebrock/eloquent-sluggable` | `13.0.2` (Atualizado em ETP-011) | Nenhum: major 13 aceita `illuminate/* ^13.0`. | `13.0.2` (major 13) | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído. |
| `fruitcake/laravel-cors` | **Removido em ETP-010** | Pacote abandonado; sem major com Laravel 13. | **Remover** (CORS nativo via `Illuminate\Http\Middleware\HandleCors`). | Sem advisory direto. | **Substituir/Remover** concluído; não reaparece no lock. |
| `google/apiclient` | `v2.20.1` | Nenhum bloqueio de `illuminate/*`; aceita `guzzle ^7.8.2\|^8.0`. | **Remover** (integração Google descontinuada) | Sem advisory no `composer audit --locked` atual. | **Substituir/Remover** concluído em `ETP-017`; não reaparece no lock. |
| `guzzlehttp/guzzle` | `7.18.0` | PHP 8.5 aceito; Laravel 13 aceita `^7.8.2\|^8.0`. | `7.18.0` (última patch da major 7) | Advisories atuais corrigidos em `7.17.4`/`7.17.1`; `7.18.0` está acima de todos. | **Atualizar** concluído; major 8 fica fora deste salto. |
| `laravel/framework` | `v13.46.0` | Nenhum bloqueio: framework na major 13 exige PHP `^8.3` e resolve com PHP 8.4. | `v13.46.0` (última patch da major 13) | Sem advisory no `composer audit --locked` atual (corrigidos em `13.46.0`/`13.45.0`). | **Atualizar** concluído. |
| `laravel/sanctum` | `v4.5.0` (Atualizado em ETP-011) | Nenhum: major 4 aceita `illuminate/* ^12.0\|^13.0`. | `v4.5.0` | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído. |
| `laravel/tinker` | `v3.2.0` (Atualizado em ETP-011) | Nenhum: major 3 aceita `illuminate/* ^12.0\|^13.0`. | `v3.2.0` | Advisory transitivo `psy/psysh` CVE-2026-25129 corrigido pela exigência `^0.12.19`; audit atual sem advisory. | **Atualizar** concluído. |
| `uspdev/laravel-usp-theme` | `2022.11.28` (commit `ea1b3df…`) | Fork sem tag; compatibilidade com Laravel 13 não declarada pelo upstream. | Referência determinística do fork congelado (`ETP-007`); **não declarar “corrigido”**. | Sem advisory no `composer audit --locked` atual. | **Congelar** o fork (risco `RRS-001`); sem substituição upstream nesta etapa. |
| `uspdev/replicado` | `1.28.9` | Nenhum: aceita `illuminate/collections ^8` a `^13`. | `1.28.9` (major 1) | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído; mantém owner e revisão trimestral de `ETP-006`. |
| `uspdev/senhaunica-socialite` | `4.5.13` | Nenhum bloqueio direto: aceita `socialite ^5`, `socialiteproviders/manager ^3\|^4` e `spatie/laravel-permission ^4` a `^8`. | `4.5.13` (major 4) com transitivos atualizados | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído; transitivos revalidados no lock (`socialite v5.33.0`, `manager 4.10.0`, `spatie/laravel-permission 8.5.1`). |
| `facade/ignition` | **Removido em ETP-010** | Exige `illuminate/support ^7.0\|^8.0`; sem major com Laravel 13. | **Remover**; substituído por `spatie/laravel-ignition`. | Sem advisory no audit atual. | **Substituir/Remover** concluído. |
| `spatie/laravel-ignition` | `2.13.0` (Atualizado em ETP-011) | Nenhum: major 2.13 aceita `illuminate/support ^10\|^11\|^12\|^13`. | `2.13.0` | Sem advisory no audit atual. | **Atualizar** concluído. |
| `fakerphp/faker` | `v1.24.1` | Sem restrição de `illuminate/*`. | `v1.24.1` (major 1) | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído. |
| `laravel/sail` | `v1.71.0` (Atualizado em ETP-011) | Nenhum: major 1.71 aceita `^12.0\|^13.0`. | `v1.71.0` | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído. |
| `mockery/mockery` | `1.6.15` | Sem restrição de `illuminate/*`. | `1.6.15` (major 1) | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído. |
| `nunomaduro/collision` | `v8.9.6` (Atualizado em ETP-011) | Nenhum: major 8 aceita `symfony/console ^7.4\|^8.1`. | `v8.9.6` | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído. |
| `phpunit/phpunit` | `12.5.45` (Atualizado em ETP-011) | Nenhum: major 12 aceita PHP 8.4/8.5 e o esqueleto Laravel 13. | `12.5.45` (major 12) | CVE-2026-24765 corrigido nas linhas 9.6.33+ e seguintes; `12.5.45` está acima do limite afetado. | **Atualizar** concluído. |

### Transitivos relevantes atualizados pelo salto

| Dependência | Versão no lock | Papel | Evidência |
|---|---|---|---|
| `spatie/laravel-permission` | `8.5.1` | Autorização de papéis usada por `senhaunica` e `Gate::before`. | `composer show spatie/laravel-permission`; suíte P1 verde. |
| `laravel/socialite` | `v5.33.0` | Login Senha Única. | `composer show laravel/socialite`; rotas Senha Única carregadas. |
| `socialiteproviders/manager` | `4.10.0` | Provider OAuth1 da Senha Única. | `composer show socialiteproviders/manager`. |
| `kyslik/column-sortable` | `8.2.0` | Ordenação usada pelas telas de listagem. | `composer show kyslik/column-sortable`. |
| `doctrine/dbal` | `4.6.0` | Introspecção de schema exigida por `senhaunica`. | `composer show doctrine/dbal`. |
| `nesbot/carbon` | `3.15.2` | Datas do framework e domínio. | `composer show nesbot/carbon`. |
| `symfony/*` | `v8.2.1` (componentes principais) | HTTP, console, mailer, routing e mime. | `composer audit --locked` sem advisory. |

## Pinagem e ownership das bibliotecas USP

A `ETP-006` fixou as bibliotecas institucionais em tags exatas; a `ETP-011` manteve as tags e atualizou os transitivos compatíveis com Laravel 13. O registro de owner, revisão trimestral e acompanhamento de advisories está em `docs/governance/bibliotecas-usp.md`.

| Biblioteca | Tag resolvida | Constraint | Commit no lock | Owner | Última revisão | Próxima revisão |
|---|---|---|---|---|---|---|
| `uspdev/replicado` | `1.28.9` | `>=1.28.9 <1.28.10` | `aac9710f830fe2e58ccd0e720891a48ee5510378` | Equipe de Desenvolvimento do Eventos IME | 2026-11-29 | 2027-02-28 |
| `uspdev/senhaunica-socialite` | `4.5.13` | `>=4.5.13 <4.5.14` | `993e9fc71b39f7d3760edf9207bcb7f6f2b0f19c` | Equipe de Desenvolvimento do Eventos IME | 2026-11-29 | 2027-02-28 |

O tema `uspdev/laravel-usp-theme` permanece congelado em `2022.11.28`; o congelamento determinístico é critério de `ETP-007` e não é alterado nesta etapa.

### Baseline legível pelo gate

Bloco consumido por `scripts/prod-check.sh`. Formato: `dependencia|versao_alvo|decisao`. O gate falha se uma dependência direta do `composer.json` não tiver linha aqui ou se a versão-alvo/decisão estiver vazia.

```text
cviebrock/eloquent-sluggable|13.0.2|Atualizado em ETP-011
fruitcake/laravel-cors|Removido|Substituído pelo CORS nativo em ETP-010
google/apiclient|Removido|Removido em ETP-017
guzzlehttp/guzzle|7.18.0|Atualizado
laravel/framework|v13.46.0|Atualizado
laravel/sanctum|v4.5.0|Atualizado em ETP-011
laravel/tinker|v3.2.0|Atualizado em ETP-011
uspdev/laravel-usp-theme|2022.11.28 congelado (ETP-007)|Congelar fork; não declarar corrigido
uspdev/replicado|1.28.9|Atualizado em ETP-011
uspdev/senhaunica-socialite|4.5.13|Atualizado em ETP-011; transitivos revalidados
facade/ignition|Removido|Substituído por spatie/laravel-ignition
spatie/laravel-ignition|2.13.0|Atualizado em ETP-011
fakerphp/faker|v1.24.1|Atualizado em ETP-011
laravel/sail|v1.71.0|Atualizado em ETP-011
mockery/mockery|1.6.15|Atualizado em ETP-011
nunomaduro/collision|v8.9.6|Atualizado em ETP-011
phpunit/phpunit|12.5.45|Atualizado em ETP-011
```

### Plataforma PHP

| Item | Atual (ETP-013) | Bloqueio | Alvo | Decisão |
|---|---|---|---|---|
| `php` | `^8.5`; plataforma `8.5.13`; runtime `php:8.5-fpm-bookworm` (`8.5.13`) | Nenhum no grafo travado; `composer prohibits php 8.5` retorna exit `0`. | `8.5` (alvo final) | `ETP-012` usou 8.4 apenas como etapa de separação; `ETP-013` fecha PHP 8.5 com `composer check-platform-reqs` fail-closed no build (`DTC-001`, `INV-001`). |

## Matriz de extensões do runtime PHP 8.5 (ETP-013)

Validação executada na imagem construída por `docker build -t eventos-app:php85 .` a partir de `FROM php:8.5-fpm-bookworm`. O runtime reporta **PHP 8.5.13 (cli)**. Cada extensão foi conferida com `php -m`/`extension_loaded()` dentro da imagem; o build falha se alguma delas não carregar (guarda fail-closed em `Dockerfile`, imediatamente após `install-php-extensions`) e executa `composer check-platform-reqs` no runtime real antes de remover o Composer da imagem final.

| Extensão | Uso no projeto | Origem da instalação | Status em PHP 8.5 | Evidência |
|---|---|---|---|---|
| `pdo_mysql` | Banco principal do projeto (MySQL/MariaDB externo) | `install-php-extensions` | Presente | `php -m` na imagem `eventos-app:php85` |
| `pdo_pgsql` | Suporte aos scripts de banco (cliente/consultas PostgreSQL) | `install-php-extensions` | Presente | `php -m` |
| `pdo_dblib` | Replicado USP via FreeTDS (`uspdev/replicado`) | `install-php-extensions` (compila FreeTDS) + `docker/freetds.conf` | Presente | `extension_loaded('pdo_dblib') === true` |
| `mbstring` | Strings UTF-8 e validação | `install-php-extensions` | Presente | `php -m` |
| `exif` | Metadados de imagens do acervo/TV | `install-php-extensions` | Presente | `php -m` |
| `pcntl` | `queue:work`/`schedule:work` (sinais de worker) | `install-php-extensions` | Presente | `php -m` |
| `bcmath` | Cálculos decimais | `install-php-extensions` | Presente | `php -m` |
| `zip` | Importação/exportação e Composer | `install-php-extensions` | Presente | `php -m` |
| `intl` | Formatação/locale | `install-php-extensions` | Presente | `php -m` |
| `gd` | Geração/redimensionamento de imagens da TV | `install-php-extensions` | Presente | `php -m` |

### Por que PHP 8.4 foi etapa intermediária e PHP 8.5 é o destino

- **8.4 foi a etapa de separação (`DTC-001`), não o destino.** A `ETP-012` isolou a variável "framework novo + grafo novo" da variável "runtime 8.5 + extensões 8.5", validando as 10 extensões no runtime `php:8.4-fpm-bookworm` (`8.4.28`). A `ETP-013` revalida a mesma matriz no runtime final `php:8.5-fpm-bookworm` (`8.5.13`) e promove manifesto, plataforma do Composer e lock (`^8.5` / `8.5.13`).
- **8.5 é o destino final (`INV-001`).** O runtime final, a plataforma de resolução e `require.php` estão em PHP 8.5; `laravel/framework` permanece na major 13 (`v13.46.0`). A conclusão não é declarada sem `php -v` 8.5 e Laravel 13.
- **Controles preservados.** `pdo_dblib`/FreeTDS não foi removido nem substituído; a verificação de plataforma não é desligada em nenhum estágio (o estágio `vendor` instala `pdo_dblib` e o build final executa `composer check-platform-reqs`); `prod-check` passou a exigir zero ocorrências de desligamento de plataforma.

## Bloqueios remanescentes para Laravel 13 / PHP 8.5

Após `ETP-011`, não há bloqueio de dependência direta ou transitiva para Laravel 13 nem para PHP 8.5 no grafo travado:

- `composer why-not laravel/framework 13.*` retorna exit `0`.
- `composer prohibits php 8.5` retorna exit `0`.
- `composer audit --locked` retorna exit `0` sem advisory e sem pacote abandonado.

O comando literal `composer why-not laravel/framework 13` resolve a restrição `13` para `v13.0.0` e compara com as versões transitivas atuais (`brick/math 1.0.0` e `guzzlehttp/uri-template v2.0.1`), que só passaram a ser aceitas nas patches seguintes do framework. A verificação normativa do salto é a linha `13.*`/versão instalada; não há bloqueio ao Laravel 13 instalado.

| Pacote | Versão na ETP-011 | Bloqueio para Laravel 13 | Alvo | Etapa corretiva |
|---|---|---|---|---|
| `laravel/framework` | `v13.44.1` | Nenhum. | `v13.44.1` | — |
| `spatie/laravel-permission` | `8.5.1` | Nenhum. | `8.5.1` | — |
| `laravel/socialite` | `v5.33.0` | Nenhum. | `v5.33.0` | — |
| `socialiteproviders/manager` | `4.10.0` | Nenhum. | `4.10.0` | — |
| `kyslik/column-sortable` | `8.2.0` | Nenhum. | `8.2.0` | — |

## Evidência de baseline

Comandos obrigatórios das fichas de `ETP-011` a `ETP-013` (`CTN-001`, `CTN-002`, `CTN-003`, `CTN-008`), executados no host deste repositório e na stack de teste. As saídas integrais e os exit codes reais estão em `docs/auditoria/consolidado/execucao/ETP-011-volta-1-testes.log`, `.../ETP-012-volta-1-testes.log` e `.../ETP-013-volta-1-testes.log`.

### `docker build -t eventos-app:php85 .` (ETP-013)

- **Exit code:** `0`; `Successfully tagged eventos-app:php85`.
- **Leitura:** a imagem `FROM php:8.5-fpm-bookworm` (runtime `8.5.13`) constrói sem desligar a verificação de plataforma no estágio `vendor` (instala `pdo_dblib` e `zip`) e executa `composer check-platform-reqs` no runtime real antes de remover o Composer. Todas as exigências de plataforma (`php 8.5.13`, `ext-pdo_dblib 8.5.13`, `ext-mbstring`, `ext-openssl`, etc.) retornam `success`.
- **Evidência:** `docs/auditoria/consolidado/execucao/ETP-013-volta-1-testes.log`.

### `docker run --rm eventos-app:php85 php -v` (ETP-013)

- **Exit code:** `1` para o comando literal, pois o `ENTRYPOINT` de produção exige `DEPLOY_ENV`/`APP_KEY`.
- **Exit code:** `0` com `docker run --rm --entrypoint php eventos-app:php85 -v`; saída `PHP 8.5.13 (cli)`.

### `docker run --rm eventos-app:php85 php artisan about` (ETP-013)

- **Exit code:** `1` para o comando literal, pelo mesmo motivo do `ENTRYPOINT`.
- **Exit code:** `0` com `docker run --rm --entrypoint php eventos-app:php85 artisan about`; saída `Laravel Version 13.44.1`, `PHP Version 8.5.13`, Spatie Permissions `8.5.1`.

### `make test` (ETP-013)

- **Exit code:** `0`; `OK, but there were issues! Tests: 33, Assertions: 170, Deprecations: 1` em PHP `8.5.13` na stack `docker-compose.test.yml`. A única deprecação é `PDO::MYSQL_ATTR_SSL_CA` em `config/database.php:62`, fora do escopo desta etapa; não há falha nem erro e os fluxos P1/P2 permanecem verdes.

### `make prod-check` (ETP-013)

- **Exit code:** `0`; `prod-check: OK`, com `PASS: sem --ignore-platform-reqs nos artefatos de build` e runtime PHP `8.5` coerente com manifesto e lock.

### `! rg -n "ignore-platform-reqs" Dockerfile` (ETP-013)

- **Exit code:** `0` (nenhuma ocorrência no `Dockerfile`).

### `docker build -t eventos-app:php84 .` (ETP-012)

- **Exit code:** `0`; `Successfully tagged eventos-app:php84`.
- **Leitura:** a imagem `FROM php:8.4-fpm-bookworm` constrói com as 10 extensões e a guarda fail-closed de extensões. Evidência integral em `docs/auditoria/consolidado/execucao/ETP-012-volta-1-testes.log`.

### `docker run --rm --entrypoint php eventos-app:php84 -v` (ETP-012)

- **Exit code:** `0`; `PHP 8.4.28 (cli)`.
- **Leitura:** o `ENTRYPOINT` de produção exige `DEPLOY_ENV`/`APP_KEY`; por isso a inspeção de runtime usa `--entrypoint php` para não inicializar a aplicação. O comando literal da ficha sem `--entrypoint` retorna `DEPLOY_ENV inválido` (exit `1`), registrado no log de testes.

### `docker run --rm --entrypoint php eventos-app:php84 -m` (ETP-012)

- **Exit code:** `0`; `pdo_dblib` e `pdo_mysql` presentes, além de `pdo_pgsql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `zip`, `intl` e `gd`.

### `make test` (ETP-012)

- **Exit code:** `0`; suíte verde na stack `docker-compose.test.yml` com a imagem PHP 8.4 reconstruída.

### `composer show laravel/framework`

- **Exit code:** `0`.
- **Saída:** `versions : * v13.44.1`; `released : 2026-11-24`.

### `composer validate --strict`

- **Exit code:** `0`.
- **Saída:** `./composer.json is valid`.

### `composer audit --locked`

- **Exit code:** `0`.
- **Saída:** `No security vulnerability advisories found.`

### `composer why-not laravel/framework 13.*`

- **Exit code:** `0` (nenhum bloqueio à linha 13).
- **Leitura:** o framework instalado é `v13.44.1`; a restrição literal `13` (interpretada como `v13.0.0`) não é o critério de saída, pois patches posteriores ampliaram as constraints de `brick/math` e `guzzlehttp/uri-template`.

### `composer prohibits php 8.5`

- **Exit code:** `0` (nenhum pacote do lock recusa PHP 8.5).

### `php artisan about`

- **Exit code:** `0`; Laravel `13.44.1`, PHP `8.4.27` no host, Spatie Permissions `8.5.1`.
- **Leitura:** o console e o container de serviços inicializam com o esqueleto Laravel 13.

### `php artisan route:list`

- **Exit code:** `0`; `Showing [60] routes`.
- **Leitura:** rotas web, API, inscrição, defesas, TV e rotas do pacote Senha Única carregam pelo `bootstrap/app.php`.

### `make test`

- **Exit code:** `0`; `OK (33 tests, 170 assertions)` em PHP `8.4.28` na stack `docker-compose.test.yml`, com migrations MySQL aplicadas.
- **Leitura:** os fluxos P1/P2 da suíte de aceitação continuam verdes após o salto para Laravel 13; `ApiContractTest` preserva o contrato de `/api/defesas` e `/api/eventos` (`CTN-008`).

### `make prod-check`

- **Exit code:** `0`; `prod-check: OK`.
- **Leitura:** runtime PHP 8.4 coerente com o manifesto e o lock, sem advisory pendente, sem dependência abandonada e sem `--ignore-platform-reqs` fora do baseline transitório do estágio `vendor`.

## Exceções de auditoria justificadas

Nenhuma. O `composer audit --locked` não reporta advisory nem pacote abandonado; as exceções anteriores foram eliminadas pelos sucessivos saltos de patch. O saneamento vigente atualizou `guzzlehttp/guzzle` para `7.18.0`, `laravel/framework` para `v13.46.0` e `nesbot/carbon` para `3.15.2`, que cobrem todos os advisories reportados. Não há supressão de advisory nem exceção sem justificativa técnica.

## Linha de base e critério de saída

### Critério de entrada (gate para `ETP-013`)

1. `docs/upgrade/matriz-dependencias.md` e `docs/upgrade/README.md` existem e descrevem todas as dependências diretas.
2. `make prod-check` retorna exit `0`.
3. Nenhum uso de desligamento de verificação de plataforma nos artefatos de build (baseline zero; `prod-check` reprova qualquer ocorrência).
4. Todo pacote com advisory ou abandonado no `composer audit --locked` está registrado na seção **Exceções de auditoria justificadas** (atualmente vazia).
5. `DOS-016` continua sem homologação.
6. A `ETP-012` fechou a matriz de extensões em PHP 8.4 com status verde.

### Critério de saída por salto

| Salto | Critério de saída verde | Evidência obrigatória |
|---|---|---|
| `ETP-010` (linha intermediária) | Aplicação sobe em Laravel 10.50.5 / PHP 8.1 com rotas, middleware, CSRF, CORS, sessão, fila e console; suíte P1/P2 verde; bloqueios remanescentes documentados. **Status: verde.** | `composer validate --strict`, `php artisan route:list`, `php artisan about`, `make test`, `make prod-check`. |
| `ETP-011` (Laravel 13) | `laravel/framework v13.44.1`; sem bloqueio à linha 13; `composer prohibits php 8.5` vazio; `composer audit --locked` sem advisory e sem pacote abandonado; `make test` e `make prod-check` verdes. **Status: verde.** | `composer show laravel/framework`, `composer validate --strict`, `composer audit --locked`, `composer why-not laravel/framework 13.*`, `composer prohibits php 8.5`, `php artisan about`, `make test`, `make prod-check`. |
| `ETP-012` (matriz de extensões em PHP 8.4) | Imagem PHP 8.4 constrói com as 10 extensões exigidas (`pdo_mysql`, `pdo_pgsql`, `pdo_dblib`, `mbstring`, `exif`, `pcntl`, `bcmath`, `zip`, `intl`, `gd`); guarda fail-closed no build; `make test` verde; matriz registra por que 8.4 foi necessário e que 8.5 é o destino. **Status: verde.** | `docker build -t eventos-app:php84 .`, `docker run --rm --entrypoint php eventos-app:php84 -v`, `docker run --rm --entrypoint php eventos-app:php84 -m`, `make test`; seção **Matriz de extensões do runtime PHP 8.4**. |
| `ETP-013` (PHP 8.5 final) | Dependências diretas na última patch da major compatível, sem `dev-master` não congelado e sem desligar a verificação de plataforma; runtime `php:8.5-fpm-bookworm` (`8.5.13`) com a mesma matriz de extensões; `composer check-platform-reqs` verde no build; `laravel/framework v13.44.1`; `make test` e `make prod-check` verdes. **Status: verde.** | `docker build -t eventos-app:php85 .`, `docker run --rm --entrypoint php eventos-app:php85 -v`, `docker run --rm --entrypoint php eventos-app:php85 artisan about`, `composer check-platform-reqs` (no build), `composer show laravel/framework`, `composer validate --strict`, `make test`, `make prod-check`; seção **Matriz de extensões do runtime PHP 8.5**. |

Enquanto o critério de saída de um salto não estiver verde, o salto seguinte permanece bloqueado (`CTN-001`). A `ETP-011` registra o salto para Laravel 13 verde; a `ETP-012` registra a matriz de extensões em PHP 8.4 verde; a `ETP-013` fecha o runtime final em PHP 8.5 (`8.5.13`) com Laravel `v13.44.1`, extensões revalidadas e verificação de plataforma fail-closed.

## Escopo, exclusões e verificação final (`ETP-034`)

Esta matriz é evidência técnica de `DOS-001`, `DOS-016` (sem homologação) e das dependências diretas. A verificação final do ciclo é feita por:

```sh
make verify-scope
```

O alvo executa `scripts/verify-scope.sh`, que confere:

1. a existência e o conteúdo de `docs/upgrade/escopo-e-exclusoes.md` (23 `DOS` implementados e 14 pendentes);
2. todos os artefatos obrigatórios dos 23 `DOS` implementados;
3. `DOS-016`/`DOS-029` ainda sem homologação na NORMATIVA e na deliberação;
4. o estado (a) ou (b) da `ETP-033`, exigindo a pendência do NPM rastreada em `docs/deploy/README.md` e no documento de escopo quando o estado (b) estiver vigente;
5. `make prod-check`, `composer audit --locked` e `make test`.

`DOS-016` continua sem homologação; nenhuma linha desta matriz autoriza substituições fora de `RGN-002` nem converte a evidência técnica em regra vigente.
