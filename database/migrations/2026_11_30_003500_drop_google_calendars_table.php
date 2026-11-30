<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('google_calendars')) {
            Schema::dropIfExists('google_calendars');
        }
    }

    public function down(): void
    {
        // Irreversível: o rollback é backup validado + imagem N-1, nunca o down().
    }
};
