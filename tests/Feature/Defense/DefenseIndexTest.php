<?php

namespace Tests\Feature\Defense;

use App\Models\Defense;
use Database\Factories\CommitteeFactory;
use Database\Factories\CommitteeMemberFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\ThesisFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DefenseIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function defenseWithThesisAndCommittee(): Defense
    {
        $defense = DefenseFactory::new()->create([
            'data' => now()->addDays(5)->format('d/m/Y'),
            'horario' => '14:00',
        ]);

        ThesisFactory::new()->create([
            'defesaID' => $defense->id,
            'alunoID' => $defense->alunoID,
        ]);

        $committee = CommitteeFactory::new()->create(['defesaID' => $defense->id]);

        CommitteeMemberFactory::new()->create([
            'bancaID' => $committee->id,
            'vinculo' => 'Presidente',
        ]);

        return $defense->fresh(['aluno', 'local', 'trabalho', 'banca']);
    }

    public function test_administrator_can_list_defenses()
    {
        $defense = $this->defenseWithThesisAndCommittee();

        $user = UserFactory::new()->create();
        Role::findOrCreate('Administrador', 'web');
        $user->assignRole('Administrador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)
            ->get('/defenses')
            ->assertOk()
            ->assertSee('Defesas')
            ->assertSee($defense->aluno->nome);
    }

    public function test_postgraduate_secretary_can_list_defenses()
    {
        $defense = $this->defenseWithThesisAndCommittee();

        $user = UserFactory::new()->create();
        Role::findOrCreate('Secretario da Pós-Graduação', 'web');
        $user->assignRole('Secretario da Pós-Graduação');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)
            ->get('/defenses?filtro=futuros')
            ->assertOk()
            ->assertSee($defense->aluno->nome);
    }

    public function test_unprivileged_user_cannot_list_defenses()
    {
        $this->defenseWithThesisAndCommittee();

        $user = UserFactory::new()->create();

        $this->actingAs($user)->get('/defenses')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_when_listing_defenses()
    {
        $this->get('/defenses')->assertRedirect(route('login'));
    }
}
