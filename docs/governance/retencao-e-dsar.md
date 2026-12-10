# Política de retenção, anonimização e atendimento a titulares (DSAR) — Eventos IME

> **Versão:** 2026.1
> **Data de revisão:** 2026-11-30
> **Etapa:** `ETP-020` — Política de retenção e anonimização por entidade
> **Normativa:** `INV-004`, `RGN-011`, `DTC-007`, `CTN-011`
> **Decisão de origem:** `DOS-010` (Opção A para inscrições e anexos; Opção B para dados acadêmicos com guarda necessária)
> **Fonte legível por máquina:** `config/privacy.php`
> **Natureza:** política técnica e operacional. Não substitui parecer do DPO/Jurídico; as bases legais indicadas são propostas sujeitas à validação final.

---

## 1. Objetivo e princípios

Esta política define, por entidade, **finalidade**, **base legal proposta**, **prazo de retenção**, **ação ao fim do prazo** (expurgo ou anonimização) e **responsável**. Ela também define o **SLA**, a **trilha** e o **escopo** do atendimento a pedidos de titular (DSAR).

Princípios aplicados:

1. **Minimização:** cada entidade só retém os campos necessários à finalidade declarada.
2. **Prazo por entidade:** não existe prazo único genérico; inscrições e anexos seguem expurgo após o evento, e dados acadêmicos com guarda necessária seguem anonimização após o prazo.
3. **Guarda acadêmica:** nenhum dado acadêmico com guarda necessária é apagado antes do prazo. Após o prazo, a ação é anonimização irreversível, preservando estatística e histórico institucional.
4. **Irreversibilidade:** a anonimização não pode ser revertida por combinação de campos remanescentes; identificadores diretos e quasi-identificadores desnecessários são substituídos por marcadores.
5. **Rastreabilidade:** todo pedido de titular e toda execução de expurgo/anonimização gera trilha em `privacy_audit_logs`.
6. **Cobertura de cópias:** o DSAR e o expurgo cobrem registros, anexos, logs, filas, backups e a integração Google Calendar (esta já eliminada).

> **Limite explícito:** esta etapa publica a política e a configuração. A execução automatizada de expurgo, anonimização e DSAR é entregue na `ETP-021`, que lê `config/privacy.php`. Nenhum expurgo é executado por `ETP-020`.

---

## 2. Papéis e responsabilidades

| Papel | Responsabilidade |
|---|---|
| Controlador | Instituto de Matemática e Estatística da USP (IME-USP). |
| DPO | Aprovar bases legais, aviso, prazos e exceções; supervisionar o DSAR. |
| Comitê de Privacidade e Proteção de Dados do IME | Manter esta política, revisar prazos e aprovar mudanças. |
| Coordenação do evento | Aplicar a retenção de inscrições e anexos do seu evento. |
| Coordenação do programa de pós-graduação | Validar a guarda acadêmica e a anonimização de discentes, orientadores, bancas, defesas e trabalhos. |
| Administrador do sistema | Operar comandos, preservar a trilha e garantir que cópias e filas sejam cobertas. |
| Operação de infraestrutura | Garantir que logs, backups e cópias centrais respeitem os prazos ou documentem justificativa aprovada. |

Canal do titular: `PRIVACY_DSAR_CONTACT` (padrão `privacidade@ime.usp.br`). Contato do DPO: `PRIVACY_DPO_CONTACT`.

---

## 3. Política por entidade

A tabela abaixo é a fonte resumida. A configuração correspondente está em `config/privacy.php`, chave `entities.<entidade>`. A fonte real de cada âncora, o fallback para âncora nula e a derivação estão detalhados na seção 3.3.

