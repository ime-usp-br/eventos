# PLANO DE IMPLEMENTAÇÃO — CICLO 02

## 1. Cabeçalho, Escopo e Premissas

- **Escopo fechado:** `DOS-001`, `DOS-002`, `DOS-003`, `DOS-004`, `DOS-005`, `DOS-006`, `DOS-007`, `DOS-008`, `DOS-009`, `DOS-010`, `DOS-011`, `DOS-012`, `DOS-013`, `DOS-014`, `DOS-015`, `DOS-016`, `DOS-017`, `DOS-018`, `DOS-019`, `DOS-020`, `DOS-021`, `DOS-022`, `DOS-023`, `DOS-024`, `DOS-025`, `DOS-026`, `DOS-027`, `DOS-028`, `DOS-029`, `DOS-030`, `DOS-031`, `DOS-032`, `DOS-033`, `DOS-034`, `DOS-035`, `DOS-036`, `DOS-037`, `DOS-038`, `DOS-039`, `DOS-040`
- **Premissas verificadas no código:**
  - O runtime efetivo do repositório é PHP 8.5 (`Dockerfile`, `composer.json`) com Laravel 13.44.1 (`composer.lock`); a suíte suportada executa na stack isolada via `make test` e `make test-e2e`.
  - O orçamento de atomicidade padrão é de até 6 arquivos de produção por etapa (excluindo `tests/`, `docs/`, arquivos Markdown e arquivos de trava gerados mecanicamente a partir de manifestos — `composer.lock`, `package-lock.json` e `e2e/requirements.lock`); todas as etapas deste plano respeitam o teto sem exceção.
  - As invariantes globais `INV-001` a `INV-005` permanecem intactas; `docs/NORMATIVA.md`, `.gitignore`, `docs/auditoria/_arquivo/` e `docs/planos/` não são editados por nenhuma etapa deste plano.
  - Todas as alternativas rejeitadas na Ata do delta permanecem vedadas durante a execução.

## 2. Matriz de Cobertura Obrigatória

| DOS | ETPs que cobrem | Evidência de wiring real |
|---|---|---|
| `DOS-001` | `ETP-001`, `ETP-002` | `routes/web.php` → `app/Policies/EventPolicy.php` → `app/Http/Controllers/EventController.php:aprovar` |
| `DOS-002` | `ETP-003` | `app/Http/Controllers/EventController.php:store` → `app/Services/HtmlSanitizer.php:sanitize` |
| `DOS-003` | `ETP-004` | `routes/web.php` → `app/Policies/AttachmentPolicy.php` → `app/Http/Controllers/AttachmentController.php:download` |
| `DOS-004` | `ETP-007` | `app/Http/Controllers/EventController.php:destroy` → `app/Services/PrivacyRetentionService.php:anonymizeRegistration` |
| `DOS-005` | `ETP-011` | `app/Console/Commands/AuditDataIntegrity.php:handle` → `app/Models/Event.php` e `app/Models/Defense.php` |
| `DOS-006` | `ETP-007` | `app/Services/PrivacyRetentionService.php:anonymizeStudentChain` → `app/Models/Student.php:orientadores` |
| `DOS-007` | `ETP-012` | `app/Http/Controllers/EventController.php:store` e `app/Http/Controllers/RegistrationController.php:store` |
| `DOS-008` | `ETP-009` | `app/Services/DataSubjectRequestService.php:handle` → `app/Services/Privacy/PrivacyQuarantineManager.php` |
| `DOS-009` | `ETP-024`, `ETP-025` | `.github/workflows/ci.yml` → `Dockerfile` e `docker-compose.yml` |
| `DOS-010` | `ETP-026` | `docs/ARQUITETURA-E-METODOLOGIA.md` e `docs/REFERENCIA-TECNICA.md` → `scripts/verify-scope.sh` |
| `DOS-011` | `ETP-015` | `app/Http/Controllers/ApiController.php:getAllEvents` → `app/Http/Resources/PublicEventResource.php` |
| `DOS-012` | `ETP-002` | `app/Providers/AuthServiceProvider.php:boot` → `routes/web.php` |
| `DOS-013` | `ETP-008` | `app/Services/PrivacyRetentionService.php` → adaptadores de armazenamento, log, fila e banco |
| `DOS-014` | `ETP-018` | `app/Http/Controllers/DefenseController.php:index` → `app/Services/PublicAgendaQueryService.php` |
| `DOS-015` | `ETP-019` | `app/Http/Controllers/EventController.php:aprovar` → `app/Mail/NotifyUserAboutEvent.php` e `config/queue.php` |
| `DOS-016` | `ETP-020` | `bootstrap/app.php` → `app/Http/Middleware/AttachCorrelationId.php` e `routes/console.php` |
| `DOS-017` | `ETP-016` | `app/Console/Commands/ImportDefensesFromReplicado.php:handle` → `app/Services/ReplicadoDefenseImporter.php:import` |
| `DOS-018` | `ETP-024` | `docker-compose.yml` → `docker/entrypoint.sh` e `scripts/restore-db.sh` |
| `DOS-019` | `ETP-021`, `ETP-022` | `resources/views/events/show.blade.php`, `resources/views/home.blade.php` e `resources/views/tv/defesas-imagens.blade.php` |
| `DOS-020` | `ETP-024` | `scripts/restore-db.sh` → `docs/deploy/README.md` |
| `DOS-021` | `ETP-009` | `routes/console.php` → `app/Console/Commands/PrunePrivacyArtifacts.php:handle` |
| `DOS-022` | `ETP-006` | `app/Http/Requests/StoreRegistrationRequest.php:rules` → `resources/views/registration/create.blade.php` |
| `DOS-023` | `ETP-026` | `README.md` → `docs/README.md` e `scripts/verify-scope.sh` |
| `DOS-024` | `ETP-012` | `app/Http/Requests/StoreEventRequest.php:rules` → `app/Http/Controllers/RegistrationController.php:store` |
| `DOS-025` | `ETP-016` | `config/import.php` → `app/Services/ReplicadoDefenseImporter.php:import` |
| `DOS-026` | `ETP-010` | `resources/views/home.blade.php` e `resources/views/tv/defesas-imagens.blade.php` |
| `DOS-027` | `ETP-024` | `.env.example` → `docker-compose.yml` |
| `DOS-028` | `ETP-001` | `app/Http/Requests/StoreEventRequest.php:rules` → `app/Http/Controllers/EventController.php:store` |
| `DOS-029` | `ETP-016` | `app/Services/ReplicadoDefenseImporter.php:import` |
| `DOS-030` | `ETP-006` | `app/Http/Requests/StoreRegistrationRequest.php:rules` → `app/Http/Controllers/RegistrationController.php:store` |
| `DOS-031` | `ETP-009` | `config/privacy.php` → `docs/governance/retencao-e-dsar.md` |
| `DOS-032` | `ETP-013` | `app/Http/Requests/UpdateDefenseRequest.php:rules` e `app/Http/Requests/UpdateUserRequest.php:rules` |
| `DOS-033` | `ETP-016` | `routes/web.php` → `app/Http/Controllers/DefenseController.php:importFromReplicado` |
| `DOS-034` | `ETP-014` | `app/Http/Controllers/DefenseController.php:destroy` e `app/Services/DataSubjectRequestService.php:handle` |
| `DOS-035` | `ETP-023` | `tests/Unit/ExampleTest.php`, `tests/Feature/Ui/SubmitGuardTest.php` e `e2e/tests/test_20_flows_and_a11y.py` |
| `DOS-036` | `ETP-026` | `scripts/verify-scope.sh` → `docs/README.md` |
| `DOS-037` | `ETP-005` | `bootstrap/app.php` → `app/Http/Middleware/TrustProxies.php` e `routes/web.php` |
| `DOS-038` | `ETP-017` | `app/Models/User.php:applyAutomaticRoleAssignment` e `app/Http/Controllers/UserController.php:update` |
| `DOS-039` | `ETP-026` | `.styleci.yml`, `docs/governance/licenca-e-uso-interno.md` e `docs/REFERENCIA-TECNICA.md` |
| `DOS-040` | `ETP-026` | `docs/governance/tema-usp-congelado.md` → `scripts/verify-scope.sh` |

## 3. Etapas Atômicas

### ETP-001 — feat(eventos): criar trilha imutavel de moderacao e corrigir autoria

