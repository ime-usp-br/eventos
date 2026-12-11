<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditDataIntegrity extends Command
{
    protected $signature = 'data:audit-integrity
        {--json : Emite o relatório em JSON para consumo por automação}';

    protected $description = 'Audita, somente para leitura, órfãos, duplicatas e datas temporais inválidas';

    /**
     * @var array<int, array{relation:string, child:string, column:string, parent:string}>
     */
    private array $relations = [
        ['relation' => 'events.cadastradorID', 'child' => 'events', 'column' => 'cadastradorID', 'parent' => 'users'],
        ['relation' => 'events.moderadorID', 'child' => 'events', 'column' => 'moderadorID', 'parent' => 'users'],
        ['relation' => 'events.localID', 'child' => 'events', 'column' => 'localID', 'parent' => 'locations'],
        ['relation' => 'events.idiomaID', 'child' => 'events', 'column' => 'idiomaID', 'parent' => 'languages'],
        ['relation' => 'events.modalidadeID', 'child' => 'events', 'column' => 'modalidadeID', 'parent' => 'modalities'],
        ['relation' => 'events.tipoID', 'child' => 'events', 'column' => 'tipoID', 'parent' => 'kinds'],
        ['relation' => 'defenses.alunoID', 'child' => 'defenses', 'column' => 'alunoID', 'parent' => 'students'],
        ['relation' => 'defenses.localID', 'child' => 'defenses', 'column' => 'localID', 'parent' => 'locations'],
        ['relation' => 'theses.defesaID', 'child' => 'theses', 'column' => 'defesaID', 'parent' => 'defenses'],
        ['relation' => 'committees.defesaID', 'child' => 'committees', 'column' => 'defesaID', 'parent' => 'defenses'],
        ['relation' => 'committee_members.bancaID', 'child' => 'committee_members', 'column' => 'bancaID', 'parent' => 'committees'],
        ['relation' => 'registrations.eventoID', 'child' => 'registrations', 'column' => 'eventoID', 'parent' => 'events'],
        ['relation' => 'attachments.eventoID', 'child' => 'attachments', 'column' => 'eventoID', 'parent' => 'events'],
        ['relation' => 'event_moderation_logs.eventoID', 'child' => 'event_moderation_logs', 'column' => 'eventoID', 'parent' => 'events'],
    ];

    /**
     * @var array<string, array<int, array{column:string, nullable:bool, kind:string}>>
     */
    private array $temporalColumns = [
        'events' => [
            ['column' => 'dataInicial', 'nullable' => false, 'kind' => 'date'],
            ['column' => 'dataFinal', 'nullable' => true, 'kind' => 'date'],
            ['column' => 'dataAprovacao', 'nullable' => true, 'kind' => 'date'],
            ['column' => 'dataInicioInscricoes', 'nullable' => true, 'kind' => 'datetime'],
            ['column' => 'dataFimInscricoes', 'nullable' => true, 'kind' => 'datetime'],
            ['column' => 'horarioInicial', 'nullable' => false, 'kind' => 'time'],
            ['column' => 'horarioFinal', 'nullable' => true, 'kind' => 'time'],
        ],
        'defenses' => [
            ['column' => 'data', 'nullable' => true, 'kind' => 'date'],
            ['column' => 'horario', 'nullable' => true, 'kind' => 'time'],
        ],
    ];

    public function handle(): int
    {
        $orphans = $this->auditOrphans();
        $duplicates = $this->auditDuplicates();
        $dates = $this->auditTemporalValues();

        $report = [
            'orphans' => $orphans,
            'duplicates' => $duplicates,
            'invalid_temporal' => $dates,
        ];

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->table(
            ['Verificação', 'Total'],
            array_merge(
                array_map(
                    static fn (array $row): array => [$row['relation'], $row['total']],
                    $orphans
                ),
                array_map(
                    static fn (array $row): array => ['duplicatas '.$row['relation'], $row['rows']],
                    $duplicates
                ),
                array_map(
                    static fn (array $row): array => ['temporal inválida '.$row['column'], $row['total']],
                    $dates
                )
            )
        );

        $this->info('Auditoria somente de leitura concluída; nenhum registro foi alterado.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{relation:string, total:int}>
     */
    private function auditOrphans(): array
    {
        $results = [];

        foreach ($this->relations as $relation) {
            if (! Schema::hasTable($relation['child']) || ! Schema::hasTable($relation['parent'])) {
                $results[] = ['relation' => $relation['relation'], 'total' => 0];

                continue;
            }

            $total = DB::table($relation['child'])
                ->whereNotNull($relation['column'])
                ->whereNotExists(function ($query) use ($relation): void {
                    $query->select(DB::raw(1))
                        ->from($relation['parent'])
                        ->whereColumn($relation['parent'].'.id', $relation['child'].'.'.$relation['column']);
                })
                ->count();

            $results[] = ['relation' => $relation['relation'], 'total' => $total];
        }

        return $results;
    }

    /**
     * @return array<int, array{relation:string, groups:int, rows:int}>
     */
    private function auditDuplicates(): array
    {
        $results = [];

        foreach ([
            ['relation' => 'theses.defesaID', 'table' => 'theses', 'column' => 'defesaID'],
            ['relation' => 'committees.defesaID', 'table' => 'committees', 'column' => 'defesaID'],
        ] as $check) {
            if (! Schema::hasTable($check['table'])) {
                $results[] = ['relation' => $check['relation'], 'groups' => 0, 'rows' => 0];

                continue;
            }

            $groups = DB::table($check['table'])
                ->select($check['column'], DB::raw('COUNT(*) as total'))
                ->whereNotNull($check['column'])
                ->groupBy($check['column'])
                ->havingRaw('COUNT(*) > 1')
                ->get();

            $results[] = [
                'relation' => $check['relation'],
                'groups' => $groups->count(),
                'rows' => (int) $groups->sum('total'),
            ];
        }

        if (Schema::hasTable('registrations')) {
            $groups = DB::table('registrations')
                ->select('eventoID', DB::raw("LOWER(TRIM(email)) as normalized_email"), DB::raw('COUNT(*) as total'))
                ->whereNotNull('eventoID')
                ->groupBy('eventoID', DB::raw("LOWER(TRIM(email))"))
                ->havingRaw('COUNT(*) > 1')
                ->get();

            $results[] = [
                'relation' => 'registrations.eventoID+email',
                'groups' => $groups->count(),
                'rows' => (int) $groups->sum('total'),
            ];
        }

        return $results;
    }

    /**
     * @return array<int, array{column:string, total:int, samples:array<int, string>}>
     */
    private function auditTemporalValues(): array
    {
        $results = [];

        foreach ($this->temporalColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $definition) {
                $column = $definition['column'];

                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                if ($this->isNativeTemporal($table, $column, $definition['kind'])) {
                    $results[] = ['column' => $table.'.'.$column, 'total' => 0, 'samples' => []];

                    continue;
                }

                $invalid = 0;
                $samples = [];

                DB::table($table)->select('id', $column)->orderBy('id')->chunk(500, function ($rows) use ($column, $definition, &$invalid, &$samples): void {
                    foreach ($rows as $row) {
                        $value = $row->{$column};

                        if ($value === null || trim((string) $value) === '') {
                            if (! $definition['nullable']) {
                                $invalid++;
                                $samples[] = 'id='.$row->id.': vazio';
                            }

                            continue;
                        }

                        $parsed = match ($definition['kind']) {
                            'date' => $this->parseDateValue((string) $value),
                            'time' => $this->parseTimeValue((string) $value),
                            default => $this->parseDateTimeValue((string) $value),
                        };

                        if ($parsed === null) {
                            $invalid++;

                            if (count($samples) < 5) {
                                $samples[] = 'id='.$row->id.': '.$value;
                            }
                        }
                    }
                });

                $results[] = ['column' => $table.'.'.$column, 'total' => $invalid, 'samples' => $samples];
            }
        }

        return $results;
    }

    private function isNativeTemporal(string $table, string $column, string $kind): bool
    {
        try {
            $type = strtolower((string) Schema::getColumnType($table, $column));
        } catch (Throwable) {
            return false;
        }

        return match ($kind) {
            'date' => in_array($type, ['date'], true),
            'time' => in_array($type, ['time'], true),
            default => in_array($type, ['datetime'], true),
        };
    }

    private function parseDateValue(string $value): ?string
    {
        $value = trim($value);

        foreach (['Y-m-d', 'd/m/Y', 'Y-m-d H:i:s', 'd/m/Y H:i:s', 'Y-m-d H:i', 'd/m/Y H:i'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = \DateTimeImmutable::getLastErrors();

            if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                continue;
            }

            if ($date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function parseDateTimeValue(string $value): ?string
    {
        $value = trim($value);

        foreach (['Y-m-d H:i:s', 'd/m/Y H:i:s', 'Y-m-d H:i', 'd/m/Y H:i', 'Y-m-d', 'd/m/Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = \DateTimeImmutable::getLastErrors();

            if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                continue;
            }

            if ($date->format($format) === $value) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        return null;
    }

    private function parseTimeValue(string $value): ?string
    {
        $value = trim($value);

        foreach (['H:i:s', 'H:i'] as $format) {
            $time = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = \DateTimeImmutable::getLastErrors();

            if ($time === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                continue;
            }

            if ($time->format($format) === $value) {
                return $time->format('H:i:s');
            }
        }

        return null;
    }
}
