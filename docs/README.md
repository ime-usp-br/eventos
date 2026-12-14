# Documentação Viva — Eventos IME

- **Ciclo de consolidação:** 02
- **Data de revisão:** 2026-12-14
- **Runtime documentado:** PHP 8.5 e Laravel 13, conforme o código real
  (`Dockerfile`, `composer.json`, `composer.lock`)
- **Fonte soberana:** [`NORMATIVA.md`](NORMATIVA.md). Nenhum documento desta
  árvore pode contradizer a especificação normativa vigente.
- **Natureza:** porta de entrada documental derivada da norma. A evidência bruta
  de auditoria é prova, não manual, e é mantida fora do controle de versão.

Este diretório é o ponto de partida da documentação viva do Eventos IME. Ele
substitui o antigo `README.md` da raiz, agora marcado como obsoleto, e organiza
o conhecimento do projeto em documentos derivados, temáticos e duráveis. Todo
fato sobre o sistema aponta para arquivo, rota, teste, configuração ou artefato
real; onde a evidência não basta, a lacuna é registrada, não preenchida por
plausibilidade.

## Ordem de leitura recomendada

1. [`NORMATIVA.md`](NORMATIVA.md) — lei vigente do projeto (invariantes, regras,
   diretrizes e critérios).
2. [`DOUTRINA-NORMATIVA.md`](DOUTRINA-NORMATIVA.md) — como uma decisão se torna
   norma e como a documentação é mantida.
3. [`ARQUITETURA-E-METODOLOGIA.md`](ARQUITETURA-E-METODOLOGIA.md) — como o
   sistema é entendido, alterado e verificado.
4. [`GUIA-DE-USO.md`](GUIA-DE-USO.md) — playbooks de desenvolvimento, teste,
   deploy, backup e incidentes.
5. [`REFERENCIA-TECNICA.md`](REFERENCIA-TECNICA.md) — rotas, modelos, tabelas,
   variáveis, alvos do `Makefile` e artefatos.
6. [`CONTRATOS-DE-INTEGRACAO.md`](CONTRATOS-DE-INTEGRACAO.md) — fronteiras
   externas e internas que não podem quebrar.

## Se você quer saber X, leia Y

| Pergunta | Documento |
|---|---|
| Quais são as regras e invariantes vigentes? | [`NORMATIVA.md`](NORMATIVA.md) |
| Como uma decisão humana vira norma? | [`DOUTRINA-NORMATIVA.md`](DOUTRINA-NORMATIVA.md) |
| Como o sistema é estruturado e testado? | [`ARQUITETURA-E-METODOLOGIA.md`](ARQUITETURA-E-METODOLOGIA.md) |
| Como subir o ambiente, testar e implantar? | [`GUIA-DE-USO.md`](GUIA-DE-USO.md) |
| Quais rotas, modelos, variáveis e alvos existem? | [`REFERENCIA-TECNICA.md`](REFERENCIA-TECNICA.md) |
| Quais contratos externos não podem quebrar? | [`CONTRATOS-DE-INTEGRACAO.md`](CONTRATOS-DE-INTEGRACAO.md) |
| Qual é o contrato detalhado da API pública? | [`contracts/api-publica.md`](contracts/api-publica.md) |
| Como é o deploy e a operação em Portainer/NPM? | [`deploy/README.md`](deploy/README.md) |
| Como está o programa de atualização PHP/Laravel? | [`upgrade/README.md`](upgrade/README.md) |
| Quais são as licenças e a vedação de distribuição? | [`governance/licenca-e-uso-interno.md`](governance/licenca-e-uso-interno.md) |
| Como o tema institucional está congelado? | [`governance/tema-usp-congelado.md`](governance/tema-usp-congelado.md) |
| Como funcionam retenção, anonimização e DSAR? | [`governance/retencao-e-dsar.md`](governance/retencao-e-dsar.md) |
| Qual é o aviso e a divulgação de dados pessoais? | [`privacy/aviso-inscricao.md`](privacy/aviso-inscricao.md), [`privacy/divulgacao-publica.md`](privacy/divulgacao-publica.md) |
| Quais decisões e planos cada ciclo aprovou? | [`ciclos/README.md`](ciclos/README.md) |
| Onde estão os artefatos brutos de auditoria? | Mantidos fora do controle de versão (ver RRS-006 em [`NORMATIVA.md`](NORMATIVA.md)) |

## Mapa documental

### Documentos derivados da norma (este ciclo)

