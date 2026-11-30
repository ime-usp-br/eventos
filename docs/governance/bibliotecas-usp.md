# Bibliotecas institucionais USP — ownership, pinagem e revisão trimestral

- **Sistema:** Eventos IME
- **Vigência:** Ativa (Criada no Ciclo 01)
- **Etapa de origem:** `ETP-006` — Ownership, pinagem por tag e revisão trimestral das bibliotecas USP
- **Decisão de origem:** `DOS-005` — Opção `[A]`: time interno responsável, versões fixadas em tags e revisão trimestral.
- **Normativa vinculada:** `RGN-006`, `DTC-004`, `CTN-006`.
- **Data da última revisão:** 2026-11-29.
- **Próxima revisão obrigatória:** 2027-02-28 (cadência trimestral).
- **Evidência de origem:** `docs/NORMATIVA.md`, `docs/auditoria/consolidado/deliberacao-ciclo-01.md`, `composer.json`, `composer.lock`, `docs/upgrade/matriz-dependencias.md`.

## 1. Escopo

Este registro cobre as bibliotecas institucionais `uspdev` mantidas pela comunidade USP e consumidas diretamente pelo projeto:

- `uspdev/replicado` — acesso aos dados do Replicado USP;
- `uspdev/senhaunica-socialite` — autenticação via Senha Única USP.

O tema `uspdev/laravel-usp-theme` **não** é coberto por este registro; ele foi congelado na referência determinística `2022.11.28` pela etapa `ETP-007` e está documentado em `docs/governance/tema-usp-congelado.md`.

## 2. Ownership

| Papel | Responsável |
|---|---|
| Owner técnico das bibliotecas USP | Equipe de Desenvolvimento do Eventos IME (IME-USP) |
| Aprovação de mudança de tag ou de owner | Decisor do Ciclo 01 (governança do projeto) |
| Registro de acompanhamento | Este documento, atualizado a cada revisão trimestral |

O owner técnico é responsável por acompanhar advisories, decidir a atualização dentro da janela fixada e manter a evidência de revisão. A troca de owner exige registro neste documento e aprovação do Decisor do Ciclo 01.

## 3. Pinagem por tag

| Biblioteca | Tag fixada | Constraint no `composer.json` | Commit no `composer.lock` | Licença | Owner |
|---|---|---|---|---|---|
| `uspdev/replicado` | `1.28.9` | `>=1.28.9 <1.28.10` | `aac9710f830fe2e58ccd0e720891a48ee5510378` | GPL-2.0-or-later | Equipe de Desenvolvimento do Eventos IME |
| `uspdev/senhaunica-socialite` | `4.5.13` | `>=4.5.13 <4.5.14` | `993e9fc71b39f7d3760edf9207bcb7f6f2b0f19c` | GPL-2.0-or-later | Equipe de Desenvolvimento do Eventos IME |

As constraints são janelas fechadas em um único release (`>=1.28.9 <1.28.10` e `>=4.5.13 <4.5.14`). Elas admitem somente a tag registrada, mas evitam o aviso de constraint exata que faria `composer validate --strict` retornar exit code diferente de zero. O `composer.lock` complementa a fixação com o commit exato e é a referência usada pelo build (`composer install`), de modo que a instalação não resolve `dev-master` nem flutua para outra tag. A atualização de `1.15.0`/`4.3.3` para `1.28.9`/`4.5.13` ocorreu em `ETP-010`, junto com o salto intermediário para Laravel 10.50.5; as tags anteriores não são compatíveis com Illuminate 10.

O `Dockerfile` (`Dockerfile:25-48`) executa `composer install` a partir do `composer.json` e do `composer.lock`; alteração de tag exige atualização dos dois arquivos e deste registro.

## 4. Revisão trimestral e advisories

A revisão é trimestral e deve ocorrer até a data registrada na tabela abaixo. Cada revisão executa, no mínimo:

