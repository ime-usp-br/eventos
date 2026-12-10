# Proposta Ativa — Documentação Viva nos Moldes do `codar-cli` (Ciclo 02)

> **Uso deste arquivo:** esta é a proposta-fonte do Ciclo 02. Ela deve ser
> consumida pelo próprio `codar` como entrada de `--propor-arquivo`. O motor
> persiste o conteúdo em `docs/auditoria/_proposta_ativa.md` e o injeta na
> auditoria, na consolidação, na deliberação, na normatização e no planejamento.
>
> ```bash
> codar auditar --projeto . \
>   --propor-arquivo docs/proposta-documentacao-ciclo-02.md \
>   --gerar-pacote
> ```

## Ficha da Proposta

| Campo | Valor |
|---|---|
| Projeto | Eventos IME |
| Ciclo pretendido | 02 |
| Natureza | Documentação viva e governança documental |
| Base normativa | `docs/NORMATIVA.md` (Ciclo 01, vigente) |
| Base de evidência | `docs/auditoria/_arquivo/ciclo-01/` e documentos vigentes em `docs/` |
| Resultado esperado | Conjunto documental canônico, navegável, rastreável e atualizável, no mesmo molde funcional da documentação do `codar-cli` |
| Fora do escopo | Alterar comportamento da aplicação, concluir o upgrade para PHP 8.5/Laravel 13, distribuir o sistema ou reativar integrações descontinuadas |
| Data da proposta | 2026-12-07 |

## 1. Contexto

O Eventos IME já possui uma base documental relevante, mas fragmentada:

- `docs/NORMATIVA.md` consolida o Ciclo 01 com invariantes (`INV-xxx`),
  regras (`RGN-xxx`), diretrizes (`DTC-xxx`) e critérios (`CTN-xxx`);
- `docs/auditoria/_arquivo/ciclo-01/` preserva os 12 relatórios de disciplina,
  o dossiê consolidado, a deliberação, o plano, as revisões, o gate e o
  fechamento;
- existem documentos operacionais e temáticos em `docs/deploy/`,
  `docs/upgrade/`, `docs/governance/`, `docs/privacy/`, `docs/quality/`,
  `docs/contracts/` e `docs/acessibilidade/`;
- o `README.md` funciona como porta de entrada, mas não há um índice
  documental único, uma doutrina normativa própria, uma visão de arquitetura e
  metodologia, um guia de uso consolidado, uma referência técnica nem um
  contrato único das integrações externas.

O `codar-cli` (`../corte-cli`) demonstra um molde maduro de documentação viva:
doutrina, arquitetura e metodologia, guia de uso, referência, contratos,
normativa, ciclos duráveis, planos e auditoria bruta. O objetivo deste ciclo é
reproduzir esse **molde funcional** no Eventos IME, adaptando os nomes e o
conteúdo ao fato de o Eventos IME ser um sistema web Laravel, e não uma CLI.

O Ciclo 02 é **documental**. Ele não é o ciclo de implementação do upgrade
`ETP-013` e não substitui os ciclos técnicos já planejados.

## 2. Objetivo

Produzir, com o próprio `codar`, um conjunto de documentos vivos que permita a
uma pessoa nova no projeto responder, sem arqueologia:

1. **O que é o sistema, quais fluxos são prioritários e quais são as regras
   vigentes?** (`NORMATIVA` + `ARQUITETURA-E-METODOLOGIA`)
2. **Como as decisões são tomadas e como uma regra se torna vigente?**
   (`DOUTRINA-NORMATIVA`)
3. **Como desenvolver, testar, implantar, fazer backup, restaurar e reverter?**
   (`GUIA-DE-USO`)
4. **O que existe tecnicamente: rotas, modelos, tabelas, jobs, variáveis,
   alvos do Makefile e artefatos?** (`REFERENCIA-TECNICA`)
5. **Quais contratos o sistema expõe e consome, e como não quebrá-los?**
   (`CONTRATOS-DE-INTEGRACAO` + `docs/contracts/api-publica.md`)
6. **O que foi decidido em cada ciclo e onde está a prova?**
   (`docs/ciclos/` + `docs/auditoria/`)

A documentação produzida deve ser a **porta de entrada canônica** do projeto e
deve continuar verdadeira após o Ciclo 02. Ela não é um relatório de auditoria
nem uma cópia da documentação do `codar-cli`.

