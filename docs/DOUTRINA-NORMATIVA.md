# Doutrina Normativa — Eventos IME

- **Ciclo de referência:** 02
- **Data de revisão:** 2026-12-14
- **Fonte soberana:** [`NORMATIVA.md`](NORMATIVA.md)
- **Normativa vinculada:** `RGN-007`, `RGN-022`, `CTN-007`, `CTN-022`, `RRS-001`, `RRS-006`

Este documento descreve como o Eventos IME entende a hierarquia das decisões,
como uma decisão humana se transforma em norma e como a documentação viva é
mantida fiel a essa norma. Ele não substitui a `NORMATIVA`; explica o processo
que a produz e o modo de mantê-la.

## 1. Hierarquia das fontes

A autoridade documental segue uma ordem estrita. Em caso de conflito, o nível
superior prevalece e o inferior deve ser corrigido ou retirado:

1. **`docs/NORMATIVA.md`** — lei vigente: invariantes (`INV-xxx`), regras
   (`RGN-xxx`), diretrizes (`DTC-xxx`) e critérios (`CTN-xxx`).
2. **Deliberação do ciclo** — registro humano das decisões (`DOS-xxx`) que
   originam a norma. Ver `docs/ciclos/ciclo-02/deliberacao.md`.
3. **Plano aprovado do ciclo** — transforma as decisões em etapas verificáveis.
   Ver `docs/ciclos/ciclo-02/plano.md`.
4. **Documentação derivada** — este conjunto e os documentos temáticos; sintetiza
   e referencia, nunca contradiz.
5. **Código, testes e comentários** — realidade executável; fonte de verdade do
   que efetivamente roda, subordinada à norma quanto ao que deve ser.

Um artefato bruto de auditoria é **prova**, não lei. Ele não integra o histórico
versionado e não é lido como manual.

## 2. Prevalência da lei nova e substituição explícita

- A norma mais recente substitui a anterior apenas quando a substituição é
  **explícita** no rito de deliberação e normatização.
- Texto derivado que descreva comportamento superado deve ser atualizado ou
  removido; não se mantém documentação contraditória por conveniência.
- Conflito entre documentação derivada e `NORMATIVA` vira um novo item de
  deliberação (`DOS-xxx`); não se resolve por edição silenciosa da prosa.

## 3. Cláusulas pétreas e desbloqueio auditado

As invariantes globais do programa (`INV-001` a `INV-005`) são cláusulas pétreas
enquanto a norma as mantiver nessa condição. Elas cobrem:

- runtime e framework alvo do programa de atualização (`INV-001`);
- preservação dos fluxos prioritários e dos contratos públicos (`INV-002`);
- vedação de distribuição sem decisão de licença (`INV-003`);
- minimização e ciclo de vida de dados pessoais (`INV-004`);
- descontinuação da integração Google Calendar (`INV-005`).

O desbloqueio de uma cláusula pétrea exige: motivo registrado, decisão humana
formal, nova deliberação e atualização da `NORMATIVA` no mesmo rito. Não se
desbloqueia por edição de documento derivado nem por etapa de execução.

## 4. Anatomia de uma decisão humana

Toda decisão registrada na deliberação contém, no mínimo:

- **Identificador** `DOS-xxx` e natureza (política de negócio, diretriz técnica
  ou correção técnica unânime).
- **Opções** consideradas, com a escolha vencedora e as vedações (opções
  rejeitadas).
- **Justificativa** da decisão.
- **Condicionantes** do decisor.
- **Impacto normativo** (quais `RGN`, `DTC`, `CTN` cria ou altera).
- **Responsável e data** da decisão.

Decisão sem impacto normativo declarado é discussão, não norma.

## 5. Redação e padronização

- Todo conteúdo humano é escrito em **português do Brasil**, em norma culta.
- Identificadores de máquina permanecem em ASCII: `INV`, `RGN`, `DTC`, `CTN`,
  `DOS`, `ETP`, `RRS`, `FIS`.
