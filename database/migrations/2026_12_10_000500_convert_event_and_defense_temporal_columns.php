<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    public function up(): void
    {
        $invalid = $this->inspectValues();

        if ($invalid !== []) {
            throw new RuntimeException($this->invalidReport($invalid));
        }

        $this->normalizeValues();
        $this->changeColumnsToNativeTypes();
    }

    public function down(): void
    {
        foreach ($this->temporalColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $definition) {
                $column = $definition['column'];

                if (! Schema::hasColumn($table, $column) || ! $this->isNative($table, $column, $definition['kind'])) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($column, $definition): void {
                    $blueprint->string($column, 191)->nullable($definition['nullable'])->change();
                });
            }
        }
    }

    /**
     * @return array<int, array{table:string, column:string, id:int, value:string}>
     */
    private function inspectValues(): array
    {
        $invalid = [];

        foreach ($this->temporalColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $definition) {
                $column = $definition['column'];

                if (! Schema::hasColumn($table, $column) || $this->isNative($table, $column, $definition['kind'])) {
                    continue;
                }

                DB::table($table)->select('id', $column)->orderBy('id')->chunk(500, function ($rows) use ($table, $column, $definition, &$invalid): void {
                    foreach ($rows as $row) {
                        $value = $row->{$column};

                        if ($value === null || trim((string) $value) === '') {
                            if (! $definition['nullable']) {
                                $invalid[] = [
                                    'table' => $table,
                                    'column' => $column,
                                    'id' => (int) $row->id,
                                    'value' => $value === null ? 'null' : 'vazio',
                                ];
                            }

                            continue;
                        }

                        $parsed = match ($definition['kind']) {
                            'date' => $this->parseDate((string) $value),
                            'time' => $this->parseTime((string) $value),
                            default => $this->parseDateTime((string) $value),
                        };

                        if ($parsed === null) {
                            $invalid[] = [
                                'table' => $table,
                                'column' => $column,
                                'id' => (int) $row->id,
                                'value' => (string) $value,
                            ];
                        }
                    }
                });
            }
        }

        return $invalid;
    }

    private function normalizeValues(): void
    {
        foreach ($this->temporalColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $definition) {
                $column = $definition['column'];

                if (! Schema::hasColumn($table, $column) || $this->isNative($table, $column, $definition['kind'])) {
                    continue;
                }

                DB::table($table)->select('id', $column)->orderBy('id')->chunk(500, function ($rows) use ($table, $column, $definition): void {
                    foreach ($rows as $row) {
                        $value = $row->{$column};

                        if ($value === null || trim((string) $value) === '') {
                            continue;
                        }

                        $normalized = match ($definition['kind']) {
                            'date' => $this->parseDate((string) $value),
                            'time' => $this->parseTime((string) $value),
                            default => $this->parseDateTime((string) $value),
                        };

                        if ($normalized !== null && $normalized !== (string) $value) {
                            DB::table($table)->where('id', $row->id)->update([$column => $normalized]);
                        }
                    }
                });
            }
        }
    }

    private function changeColumnsToNativeTypes(): void
    {
        foreach ($this->temporalColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $definition) {
                $column = $definition['column'];

                if (! Schema::hasColumn($table, $column) || $this->isNative($table, $column, $definition['kind'])) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($column, $definition): void {
                    match ($definition['kind']) {
                        'date' => $blueprint->date($column)->nullable($definition['nullable'])->change(),
                        'time' => $blueprint->time($column)->nullable($definition['nullable'])->change(),
                        default => $blueprint->dateTime($column)->nullable($definition['nullable'])->change(),
                    };
                });
            }
        }
    }

    private function isNative(string $table, string $column, string $kind): bool
    {
        $type = strtolower((string) Schema::getColumnType($table, $column));

        return match ($kind) {
            'date' => in_array($type, ['date'], true),
            'time' => in_array($type, ['time'], true),
            default => in_array($type, ['datetime'], true),
        };
    }

    private function parseDate(string $value): ?string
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

        return null;
    }

    private function parseDateTime(string $value): ?string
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

    private function parseTime(string $value): ?string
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

    /**
     * @param array<int, array{table:string, column:string, id:int, value:string}> $invalid
     */
    private function invalidReport(array $invalid): string
    {
        $lines = [
            'Conversão temporal abortada: '.count($invalid).' valor(es) não parseável(is) encontrado(s).',
            'Nenhum valor foi nulado silenciosamente. Corrija o legado e execute novamente.',
        ];

        foreach (array_slice($invalid, 0, 100) as $row) {
            $lines[] = sprintf('- %s.%s id=%d: "%s"', $row['table'], $row['column'], $row['id'], $row['value']);
        }

        if (count($invalid) > 100) {
            $lines[] = '- ... e mais '.(count($invalid) - 100).' registro(s).';
        }

        return implode("\n", $lines);
    }
};
