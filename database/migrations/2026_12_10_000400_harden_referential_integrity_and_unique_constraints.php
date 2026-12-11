<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, array{table:string, column:string, parent:string, nullable:bool, onDelete:string}>
     */
    private array $foreignKeys = [
        ['table' => 'events', 'column' => 'cadastradorID', 'parent' => 'users', 'nullable' => true, 'onDelete' => 'set null'],
        ['table' => 'events', 'column' => 'moderadorID', 'parent' => 'users', 'nullable' => true, 'onDelete' => 'set null'],
        ['table' => 'events', 'column' => 'localID', 'parent' => 'locations', 'nullable' => false, 'onDelete' => 'restrict'],
        ['table' => 'events', 'column' => 'idiomaID', 'parent' => 'languages', 'nullable' => false, 'onDelete' => 'restrict'],
        ['table' => 'events', 'column' => 'modalidadeID', 'parent' => 'modalities', 'nullable' => false, 'onDelete' => 'restrict'],
        ['table' => 'events', 'column' => 'tipoID', 'parent' => 'kinds', 'nullable' => false, 'onDelete' => 'restrict'],
        ['table' => 'defenses', 'column' => 'alunoID', 'parent' => 'students', 'nullable' => false, 'onDelete' => 'restrict'],
        ['table' => 'defenses', 'column' => 'localID', 'parent' => 'locations', 'nullable' => true, 'onDelete' => 'set null'],
        ['table' => 'theses', 'column' => 'defesaID', 'parent' => 'defenses', 'nullable' => false, 'onDelete' => 'restrict'],
        ['table' => 'committees', 'column' => 'defesaID', 'parent' => 'defenses', 'nullable' => false, 'onDelete' => 'restrict'],
        ['table' => 'committee_members', 'column' => 'bancaID', 'parent' => 'committees', 'nullable' => false, 'onDelete' => 'restrict'],
        ['table' => 'registrations', 'column' => 'eventoID', 'parent' => 'events', 'nullable' => true, 'onDelete' => 'set null'],
        ['table' => 'attachments', 'column' => 'eventoID', 'parent' => 'events', 'nullable' => true, 'onDelete' => 'set null'],
        ['table' => 'event_moderation_logs', 'column' => 'eventoID', 'parent' => 'events', 'nullable' => true, 'onDelete' => 'set null'],
    ];

    /**
     * @var array<int, array{table:string, column:string}>
     */
    private array $uniqueConstraints = [
        ['table' => 'theses', 'column' => 'defesaID'],
        ['table' => 'committees', 'column' => 'defesaID'],
    ];

    public function up(): void
    {
        $this->prepareOptionalColumns();
        $this->sanitizeAcademicOrphans();
        $this->sanitizeRequiredEventReferences();
        $this->sanitizeOptionalOrphans();
        $this->deduplicateOneToOneRelations();
        $this->normalizeReferenceColumns();
        $this->addForeignKeys();
        $this->addUniqueConstraints();
    }

    public function down(): void
    {
        foreach ($this->foreignKeys as $foreignKey) {
            if ($this->hasForeignKey($foreignKey['table'], $foreignKey['column'])) {
                Schema::table($foreignKey['table'], function (Blueprint $table) use ($foreignKey): void {
                    $table->dropForeign([$foreignKey['column']]);
                });
            }
        }

        foreach ($this->uniqueConstraints as $constraint) {
            if ($this->hasUniqueIndex($constraint['table'], $constraint['column'])) {
                Schema::table($constraint['table'], function (Blueprint $table) use ($constraint): void {
                    $table->dropUnique($constraint['table'].'_'.$constraint['column'].'_unique');
                });
            }
        }
    }

    private function prepareOptionalColumns(): void
    {
        foreach ([
            ['events', 'cadastradorID', true],
            ['events', 'moderadorID', true],
            ['defenses', 'localID', true],
            ['registrations', 'eventoID', true],
            ['attachments', 'eventoID', true],
        ] as [$table, $column, $nullable]) {
            $this->changeReferenceColumn($table, $column, $nullable);
        }
    }

    private function sanitizeAcademicOrphans(): void
    {
        if (! Schema::hasTable('committees') || ! Schema::hasTable('defenses')) {
            return;
        }

        $orphanCommittees = DB::table('committees')
            ->where(function ($query): void {
                $query->whereNull('defesaID')
                    ->orWhereNotExists(function ($sub): void {
                        $sub->select(DB::raw(1))
                            ->from('defenses')
                            ->whereColumn('defenses.id', 'committees.defesaID');
                    });
            })
            ->pluck('id');

        if ($orphanCommittees->isNotEmpty()) {
            if (Schema::hasTable('committee_members')) {
                DB::table('committee_members')->whereIn('bancaID', $orphanCommittees)->delete();
            }

            DB::table('committees')->whereIn('id', $orphanCommittees)->delete();
        }

        if (Schema::hasTable('committee_members')) {
            DB::table('committee_members')
                ->where(function ($query): void {
                    $query->whereNull('bancaID')
                        ->orWhereNotExists(function ($sub): void {
                            $sub->select(DB::raw(1))
                                ->from('committees')
                                ->whereColumn('committees.id', 'committee_members.bancaID');
                        });
                })
                ->delete();
        }

        if (Schema::hasTable('theses')) {
            DB::table('theses')
                ->where(function ($query): void {
                    $query->whereNull('defesaID')
                        ->orWhereNotExists(function ($sub): void {
                            $sub->select(DB::raw(1))
                                ->from('defenses')
                                ->whereColumn('defenses.id', 'theses.defesaID');
                        });
                })
                ->delete();
        }

        if (! Schema::hasTable('students')) {
            return;
        }

        $orphanDefenses = DB::table('defenses')
            ->where(function ($query): void {
                $query->whereNull('alunoID')
                    ->orWhereNotExists(function ($sub): void {
                        $sub->select(DB::raw(1))
                            ->from('students')
                            ->whereColumn('students.id', 'defenses.alunoID');
                    });
            })
            ->pluck('id');

        if ($orphanDefenses->isEmpty()) {
            return;
        }

        if (Schema::hasTable('theses')) {
            DB::table('theses')->whereIn('defesaID', $orphanDefenses)->delete();
        }

        if (Schema::hasTable('committees')) {
            $committeeIds = DB::table('committees')->whereIn('defesaID', $orphanDefenses)->pluck('id');

            if ($committeeIds->isNotEmpty() && Schema::hasTable('committee_members')) {
                DB::table('committee_members')->whereIn('bancaID', $committeeIds)->delete();
            }

            DB::table('committees')->whereIn('defesaID', $orphanDefenses)->delete();
        }

        DB::table('defenses')->whereIn('id', $orphanDefenses)->delete();
    }

    private function sanitizeRequiredEventReferences(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        $orphanIds = DB::table('events')
            ->select('id', 'idiomaID')
            ->get()
            ->filter(static fn ($event): bool => $event->idiomaID === null
                || preg_match('/^\d+$/', trim((string) $event->idiomaID)) !== 1)
            ->pluck('id');

        foreach (['localID' => 'locations', 'idiomaID' => 'languages', 'modalidadeID' => 'modalities', 'tipoID' => 'kinds'] as $column => $parent) {
            if (! Schema::hasTable($parent)) {
                continue;
            }

            $orphanIds = $orphanIds->merge(
                DB::table('events')
                    ->where(function ($query) use ($column, $parent): void {
                        $query->whereNull($column)
                            ->orWhereNotExists(function ($sub) use ($column, $parent): void {
                                $sub->select(DB::raw(1))
                                    ->from($parent)
                                    ->whereColumn($parent.'.id', 'events.'.$column);
                            });
                    })
                    ->pluck('id')
            );
        }

        $orphanIds = $orphanIds->unique()->values();

        if ($orphanIds->isEmpty()) {
            return;
        }

        foreach (['registrations', 'attachments', 'event_moderation_logs'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('eventoID', $orphanIds)->update(['eventoID' => null]);
            }
        }

        DB::table('events')->whereIn('id', $orphanIds)->delete();
    }

    private function sanitizeOptionalOrphans(): void
    {
        foreach ([
            ['events', 'cadastradorID', 'users'],
            ['events', 'moderadorID', 'users'],
            ['defenses', 'localID', 'locations'],
            ['registrations', 'eventoID', 'events'],
            ['attachments', 'eventoID', 'events'],
            ['event_moderation_logs', 'eventoID', 'events'],
        ] as [$table, $column, $parent]) {
            if (! Schema::hasTable($table) || ! Schema::hasTable($parent)) {
                continue;
            }

            DB::table($table)
                ->whereNotNull($column)
                ->whereNotExists(function ($query) use ($table, $column, $parent): void {
                    $query->select(DB::raw(1))
                        ->from($parent)
                        ->whereColumn($parent.'.id', $table.'.'.$column);
                })
                ->update([$column => null]);
        }
    }

    private function deduplicateOneToOneRelations(): void
    {
        if (Schema::hasTable('theses')) {
            $duplicates = DB::table('theses')
                ->select('defesaID', DB::raw('MIN(id) as keep_id'))
                ->whereNotNull('defesaID')
                ->groupBy('defesaID')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicates as $duplicate) {
                DB::table('theses')
                    ->where('defesaID', $duplicate->defesaID)
                    ->where('id', '<>', $duplicate->keep_id)
                    ->delete();
            }
        }

        if (! Schema::hasTable('committees')) {
            return;
        }

        $duplicates = DB::table('committees')
            ->select('defesaID', DB::raw('MIN(id) as keep_id'))
            ->whereNotNull('defesaID')
            ->groupBy('defesaID')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $duplicateIds = DB::table('committees')
                ->where('defesaID', $duplicate->defesaID)
                ->where('id', '<>', $duplicate->keep_id)
                ->pluck('id');

            if ($duplicateIds->isNotEmpty() && Schema::hasTable('committee_members')) {
                DB::table('committee_members')
                    ->whereIn('bancaID', $duplicateIds)
                    ->update(['bancaID' => $duplicate->keep_id]);
            }

            DB::table('committees')->whereIn('id', $duplicateIds)->delete();
        }
    }

    private function normalizeReferenceColumns(): void
    {
        foreach ($this->foreignKeys as $foreignKey) {
            $this->changeReferenceColumn($foreignKey['table'], $foreignKey['column'], $foreignKey['nullable']);
        }
    }

    private function changeReferenceColumn(string $table, string $column, bool $nullable): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        $metadata = $this->columnMetadata($table, $column);

        if ($metadata !== null && $metadata['type_name'] === 'bigint' && $metadata['nullable'] === $nullable) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $nullable): void {
            $blueprint->unsignedBigInteger($column)->nullable($nullable)->change();
        });
    }

    /**
     * @return array{name:string, type_name:string, nullable:bool}|null
     */
    private function columnMetadata(string $table, string $column): ?array
    {
        foreach (Schema::getColumns($table) as $definition) {
            if (strcasecmp($definition['name'], $column) === 0) {
                return [
                    'name' => $definition['name'],
                    'type_name' => strtolower((string) $definition['type_name']),
                    'nullable' => (bool) $definition['nullable'],
                ];
            }
        }

        return null;
    }

    private function addForeignKeys(): void
    {
        foreach ($this->foreignKeys as $foreignKey) {
            if (! Schema::hasTable($foreignKey['table']) || ! Schema::hasTable($foreignKey['parent'])) {
                continue;
            }

            if ($this->hasForeignKey($foreignKey['table'], $foreignKey['column'])) {
                continue;
            }

            Schema::table($foreignKey['table'], function (Blueprint $table) use ($foreignKey): void {
                $foreign = $table->foreign($foreignKey['column'])
                    ->references('id')
                    ->on($foreignKey['parent']);

                if ($foreignKey['onDelete'] === 'set null') {
                    $foreign->nullOnDelete();
                } else {
                    $foreign->restrictOnDelete();
                }
            });
        }
    }

    private function addUniqueConstraints(): void
    {
        foreach ($this->uniqueConstraints as $constraint) {
            if (! Schema::hasTable($constraint['table']) || $this->hasUniqueIndex($constraint['table'], $constraint['column'])) {
                continue;
            }

            Schema::table($constraint['table'], function (Blueprint $table) use ($constraint): void {
                $table->unique($constraint['column'], $constraint['table'].'_'.$constraint['column'].'_unique');
            });
        }
    }

    private function hasForeignKey(string $table, string $column): bool
    {
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if (in_array($column, $foreignKey['columns'], true)) {
                return true;
            }
        }

        return false;
    }

    private function hasUniqueIndex(string $table, string $column): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['unique'] && $index['columns'] === [$column]) {
                return true;
            }
        }

        return false;
    }
};
