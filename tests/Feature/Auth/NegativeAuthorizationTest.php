<?php

namespace Tests\Feature\Auth;

use App\Models\Defense;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\RegistrationFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NegativeAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        Permission::findOrCreate('editar usuario', 'web');
        Role::findOrCreate('Administrador', 'web');
        Role::findOrCreate('Moderador', 'web');
        Role::findOrCreate('Secretario da Pós-Graduação', 'web');
        Role::findOrCreate('Operador', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function user(): User
    {
        return UserFactory::new()->create();
    }

    private function moderator(): User
    {
        $user = $this->user();
        $user->assignRole('Moderador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function defense(): Defense
    {
        return DefenseFactory::new()->create([
            'data' => now()->addDays(5)->format('d/m/Y'),
            'horario' => '14:00',
        ]);
    }

    public function test_guest_is_redirected_from_authenticated_management_routes(): void
    {
        $event = EventFactory::new()->create();
        $registration = RegistrationFactory::new()->create(['eventoID' => $event->id]);

        foreach ([
            '/events',
            '/events/create',
            '/defenses',
            '/users',
            route('registration.index', $event),
            route('registration.show', $registration),
        ] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_guest_is_denied_or_redirected_from_moderation_and_destructive_routes(): void
    {
        $event = EventFactory::new()->create();
        $defense = $this->defense();

        // Moderação não tem middleware de sessão: o visitante recebe acesso negado.
        $this->put(route('events.validate', $event), ['sendUserEmail' => 0])->assertForbidden();
        $this->put(route('events.invalidate', $event), [])->assertForbidden();

        // Rotas destrutivas exigem sessão autenticada antes da política.
        $this->patch(route('events.update', $event), [])->assertRedirect(route('login'));
        $this->delete(route('events.destroy', $event))->assertRedirect(route('login'));
        $this->patch(route('defenses.update', $defense), [])->assertRedirect(route('login'));
        $this->delete(route('defenses.destroy', $defense))->assertRedirect(route('login'));
    }

    public function test_user_without_moderation_role_cannot_approve_or_invalidate_events(): void
    {
        $user = $this->user();
        $event = EventFactory::new()->create(['aprovado' => false]);

        $this->actingAs($user)
            ->put(route('events.validate', $event), ['sendUserEmail' => 0])
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('events.invalidate', $event), [])
            ->assertForbidden();
    }

    public function test_moderator_can_approve_events(): void
    {
        $moderator = $this->moderator();
        $event = EventFactory::new()->create(['aprovado' => false]);

        $this->actingAs($moderator)
            ->put(route('events.validate', $event), ['sendUserEmail' => 0])
            ->assertRedirect();

        $this->assertTrue((bool) $event->fresh()->aprovado);
    }

    public function test_user_without_secretary_role_cannot_manage_defenses(): void
    {
        $user = $this->user();
        $defense = $this->defense();

        $this->actingAs($user)->get(route('defenses.index'))->assertForbidden();
        $this->actingAs($user)->get(route('defenses.edit', $defense))->assertForbidden();
        $this->actingAs($user)->patch(route('defenses.update', $defense), [])->assertForbidden();
        $this->actingAs($user)->delete(route('defenses.destroy', $defense))->assertForbidden();
        $this->actingAs($user)->get(route('defenses.import'))->assertForbidden();
    }

    public function test_user_cannot_manage_another_users_event(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $event = EventFactory::new()->create(['cadastradorID' => $owner->id]);

        $this->actingAs($other)->get(route('events.edit', $event))->assertForbidden();
        $this->actingAs($other)->patch(route('events.update', $event), [])->assertForbidden();
        $this->actingAs($other)->delete(route('events.destroy', $event))->assertForbidden();
        $this->actingAs($other)->get(route('registration.index', $event))->assertForbidden();

        $this->actingAs($owner)->get(route('events.edit', $event))->assertOk();
        $this->actingAs($owner)->get(route('registration.index', $event))->assertOk();
    }

    public function test_user_without_permission_cannot_manage_users(): void
    {
        $user = $this->user();
        $target = $this->user();

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('users.edit', $target))->assertForbidden();
        $this->actingAs($user)->patch(route('users.update', $target), [])->assertForbidden();
        $this->actingAs($user)->delete(route('users.destroy', $target))->assertForbidden();
        $this->actingAs($user)->get(route('users.loginas'))->assertForbidden();
    }

    public function test_user_cannot_view_or_delete_another_users_registration(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $event = EventFactory::new()->create(['cadastradorID' => $owner->id]);
        $registration = RegistrationFactory::new()->create(['eventoID' => $event->id]);

        $this->actingAs($other)
            ->get(route('registration.show', $registration))
            ->assertForbidden();
        $this->actingAs($other)
            ->delete(route('registration.destroy', $registration))
            ->assertForbidden();

        $this->assertDatabaseHas('registrations', ['id' => $registration->id]);

        $this->actingAs($owner)
            ->get(route('registration.show', $registration))
            ->assertOk();
        $this->actingAs($owner)
            ->delete(route('registration.destroy', $registration))
            ->assertRedirect('/');

        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
    }
}