| Entidade | Finalidade | Base legal proposta | Prazo e âncora | Ação | Responsável |
|---|---|---|---|---|---|
| `registrations` | Registrar participação, emitir comprovação e comunicações transacionais. | Execução de contrato/procedimentos preliminares (LGPD art. 7º, V); consentimento específico (art. 7º, I) para finalidades opcionais; obrigação legal (art. 7º, II) quando aplicável. | `PRIVACY_RETENTION_REGISTRATIONS_DAYS` (padrão 365 dias) após `event_end` (`events.dataFinal`; nulo → `events.dataInicial`). | Expurgo (`purge`). | Coordenação do evento, com supervisão do DPO. |
| `attachments` | Divulgar materiais e manter arquivos operacionais do evento. | Execução de contrato/procedimentos preliminares (art. 7º, V) e legítimo interesse na divulgação acadêmica (art. 7º, IX). | `PRIVACY_RETENTION_ATTACHMENTS_DAYS` (padrão 365 dias) após `event_end` (`events.dataFinal`; nulo → `events.dataInicial`). | Expurgo (`purge`), incluindo o arquivo no storage. | Responsável pelo evento e Administrador. |
| `events` | Divulgar programação e preservar histórico institucional. | Legítimo interesse na divulgação acadêmica (art. 7º, IX) e execução de políticas públicas de ensino/pesquisa (art. 7º, III). | `PRIVACY_RETENTION_EVENTS_DAYS` (padrão 1825 dias) após `event_end` (`events.dataFinal`; nulo → `events.dataInicial`). | Anonimização (`anonymize`) de organizador e texto livre com PII. | Área de divulgação e Administrador. |
| `defenses` | Registrar e divulgar defesas, banca, local, data e programa. | Obrigação legal/regulatória de registro acadêmico (art. 7º, II) e políticas públicas de educação/pesquisa (art. 7º, III). | `PRIVACY_RETENTION_ACADEMIC_DAYS` (padrão 1825 dias) após `defense_date` (`defenses.data`; nulo → `defenses.created_at`). | Anonimização (`anonymize`). | Coordenação do programa e DPO. |
| `theses` | Registrar título, resumo e metadados do trabalho. | Obrigação legal/regulatória (art. 7º, II) e políticas públicas de educação/pesquisa (art. 7º, III). | `PRIVACY_RETENTION_ACADEMIC_DAYS` (padrão 1825 dias) após `defense_date` (`defenses.data`; nulo → `defenses.created_at`). | Anonimização (`anonymize`), com revisão de textos livres. | Coordenação do programa e DPO. |
| `students` | Identificar o discente na defesa e no histórico acadêmico. | Obrigação legal/regulatória (art. 7º, II) e políticas públicas de educação/pesquisa (art. 7º, III). | `PRIVACY_RETENTION_ACADEMIC_DAYS` após `last_defense_date` (maior `defenses.data`; sem defesa → `students.created_at`). | Anonimização (`anonymize`). | Coordenação do programa e DPO. |
| `advisors` | Registrar orientação/coorientação acadêmica. | Obrigação legal/regulatória (art. 7º, II) e políticas públicas de educação/pesquisa (art. 7º, III). | `PRIVACY_RETENTION_ACADEMIC_DAYS` após `last_defense_date` (maior `defenses.data` via `advisor_student`; sem defesa → `advisors.created_at`). | Anonimização (`anonymize`). | Coordenação do programa e DPO. |
| `committee_members` | Registrar composição da banca e vínculo institucional. | Obrigação legal/regulatória (art. 7º, II) e políticas públicas de educação/pesquisa (art. 7º, III). | `PRIVACY_RETENTION_ACADEMIC_DAYS` após `last_defense_date` (maior `defenses.data` via `committees`; sem defesa → `committee_members.created_at`). | Anonimização (`anonymize`). | Coordenação do programa e DPO. |
| `users` | Autenticar, autorizar, atribuir papéis e manter trilha de operação. | Execução de contrato/procedimentos preliminares (art. 7º, V), obrigação legal (art. 7º, II) e legítimo interesse na segurança (art. 7º, IX). | `PRIVACY_RETENTION_USERS_DAYS` (padrão 365 dias) após `access_revoked`, derivado da ausência de vínculo ativo em `model_has_roles`/`model_has_permissions` com referência `users.updated_at`. | Anonimização (`anonymize`) de nome, e-mail e codpes. | Administrador do sistema e DPO. |
| `logs` | Diagnosticar falhas, investigar incidentes e manter segurança. | Legítimo interesse na segurança e prevenção a fraude (art. 7º, IX); obrigação legal quando aplicável (art. 7º, II). | `PRIVACY_RETENTION_LOGS_DAYS` (padrão 90 dias) após `log_created` (carimbo do driver de log). | Expurgo (`purge`). | Operação de infraestrutura e DPO. |
| `queues` | Processar comunicações e recuperar jobs com falha. | Mesma base do job; limitada ao prazo de recuperação. | `PRIVACY_RETENTION_FAILED_JOBS_DAYS` (padrão 30 dias) após `job_failed` (`failed_jobs.failed_at`; pendente → `jobs.created_at`). | Expurgo (`purge`) de jobs falhos e payloads com PII. | Operação de infraestrutura e Administrador. |
| `backups` | Garantir recuperação, continuidade e integridade. | Obrigação legal/regulatória (art. 7º, II) e legítimo interesse na continuidade/segurança (art. 7º, IX). | `BACKUP_RETENTION_DAYS` (padrão 7 dias) após `backup_created` (metadado ou carimbo do nome do arquivo). | Expurgo (`purge`) por expiração. | Operação de infraestrutura. |
| `google_calendar` | Integração descontinuada; nenhuma finalidade vigente. | Não se aplica: credenciais eliminadas pela INV-005/ETP-017. | 0 dias após `integration_disabled` (execução da migration `2026_11_30_003500`); tabela/colunas já removidas. | Expurgo (`purge`); proibida reativação sem nova deliberação. | Administrador do sistema e DPO. |

