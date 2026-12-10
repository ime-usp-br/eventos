<?php

namespace Tests\Feature\Event;

use App\Mail\NotifyModeratorAboutEvent;
use App\Models\Event;
use App\Models\EventModerationLog;
use Database\Factories\EventFactory;
use Database\Factories\KindFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EventModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        Role::findOrCreate('Moderador', 'web');
        Role::findOrCreate('Administrador', 'web');
        Role::findOrCreate('Operador', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function moderator()
    {
        $moderator = UserFactory::new()->create();
        $moderator->assignRole('Moderador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $moderator;
    }

    public function test_moderator_can_approve_pending_event_and_logs_the_transition()
    {
        Mail::fake();

        $moderator = $this->moderator();
        $event = EventFactory::new()->create(['aprovado' => false]);

        $response = $this->actingAs($moderator)->put(route('events.validate', $event), [
            'sendUserEmail' => 0,
        ]);

        $response->assertRedirect();

        $event->refresh();
        $this->assertTrue((bool) $event->aprovado);
        $this->assertSame($moderator->id, $event->moderadorID);

        $log = EventModerationLog::where('eventoID', $event->id)->latest('id')->firstOrFail();
        $this->assertSame(EventModerationLog::ACAO_APROVADO, $log->acao);
        $this->assertSame('pendente', $log->estado_anterior);
        $this->assertSame('aprovado', $log->estado_novo);
        $this->assertSame($moderator->id, $log->autor_id);
        $this->assertSame($event->titulo, $log->evento_titulo);
    }

    public function test_invalidation_preserves_previous_approval_log()
    {
        Mail::fake();

        $moderator = $this->moderator();
        $event = EventFactory::new()->create(['aprovado' => false]);

        $this->actingAs($moderator)
            ->put(route('events.validate', $event), ['sendUserEmail' => 0])
            ->assertRedirect();

        $this->actingAs($moderator)
            ->put(route('events.invalidate', $event), ['justificativa' => 'Documento incorreto'])
            ->assertRedirect();

        $event->refresh();
        $this->assertFalse((bool) $event->aprovado);

        $logs = EventModerationLog::where('eventoID', $event->id)->orderBy('id')->get();

        $this->assertCount(2, $logs);
        $this->assertSame(EventModerationLog::ACAO_APROVADO, $logs[0]->acao);
        $this->assertSame(EventModerationLog::ACAO_INVALIDADO, $logs[1]->acao);
        $this->assertSame('aprovado', $logs[1]->estado_anterior);
        $this->assertSame('invalidado', $logs[1]->estado_novo);
        $this->assertSame('Documento incorreto', $logs[1]->justificativa);
    }

    public function test_moderation_state_rolls_back_when_trail_insert_fails()
    {
        Mail::fake();

        $moderator = $this->moderator();
        $event = EventFactory::new()->create(['aprovado' => false]);

        EventModerationLog::creating(function () {
            throw new \RuntimeException('Falha simulada na trilha de moderação.');
        });

        try {
            $this->actingAs($moderator)
                ->withoutExceptionHandling()
                ->put(route('events.validate', $event), ['sendUserEmail' => 0]);

            $this->fail('A transição deveria falhar quando a trilha não pode ser gravada.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Falha simulada na trilha de moderação.', $e->getMessage());
        } finally {
            EventModerationLog::flushEventListeners();
        }

        $event->refresh();

        $this->assertFalse((bool) $event->aprovado);
        $this->assertNull($event->moderadorID);
        $this->assertSame(0, EventModerationLog::count());
    }

    public function test_visitor_cannot_approve_or_invalidate_event()
    {
        $event = EventFactory::new()->create(['aprovado' => false]);

        $this->put(route('events.validate', $event), ['sendUserEmail' => 0])->assertForbidden();
        $this->put(route('events.invalidate', $event), [])->assertForbidden();

        $this->assertFalse((bool) $event->fresh()->aprovado);
        $this->assertSame(0, EventModerationLog::count());
    }

    public function test_user_without_moderation_role_cannot_approve_or_invalidate_event()
    {
        $user = UserFactory::new()->create();
        $event = EventFactory::new()->create(['aprovado' => false]);

        $this->actingAs($user)
            ->put(route('events.validate', $event), ['sendUserEmail' => 0])
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('events.invalidate', $event), [])
            ->assertForbidden();

        $this->assertFalse((bool) $event->fresh()->aprovado);
        $this->assertSame(0, EventModerationLog::count());
    }

    public function test_operator_created_event_is_pending_notifies_moderation_and_ignores_forged_author()
    {
        Mail::fake();

        $moderator = $this->moderator();
        $operator = UserFactory::new()->create();
        $operator->assignRole('Operador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $forgedAuthor = UserFactory::new()->create();

        $response = $this->actingAs($operator)->post(route('events.store'), [
            'titulo' => 'Evento Criado por Operador',
            'cadastradorID' => $forgedAuthor->id,
            'dataInicial' => now()->addDays(10)->format('d/m/Y'),
            'horarioInicial' => '10:00',
            'local' => 'Auditório de Moderação',
            'nomeOrganizador' => 'Operador de Teste',
            'idiomaID' => LanguageFactory::new()->create()->id,
            'modalidadeID' => ModalityFactory::new()->create()->id,
            'tipo' => KindFactory::new()->create()->nome,
            'descricao' => 'Evento de operador que precisa de revisão independente.',
        ]);

        $response->assertRedirect('/events');

        $event = Event::where('titulo', 'Evento Criado por Operador')->firstOrFail();

        $this->assertSame($operator->id, $event->cadastradorID);
        $this->assertFalse((bool) $event->aprovado);
        $this->assertNull($event->moderadorID);

        Mail::assertQueued(NotifyModeratorAboutEvent::class, function ($mail) use ($moderator) {
            return $mail->hasTo($moderator->email);
        });
    }

    public function test_moderation_trail_survives_event_deletion_with_frozen_payload()
    {
        Mail::fake();

        $moderator = $this->moderator();
        $event = EventFactory::new()->create([
            'aprovado' => false,
            'titulo' => 'Evento que será removido',
        ]);

        $this->actingAs($moderator)
            ->put(route('events.validate', $event), ['sendUserEmail' => 0])
            ->assertRedirect();

        $log = EventModerationLog::where('eventoID', $event->id)->firstOrFail();

        $this->actingAs($moderator)
            ->delete(route('events.destroy', $event))
            ->assertRedirect('/events');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);

        $log->refresh();

        $this->assertNull($log->eventoID);
        $this->assertSame('Evento que será removido', $log->evento_titulo);
        $this->assertSame(EventModerationLog::ACAO_APROVADO, $log->acao);
        $this->assertSame('aprovado', $log->payload['estado_novo']);
    }
}
