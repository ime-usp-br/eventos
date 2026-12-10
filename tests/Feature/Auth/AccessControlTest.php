<?php

namespace Tests\Feature\Auth;

use Database\Factories\EventFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_guests_are_redirected_to_login_on_protected_routes()
    {
        foreach (['/events', '/events/create', '/defenses', '/users'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_login_route_redirects_to_the_senhaunica_provider()
    {
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://senhaunica.example.test/oauth'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('senhaunica')
            ->andReturn($provider);

        $this->get('/login')->assertRedirect('https://senhaunica.example.test/oauth');
    }

    public function test_user_without_required_role_receives_forbidden_on_defenses()
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)->get('/defenses')->assertForbidden();
    }

    public function test_user_without_permission_receives_forbidden_on_user_management()
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)->get('/users')->assertForbidden();
    }

    public function test_event_owner_can_see_own_subscriptions_but_not_another_users()
    {
        $owner = UserFactory::new()->create();
        $other = UserFactory::new()->create();

        $ownEvent = EventFactory::new()->create(['cadastradorID' => $owner->id]);
        $otherEvent = EventFactory::new()->create(['cadastradorID' => $other->id]);

        $this->actingAs($owner)
            ->get(route('registration.index', $ownEvent))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('registration.index', $otherEvent))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('events.edit', $otherEvent))
            ->assertForbidden();
    }

    public function test_unprivileged_user_is_forbidden_on_declarative_destructive_resource_routes()
    {
        $user = UserFactory::new()->create();
        $target = UserFactory::new()->create();
        $event = EventFactory::new()->create(['cadastradorID' => $target->id]);

        $this->actingAs($user)->get(route('users.edit', $target))->assertForbidden();
        $this->actingAs($user)->patch(route('users.update', $target), [])->assertForbidden();
        $this->actingAs($user)->delete(route('users.destroy', $target))->assertForbidden();
        $this->actingAs($user)->get(route('users.loginas'))->assertForbidden();

        $this->actingAs($user)->patch(route('events.update', $event), [])->assertForbidden();
        $this->actingAs($user)->delete(route('events.destroy', $event))->assertForbidden();
    }

    public function test_administrator_role_can_access_defenses_and_user_management()
    {
        $user = UserFactory::new()->create();

        Role::findOrCreate('Administrador', 'web');
        Permission::findOrCreate('admin', 'web');

        $user->assignRole('Administrador');
        $user->givePermissionTo('admin');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)->get('/defenses')->assertOk();
        $this->actingAs($user)->get('/users')->assertOk();
    }
}
