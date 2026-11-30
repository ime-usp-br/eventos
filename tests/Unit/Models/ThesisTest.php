<?php

namespace Tests\Unit\Models;

use App\Models\Thesis;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\TestCase;

class ThesisTest extends TestCase
{
    public function test_aluno_returns_the_belongs_to_relation()
    {
        $this->assertInstanceOf(BelongsTo::class, (new Thesis)->aluno());
    }

    public function test_defesa_returns_the_belongs_to_relation()
    {
        $this->assertInstanceOf(BelongsTo::class, (new Thesis)->defesa());
    }
}
