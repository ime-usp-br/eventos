<?php

namespace Tests\Feature\Defense;

use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\Defense;
use App\Models\DefenseAuditLog;
use App\Models\Thesis;
use App\Models\User;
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

class DefenseDeletionAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function administrator(): User
    {
        $user = UserFactory::new()->create(['name' => 'Secretaria de Defesas']);

        Role::findOrCreate('Administrador', 'web');
        $user->assignRole('Administrador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    /**
     * @return array{defense: Defense, members: array<int, CommitteeMember>}
     */
    private function defenseWithDependents(): array
    {
        $defense = DefenseFactory::new()->create([
            'data' => now()->addDays(3)->format('d/m/Y'),
            'horario' => '10:00',
        ]);

        ThesisFactory::new()->create([
            'defesaID' => $defense->id,
            'alunoID' => $defense->alunoID,
        ]);

        $committee = CommitteeFactory::new()->create(['defesaID' => $defense->id]);

        $members = [
            CommitteeMemberFactory::new()->create([
                'bancaID' => $committee->id,
                'vinculo' => 'Presidente',
                'nome' => 'Presidente da Banca',
            ]),
            CommitteeMemberFactory::new()->create([
                'bancaID' => $committee->id,
                'vinculo' => 'Titular',
                'nome' => 'Titular da Banca',
            ]),
        ];

        return ['defense' => $defense->fresh(['aluno']), 'members' => $members];
    }

    public function test_deleting_defense_removes_all_committee_dependents_and_records_audit_trail(): void
    {
        ['defense' => $defense, 'members' => $members] = $this->defenseWithDependents();
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->delete(route('defenses.destroy', $defense))
            ->assertRedirect(route('defenses.index'));

        $this->assertDatabaseMissing('defenses', ['id' => $defense->id]);
        $this->assertDatabaseMissing('theses', ['defesaID' => $defense->id]);
        $this->assertDatabaseMissing('committees', ['defesaID' => $defense->id]);

        foreach ($members as $member) {
            $this->assertDatabaseMissing('committee_members', ['id' => $member->id]);
        }

        $this->assertSame(0, CommitteeMember::query()->count());
        $this->assertSame(0, Committee::query()->count());
        $this->assertSame(0, Thesis::query()->count());

        $log = DefenseAuditLog::query()->firstOrFail();

        $this->assertSame('deleted', $log->acao);
        $this->assertSame($admin->id, $log->autor_id);
        $this->assertSame($admin->name, $log->autor_nome);
        $this->assertSame($defense->alunoID, $log->aluno_id);
        $this->assertSame($defense->aluno->nome, $log->aluno_nome);
        $this->assertNotNull($log->ocorrido_em);
        $this->assertNull($log->defesaID);
        $this->assertSame($defense->id, $log->payload['defesa']['id']);
        $this->assertCount(2, $log->payload['membros']);
        $this->assertSame('Presidente da Banca', $log->payload['membros'][0]['nome']);
        $this->assertNotNull($log->payload['trabalho']);
    }

    public function test_unprivileged_user_cannot_delete_defense_and_no_audit_is_written(): void
    {
        ['defense' => $defense] = $this->defenseWithDependents();
        $user = UserFactory::new()->create();

        $this->actingAs($user)
            ->delete(route('defenses.destroy', $defense))
            ->assertForbidden();

        $this->assertDatabaseHas('defenses', ['id' => $defense->id]);
        $this->assertSame(0, DefenseAuditLog::query()->count());
    }
}
