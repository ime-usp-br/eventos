# Matriz de dependências e baseline do upgrade — Laravel 13 / PHP 8.5

- **Etapa:** `ETP-010` — Salto intermediário de framework e esqueleto mínimo compatível
- **Ciclo:** 01
- **Fonte do baseline:** `composer.json`, `composer.lock` e `Dockerfile` no estado do repositório após a execução de `ETP-010`.
- **Normativa aplicada:** `RGN-001`, `RGN-002`, `DTC-001`, `CTN-001`, `CTN-002`, `INV-001`.
- **Limite de governança:** `DOS-016` continua **sem homologação**. Esta matriz é evidência técnica e critério de entrada de `ETP-011` a `ETP-013`; não substitui a homologação formal nem autoriza substituições fora do que `RGN-002` define.

## Baseline de runtime e framework

| Item | Valor atual | Evidência |
|---|---|---|
| PHP declarado no manifesto | `^8.1` | `composer.json` (`require.php`) |
| Runtime da imagem | `php:8.1-fpm-bookworm` | `Dockerfile` (`FROM`) |
| PHP do ambiente de execução desta matriz | `8.4.27 (cli)` | `php -v` |
| Framework travado no lock | `laravel/framework v10.50.5` | `composer.lock` |
| Linha intermediária do salto (`ETP-010`) | Laravel 10.50.5 em PHP 8.1, esqueleto legado compatível | `composer.json`, `composer.lock`, `Dockerfile` |
| Alvo final | PHP 8.5 + Laravel 13 | `INV-001`, `RGN-001` |
| Linha intermediária condicional de PHP | PHP 8.4 apenas se a matriz de extensões exigir | `DTC-001` |

`CTN-001` exige linha de base por salto. A `ETP-010` escolheu a **última linha do esqueleto legado compatível com o runtime atual (PHP 8.1)**: Laravel 10.50.5. Laravel 11+ exige PHP 8.2 e o novo esqueleto (`bootstrap/app.php` com middleware/exceções, `bootstrap/providers.php` e agendamento em `routes/console.php`), que é escopo de `ETP-011`; PHP 8.4/8.5 é escopo de `ETP-012`/`ETP-013`. A linha intermediária não é tratada como destino final.

## Matriz de dependências diretas

Legenda das decisões: **Atualizar** = manter o mesmo fornecedor e subir para a última patch da major compatível; **Substituir/Remover** = eliminar dependência abandonada ou sem major compatível, usando recurso nativo do framework ou substituto mantido; **Congelar** = fixar referência determinística sem declarar compatibilidade. **Atualizado em ETP-010** indica o valor efetivamente resolvido no lock desta etapa.

