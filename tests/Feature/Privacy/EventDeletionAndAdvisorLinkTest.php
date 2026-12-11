<?php

namespace Tests\Feature\Privacy;

use App\Models\Advisor;
use App\Models\Event;
use App\Models\EventModerationLog;
use App\Models\Registration;
use App\Models\Student;
use App\Services\PrivacyRetentionService;
use Database\Factories\AdvisorFactory;
use Database\Factories\AttachmentFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\RegistrationFactory;
use Database\Factories\StudentFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class EventDeletionAndAdvisorLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function eventWithOwner(): array
    {
        $owner = UserFactory::new()->create();
        $event = EventFactory::new()->create([
            'cadastradorID' => $owner->id,
            'titulo' => 'Evento com inscritos',
        ]);

        return [$owner, $event];
    }

    private function manifestFor(int $eventId): array
    {
        $path = 'privacy/quarantine/event-'.$eventId.'/manifest.json';

        Storage::disk('local')->assertExists($path);

        return json_decode(Storage::disk('local')->get($path), true);
    }

    public function test_event_deletion_anonymizes_registrations_and_reconciles_after_commit(): void
    {
        [$owner, $event] = $this->eventWithOwner();

        $registration = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'fullName' => 'Pessoa Titular',
            'email' => 'titular@example.test',
            'phone' => '11999999999',
            'passport' => 'AB123456',
            'rg' => '12.345.678-9',
        ]);

        $path = 'attachments/documento-titular.pdf';
        Storage::disk('local')->put($path, 'conteudo pessoal');
        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento.pdf',
            'caminhoArquivo' => $path,
        ]);

        $this->actingAs($owner)
            ->delete(route('events.destroy', $event))
            ->assertRedirect('/events');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        $this->assertSame(1, Registration::query()->count());

        $fresh = Registration::query()->findOrFail($registration->id);
        $this->assertNull($fresh->eventoID);
        $this->assertSame('Anonimizado', $fresh->fullName);
        $this->assertSame('anonimizado+'.$registration->id.'@anonimizado.local', $fresh->email);
        $this->assertSame('0000000000', $fresh->phone);
        $this->assertNull($fresh->passport);
        $this->assertNull($fresh->rg);

        Storage::disk('local')->assertMissing($path);

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'anonymize',
            'entity' => 'registrations',
            'subject_type' => 'registration',
            'subject_id' => (string) $registration->id,
            'result' => 'success',
        ]);
        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'delete',
            'entity' => 'events',
            'subject_type' => 'event',
            'subject_id' => (string) $event->id,
            'result' => 'success',
        ]);

        $manifest = $this->manifestFor($event->id);
        $this->assertSame('committed', $manifest['status']);
        $this->assertEqualsCanonicalizing([$path], array_column($manifest['files'], 'original'));

        foreach ($manifest['files'] as $entry) {
            Storage::disk('local')->assertMissing($entry['backup']);
        }
    }

    public function test_event_deletion_absorbs_registration_inserted_between_context_and_commit(): void
    {
        [$owner, $event] = $this->eventWithOwner();

        $initial = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'fullName' => 'Pessoa Inicial',
            'email' => 'inicial@example.test',
        ]);

        $latePath = 'attachments/documento-concorrente.pdf';
        Storage::disk('local')->put($latePath, 'conteudo concorrente');

        $retention = new class($this->app->make(PrivacyRetentionService::class), $event, $latePath) extends PrivacyRetentionService
        {
            private bool $injected = false;

            public function __construct(
                private PrivacyRetentionService $inner,
                private Event $event,
                private string $latePath
            ) {
            }

            public function eventDeletionContext(Event $event): array
            {
                return $this->inner->eventDeletionContext($event);
            }

            public function mergeEventDeletionContext(array $base, array $extra): array
            {
                return $this->inner->mergeEventDeletionContext($base, $extra);
            }

            public function eventHasPersonalData(Event $event): bool
            {
                return $this->inner->eventHasPersonalData($event);
            }

            public function anonymizeEventRegistrations(Event $event, string $operator = 'system'): array
            {
                $result = $this->inner->anonymizeEventRegistrations($event, $operator);

                if (! $this->injected) {
                    $this->injected = true;

                    RegistrationFactory::new()->create([
                        'eventoID' => $this->event->id,
                        'fullName' => 'Pessoa Concorrente',
                        'email' => 'concorrente@example.test',
                        'phone' => '11888887777',
                    ]);

                    AttachmentFactory::new()->create([
                        'eventoID' => $this->event->id,
                        'nome' => 'concorrente.pdf',
                        'caminhoArquivo' => $this->latePath,
                    ]);
                }

                return $result;
            }

            public function deleteEventAttachmentRecords(Event $event): int
            {
                return $this->inner->deleteEventAttachmentRecords($event);
            }

            public function finalizeEventDeletion(array $context, string $operator = 'system'): array
            {
                return $this->inner->finalizeEventDeletion($context, $operator);
            }
        };

        $this->app->instance(PrivacyRetentionService::class, $retention);

        $this->actingAs($owner)
            ->delete(route('events.destroy', $event))
            ->assertRedirect('/events');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseMissing('attachments', ['eventoID' => $event->id]);
        $this->assertDatabaseMissing('registrations', [
            'eventoID' => $event->id,
        ]);

        $fresh = Registration::query()->findOrFail($initial->id);
        $this->assertNull($fresh->eventoID);
        $this->assertSame('Anonimizado', $fresh->fullName);

        $anonymized = Registration::query()
            ->where('email', 'like', 'anonimizado+%@anonimizado.local')
            ->get();
        $this->assertCount(2, $anonymized);
        $this->assertTrue($anonymized->every(
            static fn (Registration $registration): bool => $registration->eventoID === null
                && $registration->fullName === 'Anonimizado'
        ));

        Storage::disk('local')->assertMissing($latePath);

        $manifest = $this->manifestFor($event->id);
        $this->assertSame('committed', $manifest['status']);
        $this->assertEqualsCanonicalizing([$latePath], array_column($manifest['files'], 'original'));

        foreach ($manifest['files'] as $entry) {
            Storage::disk('local')->assertMissing($entry['backup']);
        }
    }

    public function test_rollback_during_event_deletion_preserves_files_and_database_state(): void
    {
        [$owner, $event] = $this->eventWithOwner();

        $registration = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'fullName' => 'Pessoa Preservada',
            'email' => 'preservada@example.test',
        ]);

        $path = 'attachments/documento-preservado.pdf';
        Storage::disk('local')->put($path, 'conteudo original');
        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'preservado.pdf',
            'caminhoArquivo' => $path,
        ]);

        $retention = new class($this->app->make(PrivacyRetentionService::class)) extends PrivacyRetentionService
        {
            public function __construct(private PrivacyRetentionService $inner)
            {
            }

            public function eventDeletionContext(Event $event): array
            {
                return $this->inner->eventDeletionContext($event);
            }

            public function anonymizeEventRegistrations(Event $event, string $operator = 'system'): array
            {
                $this->inner->anonymizeEventRegistrations($event, $operator);

                throw new RuntimeException('falha simulada apos anonimizar e antes do commit');
            }

            public function deleteEventAttachmentRecords(Event $event): int
            {
                return $this->inner->deleteEventAttachmentRecords($event);
            }

            public function finalizeEventDeletion(array $context, string $operator = 'system'): array
            {
                return $this->inner->finalizeEventDeletion($context, $operator);
            }
        };

        $this->app->instance(PrivacyRetentionService::class, $retention);

        try {
            $this->actingAs($owner)
                ->withoutExceptionHandling()
                ->delete(route('events.destroy', $event));

            $this->fail('A exclusão deveria falhar quando a transação é abortada.');
        } catch (RuntimeException $exception) {
            $this->assertSame('falha simulada apos anonimizar e antes do commit', $exception->getMessage());
        }

        $this->assertDatabaseHas('events', ['id' => $event->id]);
        $this->assertDatabaseHas('attachments', ['id' => $attachment->id]);
        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'eventoID' => $event->id,
            'fullName' => 'Pessoa Preservada',
            'email' => 'preservada@example.test',
        ]);

        Storage::disk('local')->assertExists($path);
        $this->assertSame('conteudo original', Storage::disk('local')->get($path));

        $manifest = $this->manifestFor($event->id);
        $this->assertSame('rolled_back', $manifest['status']);
        $this->assertNotEmpty($manifest['files']);

        $backup = $manifest['files'][0]['backup'];
        Storage::disk('local')->assertExists($backup);
        $this->assertSame('conteudo original', Storage::disk('local')->get($backup));

        $this->assertDatabaseMissing('privacy_audit_logs', [
            'action' => 'delete',
            'entity' => 'events',
        ]);
    }

    public function test_event_deletion_preserves_frozen_moderation_trail(): void
    {
        [$owner, $event] = $this->eventWithOwner();

        $log = EventModerationLog::create([
            'eventoID' => $event->id,
            'evento_titulo' => $event->titulo,
            'acao' => EventModerationLog::ACAO_APROVADO,
            'estado_anterior' => 'pendente',
            'estado_novo' => 'aprovado',
            'autor_id' => $owner->id,
            'autor_nome' => $owner->name,
            'justificativa' => null,
            'payload' => ['titulo' => $event->titulo, 'estado_novo' => 'aprovado'],
            'ocorrido_em' => now(),
        ]);

        $this->actingAs($owner)
            ->delete(route('events.destroy', $event))
            ->assertRedirect('/events');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);

        $log->refresh();
        $this->assertNull($log->eventoID);
        $this->assertSame('Evento com inscritos', $log->evento_titulo);
        $this->assertSame(EventModerationLog::ACAO_APROVADO, $log->acao);
        $this->assertSame('aprovado', $log->payload['estado_novo']);
    }

    public function test_anonymizing_expired_student_keeps_shared_advisor_record_and_active_link(): void
    {
        $advisor = AdvisorFactory::new()->create([
            'tipo' => 'Orientador',
            'nome' => 'Orientadora Compartilhada',
            'codpes' => 12345678,
            'sexo' => 'F',
        ]);

        $expiredStudent = StudentFactory::new()->create([
            'nome' => 'Discente Expirado',
            'codpes' => 11111111,
        ]);
        $futureStudent = StudentFactory::new()->create([
            'nome' => 'Discente Futuro',
            'codpes' => 22222222,
        ]);

        $advisor->orientandos()->attach($expiredStudent->id);
        $advisor->orientandos()->attach($futureStudent->id);

        DefenseFactory::new()->create([
            'alunoID' => $futureStudent->id,
            'data' => now()->addDays(30)->format('d/m/Y'),
        ]);

        $this->app->make(PrivacyRetentionService::class)->anonymizeStudentChain($expiredStudent);

        $expiredLink = $expiredStudent->orientadores()
            ->where('advisors.id', $advisor->id)
            ->firstOrFail()
            ->pivot;
        $futureLink = $futureStudent->orientadores()
            ->where('advisors.id', $advisor->id)
            ->firstOrFail()
            ->pivot;

        $this->assertNotNull($expiredLink->anonymized_at);
        $this->assertNull($futureLink->anonymized_at);

        $this->assertDatabaseHas('students', [
            'id' => $expiredStudent->id,
            'nome' => 'Anonimizado',
            'codpes' => 0,
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $futureStudent->id,
            'nome' => 'Discente Futuro',
            'codpes' => 22222222,
        ]);

        $freshAdvisor = Advisor::query()->findOrFail($advisor->id);
        $this->assertSame('Orientadora Compartilhada', $freshAdvisor->nome);
        $this->assertSame(12345678, (int) $freshAdvisor->codpes);
        $this->assertSame(
            $advisor->id,
            $futureStudent->getOrientador()?->id
        );
    }
}