### 3.1 Regras de dependência e órfãos

O contrato separa dois tipos de referência, ambos legíveis em `config/privacy.php`:

- `entities.<entidade>.dependents`: **somente** chaves existentes em `entities`; é a cascata lógica consumida por `config("privacy.entities.<dep>")`.
- `entities.<entidade>.dependent_tables`: nomes físicos de tabelas/pivôs do schema (`advisor_student`, `committees`, `model_has_roles`, `model_has_permissions`, `personal_access_tokens`) que não são entidades de política e não podem ser resolvidos como tal.

Regras:

- O expurgo de `registrations` deve cobrir os payloads de `queues` que contenham os mesmos dados e registrar a operação. Não pode deixar dependentes órfãos.
- O expurgo de `attachments` remove a linha e o arquivo do storage; cópias em `backups` expiram pela retenção de backup.
- A anonimização acadêmica deve cobrir a cadeia `defenses` → `theses` → `students`/`advisors`/`committee_members`, sem quebrar a integridade referencial nem o histórico estatístico; a pivô `advisor_student` e a tabela `committees` são tratadas por `dependent_tables`.
- A anonimização de `users` preserva a autoria de eventos sem vínculo direto à pessoa; as tabelas `model_has_roles`, `model_has_permissions` e `personal_access_tokens` são tratadas por `dependent_tables`.
- `google_calendar` não é reativado; tokens e credenciais residuais em backup expiram pela retenção de backup.

### 3.2 Backups e cópias de infraestrutura

A retenção de backup do projeto é de `BACKUP_RETENTION_DAYS` (padrão 7 dias) e é o mecanismo de propagação do DSAR às cópias. O backup central da infraestrutura não é controlado pela aplicação: a operação deve documentar prazo igual ou inferior ao necessário e não pode restaurar uma cópia sem reaplicar o expurgo/anonimização antes de liberar o ambiente.

### 3.3 Âncoras: fonte real, fallback e âncora nula

Cada entidade declara, em `config/privacy.php`, a âncora lógica (`retention_anchor`), a **fonte real** (`anchor_source`), o **fallback** (`anchor_fallback`), a **derivação** (`anchor_derivation`), o **comportamento quando a âncora é nula** (`anchor_null_behavior`) e, quando aplicável, a **condição** de início do prazo (`anchor_condition`). Valores aceitos para `anchor_null_behavior`: `use_fallback` (usa a fonte de fallback), `skip` (item não elegível e reportado) e `not_applicable` (não há prazo).

