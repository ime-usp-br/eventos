# Matriz de dependências e baseline do upgrade — Laravel 13 / PHP 8.5

- **Etapa:** `ETP-004` — Matriz de dependências, baseline de versões e gate fail-closed
- **Ciclo:** 01
- **Fonte do baseline:** `composer.json`, `composer.lock` e `Dockerfile` no estado do repositório desta execução.
- **Normativa aplicada:** `RGN-001`, `RGN-002`, `DTC-001`, `CTN-001`, `CTN-002`, `INV-001`.
- **Limite de governança:** `DOS-016` continua **sem homologação**. Esta matriz é evidência técnica e critério de entrada de `ETP-010` a `ETP-013`; não substitui a homologação formal nem autoriza substituições fora do que `RGN-002` define.

## Baseline de runtime e framework

| Item | Valor atual | Evidência |
|---|---|---|
| PHP declarado no manifesto | `^7.3\|^8.0` | `composer.json` (`require.php`) |
| Runtime da imagem | `php:8.1-fpm-bookworm` | `Dockerfile` (`FROM`) |
| PHP do ambiente de execução desta matriz | `8.4.27 (cli)` | `php -v` |
| Framework travado no lock | `laravel/framework v8.83.26` | `composer.lock` |
| Alvo final | PHP 8.5 + Laravel 13 | `INV-001`, `RGN-001` |
| Linha intermediária condicional | PHP 8.4 apenas se a matriz de extensões exigir | `DTC-001` |

`CTN-001` exige linha de base por salto. A linha de base deste ciclo é a árvore atual acima; `ETP-010` deve registrar o resultado do salto intermediário antes de `ETP-011` avançar para Laravel 13.

## Matriz de dependências diretas

Legenda das decisões: **Atualizar** = manter o mesmo fornecedor e subir para a última patch da major compatível; **Substituir/Remover** = eliminar dependência abandonada ou sem major compatível, usando recurso nativo do framework ou substituto mantido; **Congelar** = fixar referência determinística sem declarar compatibilidade.

