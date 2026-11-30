<?php

namespace Tests\Unit;

use App\Models\Defense;
use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_defense_attributes_are_normalized_from_brazilian_format()
    {
        $defense = new Defense();

        $defense->data = '05/03/2026';
        $defense->horario = '14:30';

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
