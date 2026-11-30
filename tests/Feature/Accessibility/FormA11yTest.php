<?php

namespace Tests\Feature\Accessibility;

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

class FormA11yTest extends TestCase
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

    private function openEvent(): \App\Models\Event
    {
        return EventFactory::new()->create([
            'titulo' => 'Evento de Acessibilidade',
            'inscricaoPeloSistema' => true,
            'dataInicioInscricoes' => now()->subDay()->format('d/m/Y'),
            'dataFimInscricoes' => now()->addDay()->format('d/m/Y'),
        ]);
    }

    public function test_registration_form_fields_have_labels_and_errors_are_announced()
    {
        $event = $this->openEvent();

        $this->get(route('registration.create', $event->slug))
            ->assertOk()
            ->assertSee('for="fullName"', false)
            ->assertSee('id="fullName"', false)
            ->assertSee('for="nickname"', false)
            ->assertSee('id="nickname"', false)
            ->assertSee('for="position"', false)
            ->assertSee('id="position"', false)
            ->assertSee('for="country"', false)
            ->assertSee('id="country"', false)
            ->assertSee('for="privacy_consent"', false)
            ->assertSee('id="privacy_consent"', false);

        $response = $this->from(route('registration.create', $event->slug))
            ->followingRedirects()
            ->post(route('registration.store', $event->slug), []);

        $response->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('aria-live="assertive"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="fullName-error"', false)
            ->assertSee('id="fullName-error"', false);
    }

    public function test_event_form_fields_have_labels_and_errors_are_announced()
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)
            ->get(route('events.create'))
            ->assertOk()
            ->assertSee('for="titulo"', false)
            ->assertSee('id="titulo"', false)
            ->assertSee('for="exigeInscricao"', false)
            ->assertSee('id="exigeInscricao"', false)
            ->assertSee('for="idiomaID"', false)
            ->assertSee('id="idiomaID"', false)
            ->assertSee('for="descricaoEvento"', false)
            ->assertSee('id="descricaoEvento"', false);

        $response = $this->actingAs($user)
            ->from(route('events.create'))
            ->followingRedirects()
            ->post(route('events.store'), []);

        $response->assertOk()
            ->assertSee('aria-live="assertive"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="titulo-error"', false)
            ->assertSee('id="titulo-error"', false);
    }

    public function test_defense_form_fields_have_labels_and_errors_are_announced()
    {
        $user = $this->administrator();

        $defense = DefenseFactory::new()->create([
            'data' => now()->addDays(5)->format('d/m/Y'),
            'horario' => '14:00',
        ]);
        CommitteeFactory::new()->create(['defesaID' => $defense->id]);
        ThesisFactory::new()->create([
            'defesaID' => $defense->id,
            'alunoID' => $defense->alunoID,
        ]);

        $this->actingAs($user)
            ->get(route('defenses.edit', $defense))
            ->assertOk()
            ->assertSee('for="local"', false)
            ->assertSee('id="local"', false)
            ->assertSee('for="link"', false)
            ->assertSee('id="link"', false)
            ->assertSee('for="data"', false)
            ->assertSee('id="data"', false)
            ->assertSee('for="horario"', false)
            ->assertSee('id="horario"', false);

        $response = $this->actingAs($user)
            ->from(route('defenses.edit', $defense))
            ->followingRedirects()
            ->patch(route('defenses.update', $defense), []);

        $response->assertOk()
            ->assertSee('aria-live="assertive"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="local-error"', false)
            ->assertSee('id="local-error"', false);
    }

    public function test_user_forms_have_labels_and_errors_are_announced()
    {
        $admin = $this->administrator();
        $target = UserFactory::new()->create();

        $this->actingAs($admin)
            ->get(route('users.edit', $target))
            ->assertOk()
            ->assertSee('for="name"', false)
            ->assertSee('id="name"', false)
            ->assertSee('for="email"', false)
            ->assertSee('id="email"', false)
            ->assertSee('id="roles-label"', false)
            ->assertSee('aria-labelledby="roles-label"', false);

        $response = $this->actingAs($admin)
            ->from(route('users.edit', $target))
            ->followingRedirects()
            ->patch(route('users.update', $target), []);

        $response->assertOk()
            ->assertSee('aria-live="assertive"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="name-error"', false)
            ->assertSee('id="name-error"', false);

        $this->actingAs($admin)
            ->get(route('users.loginas'))
            ->assertOk()
            ->assertSee('for="codpes"', false)
            ->assertSee('id="codpes"', false)
            ->assertSee('for="justification"', false)
            ->assertSee('id="justification"', false)
            ->assertSee('for="scope"', false)
            ->assertSee('id="scope"', false)
            ->assertSee('for="expires_in_minutes"', false)
            ->assertSee('id="expires_in_minutes"', false);
    }

    public function test_users_table_is_keyboard_operable_with_accessible_edit_action()
    {
        $admin = $this->administrator();
        UserFactory::new()->create(['name' => 'Usuário Tabela']);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('<caption', false)
            ->assertSee('scope="col"', false)
            ->assertSee('aria-label="Editar usuário ', false);
    }

    public function test_event_and_defense_actions_have_accessible_names()
    {
        $user = UserFactory::new()->create();
        EventFactory::new()->create([
            'cadastradorID' => $user->id,
            'titulo' => 'Evento com Ações',
        ]);

        $this->actingAs($user)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('aria-label="Editar evento ', false)
            ->assertSee('aria-label="Excluir evento ', false);

        $admin = $this->administrator();
        $defense = DefenseFactory::new()->create([
            'data' => now()->addDays(5)->format('d/m/Y'),
            'horario' => '14:00',
        ]);
        CommitteeFactory::new()->create(['defesaID' => $defense->id]);
        ThesisFactory::new()->create([
            'defesaID' => $defense->id,
            'alunoID' => $defense->alunoID,
        ]);

        $this->actingAs($admin)
            ->get(route('defenses.index'))
            ->assertOk()
            ->assertSee('aria-controls="collapse-', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-label="Expandir detalhes da defesa de ', false)
            ->assertSee('aria-label="Editar defesa de ', false)
            ->assertSee('aria-label="Excluir defesa de ', false);
    }
}