| Dependência | Versão atual (lock ETP-010) | Bloqueio para Laravel 13 / PHP 8.5 | Versão-alvo (última patch da major compatível) | Patch de segurança | Decisão de substituição |
|---|---|---|---|---|---|
| `cviebrock/eloquent-sluggable` | `10.0.0` (Atualizado em ETP-010) | Major 10 exige `illuminate/* ^10.0`; bloqueia Illuminate 13. | `13.0.2` (major 13) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `13.0.2` em `ETP-011`. |
| `fruitcake/laravel-cors` | **Removido em ETP-010** | Pacote abandonado; sem major com Laravel 13. | **Remover** (CORS nativo do Laravel 10+ via `fruitcake/php-cors` transitivo e `Illuminate\Http\Middleware\HandleCors`). | Sem advisory direto; a remoção elimina o pacote abandonado do grafo direto. | **Substituir/Remover**: `app/Http/Kernel.php` usa `Illuminate\Http\Middleware\HandleCors` e `config/cors.php`. |
| `google/apiclient` | `v2.20.1` (Atualizado em ETP-010) | Sem restrição direta de `illuminate/*`; a versão antiga fixava `firebase/php-jwt` e `guzzle` antigos. | `v2.20.1` (major 2) | `firebase/php-jwt` resolvido em `v7.2.2`; sem advisory no audit atual. | **Atualizar** concluído na linha intermediária; manter em `ETP-011`. |
| `guzzlehttp/guzzle` | `7.17.0` (Atualizado em ETP-010) | PHP 8.5 aceito, mas Laravel 13 exige `^7.8.2\|\|^8.0`. | `7.17.0` (última patch da major 7, compatível com Laravel 13) | 9 advisories históricos (`<7.15.2`, `<7.15.1`, `<7.14.2`, `<7.12.3`, `<7.12.1`); `7.17.0` corrige todos. | **Atualizar** concluído na major 7; major 8 fica fora deste salto. |
| `laravel/framework` | `v10.50.5` (linha intermediária) | Framework/Illuminate 10; bloqueia Laravel 13. | `v13.44.1` (major 13) | 5 advisories no audit atual da linha 10, todos sem patch na major 10 (correção disponível apenas em 12.60+ / 13.10+); registro na seção de exceções. | **Atualizar** via `ETP-011`; `ETP-010` não declara compatibilidade com 13. |
| `laravel/sanctum` | `v3.3.3` (Atualizado em ETP-010) | Exige `illuminate/* ^9.21\|^10.0`. | `v4.5.0` (major 4, exige `^12.0\|^13.0`) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `v4.5.0` em `ETP-011`. |
| `laravel/tinker` | `v2.11.1` (Atualizado em ETP-010) | Major 2 vai até Illuminate 12; não declara Laravel 13. | `v3.2.0` (major 3, exige `^12.0\|^13.0`) | Advisory transitivo `psy/psysh` CVE-2026-25129 (`<=0.12.18`); `v3.2.0` exige `psy/psysh ^0.12.19`. | **Atualizar** para `v3.2.0` em `ETP-011`. |
| `uspdev/laravel-usp-theme` | `2022.11.28` (commit `ea1b3df…`) | Fork sem tag; compatibilidade com Laravel 13 não declarada pelo upstream. | Referência determinística do fork congelado (`ETP-007`); **não declarar “corrigido”**. | Sem advisory no `composer audit --locked` atual. | **Congelar** o fork (risco `RRS-001`); sem substituição upstream nesta etapa. |
| `uspdev/replicado` | `1.28.9` (Atualizado em ETP-010) | Aceita `illuminate/collections ^8` a `^13`; não bloqueia 13. | `1.28.9` (major 1) | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído; mantém owner e revisão trimestral de `ETP-006`. |
| `uspdev/senhaunica-socialite` | `4.5.13` (Atualizado em ETP-010) | Aceita `spatie/laravel-permission ^4` a `^8`, `socialite ^5` e `socialiteproviders/manager ^3\|^4`; não declarou Laravel 13. | `4.5.13` (major 4) com transitivos compatíveis | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído; revalidar com `ETP-011` (spatie 8 / socialite 12+). |
| `facade/ignition` | **Removido em ETP-010** | Exige `illuminate/support ^7.0\|^8.0`; sem major com Laravel 13; uso apenas em desenvolvimento. | **Remover**; substituído por `spatie/laravel-ignition`. | Sem advisory no audit atual. | **Substituir/Remover** em `require-dev`; não manter pacote abandonado. |
| `spatie/laravel-ignition` | `2.9.1` (novo em ETP-010) | Exige `illuminate/support ^10.0\|^11.0\|^12.0`; ainda não declara Laravel 13. | `2.13.0` (major 2, compatível com Illuminate 13) | Sem advisory no audit atual. | **Atualizar** para `2.13.0` em `ETP-011`. |
| `fakerphp/faker` | `v1.24.1` (Atualizado em ETP-010) | Sem restrição de `illuminate/*`. | `v1.24.1` (major 1) | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído. |
| `laravel/sail` | `v1.70.0` (Atualizado em ETP-010) | Compatível com a linha intermediária; não declara Laravel 13. | `v1.71.0` (major 1, exige `^12.0\|^13.0`) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `v1.71.0` em `ETP-011`. |
| `mockery/mockery` | `1.6.15` (Atualizado em ETP-010) | Sem restrição de `illuminate/*`. | `1.6.15` (major 1) | Sem advisory no `composer audit --locked` atual. | **Atualizar** concluído. |
| `nunomaduro/collision` | `v7.12.0` (Atualizado em ETP-010) | Linha 7 depende de `symfony/console ^6.4`; conflita com Laravel 13. | `v8.9.6` (major 8, `symfony/console ^7.4\|^8.1`) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `v8.9.6` em `ETP-011`. |
| `phpunit/phpunit` | `10.5.67` (Atualizado em ETP-010) | Linha 10 do PHPUnit; PHP 8.5 é aceito, mas o esqueleto Laravel 13 usa PHPUnit 12. | `12.5.45` (major 12; esqueleto Laravel 13 usa `^12.5.12`) | CVE-2026-24765 corrigido em `9.6.33` na major 9 e nas linhas seguintes; `10.5.67` está acima do limite afetado. | **Atualizar** para a major 12 em `ETP-011`. |

