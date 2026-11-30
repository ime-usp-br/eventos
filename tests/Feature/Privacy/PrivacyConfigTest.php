<?php

namespace Tests\Feature\Privacy;

use Tests\TestCase;

class PrivacyConfigTest extends TestCase
{
    private const REQUIRED_ENTITIES = [
        'registrations',
        'attachments',
        'defenses',
        'theses',
        'users',
        'logs',
        'queues',
        'backups',
        'google_calendar',
    ];

    public function test_privacy_config_defines_purpose_basis_retention_action_and_owner_for_each_entity(): void
    {
        $config = require base_path('config/privacy.php');

        $this->assertArrayHasKey('entities', $config);
        $this->assertArrayHasKey('dsar', $config);

        foreach (self::REQUIRED_ENTITIES as $entity) {
            $this->assertArrayHasKey($entity, $config['entities'], "Entidade ausente na política: {$entity}");
        }

        foreach ($config['entities'] as $entity => $policy) {
            $this->assertNotEmpty($policy['purpose'] ?? null, "Finalidade ausente para {$entity}");
            $this->assertNotEmpty($policy['legal_basis'] ?? null, "Base legal ausente para {$entity}");
            $this->assertNotEmpty($policy['legal_basis_status'] ?? null, "Status da base legal ausente para {$entity}");
            $this->assertIsInt($policy['retention_days'] ?? null, "Prazo inválido para {$entity}");
            $this->assertGreaterThanOrEqual(0, $policy['retention_days'], "Prazo negativo para {$entity}");
            $this->assertNotEmpty($policy['retention_anchor'] ?? null, "Âncora de prazo ausente para {$entity}");
            $this->assertContains($policy['action'] ?? null, ['purge', 'anonymize'], "Ação inválida para {$entity}");
            $this->assertNotEmpty($policy['responsible'] ?? null, "Responsável ausente para {$entity}");
        }

        $this->assertSame('purge', $config['entities']['registrations']['action']);
        $this->assertSame('purge', $config['entities']['attachments']['action']);
        $this->assertSame('anonymize', $config['entities']['defenses']['action']);
        $this->assertSame('anonymize', $config['entities']['theses']['action']);
        $this->assertSame(0, $config['entities']['google_calendar']['retention_days']);
    }

    public function test_every_entity_declares_anchor_source_fallback_and_null_behavior(): void
    {
        $config = require base_path('config/privacy.php');
        $allowedNullBehaviors = ['use_fallback', 'skip', 'not_applicable'];

        foreach ($config['entities'] as $entity => $policy) {
            $this->assertNotEmpty($policy['retention_anchor'] ?? null, "Âncora lógica ausente para {$entity}");
            $this->assertNotEmpty($policy['anchor_source'] ?? null, "Fonte da âncora ausente para {$entity}");
            $this->assertNotEmpty($policy['anchor_fallback'] ?? null, "Fallback da âncora ausente para {$entity}");
            $this->assertNotEmpty($policy['anchor_derivation'] ?? null, "Derivação da âncora ausente para {$entity}");
            $this->assertContains(
                $policy['anchor_null_behavior'] ?? null,
                $allowedNullBehaviors,
                "Comportamento de âncora nula inválido para {$entity}"
            );
        }

        foreach (['registrations', 'attachments', 'events'] as $entity) {
            $this->assertSame('events.dataFinal', $config['entities'][$entity]['anchor_source']);
            $this->assertSame('events.dataInicial', $config['entities'][$entity]['anchor_fallback']);
            $this->assertSame('use_fallback', $config['entities'][$entity]['anchor_null_behavior']);
        }

        $this->assertSame('defenses.data', $config['entities']['defenses']['anchor_source']);
        $this->assertSame('defenses.created_at', $config['entities']['defenses']['anchor_fallback']);
        $this->assertSame('use_fallback', $config['entities']['defenses']['anchor_null_behavior']);
        $this->assertSame('defenses.created_at', $config['entities']['theses']['anchor_fallback']);
    }

    public function test_users_retention_anchor_uses_real_signal_and_condition(): void
    {
        $config = require base_path('config/privacy.php');
        $users = $config['entities']['users'];

        $this->assertSame('access_revoked', $users['retention_anchor']);
        $this->assertSame('users.updated_at', $users['anchor_source']);
        $this->assertNotSame($users['retention_anchor'], $users['anchor_source']);
        $this->assertArrayHasKey('anchor_condition', $users);
        $this->assertStringContainsString('model_has_roles', $users['anchor_condition']);
        $this->assertStringContainsString('model_has_permissions', $users['anchor_condition']);
    }

