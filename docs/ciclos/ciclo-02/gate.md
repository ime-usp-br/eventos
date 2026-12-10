# PARECER DO GATE DE PLANEJAMENTO — CICLO 02

- **Ciclo:** 02
- **Data:** 2026-12-10 08:06:04
- **Plano auditado:** `docs/auditoria/consolidado/plano-implementacao-ciclo-02.md`
- **Exigências:** `docs/auditoria/consolidado/exigencias-plano-ciclo-02.md`
- **Volta:** 2

## 1. Lista Fechada de Julgamento

- PLN-001: CUMPRIDO
- PLN-002: CUMPRIDO
- PLN-003: CUMPRIDO
- PLN-004: CUMPRIDO
- PLN-005: CUMPRIDO
- PLN-006: CUMPRIDO
- PLN-007: CUMPRIDO
- PLN-008: CUMPRIDO
- PLN-009: CUMPRIDO

## 2. Justificativa por Item

### PLN-001

- **Critério de Baixa:** O texto do `ETP-007` no plano distingue a transação de banco dos efeitos externos quarentenados com reconciliação pós-commit, e seu critério de aceite inclui teste de rollback simulado no meio da operação provando que nenhum arquivo é perdido e nenhum estado parcial irrecuperável permanece.
- **Evidência no plano revisado:** `ETP-007` — o bloco declara que `EventController:destroy` "abre uma transação que contém **exclusivamente efeitos de banco** — desvínculo e anonimização das linhas de inscrição e exclusão do evento — e conclui o commit antes de qualquer efeito externo", delegando `Storage::delete`, redação de logs e limpeza de fila ao contrato de quarentena com reconciliação pós-commit de `app/Services/Privacy/PrivacyQuarantineManager.php` (introduzido na `ETP-009`, consumido aqui). O campo "Fora de Escopo Explícito" veda executar esses efeitos dentro do bloco transacional. O critério de aceite exige "rollback simulado no meio da operação (falha forçada após a anonimização das linhas e antes do commit)" que "preserva todos os arquivos de anexo em quarentena e não deixa estado parcial irrecuperável". Dependências acrescidas de `ETP-009` e aresta `ETP009 --> ETP007` no Mermaid, com nota de ordenação na Seção 5 (`ETP-001 → ETP-008 → ETP-009 → ETP-007 → ETP-011`); verificação determinística confirmou o grafo acíclico.
- **Resultado:** `CUMPRIDO`

### PLN-002

- **Critério de Baixa:** O bloco do `ETP-026` lista `ETP-004`, `ETP-017` e `ETP-018` como dependências, o grafo contém as arestas `ETP004 --> ETP026`, `ETP017 --> ETP026` e `ETP018 --> ETP026`, permanece acíclico e existe caminho de todas as 26 etapas até o `ETP-026`.
- **Evidência no plano revisado:** `ETP-026` — campo "Dependências" lista `ETP-004`, `ETP-015`, `ETP-017`, `ETP-018`, `ETP-024`, `ETP-025`. O Mermaid contém `ETP004 --> ETP026`, `ETP015 --> ETP026`, `ETP017 --> ETP026`, `ETP018 --> ETP026`, `ETP024 --> ETP026` e `ETP025 --> ETP026`. Verificação por travessia do grafo: 26 nós, nenhum ciclo e os 26 nós alcançam `ETP-026`.
- **Resultado:** `CUMPRIDO`

### PLN-003

- **Critério de Baixa:** O plano descreve a regra de sobrevivência do registro duplicado com idempotência e o critério de aceite citado exige a execução das migrações sobre massa de teste com duplicatas e inconsistências pré-existentes, não apenas sobre schema do zero.
- **Evidência no plano revisado:** `ETP-012` — a migração `000600` executa "deduplicação idempotente de `registrations` por `(eventoID, lower(trim(email)))`, precedida do relatório de contagens somente de leitura do `AuditDataIntegrity` (`ETP-011`)", preservando como ativa a linha de **menor `id`** e anonimizando as demais conforme `RGN-028` (sem apagá-las, preservando a contagem estatística). Critérios de aceite: `ETP-012` exige que "a migração `000600` sobe sobre massa de teste com duplicatas pré-existentes de `(eventoID, email)` e datas textuais inválidas, deduplicando pela regra do menor `id` e aplicando o índice único sem abortar"; `ETP-011` exige que as migrações `000400`/`000500` subam "sobre **massa legada suja semeada** (registros órfãos, duplicatas de trabalho/banca por defesa e datas textuais inválidas), sanejando e aplicando sem abortar".
- **Resultado:** `CUMPRIDO`