## Pinagem e ownership das bibliotecas USP

A `ETP-006` fixou as bibliotecas institucionais em tags exatas; a `ETP-010` atualizou as janelas para as versões-alvo da matriz, mantendo `composer validate --strict` verde. O registro de owner, revisão trimestral e acompanhamento de advisories está em `docs/governance/bibliotecas-usp.md`.

| Biblioteca | Tag resolvida | Constraint | Commit no lock | Owner | Última revisão | Próxima revisão |
|---|---|---|---|---|---|---|
| `uspdev/replicado` | `1.28.9` | `>=1.28.9 <1.28.10` | `aac9710f830fe2e58ccd0e720891a48ee5510378` | Equipe de Desenvolvimento do Eventos IME | 2026-11-29 | 2027-02-28 |
| `uspdev/senhaunica-socialite` | `4.5.13` | `>=4.5.13 <4.5.14` | `993e9fc71b39f7d3760edf9207bcb7f6f2b0f19c` | Equipe de Desenvolvimento do Eventos IME | 2026-11-29 | 2027-02-28 |

O tema `uspdev/laravel-usp-theme` permanece congelado em `2022.11.28`; o congelamento determinístico é critério de `ETP-007` e não é alterado nesta etapa.

### Baseline legível pelo gate

Bloco consumido por `scripts/prod-check.sh`. Formato: `dependencia|versao_alvo|decisao`. O gate falha se uma dependência direta do `composer.json` não tiver linha aqui ou se a versão-alvo/decisão estiver vazia.

```text
cviebrock/eloquent-sluggable|13.0.2|Atualizar em ETP-011
fruitcake/laravel-cors|Removido|Substituído pelo CORS nativo em ETP-010
google/apiclient|v2.20.1|Atualizar concluído
guzzlehttp/guzzle|7.17.0|Atualizar na major 7
laravel/framework|v13.44.1|Atualizar via ETP-011
laravel/sanctum|v4.5.0|Atualizar em ETP-011
laravel/tinker|v3.2.0|Atualizar em ETP-011
uspdev/laravel-usp-theme|2022.11.28 congelado (ETP-007)|Congelar fork; não declarar corrigido
uspdev/replicado|1.28.9|Atualizar concluído
uspdev/senhaunica-socialite|4.5.13|Atualizar concluído; revalidar transitivos em ETP-011
facade/ignition|Removido|Substituído por spatie/laravel-ignition
spatie/laravel-ignition|2.13.0|Atualizar em ETP-011
fakerphp/faker|v1.24.1|Atualizar concluído
laravel/sail|v1.71.0|Atualizar em ETP-011
mockery/mockery|1.6.15|Atualizar concluído
nunomaduro/collision|v8.9.6|Atualizar em ETP-011
phpunit/phpunit|12.5.45|Atualizar para a major 12 em ETP-011
```

### Plataforma PHP

| Item | Atual (ETP-010) | Bloqueio | Alvo | Decisão |
|---|---|---|---|---|
| `php` | `^8.1`; runtime `8.1` | Laravel 13 exige `^8.3`; a linha intermediária mantém PHP 8.1 para preservar o runtime testável. | `8.5` (alvo final) | `ETP-010` mantém 8.1; `ETP-012` valida 8.4 condicional; `ETP-013` fecha 8.5 (`DTC-001`). |