- **Leis, Diretrizes e Achados atendidos:** `DOS-001`, `DOS-028`, `RGN-025`, `DTC-011`, `CTN-025`
- **Dependências:** `Nenhuma`
- **Alvos e Wiring Real:** `database/migrations/2026_12_10_000100_create_event_moderation_logs_table.php` (novo arquivo), `app/Models/EventModerationLog.php` (novo arquivo), `app/Models/Event.php`, `app/Http/Requests/StoreEventRequest.php`, `app/Http/Requests/UpdateEventRequest.php`, `app/Http/Controllers/EventController.php`, `tests/Feature/Mail/NotificationTest.php`, `tests/Feature/Event/EventCrudTest.php`, `tests/Feature/Event/EventModerationTest.php` (novo arquivo); `app/Http/Controllers/EventController.php:store` deriva a autoria exclusivamente da sessão autenticada e impede autoaprovação de operadores, enquanto `app/Http/Controllers/EventController.php:aprovar` e `app/Http/Controllers/EventController.php:desaprovar` exigem papel de Moderador ou Administrador e gravam cada transição no modelo novo via relação em `app/Models/Event.php`, preservando o histórico anterior. A tabela de trilha nasce com `eventoID` **anulável** e vínculo `ON DELETE SET NULL` (nunca `CASCADE`), mantendo na própria linha um **payload histórico congelado** (estado anterior, título/estado no instante da transição, autor, data/hora e justificativa), de modo que a trilha permaneça fisicamente viva e consultável após a exclusão física do evento.
- **Fora de Escopo Explícito:** não alterar políticas declarativas em rotas, não adicionar sanitização de marcação nesta etapa e não alterar exclusão de inscrições.
- **Critério de Aceite e Verificação Dinâmica:** visitantes e usuários comuns recebem erro de acesso negado ao tentar aprovar ou invalidar eventos; eventos criados por operadores nascem pendentes e disparam notificação à moderação; invalidação preserva o registro histórico anterior no log de moderação; qualquer identificador de cadastrador enviado no payload é ignorado em favor do usuário autenticado; o esquema não usa `ON DELETE CASCADE` e a trilha sobrevive à exclusão do evento (referência anulada + payload congelado), de forma que a remoção do evento prevista em `ETP-007` permaneça consultável; executar `make test` com todas as suítes verdes e `tests/Feature/Event/EventModerationTest.php` cobrindo aprovação, invalidação, recusa, tentativa de falsificação de autoria e sobrevivência da trilha à exclusão do evento.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-002 — feat(auth): centralizar policies de recursos e proteger rotas sensiveis

- **Leis, Diretrizes e Achados atendidos:** `DOS-001`, `DOS-012`, `RGN-025`, `RGN-003`, `DTC-014`, `CTN-003`, `CTN-025`
- **Dependências:** `ETP-001`
- **Alvos e Wiring Real:** `app/Policies/EventPolicy.php` (novo arquivo), `app/Policies/DefensePolicy.php` (novo arquivo), `app/Policies/RegistrationPolicy.php` (novo arquivo), `app/Policies/UserPolicy.php` (novo arquivo), `app/Providers/AuthServiceProvider.php`, `routes/web.php`, `tests/Feature/Auth/AccessControlTest.php`, `tests/Feature/Auth/NegativeAuthorizationTest.php` (novo arquivo); `app/Providers/AuthServiceProvider.php:boot` registra as quatro políticas novas e `routes/web.php` vincula autenticação e autorização declarativa às rotas de moderação, eventos, defesas, inscrições gerenciais e usuários.
- **Fora de Escopo Explícito:** não alterar anexos (download e exclusão), `app/Policies/AttachmentPolicy.php` ou `app/Http/Controllers/AttachmentController.php`, que são cobertos pelo `ETP-004`, e não alterar o método HTTP da importação de defesas.
- **Critério de Aceite e Verificação Dinâmica:** todas as rotas privilegiadas e destrutivas de eventos, moderação, defesas, inscrições gerenciais e usuários passam por middleware de autenticação e políticas declarativas (as rotas de anexos são responsabilidade do `ETP-004`); o teste novo valida respostas de acesso negado ou redirecionamento para visitante e usuário sem papel nessas rotas; executar `make test` com aprovação integral.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-003 — fix(seguranca): sanitizar descricao rica e escapar titulos de eventos

- **Leis, Diretrizes e Achados atendidos:** `DOS-002`, `RGN-026`, `CTN-026`
- **Dependências:** `ETP-001`
- **Alvos e Wiring Real:** `app/Services/HtmlSanitizer.php` (novo arquivo), `app/Http/Controllers/EventController.php`, `resources/views/home.blade.php`, `resources/views/propagation/events.blade.php`, `resources/views/events/show.blade.php`, `resources/views/registration/create.blade.php`, `tests/Feature/Event/EventSanitizationTest.php` (novo arquivo); `app/Http/Controllers/EventController.php:store` e `app/Http/Controllers/EventController.php:update` sanitizam a descrição através do serviço novo por lista estrita de tags e atributos permitidos, e as quatro views passam a escapar integralmente o título como texto simples.
- **Fora de Escopo Explícito:** não remover o editor rico do formulário de eventos, não alterar avisos de privacidade nas views e não alterar estrutura de tabela para acessibilidade.
- **Critério de Aceite e Verificação Dinâmica:** submissões contendo tags de script, atributos de evento ou links com protocolo executável no título e na descrição têm o código malicioso removido ou escapado em todas as páginas públicas, de detalhe e de inscrição, preservando negrito, listas e links seguros na descrição; executar `make test` com o teste novo verde.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-004 — fix(anexos): vincular download a aprovacao e expirar link de moderacao

- **Leis, Diretrizes e Achados atendidos:** `DOS-003`, `RGN-027`, `CTN-027`
- **Dependências:** `ETP-002`
- **Alvos e Wiring Real:** `app/Policies/AttachmentPolicy.php` (novo arquivo), `app/Providers/AuthServiceProvider.php`, `app/Http/Controllers/AttachmentController.php`, `app/Http/Controllers/EventController.php`, `routes/web.php`, `tests/Feature/Attachment/AttachmentDownloadTest.php`, `tests/Feature/Attachment/AttachmentPathTest.php`, `tests/Feature/Attachment/AttachmentVisibilityTest.php` (novo arquivo); `app/Providers/AuthServiceProvider.php:boot` registra a política nova, `app/Http/Controllers/AttachmentController.php:download` libera transferência anônima apenas quando o evento está aprovado e exige criador ou moderação autenticados quando pendente, e `app/Http/Controllers/EventController.php:store` gera links assinados temporários verificados em `app/Http/Controllers/EventController.php:show`.
- **Fora de Escopo Explícito:** não bloquear moderadores nem criadores autenticados de baixar anexos de eventos pendentes e não alterar o formato de armazenamento relativo no disco.
- **Critério de Aceite e Verificação Dinâmica:** anexos de eventos aprovados permanecem baixáveis publicamente; anexos de eventos pendentes retornam erro de acesso negado para visitantes anônimos e terceiros, sendo liberados ao criador, moderadores e administradores autenticados; a rota `attachments.destroy` exige autenticação e autorização `can:delete,attachment` via `AttachmentPolicy`, negando visitante e terceiro não vinculado; links assinados expirados são rejeitados; **um link assinado emitido para o criador/moderador X, quando acessado por um usuário autenticado Y não vinculado ao link, é rejeitado**, provando o vínculo nominal com a sessão autorizada e impedindo a transferência do link entre usuários autenticados distintos; executar `make test` com aprovação integral, e `tests/Feature/Attachment/AttachmentVisibilityTest.php` (novo) contém os cenários Dado/Quando/Então de expiração, negação anônima e rejeição por ator autenticado não vinculado ao link.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-005 — fix(seguranca): restringir proxies confiaveis e limitar taxa

- **Leis, Diretrizes e Achados atendidos:** `DOS-037`, `RGN-033`, `RGN-024`, `CTN-024`, `CTN-037`
- **Dependências:** `ETP-002`
- **Alvos e Wiring Real:** `bootstrap/app.php`, `app/Http/Middleware/TrustProxies.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`, `.env.example`, `tests/Feature/Registration/RegistrationRateLimitTest.php` (novo arquivo); `bootstrap/app.php` e `app/Http/Middleware/TrustProxies.php` substituem confiança irrestrita por lista configurável de endereços do proxy reverso com validação de domínio, e `app/Providers/AppServiceProvider.php:boot` define limitador de taxa aplicado à submissão pública de inscrição em `routes/web.php`.
- **Fora de Escopo Explícito:** não alterar a política de segurança de conteúdo no nginx e não propagar ainda o restante das variáveis de privacidade no Compose.
- **Critério de Aceite e Verificação Dinâmica:** cabeçalhos encaminhados provenientes de origem não confiável são ignorados na resolução de endereço e na geração de links assinados; rajadas acima do limite na inscrição pública recebem bloqueio por excesso de requisições sem enfileirar e-mails adicionais; executar `make test` com o teste novo verde.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-006 — feat(inscricao): ciencia do aviso e reduzir endereco ao CEP