## 3. Não Objetivos

- Não alterar código de aplicação em `app/`, `routes/`, `config/`, `database/`,
  `resources/`, `public/` ou `docker/`.
- Não executar o upgrade para PHP 8.5/Laravel 13 (`ETP-013`); o estado real
  continua sendo PHP 8.4 e Laravel 13.44.1, conforme o `README.md`.
- Não declarar concluída qualquer etapa do programa de atualização.
- Não reativar Google Calendar nem criar nova integração (`INV-005`).
- Não distribuir, publicar ou ofertar o sistema como serviço (`INV-003`,
  `RGN-005`).
- Não substituir a `docs/NORMATIVA.md` por documentação narrativa. A
  `NORMATIVA` permanece soberana e só muda pelo rito de deliberação e
  normatização.
- Não duplicar os relatórios brutos de `docs/auditoria/`; a documentação viva
  sintetiza e referencia, não copia.
- Não criar dívida documental sem dono, prazo e critério de atualização.

## 4. Princípios do Molde

A inspiração no `codar-cli` é de **forma e função**, não de conteúdo:

1. **Fonte de verdade explícita.** Cada documento declara o que é soberano,
   o que é derivado e o que é histórico. A `NORMATIVA` vence a narrativa; a
   deliberação vence o plano; o plano vence a execução já superada.
2. **Separação entre durável e descartável.** O núcleo decisório de cada ciclo
   fica em `docs/ciclos/ciclo-XX/`; os relatórios brutos e logs ficam em
   `docs/auditoria/` e não são a leitura principal.
3. **Evidência acima de opinião.** Todo fato sobre o sistema deve apontar para
   arquivo, rota, teste, configuração ou artefato de auditoria. Separe
   explicitamente **FATO OBSERVADO**, **INTERPRETAÇÃO**, **HIPÓTESE** e
   **LACUNA** quando houver incerteza.
4. **Documentação viva.** Cada documento tem ciclo, data, commit de referência,
   fontes e uma seção "Como atualizar". Documento sem dono e sem gatilho de
   atualização é dívida, não documentação.
5. **Rastreabilidade.** Os documentos citam `INV-xxx`, `RGN-xxx`, `DTC-xxx`,
   `CTN-xxx`, `DOS-xxx`, `ETP-xxx` e os relatórios de origem quando aplicável.
6. **PT-BR e norma culta.** Todo conteúdo humano é escrito em português do
   Brasil; identificadores de máquina permanecem em ASCII.
7. **Segurança e privacidade por padrão.** Nenhum segredo, token, senha,
   credencial, dado pessoal real ou CPF/CNPJ real entra na documentação. Use
   placeholders `<REDACTED_*>` e exemplos fictícios.
8. **Sem invenção.** Onde a evidência não bastar, registre a lacuna e a
   pergunta; não preencha com plausibilidade.

## 5. Estrutura-Alvo

### 5.1 Mapa de equivalência com o `codar-cli`

| `codar-cli` | Eventos IME | Função |
|---|---|---|
| `docs/NORMATIVA.md` | `docs/NORMATIVA.md` (existente) | Lei vigente do projeto. |
| `docs/DOUTRINA-NORMATIVA.md` | `docs/DOUTRINA-NORMATIVA.md` (novo) | Hierarquia das fontes, processo decisório e Cadeia de Prova. |
| `docs/ARQUITETURA-E-METODOLOGIA.md` | `docs/ARQUITETURA-E-METODOLOGIA.md` (novo) | Como o sistema é entendido, alterado e verificado. |
| `docs/GUIA-DE-USO.md` | `docs/GUIA-DE-USO.md` (novo) | Playbooks operacionais. |
| `docs/REFERENCIA-CLI.md` | `docs/REFERENCIA-TECNICA.md` (novo) | Referência do que existe: rotas, modelos, alvos, variáveis e artefatos. |
| `docs/CONTRATOS-DE-PROMPTS.md` | `docs/CONTRATOS-DE-INTEGRACAO.md` (novo) | Contratos de fronteira: APIs, Replicado, Senha Única, e-mail, WordPress e operação. |
| `docs/ciclos/` | `docs/ciclos/` (novo) | Núcleo durável por ciclo. |
| `docs/planos/` | `docs/planos/` (novo) | Planos longos e ideias de evolução. |
| `docs/auditoria/` | `docs/auditoria/` (existente) | Evidência bruta, arquivo e consolidação. |
| `docs/README.md` (implícito no README raiz) | `docs/README.md` (novo) | Índice e porta de entrada documental. |

