<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Índices que acompanham os filtros, junções e chaves naturais efetivamente
     * usados pelas listagens públicas e administrativas.
     *
     * @var array<int, array{table:string, columns:array<int, string>, name:string}>
     */
    private array $indexes = [
        ['table' => 'events', 'columns' => ['aprovado', 'dataInicial'], 'name' => 'events_aprovado_data_inicial_index'],
        ['table' => 'events', 'columns' => ['aprovado', 'dataFinal'], 'name' => 'events_aprovado_data_final_index'],
        ['table' => 'events', 'columns' => ['cadastradorID', 'dataInicial'], 'name' => 'events_cadastrador_data_inicial_index'],
        ['table' => 'events', 'columns' => ['slug', 'inscricaoPeloSistema'], 'name' => 'events_slug_inscricao_index'],
        ['table' => 'events', 'columns' => ['dataInicial', 'horarioInicial'], 'name' => 'events_data_inicial_horario_index'],
        ['table' => 'defenses', 'columns' => ['data', 'horario'], 'name' => 'defenses_data_horario_index'],
        ['table' => 'defenses', 'columns' => ['localID', 'data'], 'name' => 'defenses_local_data_index'],
        ['table' => 'defenses', 'columns' => ['alunoID', 'data'], 'name' => 'defenses_aluno_data_index'],
        ['table' => 'registrations', 'columns' => ['eventoID', 'created_at'], 'name' => 'registrations_evento_created_index'],
        ['table' => 'committee_members', 'columns' => ['bancaID', 'vinculo'], 'name' => 'committee_members_banca_vinculo_index'],
        ['table' => 'students', 'columns' => ['codpes'], 'name' => 'students_codpes_index'],
        ['table' => 'advisors', 'columns' => ['codpes'], 'name' => 'advisors_codpes_index'],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $index) {
            $this->addIndex($index['table'], $index['columns'], $index['name']);
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $index) {
            $this->dropIndex($index['table'], $index['name']);
        }
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndex(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach (Schema::getIndexes($table) as $existing) {
            if (($existing['columns'] ?? []) === $columns || ($existing['name'] ?? '') === $name) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
            $blueprint->index($columns, $name);
        });
    }

    private function dropIndex(string $table, string $name): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach (Schema::getIndexes($table) as $existing) {
            if (($existing['name'] ?? '') === $name) {
                Schema::table($table, function (Blueprint $blueprint) use ($name): void {
                    $blueprint->dropIndex($name);
                });

                return;
            }
        }
    }
};
