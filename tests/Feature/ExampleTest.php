<?php

namespace Tests\Feature;

use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_does_not_list_events_awaiting_moderation()
    {
        $event = EventFactory::new()->create([
            'titulo' => 'Evento Aguardando Moderação',
            'aprovado' => false,
            'dataInicial' => now()->addDays(3)->format('d/m/Y'),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee($event->titulo);
    }
}
