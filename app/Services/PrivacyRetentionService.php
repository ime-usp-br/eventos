<?php

namespace App\Services;

use App\Models\Advisor;
use App\Models\Attachment;
use App\Models\Defense;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Student;
use App\Models\User;
use App\Services\Privacy\PrivacyDatabaseAdapter;
use App\Services\Privacy\PrivacyLogAdapter;
use App\Services\Privacy\PrivacyQueueAdapter;
use App\Services\Privacy\PrivacyStorageAdapter;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class PrivacyRetentionService
{
    private const ANONYMIZED_NAME = 'Anonimizado';

    private const ANONYMIZED_SEX = 'I';

    private const ANONYMIZED_TEXT = '[anonimizado por política de retenção]';

    public function __construct(
        private PrivacyDatabaseAdapter $db,
        private PrivacyStorageAdapter $storage,
        private PrivacyLogAdapter $logs,
        private PrivacyQueueAdapter $queues,
    ) {
    }

    /**
     * Expurga inscrições vencidas e higieniza payloads de fila que as referenciem.
     *
     * @return array{entity:string,processed:int,skipped:int,queues:int}
     */
    public function purgeRegistrations(bool $dryRun = false): array
    {
        $policy = $this->policy('registrations');
        $days = (int) ($policy['retention_days'] ?? 0);

        $eligible = [];
        $skipped = 0;

        $this->db->chunkRegistrationsWithEvent(500, function ($registrations) use (&$eligible, &$skipped, $days): void {
            foreach ($registrations as $registration) {
                $event = $registration->evento;

                if (! $event) {
                    $skipped++;

                    continue;
                }

                $anchor = $this->eventAnchor($event);

                if ($anchor === null) {
                    $skipped++;

                    continue;
                }

                if ($this->isExpired($anchor, $days)) {
                    $eligible[$registration->id] = $registration->email;
                }
            }
        });

        $queues = $this->scrubQueuesContaining(array_values(array_unique($eligible)), $dryRun);

        if (! $dryRun && $eligible !== []) {
            $this->db->deleteRegistrationsByIds(array_map('intval', array_keys($eligible)));
        }

        $result = [
            'entity' => 'registrations',
            'processed' => count($eligible),
            'skipped' => $skipped,
            'queues' => $queues,
        ];

        if (! $dryRun) {
            $this->audit('purge', 'registrations', $result, __('Remoção de inscrições vencidas pela política de retenção.'));
        }

        return $result;
    }

    /**
     * Expurga anexos vencidos, removendo a linha e o arquivo do storage.
     *
     * @return array{entity:string,processed:int,skipped:int,files:int}
     */
    public function purgeAttachments(bool $dryRun = false): array
    {
        $policy = $this->policy('attachments');
        $days = (int) ($policy['retention_days'] ?? 0);

        $eligible = [];
        $skipped = 0;

        $this->db->chunkAttachmentsWithEvent(500, function ($attachments) use (&$eligible, &$skipped, $days): void {
            foreach ($attachments as $attachment) {
                $event = $attachment->evento;

                if (! $event) {
                    $skipped++;

                    continue;
                }

                $anchor = $this->eventAnchor($event);

                if ($anchor === null) {
                    $skipped++;

                    continue;
                }

                if ($this->isExpired($anchor, $days)) {
                    $eligible[$attachment->id] = $attachment->caminhoArquivo;
                }
            }
        });

        $files = 0;

        if (! $dryRun) {
            foreach ($eligible as $id => $path) {
                if (is_string($path) && $path !== '') {
                    $this->storage->delete($path);
                    $files++;
                }

                $this->db->deleteAttachmentById((int) $id);
            }
        }

        $result = [
            'entity' => 'attachments',
            'processed' => count($eligible),
            'skipped' => $skipped,
            'files' => $dryRun ? count(array_filter($eligible)) : $files,
        ];

        if (! $dryRun) {
            $this->audit('purge', 'attachments', $result, __('Expurgo de anexos vencidos, incluindo o arquivo do storage.'));
        }

        return $result;
    }

    /**
     * Anonimiza de forma irreversível as entidades de dados acadêmicos e usuários.
     *
     * @return array<string,array{processed:int,skipped:int}>
     */
    public function anonymizeAcademicData(bool $dryRun = false): array
    {
        $entities = ['events', 'defenses', 'theses', 'students', 'advisors', 'committee_members', 'users'];
        $results = [];

        foreach ($entities as $entity) {
            $policy = $this->policy($entity);

            if (($policy['action'] ?? null) !== 'anonymize') {
                $results[$entity] = ['processed' => 0, 'skipped' => 0];

                continue;
            }

            $results[$entity] = $this->anonymizeEntityByRetention($entity, (int) ($policy['retention_days'] ?? 0), $dryRun);

            if (! $dryRun) {
                $this->audit(
                    'anonymize',
                    $entity,
                    $results[$entity],
                    __('Anonimização irreversível pela política de retenção.')
                );
            }
        }

        return $results;
    }

    /**
     * Remoção de uma inscrição com seus dependentes de fila/log e arquivos vinculados ao titular.
     *
     * @return array{queues:int,logs:array,attachments:int,files:int}
     */
    public function deleteRegistration(
        Registration $registration,
        bool $dryRun = false,
        string $operator = 'system',
        ?int $requestId = null,
        string $action = 'delete'
    ): array {
        $needles = $this->identifierNeedles([
            $registration->email,
            $registration->fullName,
            $registration->phone,
            $registration->passport,
            $registration->rg,
        ]);
        $queues = $this->scrubQueuesContaining($needles, $dryRun);
        $logs = $this->redactLogsContaining($needles, $dryRun);
        $attachments = 0;
        $files = 0;

        if ($registration->eventoID) {
            $candidates = $this->db->attachmentsForEvent((int) $registration->eventoID);

            foreach ($candidates as $attachment) {
                if (! $this->attachmentMatches($attachment, $needles)) {
                    continue;
                }

                $attachments++;

                if (! $dryRun) {
                    if (is_string($attachment->caminhoArquivo) && $attachment->caminhoArquivo !== '') {
                        $this->storage->delete($attachment->caminhoArquivo);
                        $files++;
                    }

                    $this->db->deleteModel($attachment);
                } else {
                    $files++;
                }
            }
        }

        if (! $dryRun) {
            $this->db->deleteModel($registration);

            $this->audit(
                $action,
                'registrations',
                compact('queues', 'logs', 'attachments', 'files'),
                __('Exclusão de inscrição e higienização dos dependentes.'),
                'registration',
                (string) $registration->id,
                $operator,
                $requestId
            );
        }

        return compact('queues', 'logs', 'attachments', 'files');
    }

    /**
     * Anonimização de uma inscrição sem destruir a linha, para pedidos de anonimização.
     *
     * @return array{queues:int,logs:array,attachments:int,files:int}
     */
    public function anonymizeRegistration(
        Registration $registration,
        bool $dryRun = false,
        string $operator = 'system',
        ?int $requestId = null,
        string $action = 'anonymize'
    ): array {
        $needles = $this->identifierNeedles([
            $registration->email,
            $registration->fullName,
            $registration->phone,
            $registration->passport,
            $registration->rg,
        ]);
        $queues = $this->scrubQueuesContaining($needles, $dryRun);
        $logs = $this->redactLogsContaining($needles, $dryRun);
        $attachments = 0;
        $files = 0;

        if ($registration->eventoID) {
            $candidates = $this->db->attachmentsForEvent((int) $registration->eventoID);

            foreach ($candidates as $attachment) {
                if (! $this->attachmentMatches($attachment, $needles)) {
                    continue;
                }

                $attachments++;

                if (! $dryRun) {
                    if (is_string($attachment->caminhoArquivo) && $attachment->caminhoArquivo !== '') {
                        $this->storage->delete($attachment->caminhoArquivo);
                        $files++;
                    }

                    $this->db->deleteModel($attachment);
                } else {
                    $files++;
                }
            }
        }

        if (! $dryRun) {
            $registration->forceFill($this->anonymizedRegistrationAttributes($registration));

            $this->db->saveModel($registration);

            $this->audit(
                $action,
                'registrations',
                compact('queues', 'logs', 'attachments', 'files'),
                __('Anonimização irreversível de inscrição.'),
                'registration',
                (string) $registration->id,
                $operator,
                $requestId
            );
        }

        return compact('queues', 'logs', 'attachments', 'files');
    }

    /**
     * Reúne os elementos que a exclusão de evento precisa anonimizar e os
     * efeitos externos que serão conciliados somente depois do commit.
     *
     * @return array{
     *     event_id:int,
     *     registrations:\Illuminate\Database\Eloquent\Collection<int,Registration>,
     *     attachments:\Illuminate\Database\Eloquent\Collection<int,Attachment>,
     *     paths:array<int,string>,
     *     log_files:array<int,string>,
     *     needles:array<int,string>
     * }
     */
    public function eventDeletionContext(Event $event): array
    {
        $registrations = $event->inscritos()->get();
        $attachments = $event->anexos()->get();
        $needles = [];

        foreach ($registrations as $registration) {
            $needles = $this->mergeNeedles($needles, $this->registrationNeedles($registration));
        }

        $paths = [];

        foreach ($attachments as $attachment) {
            if (is_string($attachment->caminhoArquivo) && $attachment->caminhoArquivo !== '') {
                $paths[] = $attachment->caminhoArquivo;
            }
        }

        return [
            'event_id' => (int) $event->getKey(),
            'registrations' => $registrations,
            'attachments' => $attachments,
            'paths' => array_values(array_unique($paths)),
            'log_files' => $this->logFilesContaining($needles),
            'needles' => $needles,
        ];
    }

    /**
     * Acumula contextos de exclusão reavaliados dentro da transação, mantendo a
     * trilha pós-commit sobre as linhas e arquivos que apareceram no intervalo.
     *
     * @param array<string,mixed> $base
     * @param array<string,mixed> $extra
     * @return array<string,mixed>
     */
    public function mergeEventDeletionContext(array $base, array $extra): array
    {
        $registrations = $base['registrations'];
        $attachments = $base['attachments'];

        foreach ($extra['registrations'] as $registration) {
            $registrations->put($registration->getKey(), $registration);
        }

        foreach ($extra['attachments'] as $attachment) {
            $attachments->put($attachment->getKey(), $attachment);
        }

        return [
            'event_id' => (int) ($base['event_id'] ?? $extra['event_id']),
            'registrations' => $registrations,
            'attachments' => $attachments,
            'paths' => array_values(array_unique(array_merge($base['paths'], $extra['paths']))),
            'log_files' => array_values(array_unique(array_merge($base['log_files'], $extra['log_files']))),
            'needles' => $this->mergeNeedles($base['needles'], $extra['needles']),
        ];
    }

    /**
     * Indica se ainda existem inscrições ou anexos vinculados ao evento.
     */
    public function eventHasPersonalData(Event $event): bool
    {
        return $event->inscritos()->exists() || $event->anexos()->exists();
    }

    /**
     * Anonimiza apenas o estado de banco das inscrições do evento, desvinculando
     * as linhas antes da remoção do evento. Efeitos externos ficam fora da
     * transação e são conciliados por finalizeEventDeletion().
     *
     * @return array{registrations:int}
     */
    public function anonymizeEventRegistrations(Event $event, string $operator = 'system'): array
    {
        $registrations = $event->inscritos()->get();

        foreach ($registrations as $registration) {
            $registration->forceFill($this->anonymizedRegistrationAttributes($registration) + [
                'eventoID' => null,
            ]);

            $this->db->saveModel($registration);

            $this->audit(
                'anonymize',
                'registrations',
                ['event_id' => (int) $event->getKey()],
                __('Anonimização irreversível de inscrição por exclusão do evento.'),
                'registration',
                (string) $registration->id,
                $operator
            );
        }

        return ['registrations' => $registrations->count()];
    }

    /**
     * Remove as linhas de anexo dentro da transação. Os arquivos permanecem no
     * disco e na quarentena até a conclusão do commit.
     */
    public function deleteEventAttachmentRecords(Event $event): int
    {
        $attachments = $event->anexos()->get();

        foreach ($attachments as $attachment) {
            $this->db->deleteModel($attachment);
        }

        return $attachments->count();
    }

    /**
     * Efeitos externos pós-commit da exclusão de evento: descarte definitivo dos
     * arquivos, redação de logs e limpeza de payloads de fila.
     *
     * @param array<string,mixed> $context
     * @return array{files:int,queues:int,logs:array}
     */
    public function finalizeEventDeletion(array $context, string $operator = 'system'): array
    {
        $files = 0;

        foreach ($context['attachments'] as $attachment) {
            $path = $attachment->caminhoArquivo;

            if (! is_string($path) || $path === '') {
                continue;
            }

            if ($this->storage->delete($path)) {
                $files++;
            }
        }

        $logs = $this->redactLogsContaining($context['needles']);
        $queues = $this->scrubQueuesContaining($context['needles']);

        $this->audit(
            'delete',
            'events',
            [
                'event_id' => (int) $context['event_id'],
                'registrations' => $context['registrations']->count(),
                'attachments' => $context['attachments']->count(),
                'files' => $files,
                'queues' => $queues,
                'logs' => $logs,
            ],
            __('Exclusão de evento com anonimização prévia das inscrições.'),
            'event',
            (string) $context['event_id'],
            $operator
        );

        return compact('files', 'queues', 'logs');
    }

    /**
     * @return array<string,string|null>
     */
    private function anonymizedRegistrationAttributes(Registration $registration): array
    {
        return [
            'fullName' => self::ANONYMIZED_NAME,
            'nickname' => self::ANONYMIZED_NAME,
            'email' => 'anonimizado+'.$registration->id.'@anonimizado.local',
            'passport' => null,
            'rg' => null,
            'phone' => '0000000000',
            'affiliation' => self::ANONYMIZED_NAME,
            'position' => self::ANONYMIZED_NAME,
            'department' => self::ANONYMIZED_NAME,
            'cep' => '00000000',
            'address' => self::ANONYMIZED_NAME,
            'city' => self::ANONYMIZED_NAME,
            'state' => 'NI',
            'country' => 'NI',
        ];
    }

    /**
     * @return array<int,string>
     */
    private function registrationNeedles(Registration $registration): array
    {
        return $this->identifierNeedles([
            $registration->email,
            $registration->fullName,
            $registration->phone,
            $registration->passport,
            $registration->rg,
        ]);
    }

    /**
     * @param array<int,string> $base
     * @param array<int,string> $extra
     * @return array<int,string>
     */
    private function mergeNeedles(array $base, array $extra): array
    {
        return array_values(array_unique(array_merge($base, $extra)));
    }

    /**
     * @param array<int,string> $needles
     * @return array<int,string>
     */
    private function logFilesContaining(array $needles): array
    {
        if ($needles === []) {
            return [];
        }

        $matches = [];

        foreach (glob(storage_path('logs').'/*.log') ?: [] as $file) {
            $contents = @file_get_contents($file);

            if ($contents === false) {
                continue;
            }

            foreach ($needles as $needle) {
                if ($needle !== '' && mb_stripos($contents, $needle) !== false) {
                    $matches[] = $file;

                    break;
                }
            }
        }

        return $matches;
    }

    /**
     * @return array{files:int}
     */
    public function deleteAttachment(
        Attachment $attachment,
        bool $dryRun = false,
        string $operator = 'system',
        ?int $requestId = null,
        string $action = 'delete'
    ): array {
        $files = 0;

        if (! $dryRun) {
            if (is_string($attachment->caminhoArquivo) && $attachment->caminhoArquivo !== '') {
                $this->storage->delete($attachment->caminhoArquivo);
                $files++;
            }

            $this->db->deleteModel($attachment);

            $this->audit(
                $action,
                'attachments',
                compact('files'),
                __('Exclusão de anexo, incluindo o arquivo do storage.'),
                'attachment',
                (string) $attachment->id,
                $operator,
                $requestId
            );
        }

        return compact('files');
    }

    /**
     * Higieniza filas/logs, trata as inscrições e anexos vinculados ao e-mail do
     * titular e anonimiza a conta, registrando tudo na trilha de auditoria.
     *
     * É a base comum do caminho DSAR e do caminho HTTP de exclusão de usuário,
     * garantindo que a exclusão não deixe dependentes órfãos com PII.
     *
     * @return array{queues:int,logs:array,registrations:int,attachments:int,files:int,users:int}
     */
    public function processUserDataRequest(
        User $user,
        string $requestType = 'anonymization',
        bool $dryRun = false,
        string $operator = 'system',
        ?int $requestId = null,
        string $userAction = 'anonymize',
        string $registrationAction = 'anonymize'
    ): array {
        $email = trim((string) $user->email);
        $needles = $this->identifierNeedles([$user->email, $user->name]);

        $registrations = $email === ''
            ? collect()
            : $this->db->registrationsByEmail($email);

        $queues = $this->scrubQueuesContaining($needles, $dryRun);
        $logs = $this->redactLogsContaining($needles, $dryRun);

        $registrationCount = 0;
        $attachments = 0;
        $files = 0;

        foreach ($registrations as $registration) {
            $registrationCount++;

            $detail = $requestType === 'deletion'
                ? $this->deleteRegistration($registration, $dryRun, $operator, $requestId, $registrationAction)
                : $this->anonymizeRegistration($registration, $dryRun, $operator, $requestId, $registrationAction);

            $attachments += $detail['attachments'];
            $files += $detail['files'];
            $queues += $detail['queues'];
            $logs = $this->mergeLogCounts($logs, $detail['logs']);
        }

        if (! $dryRun) {
            $this->applyAnonymization('users', $user);

            $this->audit(
                $userAction,
                'users',
                [
                    'queues' => $queues,
                    'logs' => $logs,
                    'registrations' => $registrationCount,
                    'attachments' => $attachments,
                    'files' => $files,
                    'users' => 1,
                ],
                __('Anonimização de usuário e higienização dos dependentes vinculados ao titular.'),
                'user',
                (string) $user->id,
                $operator,
                $requestId
            );
        }

        return [
            'queues' => $queues,
            'logs' => $logs,
            'registrations' => $registrationCount,
            'attachments' => $attachments,
            'files' => $files,
            'users' => $dryRun ? 0 : 1,
        ];
    }

    /**
     * Anonimização da cadeia acadêmica de um discente (defesas, trabalhos, bancas e orientadores).
     *
     * @return array<string,int>
     */
    public function anonymizeStudentChain(
        Student $student,
        bool $dryRun = false,
        string $operator = 'system',
        ?int $requestId = null,
        string $action = 'anonymize'
    ): array {
        $defenses = $this->db->defensesForStudent((int) $student->id);
        $theses = $this->db->thesesForStudent((int) $student->id);
        $committees = $this->db->committeeIdsForDefenses($defenses->pluck('id')->all());
        $members = $this->db->committeeMembersForCommittees($committees);
        $advisors = $this->db->advisorsForStudent($student);

        $counts = [
            'students' => 1,
            'defenses' => $defenses->count(),
            'theses' => $theses->count(),
            'committee_members' => $members->count(),
            'advisors' => $advisors->count(),
        ];

        if (! $dryRun) {
            $this->applyAnonymization('students', $student);

            foreach ($defenses as $defense) {
                $this->applyAnonymization('defenses', $defense);
            }

            foreach ($theses as $thesis) {
                $this->applyAnonymization('theses', $thesis);
            }

            foreach ($members as $member) {
                $this->applyAnonymization('committee_members', $member);
            }

            $student->markAdvisorLinksAnonymized();

            $this->audit(
                $action,
                'students',
                $counts,
                __('Anonimização da cadeia acadêmica do discente.'),
                'student',
                (string) $student->id,
                $operator,
                $requestId
            );
        }

        return $counts;
    }

    /**
     * @return array{files:int,touched:int,redacted:int}
     */
    public function redactLogsContaining(array $needles, bool $dryRun = false): array
    {
        return $this->logs->redact($this->identifierNeedles($needles), $dryRun);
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
     * @return array{files:int,matches:int}
     */
    public function scanLogsContaining(array $needles): array
    {
        return $this->logs->scan($this->identifierNeedles($needles));
    }

    /**
     * Remove jobs e jobs falhos cujo payload contenha algum dos identificadores.
     *
     * @return int quantidade de payloads afetados
     */
    public function scrubQueuesContaining(array $needles, bool $dryRun = false): int
    {
        return $this->queues->scrub($this->identifierNeedles($needles), $dryRun);
    }

    /**
     * @return array{files:int,matches:int}
     */
    public function queueMatches(array $needles): array
    {
        return ['files' => 0, 'matches' => $this->queues->matches($this->identifierNeedles($needles))];
    }

    public function googleCalendarPresent(): bool
    {
        return $this->db->hasTable('google_calendars');
    }

    /**
     * @return array{processed:int,skipped:int}
     */
    private function anonymizeEntityByRetention(string $entity, int $days, bool $dryRun): array
    {
        $processed = 0;
        $skipped = 0;

        $this->db->chunkAnonymizable($entity, 500, function ($models) use ($entity, $days, $dryRun, &$processed, &$skipped): void {
            foreach ($models as $model) {
                if ($entity === 'users' && $this->userHasActiveAccess($model)) {
                    $skipped++;

                    continue;
                }

                $anchor = $this->anchorFor($entity, $model);

                if ($anchor === null) {
                    $skipped++;

                    continue;
                }

                if (! $this->isExpired($anchor, $days)) {
                    continue;
                }

                if (! $dryRun) {
                    $this->applyAnonymization($entity, $model);
                }

                $processed++;
            }
        });

        return compact('processed', 'skipped');
    }

    private function anchorFor(string $entity, Model $model): ?Carbon
    {
        return match ($entity) {
            'events' => $this->eventAnchor($model),
            'defenses' => $this->parseDate($model->getRawOriginal('data')) ?? $this->carbon($model->created_at),
            'theses' => $this->defenseAnchor($this->db->findDefense($model->defesaID === null ? null : (int) $model->defesaID)),
            'students' => $this->latestDefenseAnchor($model->defesas) ?? $this->carbon($model->created_at),
            'advisors' => $this->advisorAnchor($model),
            'committee_members' => $this->defenseAnchor($model->banca?->defesa) ?? $this->carbon($model->created_at),
            'users' => $this->carbon($model->updated_at),
            default => null,
        };
    }

    private function advisorAnchor(Advisor $advisor): ?Carbon
    {
        $dates = [];

        foreach ($advisor->orientandos as $student) {
            foreach ($student->defesas as $defense) {
                $dates[] = $defense->getRawOriginal('data');
            }
        }

        return $this->latestDate($dates) ?? $this->carbon($advisor->created_at);
    }

    /**
     * @param iterable<int,Model> $defenses
     */
    private function latestDefenseAnchor(iterable $defenses): ?Carbon
    {
        $dates = [];

        foreach ($defenses as $defense) {
            $dates[] = $defense->getRawOriginal('data');
        }

        return $this->latestDate($dates);
    }

    private function defenseAnchor(?Defense $defense): ?Carbon
    {
        if (! $defense) {
            return null;
        }

        return $this->parseDate($defense->getRawOriginal('data')) ?? $this->carbon($defense->created_at);
    }

    private function eventAnchor(Event $event): ?Carbon
    {
        $rawFinal = $event->getRawOriginal('dataFinal');
        $rawInitial = $event->getRawOriginal('dataInicial');

        return $this->parseDate($rawFinal) ?? $this->parseDate($rawInitial);
    }

    /**
     * @param array<int,string|null> $dates
     */
    private function latestDate(array $dates): ?Carbon
    {
        $latest = null;

        foreach ($dates as $date) {
            $parsed = $this->parseDate($date);

            if ($parsed !== null && ($latest === null || $parsed->greaterThan($latest))) {
                $latest = $parsed;
            }
        }

        return $latest;
    }

    private function applyAnonymization(string $entity, Model $model): void
    {
        switch ($entity) {
            case 'events':
                $this->db->saveModel($model->forceFill([
                    'nomeOrganizador' => self::ANONYMIZED_NAME,
                    'descricao' => self::ANONYMIZED_TEXT,
                ]));

                break;

            case 'defenses':
                $this->db->saveModel($model->forceFill(['link' => null]));

                break;

            case 'theses':
                $this->db->saveModel($model->forceFill([
                    'resumo' => self::ANONYMIZED_TEXT,
                    'abstract' => self::ANONYMIZED_TEXT,
                    'palavrasChave' => null,
                    'keyWords' => null,
                ]));

                break;

            case 'students':
                $this->db->saveModel($model->forceFill([
                    'nome' => self::ANONYMIZED_NAME,
                    'codpes' => 0,
                    'sexo' => self::ANONYMIZED_SEX,
                ]));

                break;

            case 'advisors':
                $this->db->saveModel($model->forceFill([
                    'nome' => self::ANONYMIZED_NAME,
                    'codpes' => 0,
                    'sexo' => self::ANONYMIZED_SEX,
                ]));

                break;

            case 'committee_members':
                $this->db->saveModel($model->forceFill([
                    'nome' => self::ANONYMIZED_NAME,
                    'codpes' => 0,
                    'sexo' => self::ANONYMIZED_SEX,
                ]));

                break;

            case 'users':
                $this->anonymizeUserRecord($model);

                break;
        }
    }

    private function anonymizeUserRecord(User $user): void
    {
        $this->db->deletePersonalAccessTokens($user);
        $this->db->deleteUserAccessLinks($user);

        $this->db->saveModel($user->forceFill([
            'name' => self::ANONYMIZED_NAME,
            'email' => 'anonimizado+'.$user->id.'@anonimizado.local',
            'codpes' => 0,
            'password' => bcrypt(Str::random(40)),
            'remember_token' => null,
            'email_verified_at' => null,
        ]));
    }

    private function userHasActiveAccess(User $user): bool
    {
        return $this->db->userHasAccessLinks($user);
    }

    /**
     * @param array<int,string|null> $values
     * @return array<int,string>
     */
    private function identifierNeedles(array $values): array
    {
        $needles = [];

        foreach ($values as $value) {
            if (! is_string($value)) {
                continue;
            }

            $value = trim($value);

            if (mb_strlen($value) >= 4) {
                $needles[] = $value;
            }
        }

        return array_values(array_unique($needles));
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (mb_stripos($haystack, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    private function attachmentMatches(Attachment $attachment, array $needles): bool
    {
        return $this->containsAny((string) $attachment->nome, $needles)
            || $this->containsAny((string) $attachment->caminhoArquivo, $needles);
    }

    private function isExpired(?Carbon $anchor, int $days): bool
    {
        if ($anchor === null) {
            return false;
        }

        return $anchor->copy()->addDays(max(0, $days))->lessThanOrEqualTo(now());
    }

    private function policy(string $entity): array
    {
        return (array) config("privacy.entities.{$entity}", []);
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        $value = trim((string) $value);

        foreach (['Y-m-d H:i:s', 'Y-m-d', 'd/m/Y H:i:s', 'd/m/Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $value);

                if ($parsed !== false) {
                    return $parsed;
                }
            } catch (Throwable) {
                // tenta o próximo formato
            }
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function carbon(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::instance($value instanceof DateTimeInterface ? $value : Carbon::parse((string) $value));
        } catch (Throwable) {
            return null;
        }
    }

    private function audit(
        string $action,
        ?string $entity,
        array $details,
        string $note,
        ?string $subjectType = null,
        ?string $subjectId = null,
        string $operator = 'system',
        ?int $requestId = null,
        ?string $evidencePath = null
    ): void {
        if (! $this->db->hasTable('privacy_audit_logs')) {
            return;
        }

        $this->db->createAuditLog([
            'data_subject_request_id' => $requestId,
            'action' => $action,
            'entity' => $entity,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'operator' => $operator,
            'result' => 'success',
            'scope' => $entity ? [$entity] : [],
            'details' => array_merge($details, ['note' => $note]),
            'evidence_path' => $evidencePath,
            'occurred_at' => now(),
        ]);
    }
}
