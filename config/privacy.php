<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Política de retenção, anonimização e DSAR (ETP-020)
    |--------------------------------------------------------------------------
    |
    | Fonte legível por máquina da política documentada em
    | docs/governance/retencao-e-dsar.md. Os comandos de expurgo,
    | anonimização e atendimento a titulares (ETP-021) leem estas chaves.
    |
    | Prazos são contados em dias a partir da âncora (`retention_anchor`).
    | Cada âncora declara sua fonte real (`anchor_source`), o fallback quando
    | o sinal primário for nulo (`anchor_fallback`) e o comportamento nesse
    | caso (`anchor_null_behavior`: use_fallback, skip ou not_applicable).
    | Nenhum dado acadêmico é eliminado antes do prazo de guarda; após o
    | prazo, a ação é anonimização irreversível, não expurgo destrutivo.
    |
    | `dependents` contém somente chaves existentes em `entities`. Referências
    | físicas de tabela (pivôs e tabelas de framework) ficam em
    | `dependent_tables`, evitando que ETP-021 resolva `entities.<dep>` nulo.
    |
    */

    'policy' => [
        'version' => env('PRIVACY_POLICY_VERSION', '2026.1'),
        'reviewed_at' => env('PRIVACY_POLICY_REVIEWED_AT', '2026-11-30'),
        'review_frequency_days' => 365,
        'document' => 'docs/governance/retencao-e-dsar.md',
        'controller' => env('PRIVACY_CONTROLLER', 'Instituto de Matemática e Estatística da USP (IME-USP)'),
        'owner' => 'Comitê de Privacidade e Proteção de Dados do IME',
        'approvers' => ['DPO', 'Jurídico', 'Produto'],
    ],

    'contact' => [
        'dpo' => env('PRIVACY_DPO_CONTACT', 'dpo@ime.usp.br'),
        'dsar' => env('PRIVACY_DSAR_CONTACT', 'privacidade@ime.usp.br'),
    ],

    'entities' => [

        'registrations' => [
            'label' => 'Inscrições em eventos',
            'purpose' => 'Registrar a participação no evento, emitir comprovação e comunicações transacionais da inscrição.',
            'legal_basis' => 'Execução de contrato ou procedimentos preliminares (LGPD, art. 7º, V); consentimento específico (art. 7º, I) para comunicações e finalidades opcionais; obrigação legal ou regulatória (art. 7º, II) para comprovação de participação quando aplicável.',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_REGISTRATIONS_DAYS', 365),
            'retention_anchor' => 'event_end',
            'anchor_source' => 'events.dataFinal',
            'anchor_fallback' => 'events.dataInicial',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'events.dataFinal via registrations.eventoID. dataFinal nulo usa events.dataInicial (não nulo); vínculo de evento ausente é reportado e bloqueia o expurgo até correção.',
            'action' => 'purge',
            'responsible' => 'Coordenação do evento, com supervisão do DPO',
            'dependents' => ['queues', 'backups'],
            'dependent_tables' => [],
            'notes' => 'O expurgo remove o registro e higieniza payloads de fila que contenham os mesmos dados. Cópias em backup expiram pela retenção de backup.',
        ],

        'attachments' => [
            'label' => 'Anexos de eventos',
            'purpose' => 'Divulgar materiais do evento e manter arquivos operacionais vinculados ao evento.',
            'legal_basis' => 'Execução de contrato ou procedimentos preliminares (LGPD, art. 7º, V) e legítimo interesse na divulgação acadêmica (art. 7º, IX), limitado ao necessário à finalidade.',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_ATTACHMENTS_DAYS', 365),
            'retention_anchor' => 'event_end',
            'anchor_source' => 'events.dataFinal',
            'anchor_fallback' => 'events.dataInicial',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'events.dataFinal via attachments.eventoID. dataFinal nulo usa events.dataInicial (não nulo); vínculo de evento ausente é reportado e bloqueia o expurgo até correção.',
            'action' => 'purge',
            'responsible' => 'Responsável pelo evento e Administrador do sistema',
            'dependents' => ['backups'],
            'dependent_tables' => [],
            'notes' => 'O expurgo remove a linha e o arquivo do storage. Anexos que contenham dados pessoais de terceiros devem ser minimizados antes da publicação.',
        ],

        'events' => [
            'label' => 'Eventos e sua divulgação',
            'purpose' => 'Divulgar a programação acadêmica e manter o histórico institucional do evento.',
            'legal_basis' => 'Legítimo interesse na divulgação acadêmica (LGPD, art. 7º, IX) e execução de políticas públicas de ensino e pesquisa (art. 7º, III), com minimização dos campos públicos.',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_EVENTS_DAYS', 1825),
            'retention_anchor' => 'event_end',
            'anchor_source' => 'events.dataFinal',
            'anchor_fallback' => 'events.dataInicial',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'events.dataFinal; dataFinal nulo usa events.dataInicial (não nulo).',
            'action' => 'anonymize',
            'responsible' => 'Área responsável pela divulgação e Administrador do sistema',
            'dependents' => ['attachments', 'registrations', 'backups'],
            'dependent_tables' => [],
            'notes' => 'Após a guarda, identificadores de organizador e texto livre com PII são anonimizados; a programação e o histórico acadêmico permanecem.',
        ],

        'defenses' => [
            'label' => 'Defesas acadêmicas',
            'purpose' => 'Registrar e divulgar defesas, com banca, local, data e programa.',
            'legal_basis' => 'Cumprimento de obrigação legal ou regulatória de registro acadêmico (LGPD, art. 7º, II) e execução de políticas públicas de educação e pesquisa (art. 7º, III).',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_ACADEMIC_DAYS', 1825),
            'retention_anchor' => 'defense_date',
            'anchor_source' => 'defenses.data',
            'anchor_fallback' => 'defenses.created_at',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'defenses.data (coluna string nullable); data vazia ou nula usa defenses.created_at (não nulo).',
            'action' => 'anonymize',
            'responsible' => 'Coordenação do programa de pós-graduação e DPO',
            'dependents' => ['theses', 'students', 'advisors', 'committee_members', 'backups'],
            'dependent_tables' => ['committees'],
            'notes' => 'A anonimização preserva a estatística e o histórico institucional, removendo a vinculação direta a pessoas após o prazo de guarda.',
        ],

        'theses' => [
            'label' => 'Trabalhos acadêmicos',
            'purpose' => 'Registrar título, resumo, palavras-chave e metadados do trabalho defendido.',
            'legal_basis' => 'Cumprimento de obrigação legal ou regulatória de registro acadêmico (LGPD, art. 7º, II) e execução de políticas públicas de educação e pesquisa (art. 7º, III).',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_ACADEMIC_DAYS', 1825),
            'retention_anchor' => 'defense_date',
            'anchor_source' => 'defenses.data',
            'anchor_fallback' => 'defenses.created_at',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'defenses.data via theses.defesaID; data nula ou vazia usa defenses.created_at (não nulo).',
            'action' => 'anonymize',
            'responsible' => 'Coordenação do programa de pós-graduação e DPO',
            'dependents' => ['backups'],
            'dependent_tables' => [],
            'notes' => 'Textos livres (resumo/abstract) são revisados para remover PII não necessária antes da anonimização dos vínculos.',
        ],

        'students' => [
            'label' => 'Discentes',
            'purpose' => 'Identificar o discente na defesa e no histórico acadêmico.',
            'legal_basis' => 'Cumprimento de obrigação legal ou regulatória de registro acadêmico (LGPD, art. 7º, II) e execução de políticas públicas de educação e pesquisa (art. 7º, III).',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_ACADEMIC_DAYS', 1825),
            'retention_anchor' => 'last_defense_date',
            'anchor_source' => 'defenses.data',
            'anchor_fallback' => 'students.created_at',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'maior defenses.data entre defesas com defenses.alunoID = students.id. Sem defesa ou com data nula, usa students.created_at (não nulo).',
            'action' => 'anonymize',
            'responsible' => 'Coordenação do programa de pós-graduação e DPO',
            'dependents' => ['defenses', 'theses', 'backups'],
            'dependent_tables' => ['advisor_student'],
            'notes' => 'Nome e identificadores diretos são substituídos por marcadores irreversíveis; a combinação remanescente não pode reidentificar o titular.',
        ],

        'advisors' => [
            'label' => 'Orientadores e coorientadores',
            'purpose' => 'Registrar a orientação acadêmica vinculada à defesa.',
            'legal_basis' => 'Cumprimento de obrigação legal ou regulatória de registro acadêmico (LGPD, art. 7º, II) e execução de políticas públicas de educação e pesquisa (art. 7º, III).',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_ACADEMIC_DAYS', 1825),
            'retention_anchor' => 'last_defense_date',
            'anchor_source' => 'defenses.data',
            'anchor_fallback' => 'advisors.created_at',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'maior defenses.data das defesas dos discentes vinculados por advisor_student. Sem defesa ou com data nula, usa advisors.created_at (não nulo).',
            'action' => 'anonymize',
            'responsible' => 'Coordenação do programa de pós-graduação e DPO',
            'dependents' => ['backups'],
            'dependent_tables' => ['advisor_student'],
            'notes' => 'A anonimização deve cobrir nome, identificador e gênero quando não forem necessários ao histórico estatístico.',
        ],

        'committee_members' => [
            'label' => 'Membros de banca',
            'purpose' => 'Registrar a composição da banca e o vínculo institucional.',
            'legal_basis' => 'Cumprimento de obrigação legal ou regulatória de registro acadêmico (LGPD, art. 7º, II) e execução de políticas públicas de educação e pesquisa (art. 7º, III).',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_ACADEMIC_DAYS', 1825),
            'retention_anchor' => 'last_defense_date',
            'anchor_source' => 'defenses.data',
            'anchor_fallback' => 'committee_members.created_at',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'maior defenses.data via committees.defesaID = committee_members.bancaID. Sem defesa ou com data nula, usa committee_members.created_at (não nulo).',
            'action' => 'anonymize',
            'responsible' => 'Coordenação do programa de pós-graduação e DPO',
            'dependents' => ['backups'],
            'dependent_tables' => ['committees'],
            'notes' => 'Nome, identificador e vínculo são anonimizados; a composição estatística da banca é preservada.',
        ],

        'users' => [
            'label' => 'Usuários autenticados',
            'purpose' => 'Autenticar e autorizar o acesso ao sistema, atribuir papéis e manter a trilha de operação.',
            'legal_basis' => 'Execução de contrato ou procedimentos preliminares (LGPD, art. 7º, V), cumprimento de obrigação legal ou regulatória (art. 7º, II) e legítimo interesse na segurança da informação (art. 7º, IX).',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_USERS_DAYS', 365),
            'retention_anchor' => 'access_revoked',
            'anchor_source' => 'users.updated_at',
            'anchor_fallback' => 'users.updated_at',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_condition' => 'ausência de vínculo ativo em model_has_roles e model_has_permissions',
            'anchor_derivation' => 'O schema não possui coluna de revogação. A âncora deriva da ausência de vínculo ativo em model_has_roles/model_has_permissions e usa users.updated_at (não nulo) como referência da última alteração do registro. Usuário com vínculo ativo não entra no prazo.',
            'action' => 'anonymize',
            'responsible' => 'Administrador do sistema e DPO',
            'dependents' => ['backups'],
            'dependent_tables' => ['model_has_roles', 'model_has_permissions', 'personal_access_tokens'],
            'notes' => 'Após a revogação do acesso e o prazo, nome, e-mail e codpes são anonimizados; a autoria de eventos é preservada sem vínculo direto.',
        ],

        'logs' => [
            'label' => 'Logs de aplicação e infraestrutura',
            'purpose' => 'Diagnosticar falhas, investigar incidentes e manter a segurança da operação.',
            'legal_basis' => 'Legítimo interesse na segurança da informação e prevenção a fraude (LGPD, art. 7º, IX); obrigação legal ou regulatória quando aplicável (art. 7º, II).',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_LOGS_DAYS', 90),
            'retention_anchor' => 'log_created',
            'anchor_source' => 'driver_log.timestamp',
            'anchor_fallback' => 'driver_log.ingested_at',
            'anchor_null_behavior' => 'skip',
            'anchor_derivation' => 'Logs não residem em tabela do banco; o carimbo é emitido pelo driver de log. Sem carimbo utilizável, o item é reportado e não é elegível para expurgo automático.',
            'action' => 'purge',
            'responsible' => 'Operação de infraestrutura e DPO',
            'dependents' => ['backups'],
            'dependent_tables' => [],
            'notes' => 'Logs em stderr dependem da retenção do driver da infraestrutura; a política exige que a infraestrutura não exceda o prazo definido ou documente justificativa.',
        ],

        'queues' => [
            'label' => 'Filas e jobs falhos',
            'purpose' => 'Processar comunicações transacionais e permitir a recuperação de jobs com falha.',
            'legal_basis' => 'A mesma base legal da finalidade do job (execução de contrato/procedimentos preliminares ou legítimo interesse na segurança), limitada ao prazo de recuperação.',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('PRIVACY_RETENTION_FAILED_JOBS_DAYS', 30),
            'retention_anchor' => 'job_failed',
            'anchor_source' => 'failed_jobs.failed_at',
            'anchor_fallback' => 'jobs.created_at',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'Jobs falhos usam failed_jobs.failed_at (não nulo); jobs pendentes usam jobs.created_at (não nulo).',
            'action' => 'purge',
            'responsible' => 'Operação de infraestrutura e Administrador do sistema',
            'dependents' => ['backups'],
            'dependent_tables' => [],
            'notes' => 'Jobs consumidos são removidos pelo worker; jobs falhos são podados após o prazo. Payloads de DSAR são higienizados na mesma transação do atendimento.',
        ],

        'backups' => [
            'label' => 'Backups de banco e storage',
            'purpose' => 'Garantir recuperação, continuidade e integridade do serviço.',
            'legal_basis' => 'Cumprimento de obrigação legal ou regulatória (LGPD, art. 7º, II) e legítimo interesse na continuidade e segurança do serviço (art. 7º, IX).',
            'legal_basis_status' => 'Proposta técnica sujeita à validação final do DPO/Jurídico.',
            'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 7),
            'retention_anchor' => 'backup_created',
            'anchor_source' => 'backup.created_at',
            'anchor_fallback' => 'backup_filename.timestamp',
            'anchor_null_behavior' => 'use_fallback',
            'anchor_derivation' => 'Metadado de criação do backup ou, na ausência, o carimbo embutido no nome do arquivo pelos scripts de backup. Sem nenhum carimbo utilizável, o item é reportado e não é expurgado.',
            'action' => 'purge',
            'responsible' => 'Operação de infraestrutura',
            'dependents' => [],
            'dependent_tables' => [],
            'notes' => 'A expiração do backup é o mecanismo de propagação do DSAR às cópias. O backup central da infraestrutura deve seguir prazo documentado e não superior ao necessário.',
        ],

        'google_calendar' => [
            'label' => 'Integração Google Calendar (descontinuada)',
            'purpose' => 'Integração de agenda descontinuada; não há finalidade vigente que justifique retenção.',
            'legal_basis' => 'Não se aplica: integração descontinuada e credenciais eliminadas pela INV-005/ETP-017; eventual registro residual é mantido apenas para prova da eliminação.',
            'legal_basis_status' => 'Sem tratamento vigente; eliminação obrigatória.',
            'retention_days' => 0,
            'retention_anchor' => 'integration_disabled',
            'anchor_source' => 'migration.2026_11_30_003500.executed_at',
            'anchor_fallback' => 'not_applicable',
            'anchor_null_behavior' => 'not_applicable',
            'anchor_derivation' => 'Integração descontinuada; prazo 0 e tabela removida pela migration 2026_11_30_003500. A referência de desativação é a data de execução da migration/deploy.',
            'action' => 'purge',
            'responsible' => 'Administrador do sistema e DPO',
            'dependents' => ['backups'],
            'dependent_tables' => [],
            'notes' => 'A tabela e as colunas Google foram removidas; tokens e credenciais não podem ser reativados. Cópias em backup expiram pela retenção de backup.',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Atendimento a pedidos de titular (DSAR)
    |--------------------------------------------------------------------------
    */

    'dsar' => [
        'sla_days' => (int) env('PRIVACY_DSAR_SLA_DAYS', 15),
        'extension_days' => (int) env('PRIVACY_DSAR_EXTENSION_DAYS', 15),
        'evidence_retention_days' => (int) env('PRIVACY_DSAR_EVIDENCE_RETENTION_DAYS', 30),
        'request_table' => 'data_subject_requests',
        'audit_table' => 'privacy_audit_logs',
        'channels' => [
            'email' => env('PRIVACY_DSAR_CONTACT', 'privacidade@ime.usp.br'),
            'assisted' => 'Atendimento assistido pelo responsável designado para titulares sem acesso autenticado.',
            'assisted_responsible' => env('PRIVACY_DSAR_ASSISTED_RESPONSIBLE', 'Ayrton Douglas Freitas Guimarães'),
            'assisted_email' => env('PRIVACY_DSAR_ASSISTED_EMAIL', env('PRIVACY_DSAR_CONTACT', 'privacidade@ime.usp.br')),
        ],
        'identity_verification' => 'Titular autenticado pela Senha Única USP ou, para inscritos sem vínculo USP, verificação assistida pelo DPO com prova documental mínima.',
        'request_types' => ['access', 'correction', 'export', 'deletion', 'anonymization'],
        'scope' => [
            'registrations',
            'attachments',
            'events',
            'defenses',
            'theses',
            'students',
            'advisors',
            'committee_members',
            'users',
            'logs',
            'queues',
            'backups',
            'google_calendar',
        ],
        'trail_fields' => [
            'request_id',
            'subject_type',
            'subject_id',
            'request_type',
            'received_at',
            'due_at',
            'completed_at',
            'status',
            'operator',
            'evidence_path',
            'scope',
            'notes',
        ],
        'backup_handling' => 'A exclusão é aplicada imediatamente às bases ativas e aos payloads de fila; as cópias em backup deixam de ser restauráveis para uso corrente e expiram pela retenção de backup. Restauração de backup exige reaplicação do expurgo antes de liberar o ambiente.',
        'evidence' => 'Cada atendimento gera um registro em privacy_audit_logs com operador, data, escopo, resultado e caminho da evidência; o arquivo de evidência contendo dados pessoais expira em PRIVACY_DSAR_EVIDENCE_RETENTION_DAYS e a trilha mínima de metadados é preservada; pedidos vencidos ou recusados exigem justificativa registrada.',
    ],

];
