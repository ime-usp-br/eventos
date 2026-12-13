<?php

namespace Tests\Feature\Ui;

use App\Models\Event;
use App\Models\EventModerationLog;
use Database\Factories\EventFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Garantias comportamentais de envio: reenvio duplicado do mesmo formulário
 * não pode duplicar o efeito no servidor, e ações destrutivas de moderação só
 * podem ser disparadas pelo método HTTP previsto na rota.
 *
 * A trava de duplo envio no navegador e a confirmação destrutiva acessível são
 * verificadas de ponta a ponta em `e2e/tests/test_20_flows_and_a11y.py`.
 */
class SubmitGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        Role::findOrCreate('Administrador', 'web');
        Role::findOrCreate('Moderador', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function moderator()
    {
        $user = UserFactory::new()->create();
        $user->assignRole('Moderador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function eventPayload(): array
    {
        $idioma = LanguageFactory::new()->create();
        $modalidade = ModalityFactory::new()->create();

        return [
            'titulo' => 'Evento de Envio Duplicado',
            'dataInicial' => now()->addDays(10)->format('d/m/Y'),
            'horarioInicial' => '10:00',
            'local' => 'Auditório de Teste',
            'gratuito' => 1,
            'emiteCertificado' => 0,
            'exigeInscricao' => 0,
            'nomeOrganizador' => 'Organizador de Teste',
            'idiomaID' => $idioma->id,
            'modalidadeID' => $modalidade->id,
            'tipo' => 'Colóquio',
            'descricao' => 'Descrição do evento de envio duplicado.',
            'idempotency_token' => 'submit-guard-token',
        ];
    }

    public function test_duplicate_event_submission_with_the_same_token_creates_a_single_event()
    {
        Mail::fake();

        $user = UserFactory::new()->create();
        $payload = $this->eventPayload();

        $this->actingAs($user)
            ->post(route('events.store'), $payload)
            ->assertRedirect('/events');

        $retry = $payload;
        $retry['nomeOrganizador'] = 'Organizador do Reenvio';

        $this->actingAs($user)
            ->post(route('events.store'), $retry)
            ->assertRedirect('/events');

        $this->assertSame(
            1,
            Event::where('titulo', $payload['titulo'])->count(),
            'O reenvio do mesmo formulário não pode criar um segundo evento.'
        );
    }

    public function test_moderation_only_changes_state_when_the_route_method_is_used()
    {
        Mail::fake();

        $moderator = $this->moderator();
        $event = EventFactory::new()->create(['aprovado' => true]);

        $this->actingAs($moderator)
            ->get(route('events.invalidate', $event))
            ->assertStatus(405);

        $this->actingAs($moderator)
            ->post(route('events.invalidate', $event))
            ->assertStatus(405);

        $this->assertTrue(
            (bool) $event->fresh()->aprovado,
            'Requisições fora do método PUT não podem invalidar o evento.'
        );
        $this->assertSame(0, EventModerationLog::where('eventoID', $event->id)->count());

        $this->actingAs($moderator)
            ->put(route('events.invalidate', $event), ['justificativa' => 'Duplo envio controlado'])
            ->assertRedirect();

        $this->assertFalse((bool) $event->fresh()->aprovado);
        $this->assertSame(1, EventModerationLog::where('eventoID', $event->id)->count());
    }
}
