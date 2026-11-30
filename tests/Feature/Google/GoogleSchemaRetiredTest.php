<?php

namespace Tests\Feature\Google;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GoogleSchemaRetiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_calendar_table_and_event_columns_are_removed()
    {
        $this->assertFalse(Schema::hasTable('google_calendars'));
        $this->assertFalse(Schema::hasColumn('events', 'googleAgendaId'));
        $this->assertFalse(Schema::hasColumn('events', 'googleEventoId'));
    }

    public function test_event_model_no_longer_exposes_google_calendar_writes()
    {
        $this->assertFalse(method_exists(Event::class, 'getGoogleEvent'));
        $this->assertNotContains('googleAgendaId', (new Event)->getFillable());
        $this->assertNotContains('googleEventoId', (new Event)->getFillable());
    }
}
