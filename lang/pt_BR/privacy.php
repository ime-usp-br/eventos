<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Aviso de privacidade da inscrição pública (ETP-022)
    |--------------------------------------------------------------------------
    |
    | Versão e texto exibidos no formulário de inscrição. A versão é
    | persistida em `registrations.consent_version` no momento da submissão.
    | O texto completo está em `docs/privacy/aviso-inscricao.md` e a política
    | de retenção em `docs/governance/retencao-e-dsar.md`.
    |
    */

    'version' => '2026.2',

    'registration' => [
        'title' => 'Aviso de Privacidade e Base Legal da Inscrição',
        'intro' => 'Os dados informados nesta ficha são tratados pelo Instituto de Matemática e Estatística da USP (IME-USP) para viabilizar a sua inscrição no evento.',
        'purpose_label' => 'Finalidade',
        'purpose' => 'Registrar a sua participação, emitir comprovação de inscrição e enviar comunicações transacionais sobre o evento.',
        'legal_basis_label' => 'Base legal',
        'legal_basis' => 'Execução de contrato ou de procedimentos preliminares a pedido do titular (LGPD, art. 7º, V). O consentimento é usado apenas para finalidades opcionais que dele dependam e pode ser revogado a qualquer momento.',
        'retention_label' => 'Retenção',
        'retention' => 'Os dados são mantidos pelo prazo definido na política de retenção por evento e, ao fim do prazo, são expurgados; consulte a política de retenção e DSAR.',
        'rights_label' => 'Direitos do titular',
        'rights' => 'Você pode solicitar acesso, correção, portabilidade e exclusão pelo canal privacidade@ime.usp.br.',
        'consent_label' => 'Declaro ciência do Aviso de Privacidade e da base legal contratual acima (execução de contrato ou de procedimentos preliminares) para a finalidade desta inscrição.',
        'version_label' => 'Versão do aviso',
    ],

];
