<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\CommitteeMember;
use App\Models\DataSubjectRequest;
use App\Models\Defense;
use App\Models\Event;
use App\Models\PrivacyAuditLog;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DataSubjectRequestService
{
    public function __construct(private PrivacyRetentionService $retention)
    {
    }

    /**
     * @return array<string,mixed>
     */
    public function handle(
        string $requestType,
        string $subjectType,
        int $subjectId,
        bool $dryRun = false,
        string $operator = 'system',
        ?string $notes = null,
        ?string $evidencePath = null
    ): array {
        $requestType = $this->normalizeType($requestType);

        if (in_array($requestType, ['deletion', 'anonymization'], true) && $subjectType === 'auto') {
            throw new RuntimeException(
                'Para pedidos destrutivos (deletion/anonymization) informe --subject-type explícito '
                .'(registration, user ou student); "auto" pode apontar para o titular errado.'
            );
        }

        $subject = $this->resolveSubject($subjectType, $subjectId);

        $receivedAt = now();
        $dueAt = $receivedAt->copy()->addDays((int) config('privacy.dsar.sla_days', 15));

        if (in_array($requestType, ['access', 'export', 'correction'], true)) {
            $export = $this->buildExport($subject);

            if ($dryRun) {
                return $this->result($subject, $requestType, $receivedAt, $dueAt, $export, null, null, true);
            }

            $request = DataSubjectRequest::create([
                'request_type' => $requestType,
                'subject_type' => $subject['type'],
                'subject_id' => (string) $subject['id'],
                'status' => $requestType === 'correction' ? 'received' : 'processing',
                'received_at' => $receivedAt,
                'due_at' => $dueAt,
                'operator' => $operator,
                'scope' => array_keys($export['scope']),
                'notes' => $notes,
            ]);

            $relative = $this->storeEvidence($export, $requestType, $subject, $evidencePath);
            $request->forceFill([
                'status' => $requestType === 'correction' ? 'received' : 'completed',
                'completed_at' => $requestType === 'correction' ? null : now(),
                'evidence_path' => $relative,
            ])->save();

            $this->audit(
                $requestType === 'correction' ? 'dsar_correction' : 'dsar_export',
                $subject,
                $operator,
                array_keys($export['scope']),
                ['evidence_path' => $relative],
                $relative,
                $request->id
            );

            return $this->result($subject, $requestType, $receivedAt, $dueAt, $export, $request, $relative, false);
        }

        if ($dryRun) {
            $result = $this->performDeletion($subject, true, $operator, $requestType);

            return $this->result($subject, $requestType, $receivedAt, $dueAt, null, null, null, true, $result);
        }

        $request = DataSubjectRequest::create([
            'request_type' => $requestType,
            'subject_type' => $subject['type'],
            'subject_id' => (string) $subject['id'],
            'status' => 'processing',
            'received_at' => $receivedAt,
            'due_at' => $dueAt,
            'operator' => $operator,
            'scope' => config('privacy.dsar.scope'),
            'notes' => $notes,
        ]);

        try {
            $result = DB::transaction(
                fn (): array => $this->performDeletion($subject, false, $operator, $requestType, $request->id)
            );
        } catch (Throwable $exception) {
            $this->recordFailure($request, $subject, $operator, $exception);

            throw new RuntimeException(
                'Falha ao atender o pedido destrutivo; estado registrado como failed: '.$exception->getMessage(),
                0,
                $exception
            );
        }

        $export = [
            'policy_version' => config('privacy.policy.version'),
            'subject' => ['type' => $subject['type'], 'id' => $subject['id']],
            'request_type' => $requestType,
            'completed_at' => now()->toIso8601String(),
            'result' => $result,
            'handling' => $this->handling(),
            'scope' => $this->deletionScope($result),
        ];

        try {
            $relative = $this->storeEvidence($export, $requestType, $subject, $evidencePath);
            $request->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
                'evidence_path' => $relative,
            ])->save();
        } catch (Throwable $exception) {
            $this->recordFailure($request, $subject, $operator, $exception);

            throw new RuntimeException(
                'Falha ao persistir a evidência do pedido destrutivo: '.$exception->getMessage(),
                0,
                $exception
            );
        }

        $this->audit(
            $requestType === 'anonymization' ? 'dsar_anonymize' : 'dsar_delete',
            $subject,
            $operator,
            array_keys($export['scope']),
            $result,
            $relative,
            $request->id
        );

        return $this->result($subject, $requestType, $receivedAt, $dueAt, $export, $request, $relative, false, $result);
    }

    /**
     * Persiste o desfecho de falha do pedido para não deixá-lo "processing".
     *
     * @param array{type:string,id:int,model:Model} $subject
     */
    private function recordFailure(
        DataSubjectRequest $request,
        array $subject,
        string $operator,
        Throwable $exception
    ): void {
        $request->forceFill(['status' => 'failed'])->save();

        PrivacyAuditLog::create([
            'data_subject_request_id' => $request->id,
            'action' => $request->request_type === 'anonymization' ? 'dsar_anonymize' : 'dsar_delete',
            'entity' => 'dsar',
            'subject_type' => $subject['type'],
            'subject_id' => (string) $subject['id'],
            'operator' => $operator,
            'result' => 'failed',
            'scope' => config('privacy.dsar.scope'),
            'details' => ['error' => $exception->getMessage()],
            'occurred_at' => now(),
        ]);
    }

    private function normalizeType(string $requestType): string
    {
        $requestType = strtolower(trim($requestType));

        if ($requestType === 'delete') {
            $requestType = 'deletion';
        }

        $allowed = (array) config('privacy.dsar.request_types', []);

        if (! in_array($requestType, $allowed, true)) {
            throw new RuntimeException(
                'Tipo de pedido inválido. Use um de: '.implode(', ', $allowed).' (delete é aceito como sinônimo de deletion).'
            );
        }

        return $requestType;
    }

    /**
     * @return array{type:string,id:int,model:Model}
     */
    private function resolveSubject(string $subjectType, int $subjectId): array
    {
        $candidates = $subjectType === 'auto'
            ? ['registration', 'user', 'student']
            : [$subjectType];

        foreach ($candidates as $type) {
            $model = match ($type) {
                'registration' => Registration::query()->find($subjectId),
                'user' => User::query()->find($subjectId),
                'student' => Student::query()->find($subjectId),
                default => null,
            };

            if ($model instanceof Model) {
                return ['type' => $type, 'id' => $subjectId, 'model' => $model];
            }
        }

        throw new RuntimeException("Titular não encontrado para subject={$subjectId} (tipo: {$subjectType}).");
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<string,mixed>
     */
    private function buildExport(array $subject): array
    {
        $scope = [];
        $needles = $this->identifiers($subject);

        foreach (config('privacy.dsar.scope', []) as $entity) {
            $scope[$entity] = match ($entity) {
                'registrations' => $this->registrationsFor($subject),
                'attachments' => $this->attachmentsFor($subject),
                'events' => $this->eventsFor($subject),
                'defenses' => $this->defensesFor($subject),
                'theses' => $this->thesesFor($subject),
                'students' => $this->studentsFor($subject),
                'advisors' => $this->advisorsFor($subject),
                'committee_members' => $this->committeeMembersFor($subject),
                'users' => $this->usersFor($subject),
                'logs' => $this->retention->scanLogsContaining($needles),
                'queues' => $this->retention->queueMatches($needles),
                'backups' => $this->backupsHandling(),
                'google_calendar' => $this->googleHandling(),
                default => [],
            };
        }

        return [
            'policy_version' => config('privacy.policy.version'),
            'policy_reviewed_at' => config('privacy.policy.reviewed_at'),
            'generated_at' => now()->toIso8601String(),
            'subject' => ['type' => $subject['type'], 'id' => $subject['id']],
            'sla' => [
                'sla_days' => (int) config('privacy.dsar.sla_days'),
                'extension_days' => (int) config('privacy.dsar.extension_days'),
            ],
            'scope' => $scope,
            'handling' => $this->handling(),
        ];
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<string,int>
     */
    private function performDeletion(
        array $subject,
        bool $dryRun,
        string $operator,
        string $requestType,
        ?int $requestId = null
    ): array {
        $model = $subject['model'];
        $needles = $this->identifiers($subject);

        if ($model instanceof Registration) {
            $counts = [
                'registrations' => 0,
                'attachments' => 0,
                'files' => 0,
                'queues' => 0,
                'logs' => ['files' => 0, 'touched' => 0, 'redacted' => 0],
            ];

            foreach ($this->registrationsWithEmail($model) as $registration) {
                $counts['registrations']++;

                $detail = $requestType === 'anonymization'
                    ? $this->retention->anonymizeRegistration($registration, $dryRun, $operator, $requestId, 'dsar_anonymize')
                    : $this->retention->deleteRegistration($registration, $dryRun, $operator, $requestId, 'dsar_delete');

                $counts['attachments'] += $detail['attachments'];
                $counts['files'] += $detail['files'];
                $counts['queues'] += $detail['queues'];
                $counts['logs'] = $this->mergeLogCounts($counts['logs'], $detail['logs']);
            }

            return $counts;
        }

        if ($model instanceof User) {
            return $this->retention->processUserDataRequest(
                $model,
                $requestType,
                $dryRun,
                $operator,
                $requestId,
                'dsar_anonymize',
                $requestType === 'anonymization' ? 'dsar_anonymize' : 'dsar_delete'
            );
        }

        if ($model instanceof Student) {
            $logs = $this->retention->redactLogsContaining($needles, $dryRun);
            $chain = $this->retention->anonymizeStudentChain($model, $dryRun, $operator, $requestId, 'dsar_anonymize');

            return $chain + ['logs' => $logs];
        }

        throw new RuntimeException('Tipo de titular não suportado para exclusão.');
    }

    /**
     * Localiza todas as inscrições do mesmo titular pelo e-mail, evitando que
     * linhas irmãs sobrevivam à exclusão com PII.
     *
     * @return \Illuminate\Support\Collection<int,Registration>
     */
    private function registrationsWithEmail(Registration $registration)
    {
        $email = trim((string) $registration->email);

        if ($email === '') {
            return collect([$registration]);
        }

        return Registration::query()->where('email', $email)->get();
    }

    /**
     * @param array{files:int,touched:int,redacted:int} $base
     * @param array{files:int,touched:int,redacted:int} $extra
     * @return array{files:int,touched:int,redacted:int}
     */
    private function mergeLogCounts(array $base, array $extra): array
    {
        return [
            'files' => max((int) ($base['files'] ?? 0), (int) ($extra['files'] ?? 0)),
            'touched' => (int) ($base['touched'] ?? 0) + (int) ($extra['touched'] ?? 0),
            'redacted' => (int) ($base['redacted'] ?? 0) + (int) ($extra['redacted'] ?? 0),
        ];
    }

    /**
     * Constrói o mapa de escopo a partir do processamento efetivo, sem atestar
     * entidades que não foram tocadas pelo ramo do titular.
     *
     * @param array<string,mixed> $result
     * @return array<string,string>
     */
    private function deletionScope(array $result): array
    {
        $counts = [
            'registrations' => (int) ($result['registrations'] ?? 0),
            'attachments' => (int) ($result['attachments'] ?? 0),
            'events' => (int) ($result['events'] ?? 0),
            'defenses' => (int) ($result['defenses'] ?? 0),
            'theses' => (int) ($result['theses'] ?? 0),
            'students' => (int) ($result['students'] ?? 0),
            'advisors' => (int) ($result['advisors'] ?? 0),
            'committee_members' => (int) ($result['committee_members'] ?? 0),
            'users' => (int) ($result['users'] ?? 0),
        ];

        $scope = [];

        foreach (config('privacy.dsar.scope', []) as $entity) {
            $scope[$entity] = match ($entity) {
                'backups', 'google_calendar' => 'documented_handling',
                'logs', 'queues' => 'processed',
                default => $counts[$entity] > 0 ? 'processed' : 'not_applicable',
            };
        }

        return $scope;
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function registrationsFor(array $subject): array
    {
        $model = $subject['model'];

        if ($model instanceof Registration) {
            return [$model->getAttributes()];
        }

        if ($model instanceof User) {
            return Registration::query()
                ->where('email', $model->email)
                ->get()
                ->map(fn (Registration $registration) => $registration->getAttributes())
                ->all();
        }

        return [];
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function attachmentsFor(array $subject): array
    {
        $model = $subject['model'];
        $query = Attachment::query();

        if ($model instanceof Registration) {
            $query->where('eventoID', $model->eventoID);
        } elseif ($model instanceof User) {
            $query->whereIn('eventoID', Event::query()->where('cadastradorID', $model->id)->pluck('id')->all());
        } else {
            return [];
        }

        return $query->get()
            ->map(fn (Attachment $attachment) => $attachment->only(['id', 'nome', 'caminhoArquivo', 'link', 'eventoID']))
            ->all();
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function eventsFor(array $subject): array
    {
        $model = $subject['model'];

        if ($model instanceof Registration) {
            return $model->evento ? [$model->evento->getAttributes()] : [];
        }

        if ($model instanceof User) {
            return Event::query()
                ->where('cadastradorID', $model->id)
                ->orWhere('moderadorID', $model->id)
                ->get()
                ->map(fn (Event $event) => $event->getAttributes())
                ->all();
        }

        return [];
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function defensesFor(array $subject): array
    {
        $model = $subject['model'];

        if (! $model instanceof Student) {
            return [];
        }

        return Defense::query()
            ->where('alunoID', $model->id)
            ->get()
            ->map(fn (Defense $defense) => $defense->getAttributes())
            ->all();
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function thesesFor(array $subject): array
    {
        $model = $subject['model'];

        if (! $model instanceof Student) {
            return [];
        }

        return Thesis::query()
            ->where('alunoID', $model->id)
            ->get()
            ->map(fn (Thesis $thesis) => $thesis->getAttributes())
            ->all();
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function studentsFor(array $subject): array
    {
        $model = $subject['model'];

        return $model instanceof Student ? [$model->getAttributes()] : [];
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function advisorsFor(array $subject): array
    {
        $model = $subject['model'];

        if (! $model instanceof Student) {
            return [];
        }

        return $model->orientadores()
            ->get()
            ->map(fn ($advisor) => $advisor->getAttributes())
            ->all();
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function committeeMembersFor(array $subject): array
    {
        $model = $subject['model'];

        if (! $model instanceof Student) {
            return [];
        }

        $defenseIds = Defense::query()->where('alunoID', $model->id)->pluck('id')->all();
        $committeeIds = DB::table('committees')->whereIn('defesaID', $defenseIds)->pluck('id')->all();

        return CommitteeMember::query()
            ->whereIn('bancaID', $committeeIds)
            ->get()
            ->map(fn (CommitteeMember $member) => $member->getAttributes())
            ->all();
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,array<string,mixed>>
     */
    private function usersFor(array $subject): array
    {
        $model = $subject['model'];

        if ($model instanceof User) {
            return [$model->only(['id', 'name', 'email', 'codpes', 'created_at', 'updated_at'])];
        }

        if ($model instanceof Registration) {
            return User::query()
                ->where('email', $model->email)
                ->get()
                ->map(fn (User $user) => $user->only(['id', 'name', 'email', 'codpes', 'created_at', 'updated_at']))
                ->all();
        }

        return [];
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @return array<int,string>
     */
    private function identifiers(array $subject): array
    {
        $model = $subject['model'];

        $values = match (true) {
            $model instanceof Registration => [
                $model->email,
                $model->fullName,
                $model->phone,
                $model->passport,
                $model->rg,
            ],
            $model instanceof User => [$model->email, $model->name],
            $model instanceof Student => [$model->nome, (string) $model->codpes],
            default => [],
        };

        return array_values(array_filter(array_map(
            fn ($value) => is_string($value) ? trim($value) : null,
            $values
        ), fn ($value) => is_string($value) && mb_strlen($value) >= 4));
    }

    /**
     * @return array<string,mixed>
     */
    private function backupsHandling(): array
    {
        return [
            'in_scope' => true,
            'retention_days' => (int) config('privacy.entities.backups.retention_days', 7),
            'handling' => config('privacy.dsar.backup_handling'),
            'physical_deletion' => false,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function googleHandling(): array
    {
        return [
            'in_scope' => true,
            'present' => $this->retention->googleCalendarPresent(),
            'retired' => true,
            'notes' => 'Integração Google Calendar descontinuada pela INV-005; tabela e colunas eliminadas.',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function handling(): array
    {
        return [
            'backups' => $this->backupsHandling(),
            'google_calendar' => $this->googleHandling(),
            'logs' => 'Logs locais são higienizados; logs de infraestrutura seguem a retenção do driver documentada.',
        ];
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     */
    private function storeEvidence(array $payload, string $requestType, array $subject, ?string $providedPath): string
    {
        $relative = $providedPath ?: sprintf(
            'privacy/dsar/%s/%s-%s-%s-%s.json',
            now()->format('Y'),
            $requestType,
            $subject['type'],
            $subject['id'],
            now()->format('YmdHis')
        );

        $relative = ltrim($relative, '/');
        Storage::disk('local')->put(
            $relative,
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
        );

        return $relative;
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @param array<int,string> $scope
     * @param array<string,mixed> $details
     */
    private function audit(
        string $action,
        array $subject,
        string $operator,
        array $scope,
        array $details,
        string $evidencePath,
        int $requestId
    ): void {
        PrivacyAuditLog::create([
            'data_subject_request_id' => $requestId,
            'action' => $action,
            'entity' => 'dsar',
            'subject_type' => $subject['type'],
            'subject_id' => (string) $subject['id'],
            'operator' => $operator,
            'result' => 'success',
            'scope' => array_values($scope),
            'details' => $details,
            'evidence_path' => $evidencePath,
            'occurred_at' => now(),
        ]);
    }

    /**
     * @param array{type:string,id:int,model:Model} $subject
     * @param array<string,mixed>|null $export
     * @param array<string,mixed>|null $result
     * @return array<string,mixed>
     */
    private function result(
        array $subject,
        string $requestType,
        $receivedAt,
        $dueAt,
        ?array $export,
        ?DataSubjectRequest $request,
        ?string $evidencePath,
        bool $dryRun,
        ?array $result = null
    ): array {
        return [
            'subject' => ['type' => $subject['type'], 'id' => $subject['id']],
            'request_type' => $requestType,
            'dry_run' => $dryRun,
            'received_at' => $receivedAt,
            'due_at' => $dueAt,
            'sla_days' => (int) config('privacy.dsar.sla_days'),
            'scope' => $export !== null ? array_keys($export['scope']) : config('privacy.dsar.scope'),
            'export' => $export,
            'result' => $result,
            'request' => $request,
            'evidence_path' => $evidencePath,
        ];
    }
}
