<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_subject_requests')) {
            return;
        }

        Schema::create('data_subject_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_type', 32);
            $table->string('subject_type', 64);
            $table->string('subject_id', 191)->nullable();
            $table->string('status', 32)->default('received');
            $table->timestamp('received_at');
            $table->timestamp('due_at');
            $table->timestamp('extended_due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('operator', 191)->nullable();
            $table->json('scope');
            $table->text('notes')->nullable();
            $table->string('evidence_path', 512)->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
            $table->index('status');
            $table->index('request_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_subject_requests');
    }
};
