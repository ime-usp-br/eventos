<?php

namespace App\Http\Middleware;

use App\Mail\ImpersonationStarted;
use App\Models\ImpersonationLog;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditImpersonation
{
    private const SESSION_STACK = '.undo_loginas';

    private const SESSION_LOG_STACK = '.impersonation_log_ids';

    private const MAX_EXPIRATION_MINUTES = 480;

    public function handle(Request $request, Closure $next): Response
    {
        $sessionKey = $this->sessionKey();
        $logIdsBefore = $this->logIdStack();

        $expiredResponse = $this->enforceExpiration($sessionKey);
        if ($expiredResponse !== null) {
            return $expiredResponse;
        }

        $stackBefore = $this->stack($sessionKey);
        $impersonator = Auth::user();

        if ($this->isStartRequest($request)) {
            $this->validateContext($request);
        }

        $response = $next($request);

        $stackAfter = $this->stack($sessionKey);

        if ($this->isStartRequest($request) && count($stackAfter) > count($stackBefore)) {
            $this->recordStart($request, $impersonator);
        }

        if (count($stackAfter) < count($stackBefore) && $logIdsBefore !== []) {
            $logId = (int) array_pop($logIdsBefore);
            $isLogout = $request->routeIs('logout');

            if (! $isLogout) {
                session()->put($this->logSessionKey(), array_values($logIdsBefore));
            }

            $this->recordEnd(
                $logId,
                $isLogout
                    ? ImpersonationLog::ENDED_REASON_LOGOUT
                    : ImpersonationLog::ENDED_REASON_UNDO
            );
        }

        return $response;
    }

    private function sessionKey(): string
    {
        return config('senhaunica.session_key', 'senhaunica-socialite') . self::SESSION_STACK;
    }

    private function logSessionKey(): string
    {
        return config('senhaunica.session_key', 'senhaunica-socialite') . self::SESSION_LOG_STACK;
    }

    /**
     * Identificadores dos registros de impersonação iniciados por esta sessão,
     * alinhados com a pilha de undo. A correlação por sessão evita fechar ou
     * expirar o registro de outra sessão que impersonou o mesmo titular.
     *
     * @return array<int,int>
     */
    private function logIdStack(): array
    {
        $value = session()->get($this->logSessionKey(), []);

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map(static fn ($id): int => (int) $id, $value));
    }

    /**
     * @return array<int,mixed>
     */
    private function stack(string $sessionKey): array
    {
        $value = session()->get($sessionKey, []);

        return is_array($value) ? $value : [];
    }

    private function isStartRequest(Request $request): bool
    {
        return $request->isMethod('post') && $request->routeIs('SenhaunicaLoginAs');
    }

    private function validateContext(Request $request): void
    {
        $request->validate([
            'justification' => ['required', 'string', 'max:512'],
            'scope' => ['required', 'string', 'max:1024'],
            'expires_in_minutes' => ['required', 'integer', 'min:1', 'max:' . self::MAX_EXPIRATION_MINUTES],
        ]);
    }

    private function recordStart(Request $request, ?User $impersonator): void
    {
        $target = User::query()
            ->where('codpes', $request->input('codpes'))
            ->first();

        if (! $target) {
            return;
        }

        $scopeInput = $request->input('scope');
        $scope = is_array($scopeInput)
            ? array_values(array_filter(array_map(
                static fn ($item): string => trim((string) $item),
                $scopeInput
            )))
            : ['declared' => trim((string) $scopeInput)];

        $minutes = max(1, min(
            self::MAX_EXPIRATION_MINUTES,
            (int) $request->input('expires_in_minutes')
        ));

        $log = ImpersonationLog::create([
            'impersonator_id' => $impersonator?->id,
            'impersonated_id' => $target->id,
            'impersonator_codpes' => $impersonator?->codpes !== null
                ? (string) $impersonator->codpes
                : null,
            'impersonated_codpes' => $target->codpes !== null
                ? (string) $target->codpes
                : null,
            'justification' => trim((string) $request->input('justification')),
            'scope' => $scope,
            'status' => ImpersonationLog::STATUS_ACTIVE,
            'started_at' => now(),
            'expires_at' => now()->addMinutes($minutes),
        ]);

        $ids = $this->logIdStack();
        $ids[] = $log->id;
        session()->put($this->logSessionKey(), $ids);

        $this->notifySubject($log, $target);
    }

    private function notifySubject(ImpersonationLog $log, User $target): void
    {
        try {
            Mail::to($target->email)->send(
                new ImpersonationStarted($log->loadMissing('impersonated'))
            );

            $log->forceFill(['notified_at' => now()])->save();
        } catch (Throwable $exception) {
            Log::warning('Falha ao comunicar o titular sobre a impersonação.', [
                'impersonation_log_id' => $log->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function recordEnd(int $logId, string $reason): void
    {
        $log = ImpersonationLog::query()
            ->whereKey($logId)
            ->where('status', ImpersonationLog::STATUS_ACTIVE)
            ->first();

        if (! $log) {
            return;
        }

        $log->forceFill([
            'status' => $reason === ImpersonationLog::ENDED_REASON_EXPIRED
                ? ImpersonationLog::STATUS_EXPIRED
                : ImpersonationLog::STATUS_ENDED,
            'ended_at' => now(),
            'ended_reason' => $reason,
        ])->save();
    }

    private function enforceExpiration(string $sessionKey): ?Response
    {
        $current = Auth::user();

        if (! $current instanceof User) {
            return null;
        }

        $logIds = $this->logIdStack();

        if ($logIds === []) {
            return null;
        }

        $log = ImpersonationLog::query()
            ->whereKey((int) end($logIds))
            ->where('status', ImpersonationLog::STATUS_ACTIVE)
            ->first();

        if (! $log || (int) $log->impersonated_id !== (int) $current->id) {
            return null;
        }

        if (! $log->isExpired()) {
            return null;
        }

        $stack = $this->stack($sessionKey);

        if ($stack !== []) {
            $originalCodpes = array_pop($stack);
            session()->put($sessionKey, $stack);

            $original = User::query()->where('codpes', $originalCodpes)->first();
            if ($original) {
                Auth::login($original);
            }
        } else {
            Auth::logout();
        }

        array_pop($logIds);
        session()->put($this->logSessionKey(), array_values($logIds));

        $log->forceFill([
            'status' => ImpersonationLog::STATUS_EXPIRED,
            'ended_at' => now(),
            'ended_reason' => ImpersonationLog::ENDED_REASON_EXPIRED,
        ])->save();

        return redirect('/')->with(
            'alert-info',
            __('A impersonação expirou e a identidade original foi restaurada.')
        );
    }
}