### PLN-004

- **Critério de Baixa:** O `ETP-011` mapeia `on_delete` por FK nova, o `ETP-001` declara o mecanismo de preservação física da trilha após exclusão do evento, e o critério de aceite do `ETP-007`/`ETP-011` inclui teste de exclusão de evento com trilha de moderação prévia consultável.
- **Evidência no plano revisado:** `ETP-011` enumera `on_delete` explícito por FK (RESTRICT para núcleo acadêmico e referências obrigatórias; SET NULL para opcionais, `cadastradorID`/`moderadorID`, `registrations.eventoID`, `attachments.eventoID` e `event_moderation_logs.eventoID`), com vedação expressa a `CASCADE` em qualquer FK nova. `ETP-001` declara que a tabela de trilha nasce "com `eventoID` **anulável** e vínculo `ON DELETE SET NULL` (nunca `CASCADE`), mantendo na própria linha um **payload histórico congelado**", permanecendo "fisicamente viva e consultável após a exclusão física do evento". Os critérios de aceite de `ETP-007` e `ETP-011` incluem teste de exclusão de evento com trilha de moderação prévia consultável e não bloqueada por `RESTRICT`, cobrindo a colisão apontada.
- **Resultado:** `CUMPRIDO`

### PLN-005

- **Critério de Baixa:** O texto do `ETP-012` menciona expressamente a trava ou alternativa atômica na validação de vagas e seu critério de aceite contém teste de concorrência provando que a capacidade definida nunca é excedida.
- **Evidência no plano revisado:** `ETP-012` — `RegistrationController:store` "valida vagas **dentro de transação com trava pessimista da linha do evento (`Event::...->lockForUpdate()`) ou guard atômico equivalente (insert condicionado à contagem)**, de modo que inscrições concorrentes de correios eletrônicos distintos na última vaga não excedam a capacidade". Critério de aceite: "a validação de vagas usa trava/guarda atômico comprovado por teste de concorrência que dispara requisições simultâneas de e-mails distintos na última vaga e prova que a capacidade definida nunca é excedida (sem oversell)", em `tests/Feature/Registration/RegistrationIdempotencyAndCapacityTest.php`.
- **Resultado:** `CUMPRIDO`

### PLN-006

- **Critério de Baixa:** O texto e o critério de aceite do `ETP-024` exigem a etapa de reaplicação de expurgo pós-restore documentada no playbook, com verificação de que nenhum dado pessoal expurgado antes do backup retorna após a restauração.
- **Evidência no plano revisado:** `ETP-024` — o playbook de restore em `docs/deploy/README.md` "passa a determinar como etapa **obrigatória** que, após qualquer restauração de banco, sejam reexecutadas as rotinas de retenção/DSAR (`privacy:purge-registrations`, `privacy:anonymize-academic` e o comando de atendimento a titulares) cobrindo os dados com data anterior à do backup, antes de liberar o ambiente", citando `INV-004`. "Fora de Escopo" veda declarar restauração concluída antes dessa reaplicação. Critério de aceite: "o playbook de restore documenta e exige a reaplicação de expurgo/anonimização pós-restore com data anterior à do backup; um ensaio de restauração sobre cópia que contém dado pessoal já expurgado comprova que, após a reaplicação das rotinas, esse dado não permanece presente".
- **Resultado:** `CUMPRIDO`

### PLN-007

- **Critério de Baixa:** O critério de aceite do `ETP-004` contém a asserção de rejeição por ator não vinculado ao link e o arquivo de teste citado declara o correspondente cenário Dado/Quando/Então.
- **Evidência no plano revisado:** `ETP-004` — critério de aceite inclui, em negrito, "um link assinado emitido para o criador/moderador X, quando acessado por um usuário autenticado Y não vinculado ao link, é rejeitado, provando o vínculo nominal com a sessão autorizada e impedindo a transferência do link entre usuários autenticados distintos" e declara que `tests/Feature/Attachment/AttachmentVisibilityTest.php` (novo arquivo, listado nos alvos) "contém os cenários Dado/Quando/Então de expiração, negação anônima e rejeição por ator autenticado não vinculado ao link".
- **Resultado:** `CUMPRIDO`

### PLN-008