    public function test_dependents_only_reference_entities_and_dsar_scope_matches_entities(): void
    {
        $config = require base_path('config/privacy.php');
        $entityKeys = array_keys($config['entities']);

        foreach ($config['entities'] as $entity => $policy) {
            $this->assertArrayHasKey('dependents', $policy, "Dependentes ausentes para {$entity}");
            $this->assertIsArray($policy['dependents'], "Dependentes inválidos para {$entity}");
            $this->assertArrayHasKey('dependent_tables', $policy, "Tabelas dependentes ausentes para {$entity}");
            $this->assertIsArray($policy['dependent_tables'], "Tabelas dependentes inválidas para {$entity}");

            foreach ($policy['dependents'] as $dependent) {
                $this->assertArrayHasKey(
                    $dependent,
                    $config['entities'],
                    "Dependente '{$dependent}' de {$entity} não é chave de entidade em config/privacy.php"
                );
                $this->assertNotEmpty(
                    $config['entities'][$dependent],
                    "Entidade dependente '{$dependent}' de {$entity} está vazia"
                );
            }

            foreach ($policy['dependent_tables'] as $table) {
                $this->assertIsString($table, "Tabela dependente inválida em {$entity}");
                $this->assertNotContains(
                    $table,
                    $entityKeys,
                    "Tabela física '{$table}' de {$entity} não pode ser uma entidade de política"
                );
            }
        }

        $this->assertEqualsCanonicalizing($entityKeys, $config['dsar']['scope']);
        $this->assertSame([], array_values(array_diff($entityKeys, $config['dsar']['scope'])));
        $this->assertSame([], array_values(array_diff($config['dsar']['scope'], $entityKeys)));
    }

    public function test_dsar_sla_trail_and_full_scope_are_defined(): void
    {
        $config = require base_path('config/privacy.php');
        $dsar = $config['dsar'];

        $this->assertSame(15, $dsar['sla_days']);
        $this->assertSame(15, $dsar['extension_days']);
        $this->assertSame('privacy_audit_logs', $dsar['audit_table']);
        $this->assertSame('data_subject_requests', $dsar['request_table']);
        $this->assertNotEmpty($dsar['channels']['email']);
        $this->assertNotEmpty($dsar['identity_verification']);
        $this->assertNotEmpty($dsar['backup_handling']);

        foreach (['registrations', 'attachments', 'events', 'defenses', 'theses', 'users', 'logs', 'queues', 'backups', 'google_calendar'] as $scope) {
            $this->assertContains($scope, $dsar['scope'], "Escopo DSAR sem {$scope}");
        }

        foreach (['request_id', 'request_type', 'received_at', 'due_at', 'completed_at', 'operator', 'evidence_path', 'scope'] as $field) {
            $this->assertContains($field, $dsar['trail_fields'], "Trilha DSAR sem {$field}");
        }

        $this->assertSame(15, config('privacy.dsar.sla_days'));
        $this->assertSame('privacy_audit_logs', config('privacy.dsar.audit_table'));
        $this->assertSame('purge', config('privacy.entities.registrations.action'));
    }

    public function test_privacy_config_reads_environment_overrides(): void
    {
        $keys = [
            'PRIVACY_RETENTION_REGISTRATIONS_DAYS' => '730',
            'PRIVACY_RETENTION_ACADEMIC_DAYS' => '3650',
            'PRIVACY_RETENTION_LOGS_DAYS' => '30',
            'PRIVACY_DSAR_SLA_DAYS' => '10',
            'PRIVACY_DSAR_EXTENSION_DAYS' => '20',
        ];

        $previous = [];
        foreach (array_keys($keys) as $key) {
            $previous[$key] = [
                getenv($key),
                $_ENV[$key] ?? null,
                $_SERVER[$key] ?? null,
            ];
        }

        try {
            foreach ($keys as $key => $raw) {
                putenv("{$key}={$raw}");
                $_ENV[$key] = $raw;
                $_SERVER[$key] = $raw;
            }

            $config = require base_path('config/privacy.php');

            $this->assertSame(730, $config['entities']['registrations']['retention_days']);
            $this->assertSame(3650, $config['entities']['defenses']['retention_days']);
            $this->assertSame(30, $config['entities']['logs']['retention_days']);
            $this->assertSame(10, $config['dsar']['sla_days']);
            $this->assertSame(20, $config['dsar']['extension_days']);
        } finally {
            foreach ($previous as $key => [$putenvValue, $envValue, $serverValue]) {
                if ($putenvValue === false) {
                    putenv($key);
                } else {
                    putenv("{$key}={$putenvValue}");
                }

                if ($envValue === null) {
                    unset($_ENV[$key]);
                } else {
                    $_ENV[$key] = $envValue;
                }

                if ($serverValue === null) {
                    unset($_SERVER[$key]);
                } else {
                    $_SERVER[$key] = $serverValue;
                }
            }
        }
    }
}
