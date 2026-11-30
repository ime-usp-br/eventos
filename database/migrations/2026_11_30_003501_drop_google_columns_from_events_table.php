<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        $columns = array_values(array_filter(
            ['googleAgendaId', 'googleEventoId'],
            fn (string $column) => Schema::hasColumn('events', $column)
        ));

        if ($columns === []) {
            return;
        }

        Schema::table('events', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }

    public function down(): void
    {
        // Irreversível: o rollback é backup validado + imagem N-1, nunca o down().
    }
};
