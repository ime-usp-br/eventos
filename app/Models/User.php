<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\HasApiTokens;
use RuntimeException;
use Throwable;
use Uspdev\Replicado\DB;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    use \Spatie\Permission\Traits\HasRoles;
    use \Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;

    /**
     * Tempo limite, em segundos, para a consulta externa de vínculo funcional
     * executada na criação da conta. Mantido curto para não atrasar o login.
     */
    public const ROLE_ASSIGNMENT_QUERY_TIMEOUT = 2;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public static function booted()
    {
        static::created(function (User $user) {
            $user->applyAutomaticRoleAssignment();
        });
    }

    /**
     * Atribui a função Operador de forma idempotente, registrando a explicação
     * e os critérios da decisão automatizada para que o titular possa contestá-la.
     */
    public function applyAutomaticRoleAssignment(): ?RoleAssignment
    {
        $codpes = $this->codpes;

        if ($codpes === null) {
            return null;
        }

        try {
            $eh_doc = $this->fetchDocenteVinculo($codpes);
        } catch (Throwable $exception) {
            Log::channel('alerts')->warning(
                'Consulta externa de vínculo funcional falhou; atribuição automática ignorada.',
                [
                    'operation' => 'automatic_role_assignment',
                    'timeout_seconds' => self::ROLE_ASSIGNMENT_QUERY_TIMEOUT,
                    'exception' => $exception::class,
                ]
            );

            return null;
        }

        if (! $eh_doc) {
            return null;
        }

        $assignment = RoleAssignment::firstOrCreate(
            [
                'user_id' => $this->id,
                'role' => 'Operador',
                'source' => RoleAssignment::SOURCE_REPLICADO_DOCENTE,
            ],
            [
                'status' => RoleAssignment::STATUS_ACTIVE,
                'explanation' => 'Atribuição automática da função Operador porque o Replicado '
                    . 'identificou vínculo funcional Docente na unidade 45.',
                'criteria' => [
                    'tipfnc' => 'Docente',
                    'codund' => '45',
                    'fonte' => 'Replicado VINCULOPESSOAUSP',
                ],
                'assigned_at' => now(),
            ]
        );

        if ($assignment->isActive() && ! $this->hasRole('Operador')) {
            $this->assignRole('Operador');
        }

        return $assignment;
    }

    /**
     * Consulta o vínculo funcional docente com tempo limite curto para que uma
     * indisponibilidade externa não impeça a criação da conta autenticada.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchDocenteVinculo(int $codpes): array
    {
        $query = " SELECT *";
        $query .= " FROM VINCULOPESSOAUSP AS VP";
        $query .= " WHERE VP.codpes = :codpes";
        $query .= " AND VP.tipfnc = :tipfnc";
        $query .= " AND VP.codund = :codund";
        $param = [
            'codpes' => $codpes,
            'tipfnc' => "Docente",
            'codund' => "45",
        ];

        return $this->runWithTimeout(
            self::ROLE_ASSIGNMENT_QUERY_TIMEOUT,
            fn (): array => array_unique(DB::fetchAll($query, $param), SORT_REGULAR)
        );
    }

    /**
     * Executa a consulta sob um alarme curto para devolver o controle ao login
     * mesmo diante de uma resposta lenta.
     *
     * Fallback documentado: sem pcntl não há como interromper uma consulta
     * externa bloqueada no meio da execução. Para preservar o tempo limite
     * curto e nunca indisponibilizar a autenticação, a consulta é abortada
     * antes de começar, em vez de aguardar indefinidamente por uma resposta.
     */
    private function runWithTimeout(int $seconds, callable $callback): array
    {
        if (! function_exists('pcntl_alarm') || ! function_exists('pcntl_signal')) {
            throw new RuntimeException(
                'Consulta externa ignorada: ambiente sem suporte a tempo limite (pcntl).'
            );
        }

        $previousHandler = pcntl_signal_get_handler(SIGALRM);
        $previousAsync = pcntl_async_signals(true);

        pcntl_signal(SIGALRM, function () use ($seconds): void {
            throw new RuntimeException(
                "Consulta externa excedeu o tempo limite de {$seconds} segundos."
            );
        });

        pcntl_alarm($seconds);

        try {
            return $callback();
        } finally {
            pcntl_alarm(0);
            pcntl_signal(SIGALRM, $previousHandler ?: SIG_DFL);
            pcntl_async_signals($previousAsync);
        }
    }
}
