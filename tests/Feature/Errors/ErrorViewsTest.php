<?php

namespace Tests\Feature\Errors;

use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_registration_slug_returns_business_forbidden_view(): void
    {
        $response = $this->get('/inscricao/slug-invalido');

        $response->assertStatus(403)
            ->assertSee('403 — Acesso negado', false)
            ->assertSee('Slug de inscrição inválido', false)
            ->assertSee('Voltar para a página inicial', false);
    }

    public function test_registration_outside_window_returns_specific_forbidden_message(): void
    {
        $event = EventFactory::new()->create([
            'inscricaoPeloSistema' => true,
            'dataInicioInscricoes' => now()->subDays(10)->format('d/m/Y'),
            'dataFimInscricoes' => now()->subDays(5)->format('d/m/Y'),
        ]);

        $response = $this->get(route('registration.create', $event->slug));

        $response->assertStatus(403)
            ->assertSee('403 — Acesso negado', false)
            ->assertSee('As inscrições para este evento estão fora do prazo.', false)
            ->assertSee('Voltar para a página inicial', false);
    }

    public function test_missing_route_renders_dedicated_not_found_view(): void
    {
        $response = $this->get('/rota-inexistente');

        $response->assertNotFound()
            ->assertSee('404 — Página não encontrada', false)
            ->assertSee('O endereço acessado não existe ou foi movido.', false)
            ->assertSee('Voltar para a página inicial', false);
    }

    public function test_internal_error_renders_dedicated_view_without_internal_details(): void
    {
        config(['app.debug' => false]);

        Route::get('/_teste/erro-500', function () {
            throw new \RuntimeException('Mensagem interna sensível');
        });

        $response = $this->get('/_teste/erro-500');

        $response->assertStatus(500)
            ->assertSee('500 — Erro interno', false)
            ->assertSee('Ocorreu um erro inesperado ao processar sua solicitação.', false)
            ->assertSee('Voltar para a página inicial', false)
            ->assertDontSee('Mensagem interna sensível', false)
            ->assertDontSee('RuntimeException', false);
    }
}
