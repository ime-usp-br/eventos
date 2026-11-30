<?php

namespace Tests\Feature\Home;

use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_available_without_content()
    {
        $this->get('/')->assertOk();
    }

    public function test_home_page_lists_approved_upcoming_events()
    {
        $event = EventFactory::new()->create([
            'titulo' => 'Evento Público de Aceitação',
            'aprovado' => true,
            'dataInicial' => now()->addDays(3)->format('d/m/Y'),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Próximas defesas e eventos')
            ->assertSee($event->titulo);
    }
}