- **Critério de Baixa:** Para cada par sobreposto listado existe uma aresta no Mermaid ou uma nota explícita no plano declarando que as regiões editadas não se interseccionam.
- **Evidência no plano revisado:** `ETP-013`×`ETP-021` (`resources/views/defenses/partials/form.blade.php`): aresta `ETP013 --> ETP021` no Mermaid, dependência declarada no bloco `ETP-021` e nota na Seção 5. `ETP-014`×`ETP-016` (`resources/views/defenses/index.blade.php`): aresta `ETP016 --> ETP014`, dependência declarada no bloco `ETP-014` e nota na Seção 5. `EventController:store` (`ETP-003`, `ETP-004`, `ETP-012`, `ETP-019`): arestas `ETP004 --> ETP019` e `ETP012 --> ETP019` (dependências declaradas no bloco `ETP-019`) mais nota explícita declarando que `ETP-004` e `ETP-012` editam regiões distintas de `store` sem interseção entre si, que nenhuma delas se cruza com a região de despacho de correio da `ETP-019` e que `ETP-003` altera apenas a região de sanitização. Grafo verificado acíclico.
- **Resultado:** `CUMPRIDO`

### PLN-009

- **Critério de Baixa:** O `ETP-020` nomeia o alvo do gancho de propagação no lado da fila e `tests/Feature/Observability/CorrelationAndDeadmanTest.php` (novo) asserta correlação idêntica entre os logs da requisição e os do job despachado por ela.
- **Evidência no plano revisado:** `ETP-020` — alvo concreto `app/Providers/QueueCorrelationServiceProvider.php` (novo arquivo), cujo `boot` registra "o **gancho de payload da fila** `Queue::createPayloadUsing(...)`" para embutir o identificador no payload de todo job despachado, mais ouvinte de `JobProcessing` que restaura o identificador no contexto estruturado do trabalhador; "Fora de Escopo" reconhece que o middleware HTTP sozinho não alcança os jobs. Critério de aceite prova o caso `CTN-036` "uma requisição atravessar aplicação e fila" e exige `tests/Feature/Observability/CorrelationAndDeadmanTest.php` (novo) "assertando a correlação idêntica entre os registros da requisição e os do job despachado por ela".
- **Resultado:** `CUMPRIDO`

## 3. Observações

- Verificação determinística do Mermaid no plano revisado: 26 nós, zero ciclos, todos os nós alcançam `ETP-026`, e as arestas exigidas por `PLN-002` e `PLN-008` (`ETP004 --> ETP026`, `ETP017 --> ETP026`, `ETP018 --> ETP026`, `ETP009 --> ETP007`, `ETP013 --> ETP021`, `ETP016 --> ETP014`, `ETP004 --> ETP019`, `ETP012 --> ETP019`) estão presentes.
- Nenhuma violação flagrante da `docs/NORMATIVA.md` nem das Condicionantes/Vedações da Ata foi introduzida pelas correções: as `ETP-011`/`ETP-012` não usam `CASCADE` nem exclusão em cascata que destrua a contagem estatística (a deduplicação anonimiza em vez de apagar, alinhado a `DOS-004`/`DOS-005`/`DOS-007`); a `ETP-007` respeita a vedação do `DTC-012`; a `ETP-004` mantém criador/moderação aptos a baixar anexos pendentes, sem reintroduzir a opção rejeitada do `DOS-003`; a `ETP-024` mantém backup manual sob demanda, sem agendamento automático nem armazenamento externo (`DOS-020`); nenhuma etapa edita `docs/NORMATIVA.md`, `.gitignore`, `docs/auditoria/_arquivo/` ou `docs/planos/`. Não há norma com vigência `Revogada` em uso no plano.
- O "ensaio de restauração" citado no critério de aceite da `ETP-024` é uma verificação pontual da reaplicação de expurgo exigida por `PLN-006`/`INV-004`, não a política de ensaio trimestral obrigatório rejeitada na opção [A] do `DOS-020`.
- A `ETP-012` emprega `lockForUpdate()` (equivalente Laravel de `SELECT ... FOR UPDATE`) como trava pessimista, atendendo materialmente à exigência de `selectForUpdate` do `PLN-005`.
- O plano registra runtime PHP 8.5 (`ETP-026` e premissas), conforme a condicionante do `DOS-010`, divergindo do texto da proposta original — sem efeito de violação normativa.
- As Notas Não Bloqueantes da Seção 3 do arquivo de exigências permanecem em aberto e não bloqueiam o gate. Destaca-se, sem criar `PLN-xxx`, a potencial fricção entre a gravação do nome do responsável designado em `docs/governance/retencao-e-dsar.md` (`ETP-009`) e a varredura de dados pessoais adicionada a `scripts/verify-scope.sh` (`ETP-026`), já coberta pela nota R3-008 (allowlist/placeholder).
- Nada foi alterado: plano, exigências, `NORMATIVA` e código permanecem intocados; nenhuma nova `PLN-xxx` foi criada.

## 4. Veredito

STATUS_GATE: APROVADO