| Entidade | `retention_anchor` | `anchor_source` | `anchor_fallback` | Âncora nula |
|---|---|---|---|---|
| `registrations` | `event_end` | `events.dataFinal` (via `registrations.eventoID`) | `events.dataInicial` | `use_fallback` |
| `attachments` | `event_end` | `events.dataFinal` (via `attachments.eventoID`) | `events.dataInicial` | `use_fallback` |
| `events` | `event_end` | `events.dataFinal` | `events.dataInicial` | `use_fallback` |
| `defenses` | `defense_date` | `defenses.data` | `defenses.created_at` | `use_fallback` |
| `theses` | `defense_date` | `defenses.data` (via `theses.defesaID`) | `defenses.created_at` | `use_fallback` |
| `students` | `last_defense_date` | maior `defenses.data` (via `defenses.alunoID`) | `students.created_at` | `use_fallback` |
| `advisors` | `last_defense_date` | maior `defenses.data` (via `advisor_student`) | `advisors.created_at` | `use_fallback` |
| `committee_members` | `last_defense_date` | maior `defenses.data` (via `committees`) | `committee_members.created_at` | `use_fallback` |
| `users` | `access_revoked` | `users.updated_at` com condição de ausência de vínculo ativo em `model_has_roles`/`model_has_permissions` | `users.updated_at` | `use_fallback` |
| `logs` | `log_created` | carimbo emitido pelo driver de log | carimbo de ingestão do driver | `skip` |
| `queues` | `job_failed` | `failed_jobs.failed_at` | `jobs.created_at` | `use_fallback` |
| `backups` | `backup_created` | metadado de criação do backup | carimbo no nome do arquivo | `use_fallback` |
| `google_calendar` | `integration_disabled` | execução da migration `2026_11_30_003500` | `not_applicable` | `not_applicable` |

Observações:

- `events.dataFinal` e `defenses.data` são colunas **nuláveis** no schema; por isso o fallback nunca é opcional: `events.dataFinal` nulo usa `events.dataInicial` (não nulo) e `defenses.data` nula/vazia usa `defenses.created_at` (não nulo).
- `users` não possui coluna de revogação. A âncora `access_revoked` é derivada de sinal real: ausência de vínculo ativo em `model_has_roles` e `model_has_permissions`, usando `users.updated_at` (não nulo) como data de referência. Usuário com vínculo ativo não entra no prazo.
- Âncoras sem sinal utilizável não são presumidas: o item é reportado (`skip`) e o expurgo/anonimização não ocorre até a correção, evitando retenção silenciosa ou destruição antecipada.

---

## 4. DSAR — atendimento a pedidos de titular

### 4.1 Canal e verificação de identidade

- Canal principal: e-mail `PRIVACY_DSAR_CONTACT` (`privacidade@ime.usp.br`).
- Canal assistido: atendimento humano sob responsabilidade formalmente designada de **Ayrton Douglas Freitas Guimarães**, pelo correio eletrônico institucional `PRIVACY_DSAR_ASSISTED_EMAIL`, para titulares sem acesso autenticado (por exemplo, inscritos sem vínculo USP).
- Verificação: titular autenticado pela Senha Única USP ou, quando não houver vínculo, verificação assistida pelo DPO com prova documental mínima. A verificação não pode ampliar a coleta além do necessário.

### 4.2 Tipos de pedido

`access`, `correction`, `export`, `deletion` e `anonymization`.

### 4.3 SLA e prorrogação

- **SLA padrão:** 15 dias corridos entre o recebimento e a conclusão (`PRIVACY_DSAR_SLA_DAYS`, padrão 15).
- **Prorrogação:** até 15 dias adicionais (`PRIVACY_DSAR_EXTENSION_DAYS`), somente com justificativa registrada na trilha e comunicação ao titular.
- Pedido vencido sem conclusão gera registro de atraso e escalonamento ao DPO.

### 4.4 Escopo obrigatório

O DSAR cobre, no mínimo:

- `registrations`;
- `attachments`;
- `events`;
- `defenses`, `theses`, `students`, `advisors` e `committee_members`;
- `users`;
- `logs`;
- `queues`;
- `backups`;
- `google_calendar` (integração já eliminada; confirmação de ausência).

### 4.5 Trilha

Cada pedido e cada ação geram registros em `data_subject_requests` e `privacy_audit_logs`. A trilha contém, no mínimo:

`request_id`, `subject_type`, `subject_id`, `request_type`, `received_at`, `due_at`, `completed_at`, `status`, `operator`, `evidence_path`, `scope` e `notes`.

A trilha registra também recusas, prorrogações, pedidos vencidos e a reaplicação de expurgo após restauração de backup. A evidência fica em caminho restrito indicado em `evidence_path`.

### 4.7 Transacionalidade, quarentena e expiração de evidências

