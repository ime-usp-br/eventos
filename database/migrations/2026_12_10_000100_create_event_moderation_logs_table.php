<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('event_moderation_logs')) {
            return;
        }

        Schema::create('event_moderation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eventoID')
                ->nullable()
                ->constrained('events')
                ->nullOnDelete();
            $table->string('evento_titulo', 192);
            $table->string('acao', 32);
            $table->string('estado_anterior', 32)->nullable();
            $table->string('estado_novo', 32);
            $table->foreignId('autor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('autor_nome', 191)->nullable();
            $table->text('justificativa')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('ocorrido_em');
            $table->timestamps();

            $table->index(['eventoID', 'ocorrido_em']);
            $table->index(['acao', 'ocorrido_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_moderation_logs');
    }
};