| Dependência | Versão atual (lock) | Bloqueio para Laravel 13 / PHP 8.5 | Versão-alvo (última patch da major compatível) | Patch de segurança | Decisão de substituição |
|---|---|---|---|---|---|
| `cviebrock/eloquent-sluggable` | `8.0.8` | Exige `illuminate/* ^8.0`; bloqueia Illuminate 13. | `13.0.2` (major 13) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `13.0.2`. |
| `fruitcake/laravel-cors` | `v2.2.0` | Exige `illuminate/* ^6\|^7\|^8\|^9`; pacote abandonado e sem major com Laravel 13. | **Remover** (CORS nativo do Laravel 13, com `fruitcake/php-cors` transitivo e `HandleCors`). | Sem advisory direto; a remoção elimina o pacote abandonado do grafo direto. | **Substituir/Remover**: usar o CORS do framework; não manter dependência abandonada. |
| `google/apiclient` | `v2.12.6` | Sem restrição direta de `illuminate/*`; versão antiga fixa `firebase/php-jwt` e `guzzle` antigos. | `v2.20.1` (major 2) | `firebase/php-jwt` CVE-2025-45769 (`<7.0.0`); `v2.20.1` aceita `^6.0\|\|^7.0` e permite resolver `7.2.2`. | **Atualizar** para `v2.20.1` e resolver `firebase/php-jwt >=7.0`. |
| `guzzlehttp/guzzle` | `7.5.0` | PHP 8.5 aceito, mas Laravel 13 exige `^7.8.2\|\|^8.0`. | `7.17.0` (última patch da major 7, compatível com Laravel 13) | 9 advisories (`<7.15.2`, `<7.15.1`, `<7.14.2`, `<7.12.3`, `<7.12.1`); `7.17.0` corrige todos. | **Atualizar** dentro da major 7; major 8 fica fora deste salto. |
| `laravel/framework` | `v8.83.26` | Framework/Illuminate 8; bloqueia Laravel 13. | `v13.44.1` (major 13) | CVE-2024-52301 corrigido em `8.83.28` (major 8 disponível em `v8.83.29`); o alvo `v13.44.1` está acima dos limites dos 7 advisories atuais. | **Atualizar** via `ETP-010` (linha intermediária) e `ETP-011` (Laravel 13). |
| `laravel/sanctum` | `v2.15.1` | Exige `illuminate/* ^6.9\|^7.0\|^8.0\|^9.0`. | `v4.5.0` (major 4, exige `^12.0\|^13.0`) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `v4.5.0`. |
| `laravel/tinker` | `v2.7.3` | Major 2 vai até Illuminate 12; não declara Laravel 13. | `v3.2.0` (major 3, exige `^12.0\|^13.0`) | Advisory transitivo `psy/psysh` CVE-2026-25129 (`<=0.12.18`); `v3.2.0` exige `psy/psysh ^0.12.19`. | **Atualizar** para `v3.2.0`. |
| `uspdev/laravel-usp-theme` | `dev-master` | Fork sem tag; compatibilidade com Laravel 13 não declarada pelo upstream. | Referência determinística do fork congelado (`ETP-007`); **não declarar “corrigido”**. | Sem advisory no `composer audit --locked` atual. | **Congelar** o fork (risco `RRS-001`); sem substituição upstream nesta etapa. |
| `uspdev/replicado` | `1.15.0` (pinada na `ETP-006`) | Exige `illuminate/support ^5\|^6\|^7\|^8`. | `1.28.9` (major 1, aceita `illuminate/* ^8` a `^13`) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `1.28.9` em `ETP-011`; **pinada** em `1.15.0` nesta etapa. |
| `uspdev/senhaunica-socialite` | `4.3.3` (pinada na `ETP-006`) | Depende de `laravel/socialite v5`, `socialiteproviders/manager v4.2.0` e `spatie/laravel-permission 4.4.3`, que bloqueiam Illuminate 13. | `4.5.13` (major 4) com transitivos `laravel/socialite 5.33.0`, `socialiteproviders/manager 4.10.0` e `spatie/laravel-permission 8.5.1` | Sem advisory direto; correção vem da resolução dos transitivos acima. | **Atualizar** `4.5.13` em `ETP-011`; **pinada** em `4.3.3` nesta etapa. |
| `facade/ignition` | `2.17.6` | Exige `illuminate/support ^7.0\|^8.0`; sem major com Laravel 13; uso apenas em desenvolvimento. | **Remover**; se necessário, `spatie/laravel-ignition 2.13.0` (dev, compatível com Illuminate 13). | Sem advisory no `composer audit --locked` atual. | **Substituir/Remover** em `require-dev`; não manter pacote sem suporte a Laravel 13. |
| `fakerphp/faker` | `v1.20.0` | Sem restrição de `illuminate/*`. | `v1.24.1` (major 1) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `v1.24.1`. |
| `laravel/sail` | `v1.16.3` | Exige `illuminate/* ^8.0\|^9.0`. | `v1.71.0` (major 1, exige `^12.0\|^13.0`) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `v1.71.0`. |
| `mockery/mockery` | `1.5.1` | Sem restrição de `illuminate/*`. | `1.6.15` (major 1) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `1.6.15`. |
| `nunomaduro/collision` | `v5.11.0` | Linha 5 depende de `symfony/console` 5; incompatível com Laravel 13. | `v8.9.6` (major 8, `symfony/console ^7.4\|^8.1`) | Sem advisory no `composer audit --locked` atual. | **Atualizar** para `v8.9.6`. |
| `phpunit/phpunit` | `9.5.26` | Linha antiga de testes (PHPUnit 9); não é a linha usada pelo esqueleto Laravel 13. | `12.5.45` (major 12; esqueleto Laravel 13 usa `^12.5.12`) | CVE-2026-24765 corrigido em `9.6.33` na major 9; o alvo `12.5.45` já está corrigido. | **Atualizar** para a major 12. |

## Pinagem e ownership das bibliotecas USP (`ETP-006`)

A `ETP-006` fixou as duas bibliotecas institucionais em tags exatas via janela de um único release, mantendo `composer validate --strict` verde. O registro de owner, revisão trimestral e acompanhamento de advisories está em `docs/governance/bibliotecas-usp.md`.

| Biblioteca | Tag pinada | Constraint | Commit no lock | Owner | Última revisão | Próxima revisão |
|---|---|---|---|---|---|---|
| `uspdev/replicado` | `1.15.0` | `>=1.15.0 <1.15.1` | `440312a8d28bdefe64be57e49fa5b6b37fa3ddb3` | Equipe de Desenvolvimento do Eventos IME | 2026-11-29 | 2027-02-28 |
| `uspdev/senhaunica-socialite` | `4.3.3` | `>=4.3.3 <4.3.4` | `857a913d047c79406084af4efa21852d70efb84c` | Equipe de Desenvolvimento do Eventos IME | 2026-11-29 | 2027-02-28 |

