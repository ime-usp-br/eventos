<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('registrations', 'consent_version')) {
                $table->string('consent_version', 191)->nullable()->after('country');
            }

            if (! Schema::hasColumn('registrations', 'consent_at')) {
                $table->timestamp('consent_at')->nullable()->after('consent_version');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('registrations')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table) {
            if (Schema::hasColumn('registrations', 'consent_version')) {
                $table->dropColumn('consent_version');
            }

            if (Schema::hasColumn('registrations', 'consent_at')) {
                $table->dropColumn('consent_at');
            }
        });
    }
};
