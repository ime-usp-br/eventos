<?php

namespace Tests\Feature\Event;

use App\Models\Event;
use Database\Factories\EventFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EventSanitizationTest extends TestCase
{
    use RefreshDatabase;

    private function eventPayload(array $overrides = []): array
    {
        $idioma = LanguageFactory::new()->create();
        $modalidade = ModalityFactory::new()->create();

        return array_merge([
            'titulo' => 'Evento de Segurança',
            'dataInicial' => now()->addDays(10)->format('d/m/Y'),
            'horarioInicial' => '10:00',
            'local' => 'Auditório de Segurança',
            'nomeOrganizador' => 'Organizador de Segurança',
            'idiomaID' => $idioma->id,
            'modalidadeID' => $modalidade->id,
            'tipo' => 'Colóquio',
            'descricao' => '<p>Descrição inicial.</p>',
        ], $overrides);
    }

    public function test_store_sanitizes_rich_description_and_preserves_safe_markup()
    {
        Mail::fake();

        $user = UserFactory::new()->create();

        $descricaoMaliciosa = '<p>Texto <strong>forte</strong> e <em>ênfase</em></p>'
            . '<script>alert("xss")</script>'
            . '<a href="javascript:alert(1)" onclick="roubar()">link perigoso</a>'
            . '<ul><li>primeiro</li><li>segundo</li></ul>'
            . '<a href="https://example.org/seguro" target="_blank">link seguro</a>';

        $response = $this->actingAs($user)->post(route('events.store'), $this->eventPayload([
            'descricao' => $descricaoMaliciosa,
        ]));

        $response->assertRedirect('/events');

        $evento = Event::where('titulo', 'Evento de Segurança')->firstOrFail();
        $descricao = $evento->descricao;

        $this->assertStringContainsString('<strong>forte</strong>', $descricao);
        $this->assertStringContainsString('<em>ênfase</em>', $descricao);
        $this->assertStringContainsString('<ul><li>primeiro</li><li>segundo</li></ul>', $descricao);
        $this->assertStringContainsString('href="https://example.org/seguro"', $descricao);
        $this->assertStringContainsString('noopener noreferrer', $descricao);

        $this->assertStringNotContainsString('<script', $descricao);
        $this->assertStringNotContainsString('alert("xss")', $descricao);
        $this->assertStringNotContainsString('javascript:', $descricao);
        $this->assertStringNotContainsString('onclick', $descricao);
        $this->assertStringNotContainsString('roubar()', $descricao);
    }

    public function test_update_sanitizes_rich_description()
    {
        $user = UserFactory::new()->create();
        $evento = EventFactory::new()->create([
            'cadastradorID' => $user->id,
            'titulo' => 'Evento Editável',
        ]);

        $response = $this->actingAs($user)->patch(route('events.update', $evento), $this->eventPayload([
            'titulo' => 'Evento Editável',
            'descricao' => '<p>Permitido <b>negrito</b></p><img src="x" onerror="alert(1)">'
                . '<script>alert("edicao")</script>',
            'anexosIDs' => [],
        ]));

        $response->assertRedirect('/events');

        $descricao = $evento->fresh()->descricao;

        $this->assertStringContainsString('<b>negrito</b>', $descricao);
        $this->assertStringNotContainsString('<script', $descricao);
        $this->assertStringNotContainsString('onerror', $descricao);
        $this->assertStringNotContainsString('alert(1)', $descricao);
        $this->assertStringNotContainsString('<img', $descricao);
    }

    public function test_public_pages_escape_event_title_and_render_only_sanitized_description()
    {
        $tituloMalicioso = '<script>alert("titulo")</script>Evento Seguro';
        $descricaoLegada = '<p>Descrição <strong>segura</strong></p>'
            . '<script>alert("descricao")</script>'
            . '<img src="x" onerror="alert(\'imagem\')">'
            . '<a href="javascript:alert(\'link\')">link perigoso</a>';

        $criador = UserFactory::new()->create();

        // Evento legado: a descrição é gravada crua, sem passar pelo sanitizador
        // da camada de escrita, simulando registros anteriores à etapa.
        $evento = EventFactory::new()->create([
            'cadastradorID' => $criador->id,
            'titulo' => $tituloMalicioso,
            'descricao' => $descricaoLegada,
            'aprovado' => true,
            'inscricaoPeloSistema' => true,
            'dataInicioInscricoes' => now()->subDay()->format('d/m/Y'),
            'dataFimInscricoes' => now()->addDay()->format('d/m/Y'),
        ]);

        $paginas = [
            'home' => route('home'),
            'propagacao' => route('proximos-eventos'),
            'detalhe' => URL::signedRoute('events.show', ['event' => $evento->id]),
            'inscricao' => route('registration.create', $evento->slug),
        ];

        foreach ($paginas as $nome => $url) {
            $response = $this->get($url);

            $response->assertOk();

            $this->assertStringNotContainsString(
                '<script>alert("titulo")</script>',
                $response->getContent(),
                "Título não escapado na página {$nome}."
            );
            $response->assertSee('&lt;script&gt;alert', false);

            $response->assertDontSee('alert("descricao")', false);
            $response->assertDontSee("alert('imagem')", false);
            $response->assertDontSee("alert('link')", false);
            $response->assertDontSee('onerror', false);
            $response->assertSee('<strong>segura</strong>', false);

            $this->assertStringNotContainsString(
                '<script>alert("descricao")</script>',
                $response->getContent(),
                "Descrição legada não sanitizada na página {$nome}."
            );
        }
    }
}
