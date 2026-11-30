<?php

namespace Tests\Feature\Impersonation;

use App\Mail\ImpersonationStarted;
use App\Models\ImpersonationLog;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ImpersonationAuditTest extends TestCase
{
    use RefreshDatabase;

    private const SESSION_STACK = 'senhaunica-socialite.undo_loginas';

    private const SESSION_LOG_STACK = 'senhaunica-socialite.impersonation_log_ids';

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');

        foreach (['admin', 'boss', 'manager', 'poweruser', 'user'] as $hierarchy) {
            Permission::findOrCreate($hierarchy, 'senhaunica');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Mail::fake();
    }

    private function admin(int $codpes = 111111): User
    {
        $admin = UserFactory::new()->create([
            'codpes' => $codpes,
        ]);

        $admin->givePermissionTo('admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $admin;
    }

    private function target(): User
    {
        $target = UserFactory::new()->create([
            'codpes' => 222222,
        ]);

        $target->givePermissionTo(
            Permission::query()->where('name', 'user')->where('guard_name', 'senhaunica')->firstOrFail()
        );
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $target;
    }

    public function test_impersonation_requires_justification_scope_and_expiration(): void
    {
        $admin = $this->admin();
        $target = $this->target();

        $response = $this->actingAs($admin)
            ->from(route('users.loginas'))
            ->post(route('SenhaunicaLoginAs'), [
                'codpes' => $target->codpes,
            ]);

        $response->assertSessionHasErrors([
            'justification',
            'scope',
            'expires_in_minutes',
        ]);

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseCount('impersonation_logs', 0);
    }

    public function test_impersonation_is_persisted_with_context_and_subject_is_notified(): void
    {
        $admin = $this->admin();
        $target = $this->target();

        $response = $this->actingAs($admin)->post(route('SenhaunicaLoginAs'), [
            'codpes' => $target->codpes,
            'justification' => 'Atendimento de suporte solicitado pelo usuário.',
            'scope' => 'Consultar inscrições do evento 42.',
            'expires_in_minutes' => 30,
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($target);

        $log = ImpersonationLog::query()->firstOrFail();

        $this->assertSame($admin->id, $log->impersonator_id);
        $this->assertSame($target->id, $log->impersonated_id);
        $this->assertSame((string) $admin->codpes, $log->impersonator_codpes);
        $this->assertSame((string) $target->codpes, $log->impersonated_codpes);
        $this->assertSame('Atendimento de suporte solicitado pelo usuário.', $log->justification);
        $this->assertSame(
            ['declared' => 'Consultar inscrições do evento 42.'],
            $log->scope
        );
        $this->assertSame(ImpersonationLog::STATUS_ACTIVE, $log->status);
        $this->assertNotNull($log->started_at);
        $this->assertTrue($log->expires_at->between(now()->addMinutes(29), now()->addMinutes(31)));
        $this->assertNotNull($log->notified_at);

        Mail::assertSent(ImpersonationStarted::class, function (ImpersonationStarted $mail) use ($target): bool {
            return $mail->hasTo($target->email)
                && $mail->log->is($this->currentLog());
        });
    }

    public function test_undo_ends_the_active_impersonation_log(): void
    {
        $admin = $this->admin();
        $target = $this->target();

        $this->actingAs($admin)->post(route('SenhaunicaLoginAs'), [
            'codpes' => $target->codpes,
            'justification' => 'Validação de permissões do titular.',
            'scope' => 'Conferir perfil e inscrições.',
            'expires_in_minutes' => 60,
        ]);

        $response = $this->get(route('SenhaunicaUndoLoginAs'));

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);

        $log = ImpersonationLog::query()->firstOrFail();

        $this->assertSame(ImpersonationLog::STATUS_ENDED, $log->status);
        $this->assertSame(ImpersonationLog::ENDED_REASON_UNDO, $log->ended_reason);
        $this->assertNotNull($log->ended_at);
        $this->assertSame([], session(self::SESSION_STACK, []));
    }

    public function test_expired_impersonation_restores_the_original_identity_and_closes_the_log(): void
    {
        $admin = $this->admin();
        $target = $this->target();

        $this->actingAs($admin)->post(route('SenhaunicaLoginAs'), [
            'codpes' => $target->codpes,
            'justification' => 'Verificação temporária de dados.',
            'scope' => 'Somente leitura do perfil.',
            'expires_in_minutes' => 15,
        ]);

        $this->travel(16)->minutes();

        $response = $this->get('/');

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);

        $log = ImpersonationLog::query()->firstOrFail();

        $this->assertSame(ImpersonationLog::STATUS_EXPIRED, $log->status);
        $this->assertSame(ImpersonationLog::ENDED_REASON_EXPIRED, $log->ended_reason);
        $this->assertNotNull($log->ended_at);
        $this->assertSame([], session(self::SESSION_STACK, []));
    }

    public function test_expired_orphan_log_does_not_log_out_the_subject_in_their_own_session(): void
    {
        $admin = $this->admin();
        $target = $this->target();

        $this->actingAs($admin)->post(route('SenhaunicaLoginAs'), [
            'codpes' => $target->codpes,
            'justification' => 'Sessão do operador encerrada de forma anormal.',
            'scope' => 'Somente leitura.',
            'expires_in_minutes' => 15,
        ]);

        $this->flushSession();
        $this->actingAs($target);

        $this->travel(16)->minutes();

        $response = $this->get('/');

        $response->assertOk();
        $this->assertAuthenticatedAs($target);

        $log = ImpersonationLog::query()->firstOrFail();

        $this->assertSame(ImpersonationLog::STATUS_ACTIVE, $log->status);
        $this->assertNull($log->ended_at);
    }

    public function test_subject_session_does_not_consume_expiration_and_impersonator_still_restores(): void
    {
        $admin = $this->admin();
        $target = $this->target();

        $this->actingAs($admin)->post(route('SenhaunicaLoginAs'), [
            'codpes' => $target->codpes,
            'justification' => 'Operação de suporte em andamento.',
            'scope' => 'Conferir inscrições.',
            'expires_in_minutes' => 15,
        ]);

        $impersonatorSession = [
            self::SESSION_STACK => session(self::SESSION_STACK, []),
            self::SESSION_LOG_STACK => session(self::SESSION_LOG_STACK, []),
        ];

        $this->flushSession();
        $this->actingAs($target);

        $this->travel(16)->minutes();

        $subjectResponse = $this->get('/');
        $subjectResponse->assertOk();
        $this->assertAuthenticatedAs($target);

        $log = ImpersonationLog::query()->firstOrFail();
        $this->assertSame(ImpersonationLog::STATUS_ACTIVE, $log->status);
        $this->assertNull($log->ended_at);

        session()->put(self::SESSION_STACK, $impersonatorSession[self::SESSION_STACK]);
        session()->put(self::SESSION_LOG_STACK, $impersonatorSession[self::SESSION_LOG_STACK]);
        $this->actingAs($target);

        $impersonatorResponse = $this->get('/');

        $impersonatorResponse->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);

        $log->refresh();
        $this->assertSame(ImpersonationLog::STATUS_EXPIRED, $log->status);
        $this->assertSame(ImpersonationLog::ENDED_REASON_EXPIRED, $log->ended_reason);
        $this->assertNotNull($log->ended_at);
        $this->assertSame([], session(self::SESSION_STACK, []));
        $this->assertSame([], session(self::SESSION_LOG_STACK, []));
    }

    public function test_two_impersonations_of_the_same_subject_end_their_own_log(): void
    {
        $admin1 = $this->admin(111111);
        $admin2 = $this->admin(333333);
        $target = $this->target();

        $this->actingAs($admin1)->post(route('SenhaunicaLoginAs'), [
            'codpes' => $target->codpes,
            'justification' => 'Primeiro operador.',
            'scope' => 'Somente leitura.',
            'expires_in_minutes' => 30,
        ]);

        $firstSession = [
            self::SESSION_STACK => session(self::SESSION_STACK, []),
            self::SESSION_LOG_STACK => session(self::SESSION_LOG_STACK, []),
        ];
        $firstLog = ImpersonationLog::query()->latest('id')->firstOrFail();

        $this->flushSession();
        $this->actingAs($admin2)->post(route('SenhaunicaLoginAs'), [
            'codpes' => $target->codpes,
            'justification' => 'Segundo operador.',
            'scope' => 'Somente leitura.',
            'expires_in_minutes' => 30,
        ]);

        $secondLog = ImpersonationLog::query()->latest('id')->firstOrFail();
        $this->assertNotSame($firstLog->id, $secondLog->id);

        $this->get(route('SenhaunicaUndoLoginAs'))->assertRedirect('/');

        $this->assertSame(ImpersonationLog::STATUS_ENDED, $secondLog->fresh()->status);
        $this->assertSame(ImpersonationLog::ENDED_REASON_UNDO, $secondLog->fresh()->ended_reason);
        $this->assertSame(ImpersonationLog::STATUS_ACTIVE, $firstLog->fresh()->status);

        session()->put(self::SESSION_STACK, $firstSession[self::SESSION_STACK]);
        session()->put(self::SESSION_LOG_STACK, $firstSession[self::SESSION_LOG_STACK]);
        $this->actingAs($target);

        $this->get(route('SenhaunicaUndoLoginAs'))->assertRedirect('/');

        $this->assertSame(ImpersonationLog::STATUS_ENDED, $firstLog->fresh()->status);
        $this->assertSame(ImpersonationLog::ENDED_REASON_UNDO, $firstLog->fresh()->ended_reason);
        $this->assertSame(ImpersonationLog::STATUS_ENDED, $secondLog->fresh()->status);
    }

    private function currentLog(): ImpersonationLog
    {
        return ImpersonationLog::query()->firstOrFail();
    }
}
