<?php

namespace Tests\Feature\Api;

use Database\Factories\AdvisorFactory;
use Database\Factories\AttachmentFactory;
use Database\Factories\CommitteeFactory;
use Database\Factories\CommitteeMemberFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\InstitutionFactory;
use Database\Factories\KindFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\LocationFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\StudentFactory;
use Database\Factories\ThesisFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    private function fixturePath(string $name): string
    {
        return __DIR__ . '/../../Fixtures/api/' . $name;
    }

    private function assertMatchesFixture(string $route, string $fixture): void
    {
        $response = $this->get($route);

        $response->assertOk();

        $expected = json_decode(
            file_get_contents($this->fixturePath($fixture)),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $actual = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame($expected, $actual);
    }

    protected function seedDefenses(): void
    {
        $orientadorCarlos = AdvisorFactory::new()->create([
            'tipo' => 'Orientador',
            'nome' => 'Carlos Lima',
            'sexo' => 'M',
        ]);
        $coorientadoraBeatriz = AdvisorFactory::new()->create([
            'tipo' => 'Coorientador',
            'nome' => 'Beatriz Nunes',
            'sexo' => 'F',
        ]);
        $orientadorDaniel = AdvisorFactory::new()->create([
            'tipo' => 'Orientador',
            'nome' => 'Daniel Rocha',
            'sexo' => 'M',
        ]);
        $orientadoraElisa = AdvisorFactory::new()->create([
            'tipo' => 'Coorientador',
            'nome' => 'Elisa Prado',
            'sexo' => 'F',
        ]);

        $ana = StudentFactory::new()->create(['nome' => 'Ana Souza', 'sexo' => 'F']);
        $ana->orientadores()->attach([$orientadorCarlos->id, $coorientadoraBeatriz->id]);
        $bruno = StudentFactory::new()->create(['nome' => 'Bruno Dias', 'sexo' => 'M']);
        $bruno->orientadores()->attach([$orientadorDaniel->id]);
        $carla = StudentFactory::new()->create(['nome' => 'Carla Mota', 'sexo' => 'F']);
        $carla->orientadores()->attach([$orientadoraElisa->id]);

        $auditorioA = LocationFactory::new()->create(['nome' => 'Auditório A']);
        $sala101 = LocationFactory::new()->create(['nome' => 'Sala 101']);
        $auditorioB = LocationFactory::new()->create(['nome' => 'Auditório B']);

        $ime = InstitutionFactory::new()->create(['nome' => 'IME-USP', 'sigla' => 'IME']);
        $unicamp = InstitutionFactory::new()->create(['nome' => 'Unicamp', 'sigla' => 'UNICAMP']);

        $defesaAna = DefenseFactory::new()->create([
            'nivel' => 'Doutorado',
            'programa' => 'Matemática',
            'sigla' => 'MAT',
            'data' => '20/02/2099',
            'horario' => '14:00',
            'link' => 'https://example.test/defesa/ana',
            'localID' => $auditorioA->id,
            'alunoID' => $ana->id,
        ]);
        ThesisFactory::new()->create([
            'titulo' => 'Tese de Ana',
            'resumo' => 'Resumo da tese de Ana.',
            'palavrasChave' => 'álgebra, topologia',
            'title' => 'Ana thesis',
            'abstract' => 'Ana thesis abstract.',
            'keyWords' => 'algebra, topology',
            'alunoID' => $ana->id,
            'defesaID' => $defesaAna->id,
        ]);
        $bancaAna = CommitteeFactory::new()->create(['defesaID' => $defesaAna->id]);
        CommitteeMemberFactory::new()->create([
            'bancaID' => $bancaAna->id,
            'instituicaoID' => $ime->id,
            'vinculo' => 'Presidente',
            'nome' => 'Paulo Reis',
            'sexo' => 'M',
            'staptp' => false,
        ]);
        CommitteeMemberFactory::new()->create([
            'bancaID' => $bancaAna->id,
            'instituicaoID' => $unicamp->id,
            'vinculo' => 'Titular',
            'nome' => 'Maria Alves',
            'sexo' => 'F',
            'staptp' => true,
        ]);

        $defesaBruno = DefenseFactory::new()->create([
            'nivel' => 'Mestrado',
            'programa' => 'Matemática Aplicada',
            'sigla' => 'MAP',
            'data' => '10/02/2099',
            'horario' => '10:00',
            'link' => null,
            'localID' => $sala101->id,
            'alunoID' => $bruno->id,
        ]);
        ThesisFactory::new()->create([
            'titulo' => 'Dissertação de Bruno',
            'resumo' => 'Resumo da dissertação de Bruno.',
            'palavrasChave' => 'otimização, controle',
            'title' => 'Bruno dissertation',
            'abstract' => 'Bruno dissertation abstract.',
            'keyWords' => 'optimization, control',
            'alunoID' => $bruno->id,
            'defesaID' => $defesaBruno->id,
        ]);
        $bancaBruno = CommitteeFactory::new()->create(['defesaID' => $defesaBruno->id]);
        CommitteeMemberFactory::new()->create([
            'bancaID' => $bancaBruno->id,
            'instituicaoID' => $ime->id,
            'vinculo' => 'Titular',
            'nome' => 'Rafael Gomes',
            'sexo' => 'M',
            'staptp' => false,
        ]);

        $defesaCarla = DefenseFactory::new()->create([
            'nivel' => 'Mestrado',
            'programa' => 'Ciência da Computação',
            'sigla' => 'MAC',
            'data' => '20/02/2099',
            'horario' => '09:00',
            'link' => 'https://example.test/defesa/carla',
            'localID' => $auditorioB->id,
            'alunoID' => $carla->id,
        ]);
        ThesisFactory::new()->create([
            'titulo' => 'Dissertação de Carla',
            'resumo' => 'Resumo da dissertação de Carla.',
            'palavrasChave' => 'compiladores, linguagens',
            'title' => 'Carla dissertation',
            'abstract' => 'Carla dissertation abstract.',
            'keyWords' => 'compilers, languages',
            'alunoID' => $carla->id,
            'defesaID' => $defesaCarla->id,
        ]);
        $bancaCarla = CommitteeFactory::new()->create(['defesaID' => $defesaCarla->id]);
        CommitteeMemberFactory::new()->create([
            'bancaID' => $bancaCarla->id,
            'instituicaoID' => $unicamp->id,
            'vinculo' => 'Suplente',
            'nome' => 'Helena Costa',
            'sexo' => 'F',
            'staptp' => false,
        ]);
    }

    protected function seedEvents(): void
    {
        $author = UserFactory::new()->create(['name' => 'Cadastrador de Contrato']);
        $local = LocationFactory::new()->create(['nome' => 'Auditório Principal']);
        $language = LanguageFactory::new()->create(['nome' => 'Português']);
        $modality = ModalityFactory::new()->create(['nome' => 'Presencial']);
        $kind = KindFactory::new()->create(['nome' => 'Colóquio']);

        $eventoA = EventFactory::new()->create([
            'titulo' => 'Evento de Contrato A',
            'cadastradorID' => $author->id,
            'dataInicial' => '10/03/2099',
            'dataFinal' => null,
            'horarioInicial' => '09:00',
            'horarioFinal' => null,
            'localID' => $local->id,
            'exigeInscricao' => true,
            'gratuito' => true,
            'emiteCertificado' => false,
            'idiomaID' => $language->id,
            'nomeOrganizador' => 'Organizador A',
            'descricao' => 'Descrição do evento de contrato A.',
            'aprovado' => true,
            'modalidadeID' => $modality->id,
            'tipoID' => $kind->id,
            'googleAgendaId' => null,
            'googleEventoId' => null,
            'inscricaoPeloSistema' => true,
            'dataInicioInscricoes' => '01/02/2099',
            'dataFimInscricoes' => '28/02/2099',
            'linkInscricao' => 'https://example.test/inscricao/a',
        ]);

        AttachmentFactory::new()->create([
            'eventoID' => $eventoA->id,
            'nome' => 'programa.pdf',
            'caminhoArquivo' => 'attachments/programa.pdf',
            'link' => 'https://example.test/programa.pdf',
        ]);

        EventFactory::new()->create([
            'titulo' => 'Evento de Contrato B',
            'cadastradorID' => $author->id,
            'dataInicial' => '01/04/2099',
            'dataFinal' => '03/04/2099',
            'horarioInicial' => '14:30',
            'horarioFinal' => '16:00',
            'localID' => $local->id,
            'exigeInscricao' => false,
            'gratuito' => false,
            'emiteCertificado' => true,
            'idiomaID' => $language->id,
            'nomeOrganizador' => 'Organizador B',
            'descricao' => 'Descrição do evento de contrato B.',
            'aprovado' => true,
            'modalidadeID' => $modality->id,
            'tipoID' => $kind->id,
            'googleAgendaId' => null,
            'googleEventoId' => null,
            'inscricaoPeloSistema' => false,
            'dataInicioInscricoes' => null,
            'dataFimInscricoes' => null,
            'linkInscricao' => null,
        ]);

        EventFactory::new()->create([
            'titulo' => 'Evento não aprovado',
            'cadastradorID' => $author->id,
            'dataInicial' => '01/05/2099',
            'localID' => $local->id,
            'idiomaID' => $language->id,
            'modalidadeID' => $modality->id,
            'tipoID' => $kind->id,
            'aprovado' => false,
        ]);

        EventFactory::new()->create([
            'titulo' => 'Evento passado',
            'cadastradorID' => $author->id,
            'dataInicial' => '01/01/2020',
            'localID' => $local->id,
            'idiomaID' => $language->id,
            'modalidadeID' => $modality->id,
            'tipoID' => $kind->id,
            'aprovado' => true,
        ]);
    }

    public function test_defenses_payload_matches_frozen_contract()
    {
        $this->seedDefenses();

        $this->assertMatchesFixture('/api/defesas', 'defesas.json');
    }

    public function test_events_payload_matches_frozen_contract()
    {
        $this->seedEvents();

        $this->assertMatchesFixture('/api/eventos', 'eventos.json');
    }

    public function test_defenses_are_ordered_by_date_then_time()
    {
        $this->seedDefenses();

        $response = $this->get('/api/defesas');
        $response->assertOk();

        $ordering = array_map(
            function (array $defense) {
                return $defense['data'] . ' ' . $defense['horario'];
            },
            json_decode($response->getContent(), true)
        );

        $this->assertSame(
            ['10/02/2099 10:00', '20/02/2099 09:00', '20/02/2099 14:00'],
            $ordering
        );
    }

    public function test_events_are_listed_in_insertion_order_and_filter_out_ineligible_events()
    {
        $this->seedEvents();

        $response = $this->get('/api/eventos');
        $response->assertOk();

        $titles = array_column(json_decode($response->getContent(), true), 'titulo');

        $this->assertSame(['Evento de Contrato A', 'Evento de Contrato B'], $titles);
    }

    public function test_defenses_payload_keeps_every_field_consumed_by_the_wordpress_shortcode()
    {
        $this->seedDefenses();

        $response = $this->get('/api/defesas');
        $response->assertOk();

        $defenses = json_decode($response->getContent(), true);
        $this->assertCount(3, $defenses);

        $defense = $defenses[0];

        foreach (['nivel', 'programa', 'sigla', 'data', 'horario', 'link'] as $field) {
            $this->assertArrayHasKey($field, $defense);
        }

        $this->assertArrayHasKey('nome', $defense['aluno']);
        $this->assertArrayHasKey('sexo', $defense['aluno']);
        $this->assertArrayHasKey('orientadores', $defense['aluno']);
        $this->assertArrayHasKey('nome', $defense['aluno']['orientadores'][0]);
        $this->assertArrayHasKey('tipo', $defense['aluno']['orientadores'][0]);

        $this->assertArrayHasKey('titulo', $defense['trabalho']);
        $this->assertArrayHasKey('resumo', $defense['trabalho']);
        $this->assertArrayHasKey('palavrasChave', $defense['trabalho']);

        $this->assertArrayHasKey('nome', $defense['local']);

        $member = $defense['banca']['membros'][0];
        $this->assertArrayHasKey('nome', $member);
        $this->assertArrayHasKey('vinculo', $member);
        $this->assertArrayHasKey('staptp', $member);
        $this->assertArrayHasKey('instituicao', $member);
        $this->assertArrayHasKey('sigla', $member['instituicao']);
    }
}