## Bloqueios remanescentes para Laravel 13 / PHP 8.5

Após a linha intermediária, o lock não apresenta bloqueio de PHP 8.5 (`composer prohibits php 8.5` retorna exit `0`), mas ainda não resolve Laravel 13. Os bloqueios remanescentes são de versão de framework/transitivos e pertencem a `ETP-011`:

| Pacote | Versão na linha intermediária | Bloqueio para Laravel 13 | Alvo | Etapa corretiva |
|---|---|---|---|---|
| `laravel/framework` | `v10.50.5` | Framework preso à major 10. | `v13.44.1` | `ETP-011` |
| `cviebrock/eloquent-sluggable` | `10.0.0` | `illuminate/* ^10.0`. | `13.0.2` | `ETP-011` |
| `laravel/sanctum` | `v3.3.3` | `illuminate/* ^9.21\|^10.0`. | `v4.5.0` | `ETP-011` |
| `laravel/tinker` | `v2.11.1` | Linha 2; máximo Illuminate 12. | `v3.2.0` | `ETP-011` |
| `nunomaduro/collision` | `v7.12.0` | `symfony/console ^6.4`; conflito com Laravel 13. | `v8.9.6` | `ETP-011` |
| `spatie/laravel-ignition` | `2.9.1` | `illuminate/support ^10\|^11\|^12`. | `2.13.0` | `ETP-011` |
| `spatie/laravel-permission` | `6.25.0` | Máximo Illuminate 12; senhaunica 4.5.13 pede `^4\|^5\|^6\|^7\|^8`. | `8.5.1` | `ETP-011` |
| `laravel/socialite` | `v5.31.0` | Major 5; `ETP-011` exige linha compatível com Laravel 13. | `v5.33.0` ou superior compatível | `ETP-011` |
| `socialiteproviders/manager` | `v4.8.1` | Máximo Illuminate 12. | `4.10.0` | `ETP-011` |
| `kyslik/column-sortable` | `8.0.2` | Transição de dependência de `senhaunica` (major 8 aceita Illuminate 13). | `8.2.0` se compatível | `ETP-011` |

## Evidência de baseline

Comandos obrigatórios da ficha (`CTN-001`, `CTN-002`, `CTN-003`), executados no host deste repositório e na stack de teste. A saída integral e os exit codes reais estão em `docs/auditoria/consolidado/execucao/ETP-010-volta-1-testes.log`.

### `composer validate --strict`

- **Exit code:** `0`.
- **Saída:** `./composer.json is valid`.

### `composer prohibits php 8.5`

- **Exit code:** `0` (nenhum pacote do lock recusa PHP 8.5).
- **Leitura:** a linha intermediária não bloqueia o alvo PHP 8.5; o alvo final ainda depende de Laravel 13 e da matriz de extensões.

### `composer why-not laravel/framework 13`

- **Exit code:** `1` (existem bloqueios — resultado esperado para a linha intermediária).
- **Bloqueios diretos/transitivos observados:** `laravel/laravel` e `cviebrock/eloquent-sluggable` exigem Illuminate 10; `laravel/sanctum v3.3.3`, `laravel/tinker v2.11.1`, `nunomaduro/collision v7.12.0`, `socialiteproviders/manager v4.8.1` e `spatie/laravel-ignition 2.9.1` limitam a árvore até Illuminate 12; `laravel/framework v13` exige PHP `^8.3`, `brick/math ^0.14.2`, `laravel/prompts ^0.3`, `laravel/serializable-closure ^2.0.10`, `nesbot/carbon ^3.8.4`, `nunomaduro/termwind ^2.0` e Symfony 7.4/8.
- **Leitura:** o grafo atual é a linha intermediária; a correção é `ETP-011`, não `--ignore-platform-reqs`.

### `composer audit --locked`

