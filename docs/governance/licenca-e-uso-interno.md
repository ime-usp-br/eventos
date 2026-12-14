# Registro de uso interno, licenças e vedação de distribuição

- **Sistema:** Eventos IME
- **Vigência:** Ativa (Criada no Ciclo 01)
- **Decisão de origem:** `DOS-004` — Opção `[A]`: aceitar formalmente o uso interno documentado, sem distribuição.
- **Data e responsável pela decisão:** 2026-11-29 20:25:43 — Decisor do Ciclo 01.
- **Normativa vinculada:** `INV-003`, `RGN-005`, `CTN-005`, `RRS-002`.
- **Evidência de origem:** `docs/NORMATIVA.md`, `docs/auditoria/consolidado/deliberacao-ciclo-01.md`, `composer.json`, `composer.lock`.

## 1. Declaração de uso interno

O Eventos IME é mantido exclusivamente para **uso interno** no Instituto de Matemática e Estatística da Universidade de São Paulo (IME-USP). O sistema atende os fluxos internos de eventos, inscrições, defesas e divulgação institucional, sem oferta ao público como produto ou serviço.

Este registro é a evidência consultada antes de qualquer publicação ou mudança de uso. Ele não substitui parecer jurídico e não autoriza distribuição.

## 2. Licença declarada do projeto

O `composer.json` declara `license: MIT` para o código do projeto. Essa declaração **não foi alterada** por esta etapa e não é reinterpretada como autorização de distribuição. O upgrade técnico previsto no Ciclo 01 também não altera a situação de licenciamento.

## 3. Dependências com licença GPL

A árvore de dependências resolve pacotes GPL, diretos e transitivos. A tabela abaixo é a lista de referência e é validada por `make prod-check` contra o `composer.lock`.

| Pacote | Versão observada | Licença | Tipo | Uso no sistema |
|---|---|---|---|---|
| `uspdev/laravel-usp-theme` | `2022.11.28` | GPL-2.0-or-later | direta | Layout e identidade visual institucional |
| `uspdev/replicado` | `1.28.9` | GPL-2.0-or-later | direta | Integração com o Replicado USP |
| `uspdev/senhaunica-socialite` | `4.5.13` | GPL-2.0-or-later | direta | Autenticação Senha Única USP |
| `uspdev/cache` | `1.1.0` | GPL-3.0-or-later | transitiva | Cache das consultas ao Replicado |
| `nette/schema` | `v1.4.0` | BSD-3-Clause / GPL-2.0-only / GPL-3.0-only | transitiva | Dependência transitiva (dupla licença) |
| `nette/utils` | `v4.1.6` | BSD-3-Clause / GPL-2.0-only / GPL-3.0-only | transitiva | Dependência transitiva (dupla licença) |

Para `nette/schema` e `nette/utils`, a licença BSD-3-Clause é a alternativa aplicável; os termos GPL constam apenas como opção do pacote.

As versões resolvidas de `nette/schema` e `nette/utils` acima são as efetivamente
fixadas no `composer.lock` após o programa de atualização (Ciclo 02) e são
conferidas por `make prod-check` contra o lock. A escolha da alternativa
BSD-3-Clause permanece válida e não altera a declaração MIT do projeto nem
autoriza distribuição.

## 4. Incompatibilidade entre a declaração MIT e o copyleft GPL

As licenças `GPL-2.0-or-later` e `GPL-3.0-or-later` impõem obrigações de copyleft quando há distribuição do conjunto. A declaração MIT do projeto é incompatível com essas obrigações caso o sistema seja distribuído ou ofertado de modo que configure distribuição.

Enquanto não houver decisão formal de relicença ou de substituição das bibliotecas GPL, o uso permanece restrito ao contexto interno documentado neste registro.

## 5. Vedação de distribuição e de oferta

É **vedado** distribuir, publicar, sublicenciar, disponibilizar para terceiros ou ofertar o sistema como serviço, no todo ou em parte, sem decisão formal prévia.

O sistema **não é distribuído** e **não pode ser distribuído** enquanto a incompatibilidade entre a licença MIT declarada e as dependências GPL não for formalmente resolvida.

Qualquer mudança de uso que possa configurar distribuição exige, antes da publicação ou da oferta:

1. parecer jurídico registrado (pendência `PND-011`);
2. decisão formal de relicença ou de substituição das bibliotecas GPL;
3. **nova deliberação** registrada no ciclo de governança;
4. atualização deste registro e dos artefatos `NOTICE` e `README.md`.

A aceitação do risco `RRS-002` (passivo GPL latente sob uso interno) não constitui autorização permanente e implícita para distribuir.

## 6. Decisão registrada

- A decisão `[A]` de `DOS-004` aceita o uso interno documentado e mantém o sistema sem distribuição.
- A decisão precede qualquer distribuição e não é substituída pelo upgrade técnico.
- A relicença do projeto ou a substituição de bibliotecas GPL depende de aprovação formal e não é executada por esta etapa.

## 7. Reavaliação e governança

Este registro deve ser reavaliado:

- antes de qualquer publicação, oferta como serviço ou cessão a terceiros;
- quando uma dependência GPL for adicionada, removida ou trocada de versão;
- quando a licença declarada do projeto for alterada;
- a cada revisão de ciclo de governança.

## 8. Evidência e verificação

- `composer.json` mantém `license: MIT`.
- `composer.lock` contém as dependências GPL listadas na Seção 3.
- `make prod-check` valida a existência deste registro, a declaração de uso interno, a vedação de distribuição e a cobertura das dependências GPL do `composer.lock`.
- O arquivo `NOTICE` repete a declaração de uso interno e a vedação de distribuição para acompanhar o repositório.

## 9. Histórico

| Data | Evento |
|---|---|
| 2026-11-29 20:25:43 | Decisão `[A]` de `DOS-004` pelo Decisor do Ciclo 01. |
| 2026-11-29 | Criação deste registro na etapa `ETP-005` do Ciclo 01. |
| 2026-12-14 | Atualização das versões resolvidas de `nette/schema` (`v1.4.0`) e `nette/utils` (`v4.1.6`) sob dupla licença, no Ciclo 02. |
