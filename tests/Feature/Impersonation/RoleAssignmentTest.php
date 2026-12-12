<?php

namespace Tests\Feature\Impersonation;

use App\Models\RoleAssignment;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Monolog\Handler\TestHandler;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
class RoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('editar usuario', 'web');
        Role::findOrCreate('Operador', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function mockReplicado(bool $isDocente): void
    {
        $db = Mockery::mock('alias:Uspdev\Replicado\DB');

        $db->shouldReceive('fetchAll')->andReturn($isDocente ? [[
            'codpes' => 123456,
            'tipfnc' => 'Docente',
            'codund' => '45',
        ]] : []);
    }

    private function mockReplicadoFailure(): void
    {
        $db = Mockery::mock('alias:Uspdev\Replicado\DB');
        $db->shouldReceive('fetchAll')->andThrow(
            new RuntimeException('conexão externa indisponível')
        );
    }

    private function mockReplicadoSlow(int $seconds): void
    {
        $db = Mockery::mock('alias:Uspdev\Replicado\DB');

        $db->shouldReceive('fetchAll')->andReturnUsing(function () use ($seconds): array {
            sleep($seconds);

            return [];
        });
    }

    private function alertsTestHandler(): TestHandler
    {
        $handler = new TestHandler();
        Log::channel('alerts')->getLogger()->setHandlers([$handler]);

        return $handler;
    }

    private function persistNewUser(int $codpes = 123456): User
    {
        $user = new User();
        $user->codpes = $codpes;
        $user->name = 'Docente Teste';
        $user->email = 'docente@example.test';
        $user->save();

        return $user;
    }

    private function user(int $codpes = 123456): User
    {
        return UserFactory::new()->create(['codpes' => $codpes]);
    }

    public function test_created_docente_user_receives_operador_with_explanation(): void
    {
        $this->mockReplicado(true);

        $user = new User();
        $user->codpes = 123456;
        $user->name = 'Docente Teste';
        $user->email = 'docente@example.test';
        $user->save();

        $assignment = RoleAssignment::query()->firstOrFail();

        $this->assertTrue($user->fresh()->hasRole('Operador'));
        $this->assertSame('Operador', $assignment->role);
        $this->assertSame(RoleAssignment::SOURCE_REPLICADO_DOCENTE, $assignment->source);
        $this->assertSame(RoleAssignment::STATUS_ACTIVE, $assignment->status);
        $this->assertStringContainsString('Docente', $assignment->explanation);
        $this->assertSame('Docente', $assignment->criteria['tipfnc']);
        $this->assertSame('45', $assignment->criteria['codund']);
    }

    public function test_role_assignment_is_idempotent(): void
    {
        $this->mockReplicado(true);

        $user = $this->user();

        $first = $user->applyAutomaticRoleAssignment();
        $second = $user->applyAutomaticRoleAssignment();

        $this->assertInstanceOf(RoleAssignment::class, $first);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, RoleAssignment::query()->count());
        $this->assertSame(1, $user->fresh()->getRoleNames()->count());
    }

    public function test_user_without_docente_link_does_not_receive_automatic_role(): void
    {
        $this->mockReplicado(false);

        $user = $this->user();

        $this->assertNull($user->applyAutomaticRoleAssignment());
        $this->assertFalse($user->fresh()->hasRole('Operador'));
        $this->assertSame(0, RoleAssignment::query()->count());
    }

    public function test_authenticated_user_can_read_the_explanation_of_own_assignment(): void
    {
        $this->mockReplicado(true);

        $user = $this->user();
        $assignment = $user->applyAutomaticRoleAssignment();

        $response = $this->actingAs($user)->getJson(route('role-assignments.index'));

        $response->assertOk()
            ->assertJsonPath('assignments.0.id', $assignment->id)
            ->assertJsonPath('assignments.0.role', 'Operador')
            ->assertJsonPath('assignments.0.explanation', $assignment->explanation)
            ->assertJsonPath('assignments.0.criteria.tipfnc', 'Docente');
    }

    public function test_authenticated_user_can_contest_own_assignment_and_lose_the_role(): void
    {
        $this->mockReplicado(true);

        $user = $this->user();
        $assignment = $user->applyAutomaticRoleAssignment();

        $response = $this->actingAs($user)->post(
            route('role-assignments.contest', $assignment),
            ['reason' => 'Não exerço função docente na unidade 45.']
        );

        $response->assertRedirect();

        $assignment->refresh();

        $this->assertSame(RoleAssignment::STATUS_CONTESTED, $assignment->status);
        $this->assertSame('Não exerço função docente na unidade 45.', $assignment->contest_reason);
        $this->assertSame($user->id, $assignment->contested_by_id);
        $this->assertNotNull($assignment->contested_at);
        $this->assertFalse($user->fresh()->hasRole('Operador'));
    }

    public function test_another_user_cannot_contest_someone_elses_assignment(): void
    {
        $this->mockReplicado(true);

        $owner = $this->user(123456);
        $assignment = $owner->applyAutomaticRoleAssignment();
        $other = $this->user(654321);

        $this->actingAs($other)
            ->post(route('role-assignments.contest', $assignment), [
                'reason' => 'Contestação indevida.',
            ])
            ->assertForbidden();

        $this->assertSame(RoleAssignment::STATUS_ACTIVE, $assignment->fresh()->status);
        $this->assertTrue($owner->fresh()->hasRole('Operador'));
    }

    public function test_explanation_route_requires_authentication(): void
    {
        $this->get(route('role-assignments.index'))->assertRedirect(route('login'));
    }

    public function test_user_creation_survives_external_query_failure_without_personal_data(): void
    {
        $this->mockReplicadoFailure();
        $handler = $this->alertsTestHandler();

        $user = $this->persistNewUser();

        $this->assertTrue($user->exists);
        $this->assertFalse($user->fresh()->hasRole('Operador'));
        $this->assertSame(0, RoleAssignment::query()->count());
        $this->assertTrue($handler->hasWarningThatContains('vínculo funcional'));

        foreach ($handler->getRecords() as $record) {
            $serialized = $record->message . ' ' . json_encode($record->context);

            $this->assertStringNotContainsString('123456', $serialized);
            $this->assertStringNotContainsString('docente@example.test', $serialized);
            $this->assertStringNotContainsString('Docente Teste', $serialized);
        }
    }

    public function test_user_creation_survives_slow_external_query_within_short_timeout(): void
    {
        $this->mockReplicadoSlow(5);
        $handler = $this->alertsTestHandler();

        $startedAt = microtime(true);
        $user = $this->persistNewUser();
        $elapsed = microtime(true) - $startedAt;

        $this->assertTrue($user->exists);
        $this->assertFalse($user->fresh()->hasRole('Operador'));
        $this->assertSame(0, RoleAssignment::query()->count());
        $this->assertLessThan(4.0, $elapsed);
        $this->assertTrue($handler->hasWarningThatContains('vínculo funcional'));
    }

    public function test_admin_revocation_synchronizes_the_automatic_assignment(): void
    {
        $this->mockReplicado(true);

        Role::findOrCreate('Membro', 'web');

        $admin = $this->user(999999);
        $admin->givePermissionTo('editar usuario');

        $subject = $this->user(123456);
        $assignment = $subject->applyAutomaticRoleAssignment();

        $this->assertInstanceOf(RoleAssignment::class, $assignment);
        $this->assertTrue($subject->fresh()->hasRole('Operador'));

        $this->actingAs($admin)
            ->patch(route('users.update', $subject), [
                'name' => $subject->name,
                'email' => $subject->email,
                'roles' => ['Membro'],
            ])
            ->assertRedirect('/users');

        $this->assertFalse($subject->fresh()->hasRole('Operador'));
        $this->assertTrue($subject->fresh()->hasRole('Membro'));

        $assignment->refresh();

        $this->assertSame(RoleAssignment::STATUS_REVOKED, $assignment->status);
        $this->assertSame($admin->id, $assignment->contested_by_id);
        $this->assertNotNull($assignment->contested_at);
    }
}
