<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('defense_audit_logs')) {
            return;
        }

        Schema::create('defense_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('defesaID')
                ->nullable()
                ->constrained('defenses')
                ->nullOnDelete();
            $table->foreignId('aluno_id')
                ->nullable()
                ->constrained('students')
                ->nullOnDelete();
            $table->string('acao', 32);
            $table->foreignId('autor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('autor_nome', 191)->nullable();
            $table->string('aluno_nome', 191)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('ocorrido_em');
            $table->timestamps();

            $table->index(['defesaID', 'ocorrido_em']);
            $table->index(['aluno_id', 'ocorrido_em']);
            $table->index(['acao', 'ocorrido_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('defense_audit_logs');
    }
};