- **Leis, Diretrizes e Achados atendidos:** `DOS-022`, `DOS-030`, `RGN-012`, `CTN-012`
- **Dependências:** `Nenhuma`
- **Alvos e Wiring Real:** `database/migrations/2026_12_10_000200_make_removed_registration_fields_nullable.php` (novo arquivo), `lang/pt_BR/privacy.php`, `app/Http/Requests/StoreRegistrationRequest.php`, `app/Http/Controllers/RegistrationController.php`, `resources/views/registration/create.blade.php`, `resources/views/registration/show.blade.php`, `docs/privacy/aviso-inscricao.md`, `tests/Feature/Registration/PrivacyNoticeTest.php`, `tests/Feature/Registration/RegistrationFlowTest.php`, `tests/Feature/Registration/ValidationTest.php`; a migração nova torna opcionais no banco os campos residenciais removidos e departamento, `app/Http/Requests/StoreRegistrationRequest.php:rules` e `app/Http/Controllers/RegistrationController.php:store` registram ciência versionada do aviso sob base contratual exigindo apenas CEP no bloco de endereço, refletido nas views de criação e exibição da ficha e em `docs/privacy/aviso-inscricao.md`.
- **Fora de Escopo Explícito:** não remover colunas antigas do banco para preservar compatibilidade com registros históricos e não criar caixas de consentimento granular opcional.
- **Critério de Aceite e Verificação Dinâmica:** o formulário de inscrição apresenta ciência do aviso sob base contratual, solicita apenas o CEP dentre os dados de endereço e rejeita submissão sem ciência ou com versão expirada; registros antigos continuam legíveis na ficha de inscrição; executar `make test` com aprovação integral.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-007 — feat(privacidade): anonimizar inscricoes e preservar orientador ativo

- **Leis, Diretrizes e Achados atendidos:** `DOS-004`, `DOS-006`, `RGN-028`, `RGN-011`, `DTC-007`, `DTC-012`, `CTN-011`, `CTN-028`
- **Dependências:** `ETP-001`, `ETP-006`, `ETP-009`
- **Alvos e Wiring Real:** `database/migrations/2026_12_10_000300_add_anonymized_at_to_advisor_student_and_nullable_event_on_registrations.php` (novo arquivo), `app/Http/Controllers/EventController.php`, `app/Models/Student.php`, `app/Models/Advisor.php`, `app/Services/PrivacyRetentionService.php`, `tests/Feature/Privacy/RetentionTest.php`, `tests/Feature/Privacy/EventDeletionAndAdvisorLinkTest.php` (novo arquivo); `app/Http/Controllers/EventController.php:destroy` abre uma transação que contém **exclusivamente efeitos de banco** — desvínculo e anonimização das linhas de inscrição e exclusão do evento — e conclui o commit antes de qualquer efeito externo; todo efeito externo da anonimização/exclusão executado hoje por `app/Services/PrivacyRetentionService.php:anonymizeRegistration` (remoção de arquivos de anexo via `Storage::delete`, redação de arquivos de log e limpeza de payloads de fila) é delegado ao contrato de quarentena com reconciliação pós-commit de `app/Services/Privacy/PrivacyQuarantineManager.php` (introduzido na `ETP-009`, consumido aqui), de modo que nenhum arquivo é apagado definitivamente antes do commit do banco; `app/Services/PrivacyRetentionService.php:anonymizeStudentChain` marca o vínculo específico na relação pivô exposta em `app/Models/Student.php:orientadores` e `app/Models/Advisor.php:orientandos` sem alterar orientadores com outros orientandos ativos.
- **Fora de Escopo Explícito:** não excluir inscrições em cascata apagando a contagem estatística, não alterar o esquema de pseudônimos de docentes e não executar `Storage::delete`, redação de logs ou limpeza de fila dentro do bloco transacional de banco.
- **Critério de Aceite e Verificação Dinâmica:** ao excluir evento com inscritos, o rollback simulado no meio da operação (falha forçada após a anonimização das linhas e antes do commit) preserva todos os arquivos de anexo em quarentena e não deixa estado parcial irrecuperável, provando que a transação não destrói disco/log/fila; no caminho feliz, nenhum dado pessoal permanece em claro, as contagens permanecem íntegras com registro na trilha de privacidade e a reconciliação pós-commit confirma que os arquivos foram descartados apenas após o commit; a exclusão do evento com trilha de moderação prévia mantém essa trilha consultável (vínculo `eventoID` anulável com payload histórico congelado, conforme `ETP-001`/`ETP-011`); ao anonimizar um discente cujo orientador também orienta discente futuro, apenas o vínculo expirado é anonimizado e a defesa ativa conserva o nome e o cadastro do orientador; executar `make test` com `tests/Feature/Privacy/RetentionTest.php` e `tests/Feature/Privacy/EventDeletionAndAdvisorLinkTest.php` verdes, este último contendo os cenários de rollback simulado, reconciliação pós-commit e preservação da trilha de moderação.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-008 — refactor(privacidade): extrair adaptadores de armazenamento

- **Leis, Diretrizes e Achados atendidos:** `DOS-013`, `DTC-015`, `CTN-033`
- **Dependências:** `ETP-001`
- **Alvos e Wiring Real:** `app/Services/Privacy/PrivacyStorageAdapter.php` (novo arquivo), `app/Services/Privacy/PrivacyLogAdapter.php` (novo arquivo), `app/Services/Privacy/PrivacyQueueAdapter.php` (novo arquivo), `app/Services/Privacy/PrivacyDatabaseAdapter.php` (novo arquivo), `app/Services/PrivacyRetentionService.php`, `app/Services/DataSubjectRequestService.php`, `tests/Unit/Services/PrivacyAdaptersTest.php` (novo arquivo); `app/Services/PrivacyRetentionService.php` e `app/Services/DataSubjectRequestService.php` recebem por injeção os quatro adaptadores novos e delegam a eles todas as operações de banco, armazenamento local, varredura de logs e limpeza de filas.
- **Fora de Escopo Explícito:** não alterar os prazos configurados nem a semântica externa dos comandos de retenção e atendimento a titulares nesta etapa.
- **Critério de Aceite e Verificação Dinâmica:** os orquestradores deixam de executar acessos diretos dispersos a disco e tabelas de fila; testes unitários no teste novo exercitam as regras de retenção e higienização isoladamente com duplos de adaptador; executar `make test` sem regressões.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-009 — feat(privacidade): quarentena transacional, prazo de evidencias e canal

- **Leis, Diretrizes e Achados atendidos:** `DOS-008`, `DOS-021`, `DOS-031`, `RGN-030`, `RGN-011`, `DTC-007`, `DTC-012`, `CTN-011`, `CTN-031`
- **Dependências:** `ETP-008`
- **Alvos e Wiring Real:** `config/privacy.php`, `app/Services/Privacy/PrivacyQuarantineManager.php` (novo arquivo), `app/Services/DataSubjectRequestService.php`, `app/Console/Commands/PrunePrivacyArtifacts.php` (novo arquivo), `routes/console.php`, `.env.example`, `docs/governance/retencao-e-dsar.md`, `tests/Feature/Privacy/DsarTest.php`, `tests/Feature/Privacy/PrivacyArtifactsRetentionTest.php` (novo arquivo); `app/Services/DataSubjectRequestService.php:handle` registra intenção antes da mutação e utiliza o gerenciador novo `app/Services/Privacy/PrivacyQuarantineManager.php`, que define o contrato único de quarentena e reconciliação pós-commit reutilizado também pela `ETP-007`; `routes/console.php` agenda o comando novo para descartar evidências com dados pessoais após prazo curto e limpar logs e tarefas falhas vencidas, e `config/privacy.php` e `docs/governance/retencao-e-dsar.md` registram Ayrton Douglas Freitas Guimarães como responsável pelo canal assistido.
- **Fora de Escopo Explícito:** não criar portal público de autoatendimento e não apagar a trilha mínima de metadados administrativos dentro do prazo legal.
- **Critério de Aceite e Verificação Dinâmica:** falha simulada durante a transação de exclusão preserva os arquivos em quarentena para recuperação sem estado parcial irrecuperável; o comando novo remove arquivos de evidência vencidos, registros técnicos antigos e tarefas falhas expiradas preservando a trilha mínima; canal assistido exibe o responsável formalmente designado; executar `make test` com todas as suítes verdes.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-010 — feat(privacidade): exibir aviso publico em todas as paginas de defesas

