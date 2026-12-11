<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('advisor_student') && ! Schema::hasColumn('advisor_student', 'anonymized_at')) {
            Schema::table('advisor_student', function (Blueprint $table) {
                $table->timestamp('anonymized_at')->nullable()->after('student_id');
            });
        }

        if (Schema::hasTable('registrations') && Schema::hasColumn('registrations', 'eventoID')) {
            Schema::table('registrations', function (Blueprint $table) {
                $table->unsignedInteger('eventoID')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('registrations') && Schema::hasColumn('registrations', 'eventoID')) {
            $hasOrphans = \Illuminate\Support\Facades\DB::table('registrations')
                ->whereNull('eventoID')
                ->exists();

            if (! $hasOrphans) {
                Schema::table('registrations', function (Blueprint $table) {
                    $table->unsignedInteger('eventoID')->nullable(false)->change();
                });
            }
        }
    }
};
