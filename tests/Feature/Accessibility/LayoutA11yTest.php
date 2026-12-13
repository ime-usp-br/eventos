<?php

namespace Tests\Feature\Accessibility;

use Database\Factories\AdvisorFactory;
use Database\Factories\CommitteeFactory;
use Database\Factories\CommitteeMemberFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\InstitutionFactory;
use Database\Factories\LocationFactory;
use Database\Factories\StudentFactory;
use Database\Factories\ThesisFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutA11yTest extends TestCase
{
    use RefreshDatabase;

    private function seedUpcomingEvent(): void
    {
        EventFactory::new()->create([
            'titulo' => 'Evento Público Acessível',
            'aprovado' => true,
            'dataInicial' => now()->addDays(5)->format('d/m/Y'),
            'dataFinal' => null,
        ]);
    }

    private function seedUpcomingDefense(): void
    {
        $orientador = AdvisorFactory::new()->create([
            'tipo' => 'Orientador',
            'nome' => 'Carlos Lima',
            'sexo' => 'M',
        ]);
        $aluna = StudentFactory::new()->create(['nome' => 'Ana Souza', 'sexo' => 'F']);
        $aluna->orientadores()->attach($orientador->id);

        $local = LocationFactory::new()->create(['nome' => 'Auditório A']);
        $instituicao = InstitutionFactory::new()->create(['nome' => 'IME-USP', 'sigla' => 'IME']);

        $defesa = DefenseFactory::new()->create([
            'nivel' => 'Doutorado',
            'programa' => 'Matemática',
            'sigla' => 'MAT',
            'data' => '20/02/2099',
            'horario' => '14:00',
            'link' => 'https://example.test/defesa/ana',
            'localID' => $local->id,
            'alunoID' => $aluna->id,
        ]);

        ThesisFactory::new()->create([
            'titulo' => 'Tese de Ana',
            'resumo' => 'Resumo da tese de Ana.',
            'palavrasChave' => 'álgebra, topologia',
            'title' => 'Ana thesis',
            'abstract' => 'Ana thesis abstract.',
            'keyWords' => 'algebra, topology',
            'alunoID' => $aluna->id,
            'defesaID' => $defesa->id,
        ]);

        $banca = CommitteeFactory::new()->create(['defesaID' => $defesa->id]);
        CommitteeMemberFactory::new()->create([
            'bancaID' => $banca->id,
            'instituicaoID' => $instituicao->id,
            'vinculo' => 'Presidente',
            'nome' => 'Paulo Reis',
            'sexo' => 'M',
            'staptp' => false,
        ]);
    }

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

    public function test_public_table_expansions_are_keyboard_operable_buttons()
    {
        $this->seedUpcomingEvent();
        $this->seedUpcomingDefense();

        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('aria-controls="collapse-evento', false)
            ->assertSee('aria-controls="collapse-defesa', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-label="Expandir detalhes do evento ', false)
            ->assertSee('aria-label="Expandir detalhes da defesa de Ana Souza"', false)
            ->assertDontSee('<tr data-toggle="collapse"', false);
    }

    public function test_propagation_pages_expansions_are_keyboard_operable_buttons()
    {
        $this->seedUpcomingEvent();
        $this->seedUpcomingDefense();

        $this->get('/proximos-eventos')
            ->assertOk()
            ->assertSee('aria-controls="collapse-evento', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-label="Expandir detalhes do evento ', false)
            ->assertDontSee('<tr data-toggle="collapse"', false);

        $this->get('/proximas-defesas')
            ->assertOk()
            ->assertSee('aria-controls="collapse-defesa', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-label="Expandir detalhes da defesa de Ana Souza"', false)
            ->assertDontSee('<tr data-toggle="collapse"', false);
    }

    public function test_tv_images_page_has_pausable_carousel_alt_text_and_reduced_motion()
    {
        $this->seedUpcomingDefense();

        $this->get('/tv/defesas-imagens')
            ->assertOk()
            ->assertSee('role="main"', false)
            ->assertSee('id="tv-carousel-toggle"', false)
            ->assertSee('aria-label="Pausar apresentação automática"', false)
            ->assertSee('prefers-reduced-motion', false)
            ->assertSee('alt="QR Code com o endereço www.ime.usp.br/defesas"', false)
            ->assertSee("toggle.dataset.paused = paused ? 'true' : 'false';", false);
    }

    public function test_rendered_layouts_declare_valid_language_code()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="pt-BR">', false)
            ->assertDontSee('lang="pt_br"', false);

        $this->get('/tv/defesas')
            ->assertOk()
            ->assertSee('<html lang="pt-BR">', false)
            ->assertDontSee('lang="pt_br"', false);
    }

    public function test_form_focus_outline_is_not_suppressed()
    {
        $css = file_get_contents(public_path('css/app.css'));

        $this->assertStringContainsString(
            '.custom-form-group .custom-form-control:focus-visible',
            $css,
            'Os campos de formulário devem declarar contorno de foco visível.'
        );
        $this->assertStringContainsString('outline: 3px solid #ffbf47;', $css);

        preg_match('/\.custom-form-group \.custom-form-control:focus(?!-visible)\s*\{([^}]*)\}/', $css, $matches);

        $this->assertNotEmpty($matches, 'Regra de foco dos campos de formulário não encontrada.');
        $this->assertStringNotContainsString(
            'outline: none',
            $matches[1],
            'A regra de foco não pode suprimir o contorno visível.'
        );
    }
}