- **Leis, Diretrizes e Achados atendidos:** `DOS-026`, `RGN-013`, `CTN-013`, `RRS-003`
- **Dependências:** `ETP-003`
- **Alvos e Wiring Real:** `resources/views/home.blade.php`, `resources/views/tv/defesas-imagens.blade.php`, `resources/views/propagation/defenses.blade.php`, `docs/privacy/divulgacao-publica.md`, `tests/Feature/Privacy/PublicDisclosureTest.php`; `resources/views/home.blade.php` e `resources/views/tv/defesas-imagens.blade.php` passam a renderizar o aviso de divulgação pública e base legal consistente com `resources/views/propagation/defenses.blade.php` e `docs/privacy/divulgacao-publica.md`, preservando o atributo de sexo sob risco aceito.
- **Fora de Escopo Explícito:** não remover o atributo de sexo da API nem dos painéis e não alterar ainda o controle de pausa do carrossel da TV.
- **Critério de Aceite e Verificação Dinâmica:** todas as páginas públicas que exibem defesas contêm o aviso de divulgação pública, a referência à base legal e ao risco residual; o contrato JSON permanece inalterado; executar `make test` com `tests/Feature/Privacy/PublicDisclosureTest.php` verde.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-011 — feat(dados): auditar orfaos e adicionar chaves estrangeiras

- **Leis, Diretrizes e Achados atendidos:** `DOS-005`, `DTC-011`, `CTN-029`
- **Dependências:** `ETP-007`
- **Alvos e Wiring Real:** `app/Console/Commands/AuditDataIntegrity.php` (novo arquivo), `database/migrations/2026_12_10_000400_harden_referential_integrity_and_unique_constraints.php` (novo arquivo), `database/migrations/2026_12_10_000500_convert_event_and_defense_temporal_columns.php` (novo arquivo), `app/Models/Event.php`, `app/Models/Defense.php`, `app/Providers/AppServiceProvider.php`, `tests/Feature/Data/SchemaIntegrityTest.php` (novo arquivo); o comando novo executa auditoria somente de leitura de órfãos, duplicatas e formatos de data, as duas migrações novas saneiam e adicionam chaves estrangeiras, unicidade nas relações de trabalho e banca e colunas temporais nativas consumidas por `app/Models/Event.php` e `app/Models/Defense.php`, ajustando comprimentos explícitos frente a `app/Providers/AppServiceProvider.php:boot`. A migração `000500` converte datas textuais válidas e **aborta com relatório** dos valores não parseáveis em vez de nulá-los em silêncio. Cada chave estrangeira nova declara `on_delete` explícito, sem `CASCADE`: `defenses.alunoID`→`students`, `theses.defesaID`→`defenses`, `committees.defesaID`→`defenses` e `committee_members.bancaID`→`committees` usam `RESTRICT` (núcleo acadêmico, limpeza transacional tratada em `ETP-014`); `events.localID`/`tipoID`/`idiomaID`/`modalidadeID` e `defenses.localID` usam `RESTRICT` para referências obrigatórias e `SET NULL` para as opcionais; `events.cadastradorID` e `events.moderadorID`→`users` usam `SET NULL` (preserva o evento anonimizando a autoria); `registrations.eventoID` e `attachments.eventoID`→`events` usam `SET NULL` (vínculo anulável para histórico anonimizado); e `event_moderation_logs.eventoID`→`events` usa `SET NULL` com payload histórico congelado na própria linha, jamais `CASCADE`, preservando a trilha exigida por `RGN-025`.
- **Fora de Escopo Explícito:** não alterar a lógica de importação do Replicado, não adicionar índices secundários de consultas públicas (cobertos em etapa de performance) e não aplicar `ON DELETE CASCADE` em nenhuma chave estrangeira nova.
- **Critério de Aceite e Verificação Dinâmica:** o comando de auditoria reporta contagens de órfãos, duplicatas e datas inválidas sem alterar dados; as migrações sobem do zero em MySQL 8.0 estrito e também sobem sobre **massa legada suja semeada** (registros órfãos, duplicatas de trabalho/banca por defesa e datas textuais inválidas), sanejando e aplicando sem abortar; o banco rejeita referências inválidas, duplicatas de trabalho ou banca por defesa e datas inválidas; a exclusão de um evento que possua trilha de moderação prévia mantém essa trilha consultável (`eventoID` anulado com payload congelado) e não é bloqueada por `RESTRICT`; as relações anonimizadas preservam integridade referencial; executar `make test` com `tests/Feature/Data/SchemaIntegrityTest.php` verde cobrindo schema do zero, massa legada suja e preservação da trilha de moderação após exclusão de evento.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-012 — feat(inscricao): impor unicidade, capacidade opcional e idempotencia

- **Leis, Diretrizes e Achados atendidos:** `DOS-007`, `DOS-024`, `RGN-029`, `RGN-018`, `CTN-018`, `CTN-030`
- **Dependências:** `ETP-006`, `ETP-011`
- **Alvos e Wiring Real:** `database/migrations/2026_12_10_000600_add_capacity_and_unique_registration_constraints.php` (novo arquivo), `app/Http/Requests/StoreEventRequest.php`, `app/Http/Requests/UpdateEventRequest.php`, `app/Http/Controllers/EventController.php`, `app/Http/Controllers/RegistrationController.php`, `resources/views/events/partials/form.blade.php`, `tests/Feature/Registration/RegistrationIdempotencyAndCapacityTest.php` (novo arquivo), `app/Models/Event.php`, `tests/Feature/Registration/RegistrationRateLimitTest.php`; `app/Models/Event.php` oculta `capacidadeMaxima` da serialização para preservar o contrato congelado `/api/eventos`, e `tests/Feature/Registration/RegistrationRateLimitTest.php` mantém a rajada por IP separada da rajada por e-mail, compatível com a unicidade e a idempotência; antes de criar o índice único, a migração nova executa **deduplicação idempotente de `registrations` por `(eventoID, lower(trim(email)))`**, precedida do relatório de contagens somente de leitura do `AuditDataIntegrity` (`ETP-011`): preserva como ativa a linha de **menor `id`** e anonimiza as demais conforme `RGN-028` (correio eletrônico para `anonimizado+{id}@anonimizado.local` e demais campos pessoais substituídos), mantendo-as para a contagem estatística sem colidir com o índice; em seguida adiciona o limite opcional de vagas em eventos e o índice único de inscrição por evento e correio eletrônico normalizado. `app/Http/Requests/StoreEventRequest.php:rules` e `app/Http/Requests/UpdateEventRequest.php:rules` exigem coerência entre exigência de inscrição, inscrição pelo sistema e período de datas, `app/Http/Controllers/EventController.php:store` corrige a busca com datas normalizadas e aplica token de idempotência, e `app/Http/Controllers/RegistrationController.php:store` normaliza o correio eletrônico, valida vagas **dentro de transação com trava pessimista da linha do evento (`Event::...->lockForUpdate()`) ou guard atômico equivalente (insert condicionado à contagem)**, de modo que inscrições concorrentes de correios eletrônicos distintos na última vaga não excedam a capacidade, e responde de forma idempotente a reenvios.
- **Fora de Escopo Explícito:** não implementar lista de espera nem fluxo público de cancelamento pelo participante.
- **Critério de Aceite e Verificação Dinâmica:** salvar evento com inscrição pelo sistema sem datas ou sem exigir inscrição é bloqueado; reenvios simultâneos de evento ou inscrição não duplicam registros; inscrições repetidas para o mesmo correio eletrônico ou acima da capacidade do evento são rejeitadas com mensagem amigável; **a validação de vagas usa trava/guarda atômico comprovado por teste de concorrência que dispara requisições simultâneas de e-mails distintos na última vaga e prova que a capacidade definida nunca é excedida (sem oversell)**; a migração `000600` sobe sobre massa de teste com duplicatas pré-existentes de `(eventoID, email)` e datas textuais inválidas, deduplicando pela regra do menor `id` e aplicando o índice único sem abortar; executar `make test` com `tests/Feature/Registration/RegistrationIdempotencyAndCapacityTest.php` verde cobrindo reenvio idempotente, duplicidade de e-mail, concorrência na última vaga e migração sobre massa legada suja.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-013 — fix(validacao): alinhar regras de interface e servidor

