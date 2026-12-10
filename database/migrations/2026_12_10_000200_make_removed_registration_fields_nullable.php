<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campos residenciais e departamento deixaram de ser coletados na ficha
     * pública. As colunas são preservadas para manter os registros históricos
     * legíveis, mas passam a aceitar nulo nas novas inscrições.
     *
     * @var array<int, string>
     */
    private array $removedFields = ['department', 'address', 'city', 'state', 'country'];

    public function up(): void
    {
        if (! Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table) {
            foreach ($this->removedFields as $column) {
                if (Schema::hasColumn('registrations', $column)) {
                    $table->string($column)->nullable()->change();
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table) {
            foreach ($this->removedFields as $column) {
                if (Schema::hasColumn('registrations', $column)) {
                    $table->string($column)->nullable(false)->change();
                }
            }
        });
    }
};