- Operações destrutivas registram a intenção e o manifesto de reconciliação **antes** da mutação, movem os arquivos de anexo e os logs afetados para quarentena e executam as alterações de banco em transação única (`DTC-012`).
- Em caso de falha ou reversão do banco, os arquivos são restaurados a partir da quarentena e as cópias permanecem recuperáveis; após o commit, a reconciliação descarta as cópias.
- Os arquivos de evidência contendo dados pessoais expiram em prazo curto (`PRIVACY_DSAR_EVIDENCE_RETENTION_DAYS`, padrão 30 dias) pelo comando `privacy:prune-artifacts`. A trilha mínima de metadados (`data_subject_requests` e `privacy_audit_logs`) é preservada.
- O mesmo comando elimina por idade logs técnicos (`PRIVACY_RETENTION_LOGS_DAYS`, padrão 90 dias), `jobs` e `failed_jobs` vencidos (`PRIVACY_RETENTION_FAILED_JOBS_DAYS`, padrão 30 dias) e sessões de quarentena antigas, sem abrir portal público de autoatendimento.
- Os prazos curtos de evidência permanecem sujeitos à ratificação final do Encarregado de Dados e da Assessoria Jurídica.

### 4.6 Exclusão e anonimização no DSAR

- A exclusão é aplicada imediatamente às bases ativas e aos payloads de fila.
- Dados acadêmicos com guarda necessária não são apagados antes do prazo: o DSAR aplica anonimização irreversível, preservando o histórico institucional.
- As cópias em backup deixam de ser restauráveis para uso corrente e expiram pela retenção de backup; restauração exige reaplicar o expurgo antes de liberar o ambiente.
- O atendimento não pode deixar dependentes órfãos; a ordem de exclusão/anonimização e os dependentes estão em `config/privacy.php` (`entities.<entidade>.dependents` para entidades e `entities.<entidade>.dependent_tables` para tabelas físicas, conforme a seção 3.1).

---

## 5. Operação, wiring e verificação

- A configuração é lida por `config('privacy.entities.*')` e `config('privacy.dsar.*')`.
- Os comandos de expurgo, anonimização e DSAR da `ETP-021` consomem essas chaves, incluindo `anchor_source`/`anchor_fallback`/`anchor_null_behavior` (seção 3.3), `dependents` e `dependent_tables`; o agendamento operacional é definido nessa etapa.
- O comando `privacy:prune-artifacts` é agendado diariamente para descartar evidências vencidas, quarentenas antigas, logs técnicos e `jobs`/`failed_jobs` expirados, preservando a trilha mínima administrativa.
- O `dry-run` do DSAR e das rotinas de expurgo deve reportar o escopo, os dependentes e as âncoras não resolvidas sem alterar dados.
- Verificações mínimas:
  - `php artisan config:show privacy`;
  - `test -f docs/governance/retencao-e-dsar.md`;
  - `make prod-check`;
  - testes de `tests/Feature/Privacy/PrivacyConfigTest.php` e, na `ETP-021`, `tests/Feature/Privacy/RetentionTest.php` e `tests/Feature/Privacy/DsarTest.php`.

---

## 6. Revisão, mudanças e aprovação

- Revisão ordinária anual (`review_frequency_days` = 365) ou antes, se houver mudança de finalidade, base legal, fornecedor ou incidente relevante.
- Alterações de prazo, base legal ou escopo exigem aprovação do DPO, Jurídico e Produto, com atualização de `config/privacy.php`, desta política e dos testes.
- A reativação da integração Google Calendar ou a ampliação de campos públicos exige nova deliberação e não é permitida por esta política.
- Versão vigente: 2026.1, aprovada para o Ciclo 01 com as bases legais em status de proposta técnica sujeita à validação final do DPO/Jurídico.

---

## 7. Referências

- `docs/NORMATIVA.md` — `INV-004`, `RGN-011`, `DTC-007`, `CTN-011`.
- `docs/auditoria/consolidado/deliberacao-ciclo-01.md` — `DOS-010`.
- `docs/auditoria/privacidade/inventario-dados-pessoais-ropa.md` — inventário e ROPA.
- `docs/auditoria/privacidade/matriz-direitos-e-retencao.md` — matriz diagnóstica de direitos e retenção.
- `config/privacy.php` — fonte legível por máquina desta política.