1. `composer show uspdev/replicado` e `composer show uspdev/senhaunica-socialite` para confirmar a tag resolvida;
2. `composer audit --locked` para advisory e dependência abandonada;
3. consulta aos avisos de segurança dos repositórios `uspdev/replicado` e `uspdev/senhaunica-socialite`;
4. `make test` para confirmar que a suíte P1/P2 permanece verde com a tag fixada;
5. atualização das colunas **Última revisão**, **Próxima revisão** e **Advisories** deste documento.

| Biblioteca | Última revisão | Próxima revisão | Advisories observados em 2026-11-29 | Ação corretiva |
|---|---|---|---|---|
| `uspdev/replicado` | 2026-11-29 | 2027-02-28 | Nenhum advisory no `composer audit --locked` | `1.28.9` revalidada em `ETP-011` com Laravel 13.44.1; `illuminate/collections ^13` aceito |
| `uspdev/senhaunica-socialite` | 2026-11-29 | 2027-02-28 | Nenhum advisory no `composer audit --locked` | `4.5.13` revalidada em `ETP-011` com transitivos `socialite v5.33.0`, `manager 4.10.0`, `spatie/laravel-permission 8.5.1` e `doctrine/dbal 4.6.0` |

Advisory crítico ou de exploração conhecida é triado imediatamente, sem esperar a janela trimestral. A correção pode ser uma atualização de patch dentro da janela fixada, uma nova tag registrada neste documento ou, quando a compatibilidade impedir a correção imediata, o risco é registrado na matriz de dependências com etapa corretiva e justificativa.

## 5. Mudança de tag

Toda mudança de tag das bibliotecas USP segue o fluxo:

1. o owner técnico avalia o changelog, as notas de release e os advisories da tag candidata;
2. a constraint e o `composer.lock` são atualizados na mesma alteração, mantendo `composer validate --strict` verde;
3. `make test` é executado e o resultado é anexado à evidência da etapa;
4. este documento é atualizado com a nova tag, o commit, a data da revisão e a próxima revisão;
5. a matriz de dependências é atualizada quando a mudança afetar versão-alvo do upgrade.

Não é permitido voltar a `dev-master` ou a referência móvel para essas duas bibliotecas. Fork não homologado só pode substituir a biblioteca com owner explícito e nova decisão de governança.

## 6. Evidência e verificação

- `composer.json` fixa `uspdev/replicado` em `>=1.28.9 <1.28.10` e `uspdev/senhaunica-socialite` em `>=4.5.13 <4.5.14`.
- `composer.lock` resolve as tags `1.28.9` e `4.5.13` nos commits registrados na Seção 3.
- `composer validate --strict` retorna exit code `0` com as constraints por janela.
- `composer show uspdev/replicado` e `composer show uspdev/senhaunica-socialite` exibem as tags `1.28.9` e `4.5.13`.
- `! grep -E '"(uspdev/replicado|uspdev/senhaunica-socialite)":\s*"dev-master' composer.json` retorna exit code `0`.
- `make test` executa a suíte real em `docker-compose.test.yml` com a árvore fixada.

A evidência da execução de `ETP-006` fica em `docs/auditoria/consolidado/execucao/ETP-006-volta-1-testes.log`.

## 7. Histórico de revisões

| Data | Tag `uspdev/replicado` | Tag `uspdev/senhaunica-socialite` | Evento |
|---|---|---|---|
| 2026-11-29 | `1.15.0` | `4.3.3` | Criação deste registro e pinagem por tag na etapa `ETP-006` do Ciclo 01. |
| 2026-11-29 | `1.28.9` | `4.5.13` | Atualização da linha intermediária Laravel 10.50.5 na etapa `ETP-010` do Ciclo 01. |
| 2026-11-29 | `1.28.9` | `4.5.13` | Revalidação das tags no salto Laravel 13.44.1 (`ETP-011`), com transitivos atualizados e `make test` verde. |
