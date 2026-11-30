<?php

namespace Tests\Feature\Google;

use Tests\TestCase;

class GoogleDisabledTest extends TestCase
{
    public function test_google_login_route_is_not_publicly_available()
    {
        $this->get('/google/login')->assertStatus(404);
    }

    public function test_google_callback_route_is_not_publicly_available()
    {
        $this->get('/google/callback')->assertStatus(404);
    }
}
