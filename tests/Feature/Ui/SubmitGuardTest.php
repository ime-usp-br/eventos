<?php

namespace Tests\Feature\Ui;

use Database\Factories\CommitteeFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\ThesisFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SubmitGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function administrator()
    {
        $user = UserFactory::new()->create();
        $user->givePermissionTo('admin');

        Role::findOrCreate('Administrador', 'web');
        $user->assignRole('Administrador');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function defenseWithCommittee()
    {
        $defense = DefenseFactory::new()->create([
            'data' => now()->addDays(5)->format('d/m/Y'),
            'horario' => '14:00',
        ]);

        CommitteeFactory::new()->create(['defesaID' => $defense->id]);
        ThesisFactory::new()->create([
            'defesaID' => $defense->id,
            'alunoID' => $defense->alunoID,
        ]);

        return $defense;
    }

    private const SUBMIT_BUTTON_MARKER = 'type="submit" class="btn btn-outline-dark" data-submit-guard';

    public function test_event_and_defense_forms_mark_submit_guard()
    {
        $user = UserFactory::new()->create();
        $event = EventFactory::new()->create(['cadastradorID' => $user->id]);

        $this->actingAs($user)
            ->get(route('events.create'))
            ->assertOk()
            ->assertSee(self::SUBMIT_BUTTON_MARKER, false);

        $this->actingAs($user)
            ->get(route('events.edit', $event))
            ->assertOk()
            ->assertSee(self::SUBMIT_BUTTON_MARKER, false);

        $admin = $this->administrator();
        $defense = $this->defenseWithCommittee();

        $this->actingAs($admin)
            ->get(route('defenses.edit', $defense))
            ->assertOk()
            ->assertSee(self::SUBMIT_BUTTON_MARKER, false);
    }

    public function test_user_forms_mark_submit_guard()
    {
        $admin = $this->administrator();
        $target = UserFactory::new()->create();

        $this->actingAs($admin)
            ->get(route('users.edit', $target))
            ->assertOk()
            ->assertSee(self::SUBMIT_BUTTON_MARKER, false);

        $this->actingAs($admin)
            ->get(route('users.loginas'))
            ->assertOk()
            ->assertSee('type="submit" data-submit-guard>Logar', false);
    }

    public function test_layout_defines_global_submit_in_flight_guard()
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('data-submitting', false)
            ->assertSee('aria-disabled', false)
            ->assertSee("addEventListener('submit'", false)
            ->assertSee('event.defaultPrevented', false);
    }

    public function test_destructive_event_actions_use_accessible_confirmation_with_effects()
    {
        $admin = $this->administrator();

        EventFactory::new()->create([
            'aprovado' => true,
            'titulo' => 'Evento Aprovado',
        ]);
        EventFactory::new()->create([
            'aprovado' => false,
            'titulo' => 'Evento a Excluir',
        ]);

        $this->actingAs($admin)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('data-destructive-confirm', false)
            ->assertSee('data-destructive-form="events-invalidate-form-', false)
            ->assertSee('data-destructive-form="events-destroy-form-', false)
            ->assertSee('data-submit-guard aria-label="Confirmar validação e enviar e-mail', false)
            ->assertSee('data-submit-guard aria-label="Confirmar validação sem enviar e-mail', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-describedby="destructiveConfirmationDescription"', false)
            ->assertSee('desaprova o evento', false)
            ->assertSee('agenda Google', false)
            ->assertSee('descontinuada', false)
            ->assertSee('anexos do evento são', false)
            ->assertSee('preservados', false)
            ->assertSee('exclui o evento', false)
            ->assertSee('remove todos os anexos', false)
            ->assertDontSee("onclick=\"return confirm", false);
    }

    public function test_event_show_uses_accessible_destructive_confirmation_and_native_validation_trigger()
    {
        $admin = $this->administrator();

        $approved = EventFactory::new()->create([
            'aprovado' => true,
            'titulo' => 'Evento Aprovado Show',
        ]);
        $pending = EventFactory::new()->create([
            'aprovado' => false,
            'titulo' => 'Evento Pendente Show',
        ]);

        $this->actingAs($admin)
            ->get(route('events.show', $approved))
            ->assertOk()
            ->assertSee('data-destructive-confirm="invalidate"', false)
            ->assertSee('data-destructive-form="events-invalidate-form-'.$approved->id.'"', false)
            ->assertSee('data-destructive-confirm="destroy"', false)
            ->assertSee('data-destructive-form="events-destroy-form-'.$approved->id.'"', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-describedby="destructiveConfirmationDescription"', false)
            ->assertSee('desaprova o evento', false)
            ->assertSee('exclui o evento', false)
            ->assertSee('remove todos os anexos', false)
            ->assertDontSee("onclick=\"return confirm", false)
            ->assertDontSee('<label for="url">', false);

        $this->actingAs($admin)
            ->get(route('events.show', $pending))
            ->assertOk()
            ->assertSee('data-toggle="modal"', false)
            ->assertSee('data-target="#emailSendingConfirmationModal'.$pending->id.'"', false)
            ->assertSee('aria-label="Validar evento Evento Pendente Show"', false)
            ->assertDontSee('<a class="btn btn-outline-success btn-sm"', false);
    }
}