> O `codar-cli` documenta uma CLI; o Eventos IME documenta um sistema web.
> Por isso `REFERENCIA-CLI` vira `REFERENCIA-TECNICA` e
> `CONTRATOS-DE-PROMPTS` vira `CONTRATOS-DE-INTEGRACAO`. O restante do molde
> é preservado.

### 5.2 Árvore documental desejada

```text
docs/
├── README.md                         # novo: índice e porta de entrada
├── NORMATIVA.md                      # existente: soberana
├── DOUTRINA-NORMATIVA.md             # novo
├── ARQUITETURA-E-METODOLOGIA.md      # novo
├── GUIA-DE-USO.md                    # novo
├── REFERENCIA-TECNICA.md             # novo
├── CONTRATOS-DE-INTEGRACAO.md        # novo
├── ciclos/                           # novo
│   ├── README.md
│   ├── ciclo-01/                     # núcleo durável do Ciclo 01
│   │   ├── deliberacao.md
│   │   ├── plano.md
│   │   ├── gate.md
│   │   └── manifesto.md
│   └── ciclo-02/                     # gerado por este ciclo
│       ├── deliberacao.md
│       ├── plano.md
│       ├── gate.md
│       ├── manifesto.md
│       └── riscos-residuais.md       # quando houver
├── planos/                           # novo
│   └── README.md
├── auditoria/                        # existente: evidência bruta
├── deploy/                           # existente
├── upgrade/                          # existente
├── governance/                       # existente
├── privacy/                          # existente
├── quality/                          # existente
├── contracts/                        # existente
└── acessibilidade/                   # existente
```

### 5.3 Documentos existentes que permanecem

`docs/deploy/README.md`, `docs/upgrade/README.md`,
`docs/governance/*.md`, `docs/privacy/*.md`, `docs/quality/*.md`,
`docs/contracts/*.md` e `docs/acessibilidade/*.md` **não são reescritos nem
movidos**. A documentação nova os referencia como fontes temáticas profundas.
O `README.md` da raiz recebe apenas a atualização de links necessária.

## 6. Conteúdo Mínimo de Cada Documento

### 6.1 `docs/README.md` — Índice e Porta de Entrada

- Propósito, público e ordem de leitura recomendada.
- Tabela "Se você quer saber X, leia Y".
- Status documental: ciclo atual, data, commit de referência.
- Mapa de todos os documentos, incluindo os temáticos existentes.
- Seção "Como manter esta documentação": gatilhos de atualização, dono e
  critério de pronto documental.
- Links para `NORMATIVA`, `docs/ciclos/`, `docs/auditoria/` e
  `docs/planos/`.

### 6.2 `docs/DOUTRINA-NORMATIVA.md` — Doutrina e Processo Legislativo

Inspirado em `../corte-cli/docs/DOUTRINA-NORMATIVA.md`, adaptado ao Eventos
IME. Deve conter:

- Hierarquia das fontes: `NORMATIVA` > deliberação do ciclo > plano aprovado >
  documentação derivada > código e comentários.
- Prevalência da lei nova e princípio da substituição explícita.
- Regime das Cláusulas Pétreas (`Vigência: Pétrea (Produção)` e
  `Cláusula Pétrea: Sim`) e o procedimento de desbloqueio auditado.
- Anatomia da decisão humana: opções, recomendação, justificativa,
  consequências, responsável e data.
- Dever de redação em norma culta PT-BR e padronização de IDs.
- Estrutura e sincronia dos artefatos: pauta, deliberação, delta normativo,
  `NORMATIVA`, plano.
- Cadeia de Prova Legislativa: pauta ↔ deliberação ↔ `NORMATIVA` ↔ plano ↔
  execução ↔ fechamento.
- Subordinação do planejamento à norma e prioridade de contexto.
- Regras de documentação viva: evidência, não duplicação, atualização por
  ciclo e arquivamento.
- Papéis: decisor humano, `codar`, agentes de auditoria, implementadores e
  verificadores.

