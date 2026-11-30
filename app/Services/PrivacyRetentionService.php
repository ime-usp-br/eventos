<?php

namespace App\Services;

use App\Models\Advisor;
use App\Models\Attachment;
use App\Models\CommitteeMember;
use App\Models\Defense;
use App\Models\Event;
use App\Models\PrivacyAuditLog;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PrivacyRetentionService
{
    private const ANONYMIZED_NAME = 'Anonimizado';

    private const ANONYMIZED_SEX = 'I';

    private const ANONYMIZED_TEXT = '[anonimizado por política de retenção]';

    private const LOG_REDACTION = '[REDACTED]';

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

        Registration::query()
            ->with('evento')
            ->chunkById(500, function ($registrations) use (&$eligible, &$skipped, $days): void {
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
            Registration::query()->whereIn('id', array_keys($eligible))->delete();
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

        Attachment::query()
            ->with('evento')
            ->chunkById(500, function ($attachments) use (&$eligible, &$skipped, $days): void {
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
                    Storage::disk('local')->delete($path);
                    $files++;
                }

                Attachment::query()->whereKey($id)->delete();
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
            $candidates = Attachment::query()->where('eventoID', $registration->eventoID)->get();

            foreach ($candidates as $attachment) {
                if (! $this->attachmentMatches($attachment, $needles)) {
                    continue;
                }

                $attachments++;

                if (! $dryRun) {
                    if (is_string($attachment->caminhoArquivo) && $attachment->caminhoArquivo !== '') {
                        Storage::disk('local')->delete($attachment->caminhoArquivo);
                        $files++;
                    }

                    $attachment->delete();
                } else {
                    $files++;
                }
            }
        }

        if (! $dryRun) {
            $registration->delete();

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
            $candidates = Attachment::query()->where('eventoID', $registration->eventoID)->get();

            foreach ($candidates as $attachment) {
                if (! $this->attachmentMatches($attachment, $needles)) {
                    continue;
                }

                $attachments++;

                if (! $dryRun) {
                    if (is_string($attachment->caminhoArquivo) && $attachment->caminhoArquivo !== '') {
                        Storage::disk('local')->delete($attachment->caminhoArquivo);
                        $files++;
                    }

                    $attachment->delete();
                } else {
                    $files++;
                }
            }
        }

        if (! $dryRun) {
            $registration->forceFill([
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
            ])->save();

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
                Storage::disk('local')->delete($attachment->caminhoArquivo);
                $files++;
            }

            $attachment->delete();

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
            : Registration::query()->where('email', $email)->get();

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
        $defenses = Defense::query()->where('alunoID', $student->id)->get();
        $theses = Thesis::query()->where('alunoID', $student->id)->get();
        $committees = DB::table('committees')
            ->whereIn('defesaID', $defenses->pluck('id')->all())
            ->pluck('id');
        $members = CommitteeMember::query()->whereIn('bancaID', $committees->all())->get();
        $advisors = $student->orientadores()->get();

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

            foreach ($advisors as $advisor) {
                $this->applyAnonymization('advisors', $advisor);
            }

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
        $needles = $this->identifierNeedles($needles);
        $files = glob(storage_path('logs/*.log')) ?: [];
        $redacted = 0;
        $touched = 0;

        foreach ($files as $file) {
            $contents = @file_get_contents($file);

            if ($contents === false) {
                continue;
            }

            $lines = preg_split('/\r\n|\r|\n/', $contents) ?: [];
            $changed = false;

            foreach ($lines as &$line) {
                foreach ($needles as $needle) {
                    if (mb_stripos($line, $needle) === false) {
                        continue;
                    }

                    $line = preg_replace('/'.preg_quote($needle, '/').'/iu', self::LOG_REDACTION, $line) ?? $line;
                    $changed = true;
                    $redacted++;

                    break;
                }
            }
            unset($line);

            if ($changed) {
                $touched++;

                if (! $dryRun) {
                    $this->rewriteLogFile($file, $lines);
                }
            }
        }

        return ['files' => count($files), 'touched' => $touched, 'redacted' => $redacted];
    }

    /**
     * Reescreve o arquivo de log via arquivo temporário + rename atômico,
     * evitando corromper o arquivo caso o processo seja interrompido.
     *
     * @param array<int,string> $lines
     */
    private function rewriteLogFile(string $file, array $lines): void
    {
        $payload = implode(PHP_EOL, $lines);
        $temporary = $file.'.'.getmypid().'.tmp';

        if (@file_put_contents($temporary, $payload, LOCK_EX) === false) {
            @file_put_contents($file, $payload, LOCK_EX);

            return;
        }

        if (! @rename($temporary, $file)) {
            @file_put_contents($file, $payload, LOCK_EX);
            @unlink($temporary);
        }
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
        $needles = $this->identifierNeedles($needles);
        $files = glob(storage_path('logs/*.log')) ?: [];
        $matches = 0;

        foreach ($files as $file) {
            $contents = @file_get_contents($file);

            if ($contents === false) {
                continue;
            }

            foreach ($needles as $needle) {
                $matches += substr_count(mb_strtolower($contents), mb_strtolower($needle));
            }
        }

        return ['files' => count($files), 'matches' => $matches];
    }

    /**
     * Remove jobs e jobs falhos cujo payload contenha algum dos identificadores.
     *
     * @return int quantidade de payloads afetados
     */
    public function scrubQueuesContaining(array $needles, bool $dryRun = false): int
    {
        $needles = $this->identifierNeedles($needles);
        $count = $this->scrubQueueTable('jobs', $needles, $dryRun);

        return $count + $this->scrubQueueTable('failed_jobs', $needles, $dryRun);
    }

    /**
     * @return array{files:int,matches:int}
     */
    public function queueMatches(array $needles): array
    {
        $needles = $this->identifierNeedles($needles);
        $count = $this->scrubQueueTable('jobs', $needles, true);

        return ['files' => 0, 'matches' => $count + $this->scrubQueueTable('failed_jobs', $needles, true)];
    }

    public function googleCalendarPresent(): bool
    {
        return Schema::hasTable('google_calendars');
    }

    /**
     * @return array{processed:int,skipped:int}
     */
    private function anonymizeEntityByRetention(string $entity, int $days, bool $dryRun): array
    {
        $processed = 0;
        $skipped = 0;

        $this->anonymizableQuery($entity)->chunkById(500, function ($models) use ($entity, $days, $dryRun, &$processed, &$skipped): void {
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

    private function anonymizableQuery(string $entity)
    {
        return match ($entity) {
            'events' => Event::query(),
            'defenses' => Defense::query(),
            'theses' => Thesis::query(),
            'students' => Student::query()->with('defesas'),
            'advisors' => Advisor::query()->with('orientandos.defesas'),
            'committee_members' => CommitteeMember::query()->with('banca.defesa'),
            'users' => User::query(),
            default => throw new \InvalidArgumentException("Entidade de anonimização desconhecida: {$entity}"),
        };
    }

    private function anchorFor(string $entity, Model $model): ?Carbon
    {
        return match ($entity) {
            'events' => $this->eventAnchor($model),
            'defenses' => $this->parseDate($model->getRawOriginal('data')) ?? $this->carbon($model->created_at),
            'theses' => $this->defenseAnchor(Defense::query()->find($model->defesaID)),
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
                $model->forceFill([
                    'nomeOrganizador' => self::ANONYMIZED_NAME,
                    'descricao' => self::ANONYMIZED_TEXT,
                ])->save();

                break;

            case 'defenses':
                $model->forceFill(['link' => null])->save();

                break;

            case 'theses':
                $model->forceFill([
                    'resumo' => self::ANONYMIZED_TEXT,
                    'abstract' => self::ANONYMIZED_TEXT,
                    'palavrasChave' => null,
                    'keyWords' => null,
                ])->save();

                break;

            case 'students':
                $model->forceFill([
                    'nome' => self::ANONYMIZED_NAME,
                    'codpes' => 0,
                    'sexo' => self::ANONYMIZED_SEX,
                ])->save();

                break;

            case 'advisors':
                $model->forceFill([
                    'nome' => self::ANONYMIZED_NAME,
                    'codpes' => 0,
                    'sexo' => self::ANONYMIZED_SEX,
                ])->save();

                break;

            case 'committee_members':
                $model->forceFill([
                    'nome' => self::ANONYMIZED_NAME,
                    'codpes' => 0,
                    'sexo' => self::ANONYMIZED_SEX,
                ])->save();

                break;

            case 'users':
                $this->anonymizeUserRecord($model);

                break;
        }
    }

    private function anonymizeUserRecord(User $user): void
    {
        DB::table('personal_access_tokens')
            ->where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->id)
            ->delete();

        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)
                    ->where('model_type', $user->getMorphClass())
                    ->where('model_id', $user->id)
                    ->delete();
            }
        }

        $user->forceFill([
            'name' => self::ANONYMIZED_NAME,
            'email' => 'anonimizado+'.$user->id.'@anonimizado.local',
            'codpes' => 0,
            'password' => bcrypt(Str::random(40)),
            'remember_token' => null,
            'email_verified_at' => null,
        ])->save();
    }

    private function userHasActiveAccess(User $user): bool
    {
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $exists = DB::table($table)
                ->where('model_type', $user->getMorphClass())
                ->where('model_id', $user->id)
                ->exists();

            if ($exists) {
                return true;
            }
        }

        return false;
    }

    private function scrubQueueTable(string $table, array $needles, bool $dryRun): int
    {
        if ($needles === [] || ! Schema::hasTable($table)) {
            return 0;
        }

        $count = 0;

        DB::table($table)
            ->select('id', 'payload')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($table, $needles, $dryRun, &$count): void {
                $ids = [];

                foreach ($rows as $row) {
                    if ($this->containsAny((string) $row->payload, $needles)) {
                        $ids[] = $row->id;
                        $count++;
                    }
                }

                if (! $dryRun && $ids !== []) {
                    DB::table($table)->whereIn('id', $ids)->delete();
                }
            });

        return $count;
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
        if (! Schema::hasTable('privacy_audit_logs')) {
            return;
        }

        PrivacyAuditLog::create([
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