- Nomes de arquivos, rotas e variáveis são citados como código, com caminho
  real.
- Toda afirmação sobre o sistema deve apontar para arquivo, rota, teste,
  configuração ou artefato. Incerta, é marcada como hipótese ou lacuna.

## 6. Estrutura e sincronia dos artefatos

O rito produz uma cadeia sincronizada:

- **pauta** — o que será decidido;
- **deliberação** — a decisão humana;
- **delta normativo** — a diferença aplicada à `NORMATIVA`;
- **`NORMATIVA`** — a lei consolidada;
- **plano** — as etapas verificáveis;
- **execução** — as mudanças atômicas;
- **fechamento** — prova e núcleo durável.

Cada elo referencia o anterior. Nenhum elo é reescrito fora de seu rito.

## 7. Cadeia de Prova Legislativa

A confiabilidade da norma depende de uma cadeia verificável:

```
pauta ↔ deliberação ↔ NORMATIVA ↔ plano ↔ execução ↔ fechamento
```

- A **pauta** origina a deliberação.
- A **deliberação** origina o delta e as regras vigentes.
- A **NORMATIVA** consolida o delta.
- O **plano** deriva da NORMATIVA e da deliberação.
- A **execução** implementa o plano em etapas atômicas.
- O **fechamento** prova o resultado e preserva o núcleo durável.

Uma lacuna em qualquer elo é registrada como risco (por exemplo `RRS-006`,
prova documental externa não versionada) e não mascarada.

## 8. Subordinação do planejamento à norma

O planejamento não cria regra. Ele decompõe o que a norma e a deliberação já
autorizaram. Quando o planejamento encontra necessidade não prevista, ela volta
à deliberação como novo item; o plano não a inventa.

## 9. Documentação viva: evidência, não duplicação

- Documentos derivados **sintetizam e referenciam**; não copiam relatórios
  brutos nem logs.
- Cada documento declara ciclo, data, fontes reais e gatilho de atualização.
- A documentação é derivada exclusivamente da norma vigente (`RGN-022`).
- Nenhum link interno aponta para diretório ignorado pelo controle de versão.
- Nenhum segredo, credencial ou dado pessoal real é aceito (`RGN-022`).
- O runtime documentado coincide com o código real: PHP 8.5 e Laravel 13.

## 10. Papéis

| Papel | Responsabilidade |
|---|---|
| Decisor humano | Aprova opções, condicionantes e vedações; responde pela decisão. |
| Motor de governança (`codar`) | Conduz auditoria, deliberação, normatização, planejamento e rastreio. |
| Agentes de auditoria | Levantam fatos, lacunas e riscos por disciplina. |
| Agente implementador | Executa uma etapa atômica sem ampliar escopo. |
| Verificadores | Conferem conformidade, segurança de dados e dependências/testes. |
| Comitê de Privacidade e Proteção de Dados | Mantém a política de retenção e DSAR. |

## 11. Como atualizar

Atualize este documento quando mudar:

- o rito de deliberação ou normatização;
- a lista de cláusulas pétreas;
- a estrutura dos artefatos de ciclo;
- a política de documentação viva e de airlock.

Toda atualização deve continuar coerente com a `NORMATIVA` e com
[`REFERENCIA-TECNICA.md`](REFERENCIA-TECNICA.md).

## Fontes

- `docs/NORMATIVA.md` — invariantes, regras, diretrizes e critérios vigentes.
- `docs/ciclos/ciclo-02/deliberacao.md` — decisões humanas do Ciclo 02.
- `docs/ciclos/ciclo-02/plano.md` — plano aprovado e etapas atômicas.
- `docs/ciclos/ciclo-02/gate.md` — selo determinístico da fase de planejamento.
- `docs/ciclos/ciclo-02/manifesto.md` — rastreabilidade durável.
- `docs/ciclos/README.md` — organização do núcleo durável.