- **Leis, Diretrizes e Achados atendidos:** `DOS-032`, `RGN-017`, `CTN-017`
- **Dependências:** `ETP-006`, `ETP-012`
- **Alvos e Wiring Real:** `app/Http/Requests/StoreRegistrationRequest.php`, `app/Http/Requests/UpdateDefenseRequest.php`, `app/Http/Requests/UpdateUserRequest.php`, `resources/views/registration/create.blade.php`, `resources/views/defenses/partials/form.blade.php`, `resources/views/users/partials/form.blade.php`, `tests/Feature/Registration/ValidationTest.php`, `tests/Feature/Validation/FormAlignmentTest.php` (novo arquivo); `app/Http/Requests/StoreRegistrationRequest.php:rules`, `app/Http/Requests/UpdateDefenseRequest.php:rules` e `app/Http/Requests/UpdateUserRequest.php:rules` alinham formato de documento de identidade, opcionalidade e validação de URL do link de defesa, comportamento de datas finais opcionais e validação de formato de e-mail com os respectivos formulários Blade e repopulação segura após erro.
- **Fora de Escopo Explícito:** não alterar os campos já removidos na minimização de endereço e não modificar layout visual de modais.
- **Critério de Aceite e Verificação Dinâmica:** eventos de dia único com data ou horário final vazios são salvos normalmente; formatos válidos de RG não são rejeitados indevidamente no cliente; link de defesa deixa de ser exibido como obrigatório na interface e valida formato quando preenchido; edição de usuário rejeita e-mail malformado e repopula valores enviados após erro; executar `make test` com aprovação integral.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-014 — fix(defesas): auditar exclusao, fechar correcao e alinhar views

- **Leis, Diretrizes e Achados atendidos:** `DOS-034`, `RGN-034`, `RGN-018`, `CTN-018`, `CTN-038`
- **Dependências:** `ETP-009`, `ETP-011`, `ETP-016`
- **Alvos e Wiring Real:** `database/migrations/2026_12_10_000700_create_defense_audit_logs_table.php` (novo arquivo), `app/Models/DefenseAuditLog.php` (novo arquivo), `app/Http/Controllers/DefenseController.php`, `app/Console/Commands/DataSubjectRequest.php`, `app/Services/DataSubjectRequestService.php`, `resources/views/defenses/index.blade.php`, `tests/Feature/Defense/DefenseDeletionAuditTest.php` (novo arquivo), `tests/Feature/Privacy/DsarTest.php`; `app/Http/Controllers/DefenseController.php:destroy` remove membros da banca, trabalho e defesa em transação registrando no modelo novo de auditoria, `app/Services/DataSubjectRequestService.php:handle` e `app/Console/Commands/DataSubjectRequest.php:handle` adicionam encerramento formal de pedidos de correção com evidência, e `resources/views/defenses/index.blade.php` alinha verificação visual de papel ao controlador e substitui confirmação nativa por modal acessível.
- **Fora de Escopo Explícito:** não alterar o formulário de edição de defesas (tratado na etapa de acessibilidade) nem a rota de importação manual.
- **Critério de Aceite e Verificação Dinâmica:** excluir defesa remove integralmente os membros da banca sem órfãos e grava trilha de autoria e data; solicitações de correção transitam para estado concluído com registro na trilha de privacidade; a tela de defesas exige confirmação modal acessível sem botões divergentes de permissão; executar `make test` com todas as suítes verdes.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-015 — feat(api): criar resources, ordenar eventos e versionar schema

- **Leis, Diretrizes e Achados atendidos:** `DOS-011`, `RGN-008`, `DTC-005`, `CTN-008`
- **Dependências:** `ETP-011`
- **Alvos e Wiring Real:** `app/Http/Resources/PublicEventResource.php` (novo arquivo), `app/Http/Resources/PublicDefenseResource.php` (novo arquivo), `app/Http/Controllers/ApiController.php`, `app/Models/Event.php`, `docs/contracts/api-publica.md`, `docs/contracts/schemas/api-eventos.schema.json` (novo arquivo), `docs/contracts/schemas/api-defesas.schema.json` (novo arquivo), `tests/Fixtures/api/eventos.json`, `tests/Fixtures/api/defesas.json`, `tests/Feature/Api/ApiContractTest.php`; `app/Http/Controllers/ApiController.php:getAllEvents` e `app/Http/Controllers/ApiController.php:getAllDefenses` passam a serializar exclusivamente por meio dos dois resources novos com ordenação determinística no banco, cabeçalho JSON e normalização de valores ausentes em `app/Models/Event.php` para nulo consistente, validados contra os dois esquemas JSON novos.
- **Fora de Escopo Explícito:** não remover o campo sexo das defesas públicas e não quebrar compatibilidade com o consumidor WordPress versionado.
- **Critério de Aceite e Verificação Dinâmica:** respostas públicas contêm exclusivamente campos da lista de permissão, devolvem nulo consistente para datas e horários vazios, respeitam ordenação determinística estável e passam integralmente na validação contra os esquemas JSON e em `tests/Feature/Api/ApiContractTest.php`; executar `make test`.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-016 — feat(replicado): isolar falhas por aluno, validar cursos e limpar logs

- **Leis, Diretrizes e Achados atendidos:** `DOS-017`, `DOS-025`, `DOS-029`, `DOS-033`, `RGN-010`, `DTC-006`, `CTN-010`
- **Dependências:** `ETP-002`, `ETP-011`
- **Alvos e Wiring Real:** `config/import.php`, `app/Services/ReplicadoDefenseImporter.php`, `app/Console/Commands/ImportDefensesFromReplicado.php`, `app/Http/Controllers/DefenseController.php`, `routes/web.php`, `resources/views/defenses/index.blade.php`, `tests/Feature/Import/ImportCommandTest.php`, `tests/Feature/Import/ImportScheduleTest.php`; `app/Services/ReplicadoDefenseImporter.php:import` lê o catálogo oficial completo em `config/import.php`, valida dados externos, isola exceções individualmente por aluno com fila de rejeitados, emite alerta para cursos ou níveis desconhecidos e remove qualquer número USP dos logs; `routes/web.php` e `resources/views/defenses/index.blade.php` convertem o acionamento manual para requisição segura POST autenticada delegada por `app/Http/Controllers/DefenseController.php:importFromReplicado` a `app/Console/Commands/ImportDefensesFromReplicado.php:handle`.
- **Fora de Escopo Explícito:** não alterar a filtragem pública de defesas que exige local preenchido (defesas sem local continuam visíveis na visão operacional da secretaria) e não alterar consulta de vínculo no login.
- **Critério de Aceite e Verificação Dinâmica:** registro inválido de um discente é isolado e reportado sem abortar a importação dos demais; curso desconhecido emite alerta operacional; nenhum número institucional aparece em mensagens de log; requisição GET para a importação é rejeitada e o acionamento POST respeita autenticação, confirmação, trava e tempo limite; executar `make test`.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-017 — fix(auth): tornar consulta no login resiliente e sincronizar revogacao

- **Leis, Diretrizes e Achados atendidos:** `DOS-038`, `RGN-014`, `DTC-008`, `CTN-014`
- **Dependências:** `ETP-002`
- **Alvos e Wiring Real:** `app/Models/User.php`, `app/Http/Controllers/UserController.php`, `app/Models/RoleAssignment.php`, `tests/Feature/Impersonation/RoleAssignmentTest.php`; `app/Models/User.php:applyAutomaticRoleAssignment` envolve a consulta externa em tratamento de falha com tempo limite curto sem bloquear o login de novos usuários, e `app/Http/Controllers/UserController.php:update` atualiza o estado em `app/Models/RoleAssignment.php` sempre que um papel atribuído automaticamente for revogado manualmente pelo administrador.
- **Fora de Escopo Explícito:** não alterar o fluxo de autenticação OAuth da Senha Única nem a auditoria de impersonação.
- **Critério de Aceite e Verificação Dinâmica:** falha ou lentidão simulada no banco externo durante a criação de usuário não impede a autenticação e registra aviso técnico sem dados pessoais; revogação administrativa de papel altera imediatamente o registro correspondente de atribuição automática; executar `make test` com `tests/Feature/Impersonation/RoleAssignmentTest.php` verde.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-018 — perf(consultas): eliminar consultas repetidas, paginar e cachear leitura