O tema `uspdev/laravel-usp-theme` permanece em `dev-master` como exceção transitória permitida nesta etapa; o congelamento determinístico é critério de `ETP-007`. As versões-alvo `1.28.9` e `4.5.13` continuam sendo o escopo de atualização de `ETP-011`.

### Baseline legível pelo gate

Bloco consumido por `scripts/prod-check.sh`. Formato: `dependencia|versao_alvo|decisao`. O gate falha se uma dependência direta do `composer.json` não tiver linha aqui ou se a versão-alvo/decisão estiver vazia.

```text
cviebrock/eloquent-sluggable|13.0.2|Atualizar
fruitcake/laravel-cors|Remover|Substituir pelo CORS nativo do Laravel 13
google/apiclient|v2.20.1|Atualizar
guzzlehttp/guzzle|7.17.0|Atualizar na major 7
laravel/framework|v13.44.1|Atualizar via ETP-010/ETP-011
laravel/sanctum|v4.5.0|Atualizar
laravel/tinker|v3.2.0|Atualizar
uspdev/laravel-usp-theme|dev-master congelado (ETP-007)|Congelar fork; não declarar corrigido
uspdev/replicado|1.28.9|Atualizar
uspdev/senhaunica-socialite|4.5.13|Atualizar com transitivos compatíveis
facade/ignition|Remover; spatie/laravel-ignition 2.13.0 (dev)|Substituir/Remover
fakerphp/faker|v1.24.1|Atualizar
laravel/sail|v1.71.0|Atualizar
mockery/mockery|1.6.15|Atualizar
nunomaduro/collision|v8.9.6|Atualizar
phpunit/phpunit|12.5.45|Atualizar para a major 12
```

### Plataforma PHP

| Item | Atual | Bloqueio | Alvo | Decisão |
|---|---|---|---|---|
| `php` | `^7.3\|^8.0`; runtime `8.1` | `cocur/slugify v4.3.0`, `nette/schema v1.2.3` e `nette/utils v3.2.8` recusam PHP 8.5. | `8.5` (alvo final) | Subir runtime e transitivos; `8.4` só como etapa condicional (`DTC-001`). |

## Bloqueios transitivos para PHP 8.5 e Laravel 13

| Pacote transitivo | Versão atual | Bloqueio | Alvo | Etapa corretiva |
|---|---|---|---|---|
| `cocur/slugify` | `v4.3.0` | PHP `~8.0`–`~8.2`; não aceita 8.5. | `v4.8.0` | `ETP-011` |
| `nette/schema` | `v1.2.3` | PHP `>=7.1 <8.3`. | `v1.4.0` | `ETP-011` |
| `nette/utils` | `v3.2.8` | PHP `>=7.2 <8.3`. | `v4.1.6` | `ETP-011` |
| `spatie/laravel-permission` | `4.4.3` | Illuminate `^6\|^7\|^8`. | `8.5.1` | `ETP-011` |
| `laravel/socialite` | `v5.5.6` | Illuminate `^6\|^7\|^8\|^9`. | `v5.33.0` | `ETP-011` |
| `socialiteproviders/manager` | `v4.2.0` | Illuminate `^6\|^7\|^8\|^9`. | `4.10.0` | `ETP-011` |
| `doctrine/dbal` | `3.5.1` | Sem bloqueio declarado; validar compatibilidade com a árvore final. | `4.6.0` (ou `3.10.7`, se a major 3 for mantida) | `ETP-011` |
| `firebase/php-jwt` | `v6.3.1` | Advisory CVE-2025-45769 (`<7.0.0`). | `7.2.2` | `ETP-011` |
| `league/flysystem` | travado pela árvore Laravel 8 | Advisory CVE-2026-102601 (`<=3.35.2`). | `>3.35.2` na árvore Laravel 13 | `ETP-011` |
| `swiftmailer/swiftmailer` | `v6.3.0` | Pacote abandonado; substituído por `symfony/mailer` no Laravel 13. | Remover (usar `symfony/mailer`) | `ETP-011` |

## Evidência de baseline

Comandos obrigatórios da ficha (`CTN-001`, `CTN-002`), executados no host deste repositório. A saída integral das últimas 80 linhas e o exit code real estão em `docs/auditoria/consolidado/execucao/ETP-004-volta-1-testes.log`.

### `composer why-not laravel/framework 13`