| Documento | Função |
|---|---|
| [`README.md`](README.md) | Índice e porta de entrada (este arquivo). |
| [`DOUTRINA-NORMATIVA.md`](DOUTRINA-NORMATIVA.md) | Hierarquia das fontes, processo decisório e Cadeia de Prova. |
| [`ARQUITETURA-E-METODOLOGIA.md`](ARQUITETURA-E-METODOLOGIA.md) | Arquitetura, domínio, fluxos P1 e metodologia de mudança. |
| [`GUIA-DE-USO.md`](GUIA-DE-USO.md) | Playbooks operacionais e troubleshooting. |
| [`REFERENCIA-TECNICA.md`](REFERENCIA-TECNICA.md) | Inventário técnico fiel ao código real. |
| [`CONTRATOS-DE-INTEGRACAO.md`](CONTRATOS-DE-INTEGRACAO.md) | Contratos de fronteira e risco residual de prova externa. |

### Documentos temáticos profundos (mantidos)

- [`deploy/README.md`](deploy/README.md) — contrato de deploy, variáveis e runbooks.
- [`upgrade/README.md`](upgrade/README.md) — programa faseado de atualização.
- [`upgrade/matriz-dependencias.md`](upgrade/matriz-dependencias.md) — matriz de dependências.
- [`upgrade/escopo-e-exclusoes.md`](upgrade/escopo-e-exclusoes.md) — fechamento de escopo do Ciclo 01.
- [`governance/bibliotecas-usp.md`](governance/bibliotecas-usp.md) — pinagem das bibliotecas USP.
- [`governance/licenca-e-uso-interno.md`](governance/licenca-e-uso-interno.md) — uso interno e licença.
- [`governance/tema-usp-congelado.md`](governance/tema-usp-congelado.md) — congelamento do tema.
- [`governance/retencao-e-dsar.md`](governance/retencao-e-dsar.md) — retenção e DSAR.
- [`privacy/aviso-inscricao.md`](privacy/aviso-inscricao.md) — aviso de inscrição.
- [`privacy/divulgacao-publica.md`](privacy/divulgacao-publica.md) — divulgação de defesas.
- [`contracts/api-publica.md`](contracts/api-publica.md) — contrato da API pública.
- [`contracts/schemas/api-eventos.schema.json`](contracts/schemas/api-eventos.schema.json) — esquema de eventos.
- [`contracts/schemas/api-defesas.schema.json`](contracts/schemas/api-defesas.schema.json) — esquema de defesas.
- [`quality/login-senhaunica.md`](quality/login-senhaunica.md) — login Senha Única.
- [`acessibilidade/checklist-ctn-016.md`](acessibilidade/checklist-ctn-016.md) — checklist de acessibilidade.
- [`acessibilidade/divida-e-prazos.md`](acessibilidade/divida-e-prazos.md) — dívida e prazos de acessibilidade.

### Núcleo durável dos ciclos

- [`ciclos/README.md`](ciclos/README.md) — diferença entre núcleo durável e artefato bruto.
- `ciclos/ciclo-02/` — `deliberacao.md`, `plano.md`, `gate.md` e `manifesto.md`.

## Como manter esta documentação

- **Fonte de verdade:** a `NORMATIVA` vence a narrativa; a deliberação vence o
  plano; o plano vence a execução já superada; o código real vence a suposição.
- **Gatilhos de atualização:** nova deliberação, alteração de runtime
  (`Dockerfile`/`composer.lock`), mudança de contrato público, mudança de rotas
  ou variáveis, e revisão trimestral do tema congelado.
- **Regra de não duplicação:** sintetize e referencie; não copie relatórios
  brutos nem logs.
- **Airlock:** nenhum segredo, credencial, dado pessoal real, CPF/CNPJ ou número
  institucional entra na documentação. A varredura automatizada é executada por
  `scripts/verify-scope.sh` (`make verify-scope`).
- **Critério de pronto documental:** todo documento tem dono, data, fontes reais
  e gatilho de atualização; nenhum link interno quebrado; nenhum diretório
  ignorado referenciado como link.

## Verificação

```sh
make prod-check     # contrato de deploy, licença e runtime
make verify-scope   # governança documental, airlock de PII e regressão
make test           # suíte PHPUnit na stack Docker isolada
```

`make verify-scope` executa a varredura de dados pessoais e credenciais em toda
a documentação versionada e confere a integridade dos links dos documentos
derivados.

## Fontes

- `docs/NORMATIVA.md`
- `docs/ciclos/ciclo-02/plano.md`, `docs/ciclos/ciclo-02/deliberacao.md`,
  `docs/ciclos/ciclo-02/gate.md`, `docs/ciclos/ciclo-02/manifesto.md`
- `README.md` (raiz, obsoleto), `Dockerfile`, `composer.json`, `composer.lock`
- `Makefile`, `scripts/verify-scope.sh`, `scripts/prod-check.sh`
- `docs/deploy/README.md`, `docs/upgrade/README.md`,
  `docs/governance/licenca-e-uso-interno.md`,
  `docs/governance/tema-usp-congelado.md`