- **Leis, Diretrizes e Achados atendidos:** `DOS-014`, `DTC-016`, `CTN-034`
- **Dependências:** `ETP-011`, `ETP-015`
- **Alvos e Wiring Real:** `database/migrations/2026_12_10_000800_add_query_performance_indexes.php` (novo arquivo), `app/Services/PublicAgendaQueryService.php` (novo arquivo), `app/Http/Controllers/EventController.php`, `app/Http/Controllers/DefenseController.php`, `app/Http/Controllers/TVController.php`, `app/Http/Controllers/RegistrationController.php`, `resources/views/home.blade.php`, `resources/views/defenses/index.blade.php`, `resources/views/events/index.blade.php`, `resources/views/tv/defesas.blade.php`, `resources/views/tv/defesas-imagens.blade.php`, `resources/views/registration/index.blade.php`, `tests/Feature/Performance/QueryBoundsTest.php` (novo arquivo); a migração nova cria índices nas colunas de filtro, junção e chaves naturais, o serviço novo centraliza leituras públicas com carregamento antecipado, limite superior e cache curto invalidado em mutações, e `app/Http/Controllers/EventController.php:index`, `app/Http/Controllers/DefenseController.php:index`, `app/Http/Controllers/TVController.php:defesas`, `app/Http/Controllers/TVController.php:defesasEImagens` e `app/Http/Controllers/RegistrationController.php:index` aplicam carregamento antecipado e paginação ou teto explícito; `resources/views/home.blade.php` lê a agenda pública por `app/Services/PublicAgendaQueryService.php`, `resources/views/defenses/index.blade.php`, `resources/views/events/index.blade.php`, `resources/views/tv/defesas.blade.php` e `resources/views/tv/defesas-imagens.blade.php` consomem as coleções antecipadas (`orientadores`, `membros`, `inscritos_count`) e renderizam a paginação, e `resources/views/registration/index.blade.php` renderiza os controles de paginação dos inscritos.
- **Fora de Escopo Explícito:** não introduzir Redis nem armazenamento de objetos externo, mantendo a topologia declarada de servidor único.
- **Critério de Aceite e Verificação Dinâmica:** o teste novo confirma número constante de consultas por requisição sob aumento de massa nas páginas públicas e listagens administrativas, paginação ativa nas listagens e invalidação imediata do cache curto ao criar, aprovar, editar ou excluir eventos e defesas; executar `make test`.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-019 — fix(fila): enfileirar todos os e-mails e alinhar timeouts de worker

- **Leis, Diretrizes e Achados atendidos:** `DOS-015`, `RGN-003`, `DTC-017`, `CTN-003`, `CTN-035`
- **Dependências:** `ETP-001`, `ETP-004`, `ETP-012`
- **Alvos e Wiring Real:** `app/Mail/NotifyAboutRegistration.php`, `app/Mail/NotifyUserAboutEvent.php`, `app/Mail/ImpersonationStarted.php`, `app/Http/Controllers/EventController.php`, `config/queue.php`, `docker/entrypoint.sh`, `tests/Feature/Mail/NotificationTest.php`, `tests/Feature/Queue/DatabaseQueueParityTest.php` (novo arquivo); os três Mailables implementam enfileiramento assíncrono chamado por `app/Http/Controllers/EventController.php:store` e `app/Http/Controllers/EventController.php:aprovar`, `config/queue.php` define tempo de visibilidade superior ao tempo limite do trabalhador em `docker/entrypoint.sh`, que passa a emitir alerta ou impedir descarte silencioso em modo de log quando em produção.
- **Fora de Escopo Explícito:** não alterar o provedor de correio eletrônico institucional nem migrar a fila do banco de dados para serviço externo.
- **Critério de Aceite e Verificação Dinâmica:** criação e aprovação de eventos enfileiram notificações sem envio síncrono no ciclo HTTP; o teste novo exercita serialização, execução real via fila persistida em banco com trabalhador e registro de exceção em tarefas falhas; tempo de visibilidade excede o tempo limite do trabalhador; executar `make test`.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-020 — feat(observabilidade): correlacao, logs e alerta de ausencia

- **Leis, Diretrizes e Achados atendidos:** `DOS-016`, `DTC-018`, `CTN-036`
- **Dependências:** `ETP-009`, `ETP-016`, `ETP-019`
- **Alvos e Wiring Real:** `app/Http/Middleware/AttachCorrelationId.php` (novo arquivo), `app/Providers/QueueCorrelationServiceProvider.php` (novo arquivo), `bootstrap/app.php`, `config/logging.php`, `routes/console.php`, `app/Console/Commands/CheckSchedulerHealth.php` (novo arquivo), `tests/Feature/Observability/CorrelationAndDeadmanTest.php` (novo arquivo); `bootstrap/app.php` registra o middleware novo (via `withMiddleware`) e o provedor de correlação de fila (via `withProviders`); `app/Http/Middleware/AttachCorrelationId.php` estabelece o identificador de correlação da requisição no contexto estruturado de log; `app/Providers/QueueCorrelationServiceProvider.php:boot` registra o **gancho de payload da fila** `Queue::createPayloadUsing(...)` para embutir o identificador de correlação corrente no payload de todo job despachado e um ouvinte de `JobProcessing` que restaura o mesmo identificador no contexto estruturado dentro do trabalhador; `config/logging.php` aplica formatação estruturada que emite o identificador, e `routes/console.php` registra marcas de sucesso e agenda o comando novo para emitir alertas na ausência de execução de rotinas periódicas ou acúmulo em fila falha.
- **Fora de Escopo Explícito:** não contratar nem integrar ferramenta externa paga de monitoramento de desempenho e não prometer correlação em jobs que o middleware HTTP sozinho não alcançaria — a propagação no lado da fila é responsabilidade do gancho de payload declarado nesta etapa.
- **Critério de Aceite e Verificação Dinâmica:** respostas HTTP e registros gerados durante uma requisição compartilham o mesmo identificador de correlação em formato estruturado; o caso do `CTN-036` "uma requisição atravessar aplicação e fila" é comprovado: um job despachado por uma requisição carrega o identificador no payload e os registros estruturados emitidos **dentro do job** compartilham exatamente o mesmo identificador dos registros da requisição que o despachou; simulação de rotina agendada atrasada ou de acúmulo em tarefas falhas dispara alerta no canal configurado; executar `make test` com `tests/Feature/Observability/CorrelationAndDeadmanTest.php` (novo) verde, assertando a correlação idêntica entre os registros da requisição e os do job despachado por ela.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-021 — fix(a11y): corrigir modais, identificadores duplicados e confirmacao

- **Leis, Diretrizes e Achados atendidos:** `DOS-019`, `RGN-016`, `RGN-018`, `CTN-016`, `CTN-018`
- **Dependências:** `ETP-003`, `ETP-013`, `ETP-014`
- **Alvos e Wiring Real:** `resources/views/events/show.blade.php`, `resources/views/defenses/partials/form.blade.php`, `resources/views/events/modals/kindCreate.blade.php`, `resources/views/events/modals/locationCreate.blade.php`, `resources/views/defenses/modals/locationCreate.blade.php`, `resources/views/layouts/app.blade.php`, `tests/Feature/Accessibility/FormA11yTest.php`, `tests/Feature/Ui/SubmitGuardTest.php`; `resources/views/events/show.blade.php` converte o gatilho de validação em botão focalizável e adota o modal acessível de confirmação destrutiva removendo atributo inexistente de URL, `resources/views/defenses/partials/form.blade.php` gera identificadores únicos por membro da banca, os três modais de cadastro rápido recebem papel semântico de diálogo e associação correta de rótulos, e `resources/views/layouts/app.blade.php` adiciona região viva de status às mensagens de confirmação.
- **Fora de Escopo Explícito:** não alterar as páginas públicas de propagação nem o painel de imagens (cobertos na etapa seguinte).
- **Critério de Aceite e Verificação Dinâmica:** o gatilho de validação em eventos é botão nativo focalizável; nenhum identificador duplicado literal aparece na edição de defesas; todos os modais têm papel semântico e rótulos associados; mensagens de sucesso possuem região viva de status; executar `make test`.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-022 — fix(a11y): habilitar expansao por teclado, foco de form e pausa na TV

- **Leis, Diretrizes e Achados atendidos:** `DOS-019`, `RGN-016`, `CTN-016`
- **Dependências:** `ETP-010`, `ETP-021`
- **Alvos e Wiring Real:** `resources/views/home.blade.php`, `resources/views/propagation/defenses.blade.php`, `resources/views/propagation/events.blade.php`, `resources/views/tv/defesas-imagens.blade.php`, `resources/views/vendor/laravel-usp-theme/master.blade.php`, `public/css/app.css`, `tests/Feature/Accessibility/LayoutA11yTest.php`; as três páginas públicas substituem a expansão por clique em linha por botões acessíveis com atributos de expansão e controles, `resources/views/tv/defesas-imagens.blade.php` incorpora controle de pausa, respeito à redução de movimento e textos alternativos em mídia, `resources/views/vendor/laravel-usp-theme/master.blade.php` corrige o código de idioma para pt-BR e `public/css/app.css` corrige a especificidade do contorno de foco visível nos formulários.
- **Fora de Escopo Explícito:** não substituir o pacote do tema institucional congelado e não alterar código dentro de vendor.
- **Critério de Aceite e Verificação Dinâmica:** todas as linhas expansíveis nas páginas públicas são operáveis por teclado sem mouse; o painel de imagens possui botão de pausa e respeita preferência de redução de movimento; o elemento raiz declara idioma válido; o foco visível não é suprimido em campos de formulário; executar `make test`.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-023 — test(qualidade): remover tautologias e cobrir comportamento real e E2E

