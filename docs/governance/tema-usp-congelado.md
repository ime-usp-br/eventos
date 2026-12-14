# Tema USP congelado — referência determinística e risco assumido

- **Sistema:** Eventos IME
- **Vigência:** Ativa (Criada no Ciclo 01)
- **Etapa de origem:** `ETP-007` — Congelamento determinístico do tema USP
- **Decisão de origem:** `DOS-006` — Opção `[C]`: congelar a cópia atual e assumir o risco.
- **Normativa vinculada:** `RGN-007`, `CTN-007`, `RRS-001`.
- **Data do congelamento:** 2026-11-29.
- **Revisão trimestral:** obrigatória, com registro datado nesta seção 10.
- **Risco aceito:** `RRS-001` — tema congelado sem patches e sem garantia de compatibilidade com Laravel 13.
- **Evidência:** `composer.json`, `composer.lock`, `config/laravel-usp-theme.php`, `resources/views/layouts/app.blade.php` e `docs/auditoria/consolidado/execucao/ETP-007-volta-1-testes.log`.

## 1. Escopo

Este registro congela a cópia atual do tema `uspdev/laravel-usp-theme` usada por todas as telas que estendem `resources/views/layouts/app.blade.php`. O congelamento não atualiza o tema para o upstream, não troca o fork e não altera o layout visual nesta etapa.

O tema **não recebe patches** nesta política e **não é declarado compatível com Laravel 13**. Qualquer avaliação de compatibilidade futura exige evidência de renderização e decisão registrada.

## 2. Referência congelada

| Item | Valor congelado |
|---|---|
| Pacote | `uspdev/laravel-usp-theme` |
| Fork mantido | `https://github.com/ayrtonnotrya/laravel-usp-theme.git` |
| Commit exato | `ea1b3df76a84602f631dc1c77221f48759618b88` |
| Data do commit | 2022-11-28 |
| Rótulo determinístico no Composer | `2022.11.28` |
| Constraint no `composer.json` | `>=2022.11.28 <2022.11.29` |
| Referência no `composer.lock` | `ea1b3df76a84602f631dc1c77221f48759618b88` |
| Licença | `GPL-2.0-or-later` |

O fork não publica tags. Por isso o congelamento usa o **commit exato** do fork, declarado em um repositório Composer do tipo `package` (`composer.json:68-109`) com `version` `2022.11.28` (`composer.json:73`), `source` e `dist` apontando para o commit `ea1b3df76a84602f631dc1c77221f48759618b88` (`composer.json:79-88`). O rótulo `2022.11.28` é apenas a identificação determinística do congelamento, não uma declaração de release do upstream.

A constraint `>=2022.11.28 <2022.11.29` é uma janela fechada que admite somente esse congelamento e evita o aviso de constraint exata sob `composer validate --strict`. O `composer.lock` complementa a fixação com o commit exato (`composer.lock:6869-6890`) e o `content-hash` atualizado (`composer.lock:7`), de modo que `composer install` não resolve `dev-master` nem flutua para outro commit.

## 3. Por que o congelamento é determinístico

- A referência móvel `dev-master` foi removida do `composer.json` para o tema; a linha `dev-master` não aparece mais no manifesto.
- O repositório `vcs` do fork foi substituído pelo repositório `package` que fixa versão e commit; a URL do fork permanece a mesma.
- O `composer.lock` registra a versão `2022.11.28` e o commit `ea1b3df76a84602f631dc1c77221f48759618b88`.
- O build do `Dockerfile` (`Dockerfile:25-48`) executa `composer install` a partir de `composer.json` + `composer.lock`; a suíte real confirmou `Installing uspdev/laravel-usp-theme (2022.11.28)`.
- O `post-autoload-dump` (`composer.json:41-45`) continua publicando os assets do tema a partir do pacote congelado (`composer.json:44`).

## 4. Risco `RRS-001` e limites do congelamento

O risco foi formalmente aceito pela decisão `[C]` de `DOS-006`, registrada em 2026-11-29 20:27:04 pelo Decisor do Ciclo 01.

- **Risco:** a cópia congelada não recebe correções e não é garantidamente compatível com Laravel 13; uma falha pode afetar o layout de todas as telas de uma vez.
- **Mitigação remanescente:** congelamento documentado, avaliação do layout no upgrade e reavaliação da decisão se surgir necessidade de correção de segurança.
- **Vedação:** declarar compatibilidade ou suporte a Laravel 13 sem teste e sem evidência.
- **Vedação:** atualizar o tema silenciosamente ou tratar o congelamento como solução definitiva de segurança.

O tema não declara `require` de PHP ou Laravel em seu próprio `composer.json`; portanto, a ausência de erro no runtime atual **não** é evidência de compatibilidade com Laravel 13.

## 5. Wiring no fluxo real

1. `resources/views/layouts/app.blade.php:1` estende `laravel-usp-theme::master`.
2. Todas as telas que estendem esse layout herdam o tema congelado.
3. `config/laravel-usp-theme.php` mantém a configuração do tema e registra o congelamento no cabeçalho (`config/laravel-usp-theme.php:3-7`).
4. O Composer publica os assets do tema no `post-autoload-dump` (`composer.json:44`), a partir do pacote fixado no lock.
5. O layout renderizado usa os assets em `public/vendor/laravel-usp-theme/`, derivados do commit congelado.

## 6. Inspeção registrada do layout renderizado