### 6.3 `docs/ARQUITETURA-E-METODOLOGIA.md` — Arquitetura e Metodologia

Inspirado em `../corte-cli/docs/ARQUITETURA-E-METODOLOGIA.md`. Deve conter:

- Princípios do projeto: uso interno, preservação dos fluxos P1, upgrade
  faseado, evidência, segurança e privacidade.
- Visão do sistema: Laravel 13.44.1, PHP 8.4, MySQL externo por domínio,
  Portainer/Nginx Proxy Manager, filas, scheduler, storage e integrações.
- Mapa de domínio e fluxos P1: login, evento, inscrição, defesa, importação
  do Replicado, API pública e notificações.
- Mapa de código: rotas, controllers, models, services, jobs, mail, views e
  integrações, com caminhos reais.
- Arquitetura de dados: entidades, relações, migrations, retenção e riscos.
- Estratégia de testes: PHPUnit em stack Docker isolada, E2E Playwright,
  `make test`, `make test-e2e`, `make prod-check`, `make verify-scope`.
- Operação: deploy, healthcheck, backup/restore, rollback, observabilidade e
  limites conhecidos.
- Metodologia de mudança: `NORMATIVA`, ciclos do `codar`, planejamento,
  execução por etapa, verificação e fechamento.
- Separação explícita entre **as-built** (o que existe hoje) e **to-be**
  (upgrade planejado), sem declarar concluído o que não foi.
- Riscos conhecidos e mapa de decisões (`RRS-xxx` quando existirem).
- Referências aos 12 relatórios do Ciclo 01 e aos documentos temáticos.

### 6.4 `docs/GUIA-DE-USO.md` — Playbooks Operacionais

Inspirado em `../corte-cli/docs/GUIA-DE-USO.md`. Deve conter, no mínimo:

- Playbook 0 — Preparação do ambiente e leitura do `.env.example`.
- Playbook 1 — Desenvolvimento local (`make up`, `make migrate`, `make seed`,
  `make logs`, `make health`).
- Playbook 2 — Testes (`make test`, `make test-e2e`, limitações de execução
  fora do container).
- Playbook 3 — Deploy e operação via Portainer/NPM, incluindo healthcheck e
  cabeçalhos.
- Playbook 4 — Backup e restore de banco e storage, com os scripts reais.
- Playbook 5 — Upgrade para Laravel 13/PHP 8.5 e uso de `make prod-check`,
  `make deps-baseline` e `docs/upgrade/`.
- Playbook 6 — Acessibilidade e E2E.
- Playbook 7 — Incidentes, rollback e troubleshooting.
- Playbook 8 — Governança documental e ciclo do `codar`.
- Tabela de erros comuns, causa provável e ação segura.

### 6.5 `docs/REFERENCIA-TECNICA.md` — Referência do Sistema

Substitui a `REFERENCIA-CLI` do molde. Deve conter:

- Convenções de nomes, caminhos e identificadores.
- Alvos do `Makefile` com finalidade, efeito e pré-requisitos.
- Variáveis de ambiente por grupo, com valores fictícios e sem segredos.
- Rotas web e endpoints de API, com método, autenticação e resposta resumida;
  detalhes ficam em `docs/contracts/api-publica.md`.
- Modelos, tabelas e relações relevantes.
- Jobs, scheduler, filas, mail e storage.
- Serviços Docker e seus papéis.
- Scripts em `scripts/` e artefatos gerados.
- Comandos de diagnóstico e verificação (`make config`, `make health`,
  `make prod-check`, `make verify-scope`).
- Comandos do `codar` usados na governança, sem confundir o motor com a
  aplicação.
- Tabela de artefatos de auditoria e ciclos, com o que é durável e o que é
  descartável.

### 6.6 `docs/CONTRATOS-DE-INTEGRACAO.md` — Contratos de Fronteira

Substitui a `CONTRATOS-DE-PROMPTS` do molde. Deve conter uma ficha por
integração, com direção, autenticação, payload, erros, versionamento,
consumidores, testes e dono:

- API pública `/api/eventos` e `/api/defesas` (link para o contrato detalhado).
- Replicado USP (importação de defesas).
- Senha Única USP / `senhaunica-socialite` (login e sessão).
- E-mail e notificações.
- WordPress shortcode consumidor da API pública.
- Nginx Proxy Manager, Portainer e healthchecks.
- Storage de anexos e imagens.
- Google Calendar como integração **descontinuada** (`INV-005`), com o que
  ainda existe e o que não pode ser reativado.