- **Exit code:** `1`.
- **Resultado:** 5 advisories concentrados em `laravel/framework v10.50.5`; nenhuma dependência abandonada.
- **Leitura:** todos os advisories estão registrados em **Exceções de auditoria justificadas** com etapa corretiva `ETP-011`. A linha intermediária não tem patch disponível dentro da major 10.

### `php artisan route:list`

- **Exit code:** `0`; `Showing [60] routes`.
- **Leitura:** rotas web, API, inscrição, defesas, TV e rotas do pacote Senha Única carregam pelo `RouteServiceProvider` migrado para o esqueleto Laravel 10.

### `php artisan about`

- **Exit code:** `0`; Laravel `10.50.5`, PHP `8.4.27` no host, drivers de cache/sessão/fila/mail lidos pela configuração da aplicação.
- **Leitura:** o console e o container de serviços inicializam.

### `make test`

- **Exit code:** `0`; `OK (33 tests, 170 assertions)` em PHP `8.1.34` na stack `docker-compose.test.yml`.
- **Leitura:** os fluxos P1/P2 da suíte de aceitação continuam verdes após o salto intermediário.

## Exceções de auditoria justificadas

Esta seção é lida pelo gate `scripts/prod-check.sh`. Todo pacote listado pelo `composer audit --locked` (advisory ou abandonado) deve aparecer aqui; a remoção de uma linha só é permitida quando o pacote deixar de aparecer no audit. A justificativa é transitória: o objetivo de saída de `ETP-011` é zerar advisories de dependências diretas e remover o pacote abandonado.

| Pacote | Tipo | Justificativa registrada | Etapa corretiva |
|---|---|---|---|
| `laravel/framework` | advisories (5) | Framework da linha intermediária (`v10.50.5`). As correções disponíveis exigem 12.60+ / 13.10+ e a migração de esqueleto; não há patch na major 10. Risco aceito sob `RGN-001`/`DTC-001`. | `ETP-011` |

## Linha de base e critério de saída

### Critério de entrada (gate para `ETP-010` a `ETP-013`)

1. `docs/upgrade/matriz-dependencias.md` e `docs/upgrade/README.md` existem e descrevem todas as dependências diretas.
2. `make prod-check` retorna exit `0`.
3. Nenhum novo uso de `--ignore-platform-reqs` fora do baseline de 2 ocorrências do estágio `vendor` do `Dockerfile`.
4. Todo pacote com advisory ou abandonado no `composer audit --locked` está registrado na seção **Exceções de auditoria justificadas**.
5. `DOS-016` continua sem homologação: `ETP-011` não inicia sem aceite formal da matriz (risco do plano).

### Critério de saída por salto

| Salto | Critério de saída verde | Evidência obrigatória |
|---|---|---|
| `ETP-010` (linha intermediária) | Aplicação sobe em Laravel 10.50.5 / PHP 8.1 com rotas, middleware, CSRF, CORS, sessão, fila e console; suíte P1/P2 verde; bloqueios remanescentes documentados. **Status: verde.** | `composer validate --strict`, `php artisan route:list`, `php artisan about`, `make test`, `make prod-check`. |
| `ETP-011` (Laravel 13) | `composer why-not laravel/framework 13` vazio; `composer prohibits php 8.5` vazio; `composer audit --locked` sem advisory em dependência direta e sem pacote abandonado; `make test` e `make prod-check` verdes. | `composer why-not laravel/framework 13`, `composer prohibits php 8.5`, `composer audit --locked`, `composer validate --strict`, `make test`, `make prod-check`. |
| `ETP-012` / `ETP-013` | Dependências diretas restantes na última patch da major compatível, sem `dev-master` não congelado e sem `--ignore-platform-reqs`; PHP 8.5 final. | `docker build`, `php -v`, `composer check-platform-reqs`, `composer show`, `composer validate --strict`, `make prod-check`; atualização desta matriz. |

Enquanto o critério de saída de um salto não estiver verde, o salto seguinte permanece bloqueado (`CTN-001`). A `ETP-010` registra a linha intermediária verde; `ETP-011` permanece bloqueada até o aceite formal da matriz e a correção dos advisories acima.
