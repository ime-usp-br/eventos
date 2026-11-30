<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('impersonation_logs')) {
            return;
        }

        Schema::create('impersonation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('impersonator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('impersonated_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('impersonator_codpes', 32)->nullable();
            $table->string('impersonated_codpes', 32)->nullable();
            $table->string('justification', 512);
            $table->json('scope');
            $table->string('status', 32)->default('active');
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('ended_at')->nullable();
            $table->string('ended_reason', 32)->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['impersonator_id', 'started_at']);
            $table->index(['impersonated_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonation_logs');
    }
};