- Contratos internos entre jobs, filas, scheduler e banco.

### 6.7 `docs/ciclos/` — Núcleo Durável

- `README.md` explicando a diferença entre núcleo durável e artefato bruto.
- `ciclo-01/`: síntese durável do Ciclo 01, com `deliberacao.md`, `plano.md`,
  `gate.md` e `manifesto.md`, referenciando o arquivo bruto em
  `docs/auditoria/_arquivo/ciclo-01/` sem reescrevê-lo.
- `ciclo-02/`: produzido por este ciclo, com os mesmos artefatos e
  `riscos-residuais.md` quando aplicável.
- Regra de nomenclatura e de imutabilidade do histórico.

### 6.8 `docs/planos/` — Planos Longos

- `README.md` com índice, status, ciclo e links.
- Referência ao plano de upgrade já existente em `docs/upgrade/`.
- Espaço para ideias de melhoria, sem transformar ideia em regra vigente.

### 6.9 `docs/auditoria/` — Evidência Bruta

- Não é reescrita.
- Recebe o diretório do Ciclo 02, a proposta ativa e os relatórios.
- O `README.md` raiz deve deixar claro que a leitura primária é a documentação
  viva; a auditoria é prova, não manual.

## 7. Como o `codar` Gera Esta Documentação

### 7.1 Pré-requisitos e `.codar.toml`

O repositório ainda não possui `.codar.toml`. A Fase 0 deve gerá-lo com
`codar init` e revisar os comandos de teste, porque o Eventos IME não executa
`php artisan test` diretamente no host: a suíte suportada é a stack Docker de
`docker-compose.test.yml`, acionada por `make test`.

Trecho esperado do `.codar.toml` após revisão:

```toml
[testes]
cmd_etapa = "make test"
cmd_global = "make test"
mutacao = false

[git]
branch_protegida = ["main"]
isolar_branch = true
push_auto = false

[limites]
max_chamadas_sessao = 120

[airlock]
sanitizar_padrao = true
ignorar_padroes = []
ignorar_termos = []

[visual]
# url_base = "http://localhost:8000"
rotas = []
timeout_pagina = 30000

[eol]
permitir_rede = false
cache_ttl_horas = 24
```

Regras:

- O `codar init` usa modelos fixos e pode gerar `php artisan test` por detectar
  Laravel; a revisão para `make test` é obrigatória e deve ser registrada.
- `[visual]` só deve ser preenchido se a stack estiver de pé e as rotas forem
  verificadas; não invente rotas.
- `[eol].permitir_rede` permanece `false` por padrão.
- `push_auto = false`: nenhum push ou merge automático. A publicação é humana.
- O `codar doctor` deve ser executado após a revisão, sem custo de tokens.

### 7.2 Sequência Canônica

```bash
CODAR="${CODAR:-codar}"
if ! command -v "$CODAR" >/dev/null 2>&1 && [ -x ../corte-cli/.venv/bin/codar ]; then
  CODAR=../corte-cli/.venv/bin/codar
fi

"$CODAR" --version
"$CODAR" init --projeto .
# revisar .codar.toml: cmd_etapa/cmd_global = "make test"
"$CODAR" doctor --projeto .

# Fase 1 — Diagnóstico focado na proposta documental
"$CODAR" auditar --projeto . \
  --propor-arquivo docs/proposta-documentacao-ciclo-02.md \
  --gerar-pacote

"$CODAR" status --projeto .

# Fase 2 — Deliberação e normatização
"$CODAR" deliberar --projeto . --ciclo 02 --normatizar-ao-concluir
"$CODAR" validar --projeto .

# Fase 3 — Planejamento, banca e Gate
"$CODAR" planejar --projeto . --ciclo 02
"$CODAR" validar --projeto .

# Fase 4 — Execução dos ETPs documentais
"$CODAR" executar --projeto . --ciclo 02

# Fase 5 — Fechamento, Sign-Off e arquivamento
"$CODAR" rastrear --projeto .
"$CODAR" fechar --projeto . --ciclo 02 --cmd-teste-global "make test"
```

Observações:

