<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('role_assignments')) {
            return;
        }

        Schema::create('role_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('role', 191);
            $table->string('source', 64);
            $table->string('status', 32)->default('active');
            $table->string('explanation', 512);
            $table->json('criteria')->nullable();
            $table->timestamp('assigned_at');
            $table->timestamp('contested_at')->nullable();
            $table->text('contest_reason')->nullable();
            $table->foreignId('contested_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['user_id', 'role', 'source'],
                'role_assignments_user_role_source_unique'
            );
            $table->index(['role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_assignments');
    }
};
