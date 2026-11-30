<?php

namespace Tests\Feature\Accessibility;

use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutA11yTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_layout_exposes_skip_link_and_landmarks()
    {
        $user = UserFactory::new()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk()
            ->assertSee('Pular para o conteúdo principal', false)
            ->assertSee('class="skip-link"', false)
            ->assertSee('href="#main-content"', false)
            ->assertSee('role="main"', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('</main>', false)
            ->assertSee('aria-label="Menu de navegação principal"', false);

        $html = $response->getContent();
        $mainOpen = strpos($html, '<main');
        $childContent = strpos($html, '<div class="justify-content-center">');
        $mainClose = strpos($html, '</main>');

        $this->assertNotFalse($mainOpen, 'Landmark main ausente no HTML renderizado.');
        $this->assertNotFalse($childContent, 'Marcador do conteúdo da view filha ausente no HTML renderizado.');
        $this->assertNotFalse($mainClose, 'Fechamento do landmark main ausente no HTML renderizado.');
        $this->assertLessThan($childContent, $mainOpen, 'O conteúdo da view filha deve vir depois da abertura de main.');
        $this->assertLessThan($mainClose, $childContent, 'O conteúdo da view filha deve estar dentro de main, antes do fechamento.');
    }

    public function test_logout_is_a_keyboard_operable_button_with_accessible_name()
    {
        $user = UserFactory::new()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk()
            ->assertSee('aria-label="Sair do sistema"', false)
            ->assertSee('type="submit"', false)
            ->assertSee('>Sair</button>', false);
    }

    public function test_tv_page_has_pausable_carousel_and_respects_reduced_motion()
    {
        $response = $this->get('/tv/defesas');

        $response->assertOk()
            ->assertSee('role="main"', false)
            ->assertSee('id="tv-carousel-toggle"', false)
            ->assertSee('aria-label="Pausar apresentação automática"', false)
            ->assertSee('prefers-reduced-motion', false)
            ->assertSee("toggle.dataset.paused = paused ? 'true' : 'false';", false);
    }
}