- `--gerar-pacote` executa a consolidação ao final da Fase 1. Como a proposta é
  nova, a consolidação é forçada.
- `--propor-arquivo` lê este arquivo; o `codar` grava a cópia ativa em
  `docs/auditoria/_proposta_ativa.md`.
- `--pular-concluidos` não deve ser usado na primeira execução deste ciclo,
  para não reutilizar laudos antigos não focados na documentação.
- `codar status` é a fonte de verdade sobre o que já existe; consulte antes de
  retomar.
- `codar validar` e `codar rastrear` são determinísticos e não gastam tokens.
  Avisos preexistentes devem ser registrados; não os mascare como limpos.
- Se a suíte global não puder rodar no ambiente, o fechamento deve refletir
  isso com ressalva explícita, nunca com aprovação fictícia.

### 7.3 Caminho Econômico (Modo Híbrido v2)

Se a deliberação optar por conduzir a redação em um modelo de fronteira
externo, o fluxo suportado é:

```bash
"$CODAR" empacotar --projeto . --enxuto --sanitizar
"$CODAR" hibrido --prompt 1
"$CODAR" hibrido --prompt 2 --saida prompt-delta.md
"$CODAR" hibrido --prompt 3 --saida prompt-plano.md
"$CODAR" validar --projeto . --plano plano.md --delta-normativo delta.md
"$CODAR" planejar --projeto . --importar-plano plano.md \
  --delta-normativo delta.md --aprovar-gate
```

O caminho híbrido não dispensa a validação determinística nem o Gate. Ele é
uma alternativa de custo, não um atalho de governança.

### 7.4 O Que Cada Fase Deve Produzir

| Fase | Saída esperada | Papel na documentação |
|---|---|---|
| 0 | `.codar.toml` revisado e diagnóstico do ambiente | Garantir que o motor usa os comandos reais do projeto. |
| 1 | 12 relatórios, dossiê, pauta, índice e `_proposta_ativa.md` | Levantar fatos, lacunas e decisões documentais. |
| 2 | Deliberação do Ciclo 02 e `NORMATIVA` atualizada pelo rito | Fixar a política documental e eventuais regras novas. |
| 3 | Plano com ETPs documentais, revisões e Gate | Transformar a proposta em etapas verificáveis. |
| 4 | Documentos em `docs/` e commits atômicos por etapa | Produzir a documentação viva. |
| 5 | Relatório de fechamento, Sign-Off e núcleo durável | Provar, arquivar e deixar o próximo ciclo limpo. |

## 8. Entregáveis e Ondas de Execução

A Fase 3 deve transformar estes entregáveis em ETPs atômicos. A ordem abaixo é
uma recomendação de dependência, não um plano fechado.

### Onda 1 — Fundação e Navegação

1. **`docs/README.md`** — índice, mapa, ordem de leitura e política de
   atualização.
2. **`docs/ciclos/README.md`** e **`docs/planos/README.md`** — contratos de
   organização do durável e do histórico.
3. **`.codar.toml`** — configuração revisada e documentada.

### Onda 2 — Doutrina e Arquitetura

4. **`docs/DOUTRINA-NORMATIVA.md`** — hierarquia, processo, cláusulas pétreas,
   Cadeia de Prova e política documental.
5. **`docs/ARQUITETURA-E-METODOLOGIA.md`** — sistema, domínio, fluxos P1,
   mapa de código, dados, testes, operação e metodologia.

### Onda 3 — Operação e Referência

6. **`docs/GUIA-DE-USO.md`** — playbooks de desenvolvimento, teste, deploy,
   backup, upgrade, incidentes e governança.
7. **`docs/REFERENCIA-TECNICA.md`** — rotas, modelos, tabelas, jobs, variáveis,
   Makefile, scripts e artefatos.
8. **`docs/CONTRATOS-DE-INTEGRACAO.md`** — contratos externos e internos.

### Onda 4 — Núcleo Durável e Consistência

9. **`docs/ciclos/ciclo-01/`** — síntese durável do ciclo já encerrado, com
   links para o arquivo bruto.
10. **`docs/ciclos/ciclo-02/`** — núcleo durável gerado pelo fechamento.
11. **Consistência final** — links, IDs, referências cruzadas, remoção de
    duplicações e atualização dos links do `README.md` raiz.