- **Leis, Diretrizes e Achados atendidos:** `DOS-035`, `RGN-003`, `RGN-021`, `CTN-003`, `CTN-021`
- **Dependências:** `ETP-013`, `ETP-019`, `ETP-022`
- **Alvos e Wiring Real:** `tests/Unit/ExampleTest.php`, `tests/Feature/ExampleTest.php`, `tests/Feature/Ui/SubmitGuardTest.php`, `e2e/tests/test_20_flows_and_a11y.py` (novo arquivo), `docs/acessibilidade/checklist-ctn-016.md`; remove asserções tautológicas em `tests/Unit/ExampleTest.php` e duplicidade vazia em `tests/Feature/ExampleTest.php`, substitui checagens frágeis de marcação em `tests/Feature/Ui/SubmitGuardTest.php`, adiciona cenários comportamentais de duplo envio, moderação, inscrição com conferência no Mailpit e checagem automatizada de acessibilidade no arquivo novo de E2E e atualiza as contagens reais da suíte em `docs/acessibilidade/checklist-ctn-016.md`.
- **Fora de Escopo Explícito:** não alterar código de produção da aplicação nesta etapa e não adicionar marcas de pulo ou afrouxamento de testes.
- **Critério de Aceite e Verificação Dinâmica:** nenhuma asserção tautológica permanece na suíte; o cenário novo de navegador comprova bloqueio real de duplo envio, envio efetivo ao Mailpit na inscrição e ausência de violações críticas de acessibilidade; contagens documentadas coincidem com a execução real; executar `make test` e `make test-e2e`.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-024 — chore(infra): propagar variaveis, healthchecks e gate de restore

- **Leis, Diretrizes e Achados atendidos:** `DOS-018`, `DOS-020`, `DOS-027`, `DOS-009`, `INV-004`, `RGN-031`, `RGN-032`, `RGN-004`, `DTC-003`, `DTC-018`, `CTN-004`, `CTN-036`, `CTN-037`, `RRS-005`
- **Dependências:** `ETP-005`, `ETP-009`, `ETP-020`
- **Alvos e Wiring Real:** `docker-compose.yml`, `.env.example`, `docker/entrypoint.sh`, `scripts/restore-db.sh`, `scripts/prod-check.sh`, `docs/deploy/README.md`; `docker-compose.yml` propaga todas as variáveis declaradas em `.env.example` (privacidade, alertas, importação, criptografia de sessão, proxies confiáveis e certificado SSL do banco), exige identificador imutável de versão sem padrão mutável em produção, define limites de memória e processamento, rotação de logs e verificações de saúde por papel, `scripts/restore-db.sh` exige soma de verificação válida e captura de salvaguarda prévia antes de sobrescrever o banco, `scripts/prod-check.sh` valida a propagação integral de variáveis e `docs/deploy/README.md` registra formalmente a política manual sob demanda e o risco residual aceito. O playbook de restore em `docs/deploy/README.md` passa a determinar como etapa **obrigatória** que, após qualquer restauração de banco, sejam reexecutadas as rotinas de retenção/DSAR (`privacy:purge-registrations`, `privacy:anonymize-academic` e o comando de atendimento a titulares) cobrindo os dados com data anterior à do backup, antes de liberar o ambiente, para que dados pessoais expurgados antes do backup não retornem à produção (exigência do `INV-004` de que retenção e descarte abranjam também os backups).
- **Fora de Escopo Explícito:** não agendar cópias de segurança automáticas nem provisionar armazenamento externo (vedado pela deliberação de manutenção manual sob demanda) e não declarar restauração concluída antes da reaplicação de expurgo pós-restore.
- **Critério de Aceite e Verificação Dinâmica:** `docker compose --env-file .env.example config` valida todos os serviços com limites, rotação e variáveis propagadas; `scripts/restore-db.sh` recusa restauração sem soma de verificação válida; o playbook de restore documenta e exige a reaplicação de expurgo/anonimização pós-restore com data anterior à do backup; um ensaio de restauração sobre cópia que contém dado pessoal já expurgado comprova que, após a reaplicação das rotinas, esse dado não permanece presente; `make prod-check` e `make test` encerram com sucesso sem regressões.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-025 — ci(entrega): configurar CI, digests, lockfiles e higiene

- **Leis, Diretrizes e Achados atendidos:** `DOS-009`, `RGN-003`, `RGN-004`, `DTC-003`, `DTC-013`, `CTN-003`, `CTN-004`, `CTN-032`
- **Dependências:** `ETP-023`, `ETP-024`
- **Alvos e Wiring Real:** `.github/workflows/ci.yml` (novo arquivo), `Dockerfile`, `composer.lock`, `package.json`, `package-lock.json` (novo arquivo), `resources/js/bootstrap.js`, `e2e/requirements.txt`, `e2e/requirements.lock` (novo arquivo), `docs/upgrade/matriz-dependencias.md`; o workflow novo executa `composer validate --strict`, `npm ci` travado por `package-lock.json`, `make prod-check`, `composer audit --locked`, `php -l`, build Docker com bases fixadas por digest e `make test` como portões bloqueantes, `composer.lock` é atualizado por patch (Guzzle 7.18.0, Laravel 13.46.0, Carbon 3.15.2) para zerar os advisories do `composer audit --locked`, `Dockerfile` fixa as imagens-base por resumo criptográfico e recebe rótulo de commit na imagem, `package.json`, `package-lock.json` e `resources/js/bootstrap.js` removem `axios`/`lodash` não utilizados e travam a resolução npm, `e2e/requirements.txt` junto ao arquivo de trava novo atualizam a biblioteca de requisições e fixam hashes determinísticos, e `docs/upgrade/matriz-dependencias.md` registra as versões saneadas e que não há exceção de auditoria pendente. Justificativa de atomicidade: os arquivos de trava são derivados mecanicamente dos manifestos e não constituem unidades independentes de produção.
- **Fora de Escopo Explícito:** não alterar a versão de PHP nem atualizar majors de dependências; a atualização de `composer.lock` e `package-lock.json` fica limitada aos patches necessários para sanear os advisories e abandonados reportados pelo `composer audit --locked`, sem suprimir, silenciar, condicionar ou afrouxar qualquer portão do CI.
- **Critério de Aceite e Verificação Dinâmica:** a definição da esteira é válida e executa os portões bloqueantes (`composer validate --strict`, `npm ci`, `make prod-check`, `composer audit --locked`, `php -l`, build Docker e `make test`); `Dockerfile` constrói sem erro com imagens-base fixadas por digest e validação de plataforma ativa; `composer audit --locked` e `make prod-check` encerram com exit `0` sem vulnerabilidades ou pacotes abandonados não justificados; `npm ci` resolve exclusivamente a partir do `package-lock.json` versionado; executar `make test`.
- **Status de Execução (Fase 4):** [x] Concluída

### ETP-026 — docs(governanca): criar docs derivados da norma, airlock PII e revisoes

- **Leis, Diretrizes e Achados atendidos:** `DOS-010`, `DOS-023`, `DOS-036`, `DOS-039`, `DOS-040`, `RGN-007`, `RGN-022`, `CTN-007`, `CTN-022`, `RRS-001`, `RRS-006`
- **Dependências:** `ETP-004`, `ETP-015`, `ETP-017`, `ETP-018`, `ETP-024`, `ETP-025`
- **Alvos e Wiring Real:** `.styleci.yml`, `scripts/verify-scope.sh`, `README.md`, `docs/README.md` (novo arquivo), `docs/DOUTRINA-NORMATIVA.md` (novo arquivo), `docs/ARQUITETURA-E-METODOLOGIA.md` (novo arquivo), `docs/GUIA-DE-USO.md` (novo arquivo), `docs/REFERENCIA-TECNICA.md` (novo arquivo), `docs/CONTRATOS-DE-INTEGRACAO.md` (novo arquivo), `docs/governance/licenca-e-uso-interno.md`, `docs/governance/tema-usp-congelado.md`; `README.md` é marcado como obsoleto redirecionando para a nova porta de entrada derivada da norma sem links quebrados para diretórios ignorados, os seis documentos novos consolidam doutrina, arquitetura com runtime real PHP 8.5 e Laravel 13, operação de host único, inventário fiel de rotas sem entradas inexistentes e contratos integrados registrando o risco residual de prova externa, `.styleci.yml` é alinhado ao runtime real, `docs/governance/licenca-e-uso-interno.md` atualiza a versão resolvida dos pacotes sob dupla licença, `docs/governance/tema-usp-congelado.md` formaliza a revisão trimestral obrigatória, e `scripts/verify-scope.sh` passa a executar varredura automatizada contra padrões de dados pessoais e credenciais em toda a documentação.
- **Fora de Escopo Explícito:** não alterar `.gitignore`, não editar `docs/NORMATIVA.md`, não versionar relatórios brutos de auditoria e não criar ou alterar arquivos em pastas de planos ou arquivos de ciclo.
- **Critério de Aceite e Verificação Dinâmica:** todos os documentos derivados existem sem links internos quebrados, refletem fielmente PHP 8.5 e Laravel 13, não contêm segredos nem padrões de dados pessoais na varredura executada por `scripts/verify-scope.sh`; `make prod-check`, `make verify-scope` e `make test` encerram com sucesso integral.
- **Status de Execução (Fase 4):** [x] Concluída

