<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_returns_ok_with_ephemeral_database()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
