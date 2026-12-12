<?php

namespace Tests\Feature\Privacy;

use App\Models\DataSubjectRequest;
use App\Models\Registration;
use App\Models\User;
use App\Services\PrivacyRetentionService;
use Database\Factories\AttachmentFactory;
use Database\Factories\EventFactory;
use Database\Factories\RegistrationFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DsarTest extends TestCase
{
    use RefreshDatabase;

    private array $tempLogFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempLogFiles as $file) {
            if (File::exists($file)) {
                File::delete($file);
            }
        }

        parent::tearDown();
    }

    private function registrationWithEvent(array $attributes = []): array
    {
        $event = EventFactory::new()->create([
            'dataInicial' => now()->subDays(10)->format('d/m/Y'),
            'dataFinal' => null,
        ]);

        $registration = RegistrationFactory::new()->create(array_merge([
            'eventoID' => $event->id,
        ], $attributes));

        return [$event, $registration];
    }

    private function insertQueuePayloads(string $email): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => json_encode(['email' => $email, 'fullName' => 'Titular DSAR']),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);

        DB::table('failed_jobs')->insert([
            'uuid' => 'dsar-'.md5($email),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['email' => $email]),
            'exception' => 'falha simulada',
            'failed_at' => now(),
        ]);
    }

    private function writeLogWith(string $needle): string
    {
        $path = storage_path('logs/privacy-dsar-test-'.uniqid().'.log');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, "INFO atendimento {$needle}".PHP_EOL.'INFO outro registro'.PHP_EOL);
        $this->tempLogFiles[] = $path;

        return $path;
    }

    public function test_export_dry_run_does_not_persist_trail_or_mutate_data(): void
    {
        [, $registration] = $this->registrationWithEvent(['email' => 'dryrun@example.test']);

        $this->artisan('privacy:dsar', [
            '--type' => 'export',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Dry-run')
            ->assertExitCode(0);

        $this->assertDatabaseCount('data_subject_requests', 0);
        $this->assertDatabaseCount('privacy_audit_logs', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('privacy'));
        $this->assertDatabaseHas('registrations', ['id' => $registration->id]);
    }

    public function test_export_records_sla_trail_and_full_scope_evidence(): void
    {
        [, $registration] = $this->registrationWithEvent([
            'email' => 'titular@example.test',
            'fullName' => 'Titular de Teste',
        ]);

        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $registration->eventoID,
            'nome' => 'programa.pdf',
        ]);

        $this->artisan('privacy:dsar', [
            '--type' => 'export',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
        ])->assertExitCode(0);

        $request = DataSubjectRequest::query()->firstOrFail();

        $this->assertSame('export', $request->request_type);
        $this->assertSame('registration', $request->subject_type);
        $this->assertSame((string) $registration->id, $request->subject_id);
        $this->assertSame('completed', $request->status);
        $this->assertNotNull($request->completed_at);
        $this->assertSame(15 * 86400, $request->due_at->timestamp - $request->received_at->timestamp);

        $expectedScope = config('privacy.dsar.scope');
        $this->assertEqualsCanonicalizing($expectedScope, $request->scope);

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'dsar_export',
            'entity' => 'dsar',
            'subject_type' => 'registration',
            'subject_id' => (string) $registration->id,
            'data_subject_request_id' => $request->id,
        ]);

        $this->assertNotNull($request->evidence_path);
        Storage::disk('local')->assertExists($request->evidence_path);

        $evidence = json_decode(Storage::disk('local')->get($request->evidence_path), true);

        $this->assertIsArray($evidence);
        $this->assertEqualsCanonicalizing($expectedScope, array_keys($evidence['scope']));

        foreach (['registrations', 'attachments', 'logs', 'queues', 'backups', 'google_calendar'] as $scope) {
            $this->assertArrayHasKey($scope, $evidence['scope'], "Escopo de exportação ausente: {$scope}");
        }

        $this->assertSame(false, $evidence['scope']['google_calendar']['present']);
        $this->assertTrue($evidence['scope']['backups']['in_scope']);
        $this->assertFalse($evidence['scope']['backups']['physical_deletion']);
        $this->assertSame([$attachment->id], array_column($evidence['scope']['attachments'], 'id'));
    }

    public function test_delete_covers_registrations_attachments_queues_logs_backups_and_google_scope(): void
    {
        $email = 'exclusao@example.test';
        [$event, $registration] = $this->registrationWithEvent([
            'email' => $email,
            'fullName' => 'Titular Exclusão',
        ]);

        $other = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'email' => 'outro@example.test',
        ]);

        $path = 'attachments/'.$email.'.pdf';
        Storage::disk('local')->put($path, 'conteudo do titular');
        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento-'.$email.'.pdf',
            'caminhoArquivo' => $path,
        ]);

        $this->insertQueuePayloads($email);
        $logPath = $this->writeLogWith($email);

        $this->artisan('privacy:dsar', [
            '--type' => 'delete',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
            '--operator' => 'dpo@example.test',
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
        $this->assertDatabaseHas('registrations', ['id' => $other->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);

        $this->assertStringNotContainsString($email, File::get($logPath));
        $this->assertStringContainsString('[REDACTED]', File::get($logPath));

        $request = DataSubjectRequest::query()->firstOrFail();

        $this->assertSame('deletion', $request->request_type);
        $this->assertSame('completed', $request->status);
        $this->assertSame('dpo@example.test', $request->operator);
        $this->assertEqualsCanonicalizing(config('privacy.dsar.scope'), $request->scope);

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'dsar_delete',
            'entity' => 'dsar',
            'data_subject_request_id' => $request->id,
        ]);
        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'dsar_delete',
            'entity' => 'registrations',
            'data_subject_request_id' => $request->id,
        ]);

        Storage::disk('local')->assertExists($request->evidence_path);
        $evidence = json_decode(Storage::disk('local')->get($request->evidence_path), true);

        $this->assertGreaterThanOrEqual(1, $evidence['result']['queues']);
        $this->assertGreaterThanOrEqual(1, $evidence['result']['attachments']);
        $this->assertGreaterThanOrEqual(1, $evidence['result']['logs']['redacted']);
        $this->assertFalse($evidence['handling']['backups']['physical_deletion']);
        $this->assertFalse($evidence['handling']['google_calendar']['present']);
        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    public function test_user_deletion_anonymizes_account_and_records_trail(): void
    {
        $user = UserFactory::new()->create([
            'name' => 'Usuario Titular',
            'email' => 'usuario-titular@example.test',
        ]);
        $userId = $user->id;

        $this->artisan('privacy:dsar', [
            '--type' => 'deletion',
            '--subject' => $userId,
            '--subject-type' => 'user',
        ])->assertExitCode(0);

        $fresh = User::query()->findOrFail($userId);
        $this->assertSame('Anonimizado', $fresh->name);
        $this->assertSame('anonimizado+'.$userId.'@anonimizado.local', $fresh->email);

        $request = DataSubjectRequest::query()->firstOrFail();
        $this->assertSame('user', $request->subject_type);
        $this->assertSame('completed', $request->status);

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'dsar_anonymize',
            'entity' => 'users',
            'data_subject_request_id' => $request->id,
        ]);
    }

    public function test_registration_anonymization_keeps_row_and_removes_pii(): void
    {
        [, $registration] = $this->registrationWithEvent([
            'email' => 'anonimizar@example.test',
            'fullName' => 'Titular Anonimizar',
        ]);
        $registrationId = $registration->id;

        $this->artisan('privacy:dsar', [
            '--type' => 'anonymization',
            '--subject' => $registrationId,
            '--subject-type' => 'registration',
        ])->assertExitCode(0);

        $fresh = Registration::query()->findOrFail($registrationId);
        $this->assertSame('Anonimizado', $fresh->fullName);
        $this->assertSame('anonimizado+'.$registrationId.'@anonimizado.local', $fresh->email);
        $this->assertSame('0000000000', $fresh->phone);
        $this->assertNull($fresh->passport);
        $this->assertNull($fresh->rg);

        $request = DataSubjectRequest::query()->firstOrFail();
        $this->assertSame('anonymization', $request->request_type);
        $this->assertSame('completed', $request->status);

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'dsar_anonymize',
            'entity' => 'registrations',
            'data_subject_request_id' => $request->id,
        ]);
    }

    public function test_user_deletion_purges_registrations_attachments_queues_and_logs_and_reflects_scope(): void
    {
        $email = 'titular-usuario@example.test';
        $user = UserFactory::new()->create([
            'name' => 'Titular Usuario',
            'email' => $email,
        ]);

        [$event, $registration] = $this->registrationWithEvent([
            'email' => $email,
            'fullName' => 'Titular Usuario',
        ]);

        $path = 'attachments/usuario-'.$email.'.pdf';
        Storage::disk('local')->put($path, 'conteudo pessoal');
        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento-'.$email.'.pdf',
            'caminhoArquivo' => $path,
        ]);

        $this->insertQueuePayloads($email);
        $logPath = $this->writeLogWith($email);

        $this->artisan('privacy:dsar', [
            '--type' => 'delete',
            '--subject' => $user->id,
            '--subject-type' => 'user',
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertStringNotContainsString($email, File::get($logPath));
        $this->assertStringContainsString('[REDACTED]', File::get($logPath));

        $fresh = User::query()->findOrFail($user->id);
        $this->assertSame('Anonimizado', $fresh->name);

        $request = DataSubjectRequest::query()->firstOrFail();
        $evidence = json_decode(Storage::disk('local')->get($request->evidence_path), true);

        $this->assertSame('processed', $evidence['scope']['registrations']);
        $this->assertSame('processed', $evidence['scope']['attachments']);
        $this->assertSame('processed', $evidence['scope']['users']);
        $this->assertSame('not_applicable', $evidence['scope']['events']);
        $this->assertSame('not_applicable', $evidence['scope']['defenses']);
        $this->assertSame('not_applicable', $evidence['scope']['theses']);
        $this->assertSame('not_applicable', $evidence['scope']['students']);
        $this->assertSame('not_applicable', $evidence['scope']['advisors']);
        $this->assertSame('not_applicable', $evidence['scope']['committee_members']);
        $this->assertSame('documented_handling', $evidence['scope']['backups']);
        $this->assertSame('documented_handling', $evidence['scope']['google_calendar']);
    }

    public function test_registration_deletion_removes_sibling_rows_with_same_email(): void
    {
        $email = 'irmaos@example.test';
        [$event, $registration] = $this->registrationWithEvent(['email' => $email]);

        $sibling = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'email' => $email,
        ]);
        $other = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'email' => 'nao-relacionado@example.test',
        ]);

        $this->artisan('privacy:dsar', [
            '--type' => 'delete',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
        $this->assertDatabaseMissing('registrations', ['id' => $sibling->id]);
        $this->assertDatabaseHas('registrations', ['id' => $other->id]);
    }

    public function test_destructive_requests_require_explicit_subject_type_on_colliding_ids(): void
    {
        $user = UserFactory::new()->create([
            'name' => 'Colisao Titular',
            'email' => 'colisao@example.test',
        ]);

        $event = EventFactory::new()->create(['cadastradorID' => $user->id]);
        $registration = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'email' => 'colisao@example.test',
        ]);

        DB::table('registrations')->where('id', $registration->id)->update(['id' => $user->id]);

        $this->assertDatabaseHas('registrations', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $this->artisan('privacy:dsar', [
            '--type' => 'delete',
            '--subject' => $user->id,
        ])
            ->expectsOutputToContain('subject-type')
            ->assertExitCode(1);

        $this->assertDatabaseHas('registrations', ['id' => $user->id]);
        $this->assertSame('Colisao Titular', User::query()->findOrFail($user->id)->name);
        $this->assertDatabaseCount('data_subject_requests', 0);
    }

    public function test_http_registration_and_attachment_destroy_routes_are_reachable_and_audited(): void
    {
        $owner = UserFactory::new()->create();
        $event = EventFactory::new()->create(['cadastradorID' => $owner->id]);
        $registration = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'email' => 'http-registro@example.test',
        ]);

        $path = 'attachments/http.pdf';
        Storage::disk('local')->put($path, 'conteudo');
        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento-http.pdf',
            'caminhoArquivo' => $path,
        ]);

        $this->actingAs($owner)
            ->delete(route('registration.destroy', $registration))
            ->assertRedirect('/');

        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'delete',
            'entity' => 'registrations',
            'subject_type' => 'registration',
            'subject_id' => (string) $registration->id,
        ]);

        $this->actingAs($owner)
            ->delete(route('attachments.destroy', $attachment))
            ->assertRedirect('/');

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'delete',
            'entity' => 'attachments',
            'subject_type' => 'attachment',
            'subject_id' => (string) $attachment->id,
        ]);
    }

    public function test_http_user_destroy_applies_queue_and_log_hygiene(): void
    {
        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = UserFactory::new()->create();
        $admin->givePermissionTo('admin');

        $email = 'http-usuario@example.test';
        $target = UserFactory::new()->create([
            'name' => 'Usuario HTTP',
            'email' => $email,
        ]);

        [$event, $registration] = $this->registrationWithEvent([
            'email' => $email,
            'fullName' => 'Usuario HTTP',
        ]);

        $path = 'attachments/http-usuario.pdf';
        Storage::disk('local')->put($path, 'conteudo');
        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento-'.$email.'.pdf',
            'caminhoArquivo' => $path,
        ]);

        $this->insertQueuePayloads($email);
        $logPath = $this->writeLogWith($email);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $target))
            ->assertRedirect('/users');

        $fresh = User::query()->findOrFail($target->id);
        $this->assertSame('Anonimizado', $fresh->name);
        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'fullName' => 'Anonimizado',
        ]);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertStringNotContainsString($email, File::get($logPath));

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'user_anonymize',
            'entity' => 'users',
            'subject_type' => 'user',
            'subject_id' => (string) $target->id,
        ]);
    }

    public function test_invalid_request_type_fails_with_explicit_message(): void
    {
        [, $registration] = $this->registrationWithEvent(['email' => 'invalido@example.test']);

        $this->artisan('privacy:dsar', [
            '--type' => 'bogus',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
        ])
            ->expectsOutputToContain('Tipo de pedido inválido')
            ->assertExitCode(1);

        $this->assertDatabaseCount('data_subject_requests', 0);
        $this->assertDatabaseCount('privacy_audit_logs', 0);
    }

    public function test_quarantine_restores_files_when_deletion_transaction_fails(): void
    {
        $email = 'quarentena@example.test';
        [$event, $registration] = $this->registrationWithEvent([
            'email' => $email,
            'fullName' => 'Titular Quarentena',
        ]);

        $path = 'attachments/quarentena.pdf';
        Storage::disk('local')->put($path, 'conteudo recuperavel');
        AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento-'.$email.'.pdf',
            'caminhoArquivo' => $path,
        ]);

        $retention = new class($this->app->make(PrivacyRetentionService::class)) extends PrivacyRetentionService
        {
            public function __construct(private PrivacyRetentionService $inner)
            {
            }

            public function deleteRegistration(
                Registration $registration,
                bool $dryRun = false,
                string $operator = 'system',
                ?int $requestId = null,
                string $action = 'delete'
            ): array {
                $result = $this->inner->deleteRegistration($registration, $dryRun, $operator, $requestId, $action);

                if (! $dryRun) {
                    throw new \RuntimeException('falha simulada apos efeitos externos');
                }

                return $result;
            }
        };

        $this->app->instance(PrivacyRetentionService::class, $retention);

        $this->artisan('privacy:dsar', [
            '--type' => 'delete',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
        ])->assertExitCode(1);

        $request = DataSubjectRequest::query()->firstOrFail();

        $this->assertSame('failed', $request->status);
        $this->assertDatabaseHas('registrations', ['id' => $registration->id]);

        Storage::disk('local')->assertExists($path);
        $this->assertSame('conteudo recuperavel', Storage::disk('local')->get($path));

        $manifestPath = 'privacy/quarantine/request-'.$request->id.'/manifest.json';
        Storage::disk('local')->assertExists($manifestPath);

        $manifest = json_decode(Storage::disk('local')->get($manifestPath), true);

        $this->assertSame('rolled_back', $manifest['status']);
        $this->assertNotEmpty($manifest['files']);

        $backup = $manifest['files'][0]['backup'];
        Storage::disk('local')->assertExists($backup);
        $this->assertSame('conteudo recuperavel', Storage::disk('local')->get($backup));

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'dsar_delete',
            'result' => 'failed',
            'data_subject_request_id' => $request->id,
        ]);
    }

    public function test_quarantine_reconciles_and_discards_backups_after_commit(): void
    {
        $email = 'reconciliar@example.test';
        [$event, $registration] = $this->registrationWithEvent([
            'email' => $email,
            'fullName' => 'Titular Reconcílio',
        ]);

        $path = 'attachments/reconciliar.pdf';
        Storage::disk('local')->put($path, 'conteudo pessoal');
        AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento-'.$email.'.pdf',
            'caminhoArquivo' => $path,
        ]);

        $this->artisan('privacy:dsar', [
            '--type' => 'delete',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
        ])->assertExitCode(0);

        $request = DataSubjectRequest::query()->firstOrFail();
        $manifestPath = 'privacy/quarantine/request-'.$request->id.'/manifest.json';

        Storage::disk('local')->assertExists($manifestPath);

        $manifest = json_decode(Storage::disk('local')->get($manifestPath), true);

        $this->assertSame('committed', $manifest['status']);
        $this->assertNotEmpty($manifest['files']);

        foreach ($manifest['files'] as $entry) {
            Storage::disk('local')->assertMissing($entry['backup']);
        }

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('data_subject_requests', [
            'id' => $request->id,
            'status' => 'completed',
        ]);
    }

    public function test_deletion_with_missing_attachment_file_completes_without_stale_loop(): void
    {
        $email = 'sem-arquivo@example.test';
        [$event, $registration] = $this->registrationWithEvent([
            'email' => $email,
            'fullName' => 'Titular Sem Arquivo',
        ]);

        $missingPath = 'attachments/ausente-'.$email.'.pdf';
        Storage::disk('local')->assertMissing($missingPath);

        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento-'.$email.'.pdf',
            'caminhoArquivo' => $missingPath,
        ]);

        $this->artisan('privacy:dsar', [
            '--type' => 'delete',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);

        $request = DataSubjectRequest::query()->firstOrFail();
        $this->assertSame('completed', $request->status);
        $this->assertNotNull($request->completed_at);

        $manifestPath = 'privacy/quarantine/request-'.$request->id.'/manifest.json';
        Storage::disk('local')->assertExists($manifestPath);

        $manifest = json_decode(Storage::disk('local')->get($manifestPath), true);
        $this->assertSame('committed', $manifest['status']);
        $this->assertSame([], $manifest['files']);
    }

    public function test_attachment_appearing_between_staging_and_transaction_is_staged_and_completes(): void
    {
        $email = 'corrida@example.test';
        [$event, $registration] = $this->registrationWithEvent([
            'email' => $email,
            'fullName' => 'Titular Corrida',
        ]);

        $initialPath = 'attachments/corrida-inicial.pdf';
        Storage::disk('local')->put($initialPath, 'conteudo inicial');
        $initialAttachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento-'.$email.'.pdf',
            'caminhoArquivo' => $initialPath,
        ]);

        $latePath = 'attachments/corrida-tardia-'.$email.'.pdf';
        Storage::disk('local')->assertMissing($latePath);

        $manager = new class($event->id, $email, $latePath) extends \App\Services\Privacy\PrivacyQuarantineManager
        {
            private bool $injected = false;

            public function __construct(
                private int $eventId,
                private string $email,
                private string $latePath
            ) {
            }

            public function stageFiles(string $reference, array $paths): int
            {
                $staged = parent::stageFiles($reference, $paths);

                if (! $this->injected) {
                    $this->injected = true;

                    Storage::disk('local')->put($this->latePath, 'conteudo que aparece na corrida');

                    AttachmentFactory::new()->create([
                        'eventoID' => $this->eventId,
                        'nome' => 'documento-tardio-'.$this->email.'.pdf',
                        'caminhoArquivo' => $this->latePath,
                    ]);
                }

                return $staged;
            }
        };

        $this->app->instance(\App\Services\Privacy\PrivacyQuarantineManager::class, $manager);

        $this->artisan('privacy:dsar', [
            '--type' => 'delete',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
        ])->assertExitCode(0);

        $this->assertDatabaseMissing('attachments', ['id' => $initialAttachment->id]);
        $this->assertDatabaseCount('attachments', 0);
        Storage::disk('local')->assertMissing($initialPath);
        Storage::disk('local')->assertMissing($latePath);

        $request = DataSubjectRequest::query()->firstOrFail();
        $this->assertSame('completed', $request->status);

        $manifest = json_decode(
            Storage::disk('local')->get('privacy/quarantine/request-'.$request->id.'/manifest.json'),
            true
        );

        $this->assertSame('committed', $manifest['status']);
        $this->assertEqualsCanonicalizing(
            [$initialPath, $latePath],
            array_column($manifest['files'], 'original')
        );
    }

    public function test_correction_request_is_formally_completed_with_evidence_and_audit(): void
    {
        [, $registration] = $this->registrationWithEvent([
            'email' => 'correcao@example.test',
            'fullName' => 'Titular Correção',
        ]);

        $this->artisan('privacy:dsar', [
            '--type' => 'correction',
            '--subject' => $registration->id,
            '--subject-type' => 'registration',
            '--operator' => 'dpo@example.test',
        ])->assertExitCode(0);

        $request = DataSubjectRequest::query()->firstOrFail();

        $this->assertSame('correction', $request->request_type);
        $this->assertSame('received', $request->status);
        $this->assertNull($request->completed_at);

        $this->artisan('privacy:dsar', [
            '--complete' => $request->id,
            '--operator' => 'dpo@example.test',
            '--notes' => 'Dados cadastrais corrigidos na origem.',
            '--evidence' => 'privacy/dsar/correction/registro-'.$registration->id.'.json',
        ])
            ->expectsOutputToContain('concluído')
            ->assertExitCode(0);

        $fresh = $request->fresh();

        $this->assertSame('completed', $fresh->status);
        $this->assertNotNull($fresh->completed_at);
        $this->assertSame('Dados cadastrais corrigidos na origem.', $fresh->notes);
        $this->assertSame('privacy/dsar/correction/registro-'.$registration->id.'.json', $fresh->evidence_path);
        Storage::disk('local')->assertExists($fresh->evidence_path);

        $evidence = json_decode(Storage::disk('local')->get($fresh->evidence_path), true);

        $this->assertSame('completed', $evidence['status']);
        $this->assertSame('correction', $evidence['request_type']);
        $this->assertSame('registration', $evidence['subject']['type']);
        $this->assertSame($registration->id, $evidence['subject']['id']);

        $this->assertDatabaseHas('privacy_audit_logs', [
            'data_subject_request_id' => $request->id,
            'action' => 'dsar_correction_complete',
            'entity' => 'dsar',
            'subject_type' => 'registration',
            'subject_id' => (string) $registration->id,
            'result' => 'success',
        ]);
    }

    public function test_completing_a_non_correction_request_fails_without_mutation(): void
    {
        [, $registration] = $this->registrationWithEvent(['email' => 'nao-correcao@example.test']);

        $request = DataSubjectRequest::query()->create([
            'request_type' => 'export',
            'subject_type' => 'registration',
            'subject_id' => (string) $registration->id,
            'status' => 'completed',
            'received_at' => now(),
            'due_at' => now()->addDays(15),
            'completed_at' => now(),
            'scope' => [],
        ]);

        $this->artisan('privacy:dsar', [
            '--complete' => $request->id,
        ])
            ->expectsOutputToContain('não é uma solicitação de correção')
            ->assertExitCode(1);

        $this->assertSame('completed', $request->fresh()->status);
        $this->assertDatabaseMissing('privacy_audit_logs', [
            'data_subject_request_id' => $request->id,
            'action' => 'dsar_correction_complete',
        ]);
    }

    public function test_export_exposes_designated_assisted_channel_in_handling(): void
    {
        [, $registration] = $this->registrationWithEvent(['email' => 'canal@example.test']);

        $result = $this->app->make(\App\Services\DataSubjectRequestService::class)
            ->handle('export', 'registration', $registration->id, true);

        $channel = $result['export']['handling']['assisted_channel'] ?? [];

        $this->assertSame('Ayrton Douglas Freitas Guimarães', $channel['responsible'] ?? null);
        $this->assertNotEmpty($channel['email'] ?? null);
        $this->assertFalse($channel['self_service_portal'] ?? true);
    }
}