- **Exit code:** `1` (existem bloqueios — resultado esperado para a linha de base).
- **Bloqueios diretos observados:** `fruitcake/laravel-cors v2.2.0`, `laravel/sanctum v2.15.1`, `laravel/tinker v2.7.3`, `uspdev/replicado 1.15.0`, `laravel/socialite v5.5.6`, `socialiteproviders/manager v4.2.0`, `spatie/laravel-permission 4.4.3`.
- **Bloqueios por versão de transitivo:** Laravel 13 exige, entre outros, `guzzlehttp/guzzle ^7.8.2` (lock: `7.5.0`), `symfony/* ^7.4\|^8.0` (lock: `5.4.x`), `league/flysystem ^3.25.1` (lock: `1.1.10`), `nesbot/carbon ^3.8.4` (lock: `2.63.0`) e `monolog/monolog ^3.0` (lock: `2.8.0`).
- **Leitura:** o grafo atual não resolve com Laravel 13; a correção é a matriz acima, não `--ignore-platform-reqs`.

### `composer prohibits php 8.5`

- **Exit code:** `1`.
- **Pacotes que recusam PHP 8.5:** `cocur/slugify v4.3.0`, `nette/schema v1.2.3`, `nette/utils v3.2.8`.
- **Observação:** o Composer instalado não conhece a plataforma `php 8.5` (“Package `php` could not be found with constraint 8.5”), mas ainda avalia as restrições dos pacotes; o resultado é suficiente para identificar os bloqueios atuais.
- **Leitura:** `DTC-001` permanece aplicável — PHP 8.4 pode ser etapa de separação, mas não substitui o alvo 8.5.

### `composer audit --locked`

- **Exit code:** `17`.
- **Resultado:** 71 advisories distribuídos em 16 pacotes e 1 dependência abandonada (`swiftmailer/swiftmailer`).
- **Pacotes com advisory:** `firebase/php-jwt`, `guzzlehttp/guzzle`, `guzzlehttp/psr7`, `laravel/framework`, `league/commonmark`, `league/flysystem`, `nesbot/carbon`, `phpseclib/phpseclib`, `phpunit/phpunit`, `psy/psysh`, `symfony/http-foundation`, `symfony/http-kernel`, `symfony/mime`, `symfony/polyfill-intl-idn`, `symfony/process`, `symfony/routing`.
- **Leitura:** cada pacote acima está registrado em **Exceções de auditoria justificadas**. O gate de `make prod-check` falha se aparecer advisory de pacote não registrado ou abandonado não registrado.

### `composer validate --strict`

- **Exit code:** `0`.
- **Saída:** `./composer.json is valid`.

### `make prod-check`

- **Exit code:** `0` após a implementação do gate desta etapa.
- **Escopo do gate:** matriz e README presentes; todas as dependências diretas do `composer.json` registradas na matriz; `--ignore-platform-reqs` somente no baseline permitido do estágio `vendor` do `Dockerfile` (2 ocorrências, alvo de remoção em `ETP-010`/`ETP-011`); todo advisory/abandonado do `composer audit --locked` registrado na seção de justificativas.

## Exceções de auditoria justificadas

Esta seção é lida pelo gate `scripts/prod-check.sh`. Todo pacote listado pelo `composer audit --locked` (advisory ou abandonado) deve aparecer aqui; a remoção de uma linha só é permitida quando o pacote deixar de aparecer no audit. A justificativa é transitória: o objetivo de saída de `ETP-011` é zerar advisories de dependências diretas e remover o pacote abandonado.

