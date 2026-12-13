<?php

namespace Tests\Unit;

use App\Models\Defense;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_defense_date_normalizes_database_format_to_brazilian_display()
    {
        $defense = new Defense();

        $defense->data = '2026-03-05';

        $this->assertSame('2026-03-05', $defense->getAttributes()['data']);
        $this->assertSame('05/03/2026', $defense->data);
    }

    public function test_defense_time_drops_seconds_from_the_stored_value()
    {
        $defense = new Defense();

        $defense->horario = '14:30:45';

        $this->assertSame('14:30:45', $defense->getAttributes()['horario']);
        $this->assertSame('14:30', $defense->horario);
    }

    public function test_defense_accepts_datetime_instances_for_date_and_time()
    {
        $defense = new Defense();

        $defense->data = new \DateTimeImmutable('2026-03-05 14:30:00');
        $defense->horario = new \DateTimeImmutable('2026-03-05 14:30:00');

        $this->assertSame('2026-03-05', $defense->getAttributes()['data']);
        $this->assertSame('14:30:00', $defense->getAttributes()['horario']);
        $this->assertSame('05/03/2026', $defense->data);
        $this->assertSame('14:30', $defense->horario);
    }

    public function test_defense_empty_optional_attributes_read_as_null()
    {
        $defense = new Defense();

        $this->assertNull($defense->data);
        $this->assertNull($defense->horario);
    }
}
