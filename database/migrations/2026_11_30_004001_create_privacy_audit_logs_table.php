<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('privacy_audit_logs')) {
            return;
        }

        Schema::create('privacy_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_subject_request_id')
                ->nullable()
                ->constrained('data_subject_requests')
                ->nullOnDelete();
            $table->string('action', 64);
            $table->string('entity', 64)->nullable();
            $table->string('subject_type', 64)->nullable();
            $table->string('subject_id', 191)->nullable();
            $table->string('operator', 191)->nullable();
            $table->string('result', 32)->default('success');
            $table->json('scope')->nullable();
            $table->json('details')->nullable();
            $table->string('evidence_path', 512)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['action', 'entity']);
            $table->index(['subject_type', 'subject_id']);
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('privacy_audit_logs');
    }
};