| Pacote | Tipo | Justificativa registrada | Etapa corretiva |
|---|---|---|---|
| `firebase/php-jwt` | advisory (CVE-2025-45769) | Transitivo de `google/apiclient`; correção via `google/apiclient v2.20.1` + `firebase/php-jwt >=7.0`. Risco aceito temporariamente sob `RGN-001`/`CTN-001`. | `ETP-011` |
| `guzzlehttp/guzzle` | advisories (9) | Cliente HTTP direto; correção na major 7 (`7.17.0`) ou major 8. Risco aceito temporariamente; o gate reavalia a cada `prod-check`. | `ETP-011` |
| `guzzlehttp/psr7` | advisories (5) | Transitivo de Guzzle; corrigido pela árvore de `guzzlehttp/guzzle` atualizada. | `ETP-011` |
| `laravel/framework` | advisories (7) | Framework da linha de base (8.83.26); correção exige a linha Laravel 13 (`v13.44.1`) e a linha intermediária de `ETP-010`. Risco aceito sob `RGN-001`/`DTC-001`. | `ETP-010`, `ETP-011` |
| `league/commonmark` | advisories (15) | Transitivo do framework; corrigido na árvore Laravel 13. | `ETP-011` |
| `league/flysystem` | advisory (CVE-2026-102601) | Transitivo do framework; alvo `>3.35.2` na árvore Laravel 13. | `ETP-011` |
| `nesbot/carbon` | advisory (CVE-2025-22145) | Transitivo do framework; Laravel 13 exige `^3.8.4`. | `ETP-011` |
| `phpseclib/phpseclib` | advisories (11) | Transitivo de `google/apiclient`; corrigido pela atualização da árvore Google. | `ETP-011` |
| `phpunit/phpunit` | advisory (CVE-2026-24765) | Ferramenta de desenvolvimento; alvo major 12 (`12.5.45`), usada pelo esqueleto Laravel 13. | `ETP-011` |
| `psy/psysh` | advisory (CVE-2026-25129) | Transitivo de `laravel/tinker`; `tinker v3.2.0` exige `^0.12.19`. | `ETP-011` |
| `symfony/http-foundation` | advisories (6) | Transitivo do framework; corrigido na árvore Symfony 7.4/8 exigida por Laravel 13. | `ETP-010`, `ETP-011` |
| `symfony/http-kernel` | advisories (3) | Transitivo do framework; corrigido na árvore Symfony 7.4/8 exigida por Laravel 13. | `ETP-010`, `ETP-011` |
| `symfony/mime` | advisories (2) | Transitivo do framework/mailer; corrigido na árvore Laravel 13. | `ETP-011` |
| `symfony/polyfill-intl-idn` | advisory (CVE-2026-46644) | Transitivo do framework; corrigido na árvore Laravel 13. | `ETP-011` |
| `symfony/process` | advisories (2) | Transitivo do framework; Laravel 13 exige `^7.4.5\|^8.0.5`. | `ETP-011` |
| `symfony/routing` | advisories (5) | Transitivo do framework; corrigido na árvore Symfony 7.4/8 exigida por Laravel 13. | `ETP-011` |
| `swiftmailer/swiftmailer` | abandonado | Dependência transitiva do Laravel 8; removida quando Laravel 13 usa `symfony/mailer`. Risco aceito temporariamente sob `RGN-002`. | `ETP-011` |

## Linha de base e critério de saída

### Critério de entrada (gate para `ETP-010` a `ETP-013`)

1. `docs/upgrade/matriz-dependencias.md` e `docs/upgrade/README.md` existem e descrevem todas as dependências diretas.
2. `make prod-check` retorna exit `0`.
3. Nenhum novo uso de `--ignore-platform-reqs` fora do baseline de 2 ocorrências do estágio `vendor` do `Dockerfile`.
4. Todo pacote com advisory ou abandonado no `composer audit --locked` está registrado na seção **Exceções de auditoria justificadas**.
5. `DOS-016` continua sem homologação: `ETP-010` não inicia sem aceite formal da matriz (risco do plano).

### Critério de saída por salto

| Salto | Critério de saída verde | Evidência obrigatória |
|---|---|---|
| `ETP-010` (linha intermediária) | Aplicação sobe e suíte P1/P2 verde na linha intermediária escolhida pela matriz; bloqueios remanescentes documentados. | `composer validate --strict`, `php artisan about`, `make test`, `make prod-check`. |
| `ETP-011` (Laravel 13 / PHP 8.5) | `composer why-not laravel/framework 13` vazio; `composer prohibits php 8.5` vazio; `composer audit --locked` sem advisory em dependência direta e sem pacote abandonado; `make test` e `make prod-check` verdes. | `composer why-not laravel/framework 13`, `composer prohibits php 8.5`, `composer audit --locked`, `composer validate --strict`, `make test`, `make prod-check`. |
| `ETP-012` / `ETP-013` | Dependências diretas restantes na última patch da major compatível, sem `dev-master` não congelado e sem `--ignore-platform-reqs`. | `composer show`, `composer validate --strict`, `make prod-check`; atualização desta matriz. |

Enquanto o critério de saída de um salto não estiver verde, o salto seguinte permanece bloqueado (`CTN-001`). A `ETP-006` já fixou `uspdev/replicado` e `uspdev/senhaunica-socialite` por tag; as demais mudanças de árvore pertencem a `ETP-007` (tema), `ETP-010` e `ETP-011`.