## 9. Critérios de Aceite Verificáveis

A documentação só está pronta quando:

1. Todos os arquivos da seção 5.2 existem, exceto `riscos-residuais.md`, que é
   opcional e só aparece se houver risco aceito.
2. Cada documento novo contém as seções mínimas da seção 6 e uma seção
   "Fontes" com caminhos reais.
3. O `docs/README.md` referencia todos os documentos e nenhum link interno
   está quebrado.
4. A documentação não duplica relatórios brutos: referência + síntese.
5. Nenhum segredo, token, senha, credencial, dado pessoal real ou CPF/CNPJ real
   aparece em `docs/`. Placeholders e exemplos fictícios são permitidos.
6. Nenhuma afirmação sobre o sistema fica sem evidência ou sem marcação de
   hipótese/lacuna.
7. `docs/NORMATIVA.md` não é alterada fora do rito de deliberação e
   normatização; o delta aprovado é o único permitido.
8. `codar validar --projeto .` não introduz novos avisos; avisos preexistentes
   ficam registrados com justificativa.
9. `codar rastrear --projeto .` é executado e o resultado é registrado; novas
   lacunas de rastreabilidade não podem ser escondidas.
10. `make test` passa no ambiente suportado, ou a impossibilidade é registrada
    como ressalva explícita no fechamento, sem aprovação fictícia.
11. `make prod-check` e `make config` são executados quando aplicáveis, com
    evidência anexada ao ciclo.
12. `git diff --stat` do ciclo mostra apenas `docs/`, `README.md` (links) e
    `.codar.toml`; nenhum arquivo de aplicação é alterado.
13. `docs/ciclos/ciclo-02/` contém `plano.md`, `deliberacao.md`, `gate.md` e
    `manifesto.md`.
14. O `README.md` raiz aponta para a nova porta de entrada documental.

## 10. Guardrails

- **Read-only nas Fases 1 e 2.** Nenhum agente pode alterar código de
  aplicação, migrations ou configuração de runtime.
- **Airlock.** Sanitização ativa na proposta, nos artefatos e nos documentos.
  Nada de segredo real, PII ou credencial.
- **NORMATIVA soberana.** A documentação não pode contradizer a `NORMATIVA`
  vigente. Conflito vira `DOS-xxx` para deliberação, não texto solto.
- **Cláusulas Pétreas.** `INV-001`, `INV-002`, `INV-003`, `INV-004` e `INV-005`
  só podem ser desbloqueadas pelo rito auditado, com motivo e decisão humana.
- **Sem upgrade acidental.** Não alterar `composer.json`, `composer.lock`,
  `Dockerfile` ou `docker-compose*` neste ciclo.
- **Sem distribuição.** O ciclo não autoriza publicação, oferta como serviço ou
  relicenciamento.
- **Sem Google Calendar.** Não reativar rotas, jobs, tokens ou credenciais.
- **Branch isolada e push desligado.** `codar/ciclo-02` é o espaço de trabalho;
  merge e push são humanos.
- **Custo controlado.** Preferir `codar validar`, `codar rastrear`, `codar
  status` e o modo híbrido quando fizer sentido; não repetir auditoria sem
  necessidade.
- **Sem cópia do `codar-cli`.** A referência externa serve para calibrar forma
  e hierarquia; nenhum texto do `codar-cli` deve ser copiado como conteúdo do
  Eventos IME.

## 11. Riscos e Mitigação

| Risco | Impacto | Mitigação |
|---|---|---|
| A documentação virar cópia dos relatórios de auditoria | Duplicação e envelhecimento rápido | Síntese + links; revisão de aceite item 4. |
| Afirmações sem evidência | Documento parece verdadeiro e induz a erro | Marcar FATO/INTERPRETAÇÃO/HIPÓTESE/LACUNA e citar caminhos. |
| Divergência entre documentação e `NORMATIVA` | Perda de autoridade normativa | Cadeia de Prova e `codar validar`; conflito vira `DOS-xxx`. |
| Vazamento de segredo ou dado pessoal | Incidente de segurança/privacidade | Airlock, revisão e `grep` de padrões sensíveis. |
| Escopo crescer para o upgrade técnico | Ciclo não termina | Não objetivos explícitos e checagem de `git diff --stat`. |
| `make test` indisponível no ambiente | Fechamento bloqueado ou com ressalva | Registrar a limitação; não simular aprovação. |
| `codar` não estar no `PATH` | Execução interrompida | Usar `../corte-cli/.venv/bin/codar` ou instalar com `pip install -e ../corte-cli`. |
| Documentação nascer sem dono | Dívida documental | Seção "Como atualizar" e dono por documento no `docs/README.md`. |
| Ciclo 02 ser confundido com o upgrade | Expectativa errada | A ficha e a seção 1 declaram a natureza documental. |

