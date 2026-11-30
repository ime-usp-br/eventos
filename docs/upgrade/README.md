# Upgrade para Laravel 13 / PHP 8.5 — documentação de execução

Este diretório concentra a evidência do programa de atualização faseada (`RGN-001`) e o contrato lido pelas etapas `ETP-010` a `ETP-013`.

## Arquivos

| Arquivo | Papel |
|---|---|
| `matriz-dependencias.md` | Matriz de dependências diretas, bloqueios para Laravel 13/PHP 8.5, versões-alvo, patch de segurança, decisão de substituição, evidências de baseline e justificativas de auditoria. |
| `README.md` | Este guia: como atualizar a matriz e como o gate fail-closed é avaliado. |

A matriz é **evidência técnica**, não homologação de `DOS-016`. O avanço para `ETP-010` exige aceite formal da matriz, conforme o risco registrado no plano do ciclo.

## Comandos de baseline

No host, com Composer e PHP disponíveis:

```sh
make deps-baseline
```

Esse alvo executa, em sequência e preservando o código de saída de cada comando:

```sh
composer why-not laravel/framework 13
composer prohibits php 8.5
composer audit --locked
composer validate --strict
```

O comando canônico da etapa também pode ser executado diretamente:

```sh
composer why-not laravel/framework 13; composer prohibits php 8.5; composer audit --locked; make prod-check
```

`make prod-check` é o gate fail-closed do repositório. Ele não faz parte do deploy do Portainer; é uma verificação de contrato executada no host/CLI.

## O que o gate valida (`make prod-check` → `scripts/prod-check.sh`)

1. **Artefatos da matriz:** `docs/upgrade/matriz-dependencias.md` e `docs/upgrade/README.md` existem e têm as seções obrigatórias.
2. **Cobertura e versão-alvo das dependências diretas:** todo pacote de `require`/`require-dev` do `composer.json` aparece na matriz e tem linha no bloco `dependencia|versao_alvo|decisao` (seção **Baseline legível pelo gate**). Pacote novo sem linha, ou linha com alvo vazio/`-`/`n/a`, faz o gate falhar.
3. **`--ignore-platform-reqs` fail-closed:** o baseline aceito é exatamente o do estágio `vendor` do `Dockerfile` (2 ocorrências documentadas). Qualquer ocorrência em `composer.json`, `Makefile`, `scripts/`, `docker/`, `package.json` ou uma terceira ocorrência no `Dockerfile` faz o gate falhar. O alvo é remover o baseline em `ETP-010`/`ETP-011`.
4. **Advisories justificados:** `composer audit --locked --format=json` é executado; cada pacote com advisory ou abandonado precisa constar na seção **Exceções de auditoria justificadas** da matriz. Advisory novo ou pacote abandonado não registrado faz o gate falhar. O exit code não zero do audit é esperado enquanto a linha intermediária (Laravel 10) tiver advisories sem patch; o gate valida a justificativa, não ignora o advisory.

Se Composer ou PHP não estiverem disponíveis no host, o gate considera a verificação de advisories como falha (fail-closed). Nesse caso, execute em um ambiente com o toolchain do projeto.

## Como atualizar a matriz

1. Rode `make deps-baseline` e registre os resultados reais (comando, exit code e trecho relevante) na seção **Evidência de baseline**.
2. Atualize a linha do pacote na seção **Matriz de dependências diretas**: versão atual, bloqueio, versão-alvo (última patch da major compatível), patch de segurança e decisão.
3. Se um advisory novo aparecer, adicione uma linha em **Exceções de auditoria justificadas** com a etapa corretiva. Sem essa linha, `make prod-check` falha.
4. Ao concluir um salto, atualize a seção **Linha de base e critério de saída** com o resultado verde e a nova linha de base. Não remova uma justificativa antes de o pacote sair do `composer audit --locked`.
5. Não edite `composer.json`/`composer.lock` nesta etapa (`ETP-004`). As mudanças de árvore pertencem a `ETP-006`, `ETP-007`, `ETP-010` e `ETP-011`.

## Evidência de execução

A execução real dos comandos desta etapa fica em:

```text
docs/auditoria/consolidado/execucao/ETP-004-volta-1-testes.log
```

O arquivo contém o comando exato, as últimas 80 linhas de saída e o exit code real. Não substitua essa evidência por saída simulada.
