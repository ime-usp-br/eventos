<?php

namespace Tests\Feature\Privacy;

use Database\Factories\AdvisorFactory;
use Database\Factories\CommitteeFactory;
use Database\Factories\CommitteeMemberFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\InstitutionFactory;
use Database\Factories\LocationFactory;
use Database\Factories\StudentFactory;
use Database\Factories\ThesisFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicDisclosureTest extends TestCase
{
    use RefreshDatabase;

    private function seedDefense(): void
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

    public function test_public_pages_show_aviso_and_base_legal(): void
    {
        foreach ([
            '/',
            '/proximas-defesas',
            '/proximos-eventos',
            '/tv/defesas',
            '/tv/defesas-imagens',
        ] as $route) {
            $this->get($route)
                ->assertOk()
                ->assertSee('aviso')
                ->assertSee('base legal')
                ->assertSee('RRS-003');
        }
    }

    public function test_defenses_api_keeps_frozen_public_structure_and_sexo_field(): void
    {
        $this->seedDefense();

        $response = $this->get('/api/defesas');

        $response->assertOk()->assertJsonStructure([
            '*' => [
                'nivel',
                'programa',
                'data',
                'horario',
                'link',
                'sigla',
                'aluno' => [
                    'nome',
                    'sexo',
                    'orientadores' => [
                        '*' => ['nome', 'tipo', 'sexo'],
                    ],
                ],
                'trabalho' => [
                    'titulo',
                    'resumo',
                    'palavrasChave',
                    'title',
                    'abstract',
                    'keyWords',
                ],
                'banca' => [
                    'membros' => [
                        '*' => [
                            'vinculo',
                            'nome',
                            'sexo',
                            'staptp',
                            'instituicao' => ['sigla'],
                        ],
                    ],
                ],
                'local' => ['nome'],
            ],
        ]);

        $defesas = json_decode($response->getContent(), true);

        $this->assertCount(1, $defesas);
        $this->assertSame('F', $defesas[0]['aluno']['sexo']);
        $this->assertSame('Ana Souza', $defesas[0]['aluno']['nome']);
    }
}
