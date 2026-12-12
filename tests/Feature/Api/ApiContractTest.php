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

    /**
     * Espelho dos esquemas JSON versionados em docs/contracts/schemas.
     *
     * O diretório docs/ é excluído da imagem de runtime (.dockerignore), então o
     * contêiner de teste não enxerga os arquivos versionados. O teste usa o
     * arquivo real quando disponível e recorre a este espelho idêntico quando
     * roda apenas com a imagem, sem depender de montagem externa.
     */
    private const EMBEDDED_SCHEMAS = [
        'api-eventos.schema.json' => '{"$schema":"http://json-schema.org/draft-07/schema#","$id":"https://eventos.ime.usp.br/schemas/api-eventos.schema.json","title":"API pública de eventos","description":"Contrato versionado de GET /api/eventos. Somente os campos permitidos podem ser expostos.","type":"array","items":{"type":"object","additionalProperties":false,"required":["titulo","dataInicial","dataFinal","horarioInicial","horarioFinal","exigeInscricao","gratuito","emiteCertificado","nomeOrganizador","descricao","inscricaoPeloSistema","dataInicioInscricoes","dataFimInscricoes","linkInscricao","local","idioma","modalidade","tipo","anexos"],"properties":{"titulo":{"type":"string"},"dataInicial":{"type":"string","pattern":"^[0-9]{2}/[0-9]{2}/[0-9]{4}$"},"dataFinal":{"type":["string","null"],"pattern":"^[0-9]{2}/[0-9]{2}/[0-9]{4}$"},"horarioInicial":{"type":"string","pattern":"^[0-9]{2}:[0-9]{2}$"},"horarioFinal":{"type":["string","null"],"pattern":"^[0-9]{2}:[0-9]{2}$"},"exigeInscricao":{"type":"integer","enum":[0,1]},"gratuito":{"type":"integer","enum":[0,1]},"emiteCertificado":{"type":"integer","enum":[0,1]},"nomeOrganizador":{"type":["string","null"]},"descricao":{"type":["string","null"]},"inscricaoPeloSistema":{"type":"integer","enum":[0,1]},"dataInicioInscricoes":{"type":["string","null"],"pattern":"^[0-9]{2}/[0-9]{2}/[0-9]{4}$"},"dataFimInscricoes":{"type":["string","null"],"pattern":"^[0-9]{2}/[0-9]{2}/[0-9]{4}$"},"linkInscricao":{"type":["string","null"]},"local":{"type":["object","null"],"additionalProperties":false,"required":["nome"],"properties":{"nome":{"type":"string"}}},"idioma":{"type":["object","null"],"additionalProperties":false,"required":["nome"],"properties":{"nome":{"type":"string"}}},"modalidade":{"type":["object","null"],"additionalProperties":false,"required":["nome"],"properties":{"nome":{"type":"string"}}},"tipo":{"type":["object","null"],"additionalProperties":false,"required":["nome"],"properties":{"nome":{"type":"string"}}},"anexos":{"type":"array","items":{"type":"object","additionalProperties":false,"required":["nome","link"],"properties":{"nome":{"type":"string"},"link":{"type":["string","null"]}}}}}}}',
        'api-defesas.schema.json' => '{"$schema":"http://json-schema.org/draft-07/schema#","$id":"https://eventos.ime.usp.br/schemas/api-defesas.schema.json","title":"API pública de defesas","description":"Contrato versionado de GET /api/defesas. Preserva os campos consumidos pelo shortcode WordPress versionado.","type":"array","items":{"type":"object","additionalProperties":false,"required":["nivel","programa","data","horario","link","sigla","aluno","trabalho","banca","local"],"properties":{"nivel":{"type":"string"},"programa":{"type":"string"},"data":{"type":"string","pattern":"^[0-9]{2}/[0-9]{2}/[0-9]{4}$"},"horario":{"type":"string","pattern":"^[0-9]{2}:[0-9]{2}$"},"link":{"type":["string","null"]},"sigla":{"type":["string","null"]},"aluno":{"type":"object","additionalProperties":false,"required":["nome","sexo","orientadores"],"properties":{"nome":{"type":["string","null"]},"sexo":{"type":["string","null"]},"orientadores":{"type":"array","items":{"type":"object","additionalProperties":false,"required":["nome","tipo","sexo"],"properties":{"nome":{"type":["string","null"]},"tipo":{"type":["string","null"]},"sexo":{"type":["string","null"]}}}}}},"trabalho":{"type":["object","null"],"additionalProperties":false,"required":["titulo","resumo","palavrasChave","title","abstract","keyWords"],"properties":{"titulo":{"type":["string","null"]},"resumo":{"type":["string","null"]},"palavrasChave":{"type":["string","null"]},"title":{"type":["string","null"]},"abstract":{"type":["string","null"]},"keyWords":{"type":["string","null"]}}},"banca":{"type":["object","null"],"additionalProperties":false,"required":["membros"],"properties":{"membros":{"type":"array","items":{"type":"object","additionalProperties":false,"required":["vinculo","nome","sexo","staptp","instituicao"],"properties":{"vinculo":{"type":["string","null"]},"nome":{"type":["string","null"]},"sexo":{"type":["string","null"]},"staptp":{"type":"integer","enum":[0,1]},"instituicao":{"type":["object","null"],"additionalProperties":false,"required":["nome","sigla"],"properties":{"nome":{"type":["string","null"]},"sigla":{"type":["string","null"]}}}}}}}},"local":{"type":["object","null"],"additionalProperties":false,"required":["nome"],"properties":{"nome":{"type":"string"}}}}}}',
    ];

    private function fixturePath(string $name): string
    {
        return __DIR__ . '/../../Fixtures/api/' . $name;
    }

    private function schemaDocument(string $name): string
    {
        $documented = __DIR__ . '/../../../docs/contracts/schemas/' . $name;

        return is_file($documented)
            ? (string) file_get_contents($documented)
            : self::EMBEDDED_SCHEMAS[$name];
    }

    private function assertMatchesSchema(string $route, string $schemaFile): void
    {
        $response = $this->get($route);

        $response->assertOk();

        $this->assertJsonPayloadMatchesSchema(
            json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR),
            $schemaFile
        );
    }

    private function assertJsonPayloadMatchesSchema($payload, string $schemaFile): void
    {
        $schema = json_decode(
            $this->schemaDocument($schemaFile),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $errors = [];
        $this->validateJsonValue($payload, $schema, '$', $errors);

        $this->assertSame(
            [],
            $errors,
            sprintf('Payload não satisfaz %s: %s', $schemaFile, implode(' | ', $errors))
        );
    }

    private function validateJsonValue($value, array $schema, string $path, array &$errors): void
    {
        $types = array_key_exists('type', $schema) ? (array) $schema['type'] : [];

        if ($types !== []) {
            $acceptedTypes = array_filter(
                $types,
                fn (string $type): bool => $this->matchesJsonType($value, $type)
            );

            if ($acceptedTypes === []) {
                $errors[] = sprintf(
                    '%s: tipo %s não aceito (esperado %s)',
                    $path,
                    $this->describeJsonType($value),
                    implode('|', $types)
                );

                return;
            }
        }

        if (array_key_exists('enum', $schema) && ! in_array($value, $schema['enum'], true)) {
            $errors[] = sprintf('%s: valor fora do enum permitido', $path);
        }

        if (is_string($value) && isset($schema['pattern']) && preg_match('~' . $schema['pattern'] . '~u', $value) !== 1) {
            $errors[] = sprintf('%s: "%s" não satisfaz o padrão %s', $path, $value, $schema['pattern']);
        }

        if (! is_array($value)) {
            return;
        }

        $treatAsObject = in_array('object', $types, true) && ! in_array('array', $types, true);
        $treatAsArray = in_array('array', $types, true) && ! in_array('object', $types, true);

        if ($treatAsArray || (! $treatAsObject && array_is_list($value))) {
            if (isset($schema['minItems']) && count($value) < $schema['minItems']) {
                $errors[] = sprintf('%s: mínimo de %d itens', $path, $schema['minItems']);
            }

            if (isset($schema['items']) && is_array($schema['items'])) {
                foreach ($value as $index => $item) {
                    $this->validateJsonValue($item, $schema['items'], $path . '[' . $index . ']', $errors);
                }
            }

            return;
        }

        foreach (($schema['required'] ?? []) as $requiredKey) {
            if (! array_key_exists($requiredKey, $value)) {
                $errors[] = sprintf('%s: campo obrigatório "%s" ausente', $path, $requiredKey);
            }
        }

        $properties = $schema['properties'] ?? [];

        foreach ($value as $key => $item) {
            if (isset($properties[$key])) {
                $this->validateJsonValue($item, $properties[$key], $path . '.' . $key, $errors);

                continue;
            }

            if (($schema['additionalProperties'] ?? true) === false) {
                $errors[] = sprintf('%s: campo não permitido "%s"', $path, $key);
            }
        }
    }

    private function matchesJsonType($value, string $type): bool
    {
        return match ($type) {
            'object' => is_array($value) && (empty($value) || ! array_is_list($value)),
            'array' => is_array($value) && (empty($value) || array_is_list($value)),
            'string' => is_string($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            'null' => is_null($value),
            default => false,
        };
    }

    private function describeJsonType($value): string
    {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'number',
            is_string($value) => 'string',
            is_array($value) && (empty($value) || array_is_list($value)) => 'array',
            default => 'object',
        };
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

    public function test_defenses_payload_matches_versioned_schema()
    {
        $this->seedDefenses();

        $this->assertMatchesSchema('/api/defesas', 'api-defesas.schema.json');
    }

    public function test_events_payload_matches_versioned_schema()
    {
        $this->seedEvents();

        $this->assertMatchesSchema('/api/eventos', 'api-eventos.schema.json');
    }

    public function test_frozen_fixtures_validate_against_versioned_schemas()
    {
        $contracts = [
            ['defesas.json', 'api-defesas.schema.json'],
            ['eventos.json', 'api-eventos.schema.json'],
        ];

        foreach ($contracts as [$fixture, $schema]) {
            $payload = json_decode(
                file_get_contents($this->fixturePath($fixture)),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $this->assertJsonPayloadMatchesSchema($payload, $schema);
        }
    }

    public function test_public_api_responses_send_json_content_type()
    {
        $this->seedDefenses();
        $this->seedEvents();

        foreach (['/api/defesas', '/api/eventos'] as $route) {
            $response = $this->get($route);
            $response->assertOk();

            $this->assertStringContainsString(
                'application/json',
                (string) $response->headers->get('Content-Type')
            );
        }
    }

    public function test_events_are_ordered_by_start_date_then_time_then_id()
    {
        EventFactory::new()->create([
            'titulo' => 'Evento Posterior',
            'dataInicial' => '20/05/2099',
            'horarioInicial' => '08:00',
            'aprovado' => true,
        ]);
        EventFactory::new()->create([
            'titulo' => 'Evento Anterior Tarde',
            'dataInicial' => '10/05/2099',
            'horarioInicial' => '15:00',
            'aprovado' => true,
        ]);
        EventFactory::new()->create([
            'titulo' => 'Evento Anterior Manhã',
            'dataInicial' => '10/05/2099',
            'horarioInicial' => '09:00',
            'aprovado' => true,
        ]);
        EventFactory::new()->create([
            'titulo' => 'Evento Empate A',
            'dataInicial' => '10/05/2099',
            'horarioInicial' => '09:00',
            'aprovado' => true,
        ]);
        EventFactory::new()->create([
            'titulo' => 'Evento Empate B',
            'dataInicial' => '10/05/2099',
            'horarioInicial' => '09:00',
            'aprovado' => true,
        ]);

        $response = $this->get('/api/eventos');
        $response->assertOk();

        $titles = array_column(json_decode($response->getContent(), true), 'titulo');

        $this->assertSame([
            'Evento Anterior Manhã',
            'Evento Empate A',
            'Evento Empate B',
            'Evento Anterior Tarde',
            'Evento Posterior',
        ], $titles);
    }

    public function test_defenses_with_same_date_and_time_keep_stable_order_and_null_relations()
    {
        $sala = LocationFactory::new()->create(['nome' => 'Sala de Empate']);
        $primeiroAluno = StudentFactory::new()->create(['nome' => 'Primeiro Aluno']);
        $segundoAluno = StudentFactory::new()->create(['nome' => 'Segundo Aluno']);

        DefenseFactory::new()->create([
            'programa' => 'Primeiro Programa',
            'sigla' => 'AAA',
            'data' => '15/03/2099',
            'horario' => '11:00',
            'localID' => $sala->id,
            'alunoID' => $primeiroAluno->id,
        ]);
        DefenseFactory::new()->create([
            'programa' => 'Segundo Programa',
            'sigla' => 'BBB',
            'data' => '15/03/2099',
            'horario' => '11:00',
            'localID' => $sala->id,
            'alunoID' => $segundoAluno->id,
        ]);

        $response = $this->get('/api/defesas');
        $response->assertOk();

        $defesas = json_decode($response->getContent(), true);
        $programas = array_column($defesas, 'programa');

        $this->assertSame(['Primeiro Programa', 'Segundo Programa'], $programas);
        $this->assertNull($defesas[0]['trabalho']);
        $this->assertNull($defesas[0]['banca']);
        $this->assertSame([], $defesas[0]['aluno']['orientadores']);
        $this->assertNull($defesas[0]['link']);

        $this->assertJsonPayloadMatchesSchema($defesas, 'api-defesas.schema.json');
    }
}