## 4. Grafo de Dependências (DAG)

```mermaid
graph TD
  ETP001[ETP-001] --> ETP002[ETP-002]
  ETP001 --> ETP003[ETP-003]
  ETP001 --> ETP007[ETP-007]
  ETP001 --> ETP019[ETP-019]

  ETP002 --> ETP004[ETP-004]
  ETP002 --> ETP005[ETP-005]
  ETP002 --> ETP016[ETP-016]
  ETP002 --> ETP017[ETP-017]

  ETP003 --> ETP010[ETP-010]
  ETP003 --> ETP021[ETP-021]

  ETP006[ETP-006] --> ETP007
  ETP006 --> ETP012[ETP-012]
  ETP006 --> ETP013[ETP-013]

  ETP001 --> ETP008[ETP-008]
  ETP007 --> ETP011[ETP-011]

  ETP008 --> ETP009[ETP-009]
  ETP009 --> ETP007

  ETP009 --> ETP014[ETP-014]
  ETP009 --> ETP020[ETP-020]
  ETP009 --> ETP024[ETP-024]

  ETP010 --> ETP022[ETP-022]

  ETP011 --> ETP012
  ETP011 --> ETP014
  ETP011 --> ETP015[ETP-015]
  ETP011 --> ETP016
  ETP011 --> ETP018[ETP-018]

  ETP012 --> ETP013

  ETP013 --> ETP021
  ETP013 --> ETP023[ETP-023]

  ETP016 --> ETP014
  ETP014 --> ETP021

  ETP015 --> ETP018
  ETP004 --> ETP026[ETP-026]
  ETP015 --> ETP026
  ETP017 --> ETP026
  ETP018 --> ETP026

  ETP016 --> ETP020

  ETP004 --> ETP019
  ETP012 --> ETP019
  ETP019 --> ETP020
  ETP019 --> ETP023

  ETP020 --> ETP024

  ETP021 --> ETP022

  ETP022 --> ETP023

  ETP023 --> ETP025[ETP-025]

  ETP005 --> ETP024
  ETP024 --> ETP025
  ETP024 --> ETP026

  ETP025 --> ETP026
```

## 5. Riscos, Migrações, Rollback e Pontos de Atenção

- **Riscos de regressão e mitigações:**
  - *Saneamento prévio antes de restrições físicas (`ETP-011`, `ETP-012`):* aplicar chaves estrangeiras, unicidade ou conversão de datas em produção sem auditar dados legados pode interromper migrações. Mitigação: executar obrigatoriamente o comando somente leitura `AuditDataIntegrity` e gerar cópia manual sob demanda com soma de verificação antes da janela de migração (`RGN-004`, `RRS-005`).
  - *Mudança de autorização na moderação e em anexos (`ETP-001`, `ETP-002`, `ETP-004`):* testes legados e links antigos de eventos pendentes podem falhar se não forem atualizados no mesmo ciclo. Mitigação: atualizar testes de autorização e anexos nas próprias etapas e manter anexos de eventos aprovados acessíveis publicamente.
  - *Enfileiramento integral de correio eletrônico (`ETP-019`):* se o trabalhador de filas estiver parado em produção, aprovações de eventos deixarão de enviar notificações imediatamente. Mitigação: verificações de saúde do trabalhador (`ETP-024`), alinhamento de tempos de fila e monitoramento de tarefas falhas (`ETP-020`).
  - *Pendências externas de ratificação:* confirmação de lista oficial de cursos com o Replicado (`ETP-016`), confirmação de endereços confiáveis do proxy reverso institucional (`ETP-005`), disponibilidade de executor de integração contínua (`ETP-025`) e ratificação jurídica final dos prazos curtos de evidências (`ETP-009`).
- **Notas de ordenação e sobreposição de arquivos/métodos:**
  - A extração de adaptadores (`ETP-008`) precede a criação do contrato de quarentena (`ETP-009`), que por sua vez precede a anonimização/exclusão de evento (`ETP-007`): a ordem causal é `ETP-001 → ETP-008 → ETP-009 → ETP-007 → ETP-011`, garantindo que a transação de banco do `ETP-007` delegue os efeitos externos ao gerenciador de quarentena já existente e mantendo o grafo acíclico.
  - `ETP-013` e `ETP-021` editam `resources/views/defenses/partials/form.blade.php`: ordenados pela aresta `ETP013 --> ETP021` (validação antes da correção de acessibilidade do mesmo formulário).
  - `ETP-014` e `ETP-016` editam `resources/views/defenses/index.blade.php`: ordenados pela aresta `ETP016 --> ETP014`.
  - O método `EventController:store` é tocado por `ETP-003`, `ETP-004`, `ETP-012` e `ETP-019`: `ETP-004` e `ETP-012` são ordenados antes de `ETP-019` pelas arestas `ETP004 --> ETP019` e `ETP012 --> ETP019`; `ETP-004` (geração de link assinado) e `ETP-012` (busca com datas normalizadas/idempotência) editam regiões distintas de `store`, sem interseção entre si, e ambos não se cruzam com a região de despacho de correio (`ETP-019`); `ETP-003` altera apenas a região de sanitização do título/descrição no array validado antes da persistência, sem interseção com as demais, permanecendo fora do caminho crítico de `store` dessas etapas.
- **Estratégia de rollback:** cada etapa gera um commit atômico e independente. Para alterações puramente de código, visualização, teste ou documentação, o rollback ocorre por reversão do commit ou retorno à imagem imutável imediatamente anterior (`DTC-003`). Para etapas com migrações de banco de dados (`ETP-001`, `ETP-006`, `ETP-007`, `ETP-011`, `ETP-012`, `ETP-014`, `ETP-018`), o retorno em produção exige a cópia manual sob demanda validada por soma de verificação gerada antes da janela de aplicação, em conjunto com a imagem imediatamente anterior.

## 6. Verificação Global do Plano

- [ ] 100% dos 40 itens `DOS-001` a `DOS-040` da Seção 4 do delta estão cobertos na Matriz de Cobertura e nas Etapas Atômicas.
- [ ] 100% das normas criadas (`RGN-025` a `RGN-034`, `DTC-011` a `DTC-018`, `CTN-025` a `CTN-038`, `RRS-005`, `RRS-006`) e alteradas (`RGN-003`, `RGN-004`, `RGN-007`, `RGN-008`, `RGN-010` a `RGN-014`, `RGN-016` a `RGN-018`, `RGN-021`, `RGN-022`, `RGN-024`, `DTC-003`, `DTC-005` a `DTC-008`, `CTN-003`, `CTN-004`, `CTN-007`, `CTN-008`, `CTN-010` a `CTN-014`, `CTN-016` a `CTN-018`, `CTN-021`, `CTN-022`, `CTN-024`, `RRS-001`, `RRS-003`) estão citadas nas etapas correspondentes.
- [ ] Todos os 26 `ETP-xxx` possuem os 6 campos obrigatórios preenchidos na ordem exata e títulos em Conventional Commits com descrição de até 72 caracteres.
- [ ] Todas as etapas respeitam estritamente o limite de até 6 arquivos de produção em `Alvos e Wiring Real` (arquivos de trava derivados de manifestos, como `composer.lock`, `package-lock.json` e `e2e/requirements.lock`, não contam para o teto).
- [ ] Todos os arquivos citados existem no repositório ou contêm a marcação `(novo arquivo)` imediatamente após o caminho na própria ocorrência.
- [ ] Nenhuma etapa cria código órfão sem wiring real, nenhuma etapa altera `.gitignore`, `docs/NORMATIVA.md`, `docs/auditoria/` ou `docs/planos/` e nenhuma alternativa rejeitada na Ata foi incluída.
- [ ] O DAG em Mermaid é acíclico, contém exatamente as 26 etapas `ETP-001` a `ETP-026`, inclui as arestas `ETP004 --> ETP026`, `ETP017 --> ETP026`, `ETP018 --> ETP026`, `ETP009 --> ETP007`, `ETP013 --> ETP021`, `ETP016 --> ETP014`, `ETP004 --> ETP019` e `ETP012 --> ETP019`, e existe caminho de todas as 26 etapas até o `ETP-026` (resolvendo `PLN-002` e `PLN-008`).