## 12. Definição de Pronto

O Ciclo 02 está pronto quando uma pessoa que nunca viu o projeto consegue:

1. Ler `docs/README.md` e chegar ao documento certo em um salto.
2. Entender o domínio, os fluxos P1 e as regras vigentes sem abrir o código.
3. Executar o ambiente, os testes e o deploy seguindo o `GUIA-DE-USO.md`.
4. Consultar rotas, modelos, tabelas, variáveis e alvos no
   `REFERENCIA-TECNICA.md`.
5. Saber quais contratos não podem quebrar lendo o
   `CONTRATOS-DE-INTEGRACAO.md`.
6. Entender como uma decisão se torna norma lendo a
   `DOUTRINA-NORMATIVA.md`.
7. Encontrar a prova de cada ciclo em `docs/ciclos/` e a evidência bruta em
   `docs/auditoria/`.

E quando o `codar` registra o Ciclo 02 como fechado, com Sign-Off humano,
`docs/ciclos/ciclo-02/` completo e nenhuma alteração de código de aplicação.

## 13. Anexo — Evidências Consultadas

- `README.md`
- `docs/NORMATIVA.md`
- `docs/auditoria/_arquivo/ciclo-01/consolidado/dossie-consolidado.md`
- `docs/auditoria/_arquivo/ciclo-01/consolidado/deliberacao-ciclo-01.md`
- `docs/auditoria/_arquivo/ciclo-01/consolidado/plano-implementacao-ciclo-01.md`
- `docs/auditoria/dicionario-de-siglas.md`
- `docs/deploy/README.md`
- `docs/upgrade/README.md`
- `docs/contracts/api-publica.md`
- `docs/governance/licenca-e-uso-interno.md`
- `Makefile`
- `docker-compose.test.yml`
- `docker-compose.e2e.yml`
- `scripts/prod-check.sh`
- `../corte-cli/docs/DOUTRINA-NORMATIVA.md` (referência de forma)
- `../corte-cli/docs/ARQUITETURA-E-METODOLOGIA.md` (referência de forma)
- `../corte-cli/docs/GUIA-DE-USO.md` (referência de forma)
- `../corte-cli/docs/REFERENCIA-CLI.md` (referência de forma)
- `../corte-cli/docs/CONTRATOS-DE-PROMPTS.md` (referência de forma)
- `../corte-cli/docs/ciclos/` (referência de forma)
- `../corte-cli/docs/planos/` (referência de forma)

## 14. Anexo — Comandos de Verificação Determinística

Execute sem custo de tokens, na raiz do projeto:

```bash
# Arquivos mínimos
for f in \
  docs/README.md \
  docs/DOUTRINA-NORMATIVA.md \
  docs/ARQUITETURA-E-METODOLOGIA.md \
  docs/GUIA-DE-USO.md \
  docs/REFERENCIA-TECNICA.md \
  docs/CONTRATOS-DE-INTEGRACAO.md \
  docs/ciclos/README.md \
  docs/planos/README.md; do
  test -f "$f" || echo "FALTANDO: $f"
done

# Marcadores de dívida
grep -RInE 'TODO|TBD|FIXME' docs/*.md || true

# Padrões sensíveis evidentes (revisar manualmente)
grep -RInE '(BEGIN (RSA|OPENSSH|EC) PRIVATE KEY|password[[:space:]]*=|senha[[:space:]]*=|api[_-]?key[[:space:]]*=|token[[:space:]]*=)' docs/*.md || true

# Contratos do codar
codar validar --projeto .
codar rastrear --projeto .

# Escopo do ciclo
git diff --stat
```

O resultado deve ser anexado ao ciclo, não apenas observado. Qualquer achado
remanescente precisa de decisão explícita: corrigir, aceitar com justificativa
ou registrar como risco residual.
