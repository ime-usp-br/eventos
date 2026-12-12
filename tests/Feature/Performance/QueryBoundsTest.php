<?php

namespace Tests\Feature\Performance;

use App\Http\Controllers\DefenseController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use App\Models\Defense;
use App\Models\User;
use App\Services\PublicAgendaQueryService;
use Database\Factories\AdvisorFactory;
use Database\Factories\CommitteeFactory;
use Database\Factories\CommitteeMemberFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\KindFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\RegistrationFactory;
use Database\Factories\StudentFactory;
use Database\Factories\ThesisFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class QueryBoundsTest extends TestCase
{
    use RefreshDatabase;

    private const TV_DEFENSES_MAX_QUERIES = 12;

    private const EVENT_LISTING_MAX_QUERIES = 12;

    private const DEFENSE_LISTING_MAX_QUERIES = 12;

    private const REGISTRATION_LISTING_MAX_QUERIES = 8;

    private const HOME_MAX_QUERIES = 20;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function userWithRole(string $role): User
    {
        $user = UserFactory::new()->create();

        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function makeDefense(array $attributes = []): Defense
    {
        $student = StudentFactory::new()->create();
        $advisor = AdvisorFactory::new()->create(['tipo' => 'Orientador', 'sexo' => 'M']);
        $student->orientadores()->attach($advisor->id);

        $defense = DefenseFactory::new()->create(array_merge([
            'alunoID' => $student->id,
            'data' => now()->addDays(5)->format('d/m/Y'),
            'horario' => '14:00',
        ], $attributes));

        ThesisFactory::new()->create([
            'defesaID' => $defense->id,
            'alunoID' => $student->id,
        ]);

        $committee = CommitteeFactory::new()->create(['defesaID' => $defense->id]);

        CommitteeMemberFactory::new()->create([
            'bancaID' => $committee->id,
            'vinculo' => 'Presidente',
            'staptp' => false,
        ]);
        CommitteeMemberFactory::new()->create([
            'bancaID' => $committee->id,
            'vinculo' => 'Titular',
            'staptp' => false,
        ]);

        return $defense->fresh(['aluno', 'local', 'trabalho', 'banca']);
    }

    /**
     * Executa o callback registrando a contagem exata de consultas SQL.
     */
    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        $count = count(DB::getQueryLog());

        DB::disableQueryLog();
        DB::flushQueryLog();

        return $count;
    }

    public function test_query_performance_indexes_exist(): void
    {
        $expectations = [
            ['events', ['aprovado', 'dataInicial']],
            ['events', ['cadastradorID', 'dataInicial']],
            ['events', ['slug', 'inscricaoPeloSistema']],
            ['defenses', ['data', 'horario']],
            ['defenses', ['localID', 'data']],
            ['registrations', ['eventoID', 'created_at']],
            ['committee_members', ['bancaID', 'vinculo']],
        ];

        foreach ($expectations as [$table, $columns]) {
            $found = collect(Schema::getIndexes($table))
                ->contains(fn (array $index): bool => ($index['columns'] ?? []) === $columns);

            $this->assertTrue(
                $found,
                sprintf('Índice ausente em %s (%s).', $table, implode(',', $columns))
            );
        }
    }

    public function test_tv_defense_pages_keep_constant_query_count_under_growing_volume(): void
    {
        $limit = PublicAgendaQueryService::DEFENSES_LIMIT;

        for ($i = 0; $i < $limit; $i++) {
            $this->makeDefense();
        }

        app(PublicAgendaQueryService::class)->flush();
        $first = $this->countQueries(fn () => $this->get('/tv/defesas')->assertOk());

        for ($i = 0; $i < $limit; $i++) {
            $this->makeDefense();
        }

        app(PublicAgendaQueryService::class)->flush();
        $second = $this->countQueries(fn () => $this->get('/tv/defesas')->assertOk());

        $this->assertLessThanOrEqual(self::TV_DEFENSES_MAX_QUERIES, $first, 'A TV executou consultas demais por requisição.');
        $this->assertSame($first, $second, 'O número de consultas da TV cresceu com o volume de defesas.');

        $this->get('/tv/defesas')
            ->assertOk()
            ->assertViewHas('defesas', fn ($defesas) => $defesas->count() === $limit);

        $this->get('/tv/defesas-imagens')
            ->assertOk()
            ->assertViewHas('defesas', fn ($defesas) => $defesas->count() === $limit);
    }

    public function test_event_listing_keeps_constant_query_count_and_paginates(): void
    {
        $admin = $this->userWithRole('Administrador');
        $perPage = EventController::EVENTS_PER_PAGE;

        for ($i = 0; $i < $perPage; $i++) {
            EventFactory::new()->create(['cadastradorID' => $admin->id]);
        }

        // Aquece a resolução de papéis/permissões para que a medição compare
        // apenas as consultas de conteúdo.
        $this->actingAs($admin)->get('/events')->assertOk();

        $first = $this->countQueries(fn () => $this->actingAs($admin)->get('/events')->assertOk());

        for ($i = 0; $i < $perPage; $i++) {
            EventFactory::new()->create(['cadastradorID' => $admin->id]);
        }

        $second = $this->countQueries(fn () => $this->actingAs($admin)->get('/events')->assertOk());

        $this->assertLessThanOrEqual(self::EVENT_LISTING_MAX_QUERIES, $first, 'A listagem de eventos executou consultas demais por requisição.');
        $this->assertSame($first, $second, 'O número de consultas da listagem de eventos cresceu com o volume.');

        $this->actingAs($admin)
            ->get('/events')
            ->assertOk()
            ->assertViewHas('eventos', fn ($eventos) => $eventos instanceof LengthAwarePaginator
                && $eventos->count() === $perPage
                && $eventos->total() === $perPage * 2);
    }

    public function test_defense_listing_keeps_constant_query_count_and_paginates(): void
    {
        $admin = $this->userWithRole('Administrador');
        $perPage = DefenseController::DEFENSES_PER_PAGE;

        for ($i = 0; $i < $perPage; $i++) {
            $this->makeDefense();
        }

        // Aquece a resolução de papéis/permissões para que a medição compare
        // apenas as consultas de conteúdo.
        $this->actingAs($admin)->get('/defenses')->assertOk();

        $first = $this->countQueries(fn () => $this->actingAs($admin)->get('/defenses')->assertOk());

        for ($i = 0; $i < $perPage; $i++) {
            $this->makeDefense();
        }

        $second = $this->countQueries(fn () => $this->actingAs($admin)->get('/defenses')->assertOk());

        $this->assertLessThanOrEqual(self::DEFENSE_LISTING_MAX_QUERIES, $first, 'A listagem de defesas executou consultas demais por requisição.');
        $this->assertSame($first, $second, 'O número de consultas da listagem de defesas cresceu com o volume.');

        $this->actingAs($admin)
            ->get('/defenses')
            ->assertOk()
            ->assertViewHas('defesas', fn ($defesas) => $defesas instanceof LengthAwarePaginator
                && $defesas->count() === $perPage
                && $defesas->total() === $perPage * 2);
    }

    public function test_registration_listing_is_paginated_and_bounded(): void
    {
        $owner = UserFactory::new()->create();
        $event = EventFactory::new()->create(['cadastradorID' => $owner->id]);
        $perPage = RegistrationController::REGISTRATIONS_PER_PAGE;

        RegistrationFactory::new()->count($perPage)->create(['eventoID' => $event->id]);

        // Aquece a resolução de papéis/permissões para que a medição compare
        // apenas as consultas de conteúdo.
        $this->actingAs($owner)->get(route('registration.index', $event))->assertOk();

        $first = $this->countQueries(fn () => $this->actingAs($owner)
            ->get(route('registration.index', $event))
            ->assertOk());

        RegistrationFactory::new()->count($perPage)->create(['eventoID' => $event->id]);

        $second = $this->countQueries(fn () => $this->actingAs($owner)
            ->get(route('registration.index', $event))
            ->assertOk());

        $this->assertLessThanOrEqual(self::REGISTRATION_LISTING_MAX_QUERIES, $first, 'A listagem de inscritos executou consultas demais por requisição.');
        $this->assertSame($first, $second, 'O número de consultas da listagem de inscritos cresceu com o volume.');

        $this->actingAs($owner)
            ->get(route('registration.index', $event))
            ->assertOk()
            ->assertViewHas('inscritos', fn ($inscritos) => $inscritos instanceof LengthAwarePaginator
                && $inscritos->count() === $perPage
                && $inscritos->total() === $perPage * 2)
            ->assertSee('page=2', false);

        $this->actingAs($owner)
            ->get(route('registration.index', ['event' => $event, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('inscritos', fn ($inscritos) => $inscritos instanceof LengthAwarePaginator
                && $inscritos->currentPage() === 2
                && $inscritos->count() === $perPage
                && $inscritos->total() === $perPage * 2
                && $inscritos->hasPages());
    }

    public function test_public_agenda_cache_is_invalidated_when_event_is_approved(): void
    {
        Mail::fake();

        $moderator = $this->userWithRole('Moderador');
        $owner = UserFactory::new()->create();
        $title = 'Cache Invalidation Event '.uniqid();

        $event = EventFactory::new()->create([
            'cadastradorID' => $owner->id,
            'aprovado' => false,
            'titulo' => $title,
            'dataInicial' => now()->addDays(3)->format('d/m/Y'),
            'dataFinal' => null,
        ]);

        $this->get('/')->assertOk()->assertDontSee($title);

        $this->actingAs($moderator)
            ->put(route('events.validate', $event), ['sendUserEmail' => 0])
            ->assertRedirect();

        $this->get('/')->assertOk()->assertSee($title);
    }

    public function test_public_agenda_cache_is_invalidated_when_defense_is_deleted(): void
    {
        $admin = $this->userWithRole('Administrador');
        $defense = $this->makeDefense(['data' => now()->addDays(2)->format('d/m/Y')]);
        $studentName = $defense->aluno->nome;

        $this->get('/tv/defesas')->assertOk()->assertSee($studentName);

        $this->actingAs($admin)
            ->delete(route('defenses.destroy', $defense))
            ->assertRedirect();

        $this->get('/tv/defesas')->assertOk()->assertDontSee($studentName);
    }

    public function test_public_agenda_cache_is_invalidated_when_event_is_created(): void
    {
        Mail::fake();

        $moderator = $this->userWithRole('Moderador');
        $idioma = LanguageFactory::new()->create();
        $modalidade = ModalityFactory::new()->create();
        $title = 'Evento Criado Cache '.uniqid();

        $this->get('/')->assertOk()->assertDontSee($title);

        $this->actingAs($moderator)->post(route('events.store'), [
            'titulo' => $title,
            'dataInicial' => now()->addDays(6)->format('d/m/Y'),
            'horarioInicial' => '10:00',
            'local' => 'Auditório Cache',
            'gratuito' => 1,
            'emiteCertificado' => 1,
            'exigeInscricao' => 1,
            'nomeOrganizador' => 'Organizador Cache',
            'idiomaID' => $idioma->id,
            'modalidadeID' => $modalidade->id,
            'tipo' => 'Colóquio Cache',
            'descricao' => 'Descrição do evento criado.',
        ])->assertRedirect('/events');

        $this->get('/')->assertOk()->assertSee($title);
    }

    public function test_public_agenda_cache_is_invalidated_when_event_is_updated(): void
    {
        $owner = UserFactory::new()->create();
        $oldTitle = 'Evento Antigo Cache '.uniqid();
        $newTitle = 'Evento Atualizado Cache '.uniqid();

        $event = EventFactory::new()->create([
            'cadastradorID' => $owner->id,
            'aprovado' => true,
            'titulo' => $oldTitle,
            'dataInicial' => now()->addDays(3)->format('d/m/Y'),
            'dataFinal' => null,
        ]);

        $this->get('/')->assertOk()->assertSee($oldTitle);

        $this->actingAs($owner)->patch(route('events.update', $event), [
            'titulo' => $newTitle,
            'dataInicial' => now()->addDays(7)->format('d/m/Y'),
            'horarioInicial' => '11:00',
            'local' => $event->local->nome,
            'gratuito' => 1,
            'emiteCertificado' => 1,
            'exigeInscricao' => 1,
            'nomeOrganizador' => 'Organizador Atualizado',
            'idiomaID' => $event->idiomaID,
            'modalidadeID' => $event->modalidadeID,
            'tipo' => $event->tipo->nome,
            'descricao' => 'Descrição atualizada.',
            'anexosIDs' => [],
        ])->assertRedirect('/events');

        $this->get('/')->assertOk()->assertSee($newTitle)->assertDontSee($oldTitle);
    }

    public function test_public_agenda_cache_is_invalidated_when_event_is_deleted(): void
    {
        $owner = UserFactory::new()->create();
        $title = 'Evento Removido Cache '.uniqid();

        $event = EventFactory::new()->create([
            'cadastradorID' => $owner->id,
            'aprovado' => true,
            'titulo' => $title,
            'dataInicial' => now()->addDays(4)->format('d/m/Y'),
            'dataFinal' => null,
        ]);

        $this->get('/')->assertOk()->assertSee($title);

        $this->actingAs($owner)
            ->delete(route('events.destroy', $event))
            ->assertRedirect('/events');

        $this->get('/')->assertOk()->assertDontSee($title);
    }

    public function test_public_agenda_cache_is_invalidated_when_defense_is_updated(): void
    {
        $admin = $this->userWithRole('Administrador');
        $defense = $this->makeDefense(['data' => now()->addDays(2)->format('d/m/Y')]);
        $oldDate = $defense->data;
        $newDate = now()->addDays(9)->format('d/m/Y');

        $this->get('/tv/defesas')->assertOk()->assertSee($oldDate);

        $this->actingAs($admin)->put(route('defenses.update', $defense), [
            'local' => $defense->local->nome,
            'data' => $newDate,
            'horario' => $defense->horario,
            'link' => null,
        ])->assertRedirect(route('defenses.index'));

        $this->get('/tv/defesas')->assertOk()->assertSee($newDate)->assertDontSee($oldDate);
    }

    public function test_home_keeps_constant_query_count_under_growing_volume(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->makeDefense();
            EventFactory::new()->create([
                'aprovado' => true,
                'dataInicial' => now()->addDays(4)->format('d/m/Y'),
                'dataFinal' => null,
            ]);
        }

        app(PublicAgendaQueryService::class)->flush();
        $first = $this->countQueries(fn () => $this->get('/')->assertOk());

        for ($i = 0; $i < 5; $i++) {
            $this->makeDefense();
            EventFactory::new()->create([
                'aprovado' => true,
                'dataInicial' => now()->addDays(4)->format('d/m/Y'),
                'dataFinal' => null,
            ]);
        }

        app(PublicAgendaQueryService::class)->flush();
        $second = $this->countQueries(fn () => $this->get('/')->assertOk());

        $this->assertLessThanOrEqual(self::HOME_MAX_QUERIES, $first, 'A home executou consultas demais por requisição.');
        $this->assertSame($first, $second, 'O número de consultas da home cresceu com o volume.');
    }
}