- **Data e hora:** 2026-11-29 22:20 (America/Sao_Paulo).
- **Ambiente:** `docker-compose.test.yml` (PHP 8.1, MySQL 8.0 efêmero), aplicação servida por `php artisan serve` e acessada por HTTP.
- **Comando de renderização:** `GET /` via `curl` e captura headless com `google-chrome --headless=new --disable-gpu --no-sandbox --hide-scrollbars --window-size=1440,1000 --virtual-time-budget=5000 --screenshot=... http://127.0.0.1:18081/`.
- **Resultado HTTP:** `200`; `9371` bytes de HTML na inspeção em container e captura headless também com `200` (PNG de `30029` bytes).
- **Título renderizado:** `Eventos IME (testes)`.
- **Marcadores estruturais presentes:** `id="skin_header"`, `id="skin_login_bar"`, `id="menu"`, `id="content"` e `id="skin_footer"`.
- **Elementos visíveis na captura:** cabeçalho institucional USP, barra de login com `Não autenticado | Entrar`, menu com `Eventos IME (testes)`, área de conteúdo e rodapé `IME-USP`.
- **Assets do tema carregados:** `vendor/laravel-usp-theme/css/style.css`, `vendor/laravel-usp-theme/js/script.js`, imagens em `vendor/laravel-usp-theme/skins/uspdev/images/` e `css/app.css?version=2`.
- **Observação de ambiente:** o ambiente de teste usa o skin padrão `uspdev` porque `USP_THEME_SKIN` não é definido no `docker-compose.test.yml`; a inspeção valida a estrutura do layout, não a escolha de skin de produção.

A captura foi usada apenas como evidência local da inspeção; nenhum binário de imagem foi adicionado ao repositório.

> **Nota de runtime:** a inspeção acima foi registrada no runtime então vigente
> (PHP 8.1). O runtime real do código atual é PHP 8.5 e Laravel 13
> (`Dockerfile`, `composer.lock`). Esta nota não declara o tema compatível com o
> runtime novo; a compatibilidade só pode ser afirmada com teste de layout e
> evidência registrada.

## 7. Verificação reproduzível (`CTN-007`)

| Comando | Resultado observado |
|---|---|
| `composer show uspdev/laravel-usp-theme` | exit `0`; `versions : * 2022.11.28`; `source` e `dist` em `ea1b3df76a84602f631dc1c77221f48759618b88` |
| `grep -nE "dev-master" composer.json` | exit `1`, sem saída (nenhuma referência `dev-master` no manifesto) |
| `composer validate --strict` | exit `0`, `./composer.json is valid` |
| `make test` | exit `0`, `OK (32 tests, 167 assertions)` |
| `phpunit --filter=HomePageTest` | exit `0`, `OK (2 tests, 4 assertions)`, incluindo `Home page is available without content` com `assertOk()` em `/` |
| `make prod-check` | exit `0`, `prod-check: OK` |

A evidência integral dos comandos, com as últimas 80 linhas e os exit codes reais, está em `docs/auditoria/consolidado/execucao/ETP-007-volta-1-testes.log`.

## 8. Mudança e reavaliação

Qualquer alteração deste congelamento exige:

1. avaliação de changelog, advisories e compatibilidade do commit candidato;
2. atualização conjunta de `composer.json`, `composer.lock` e deste registro;
3. execução de `make test`, com inspeção do layout registrada;
4. nova decisão de governança quando houver mudança de fork, de commit congelado ou de política de patches;
5. reavaliação imediata se surgir correção de segurança que exija sair do commit congelado.

A atualização para Laravel 13 não pode declarar o tema compatível sem teste do layout nesse runtime e sem evidência registrada. O congelamento permanece ativo até nova deliberação.

## 9. Fora de escopo desta etapa

- Atualizar o tema para o upstream.
- Trocar o fork.
- Declarar compatibilidade com Laravel 13 sem evidência.
- Alterar o layout visual.
- Remover ou substituir o tema.

## 10. Revisão trimestral obrigatória

O congelamento é mantido sob **revisão trimestral obrigatória**, conforme
`RGN-007` e `CTN-007`. A revisão verifica segurança e compatibilidade e registra
a decisão de manter, corrigir ou substituir o tema.

### 10.1 Calendário

A revisão ocorre a cada três meses, contados da última revisão registrada. A
próxima revisão deve ocorrer até o fim do trimestre seguinte ao último registro.

### 10.2 Registro obrigatório

Cada revisão registra, nesta seção, uma linha com:

- **data** da revisão;
- **responsável** pela revisão;
- **runtime verificado** (`PHP` e `Laravel` do `Dockerfile`/`composer.lock`);
- **resultado**: mantido, corrigido ou substituído;
- **evidência**: comando de teste e inspeção do layout.

### 10.3 Histórico de revisões

| Data | Responsável | Runtime verificado | Resultado | Evidência |
|---|---|---|---|---|
| 2026-11-29 | Governança do Ciclo 01 | PHP 8.1 / Laravel 10 | Congelamento mantido | Inspeção registrada na seção 6 |
| 2026-12-14 | Governança do Ciclo 02 | PHP 8.5 / Laravel 13 | Congelamento mantido sob `RRS-001`; compatibilidade não declarada | `make test`, `make verify-scope` |

### 10.4 Vedação

- Não atualizar o tema silenciosamente.
- Não omitir a revisão trimestral.
- Não declarar suporte oficial ao runtime sem teste e evidência.

A ausência de registro no trimestre devido é tratada como pendência de
governança e não como renovação tácita do congelamento.
