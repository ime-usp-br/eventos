<?php

namespace Tests\Feature\Validation;

use App\Models\Event;
use App\Models\User;
use Database\Factories\CommitteeFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\KindFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FormAlignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function administrator(): User
    {
        $user = UserFactory::new()->create();
        $user->givePermissionTo('admin');

        Role::findOrCreate('Administrador', 'web');
        $user->assignRole('Administrador');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'titulo' => 'Evento de Alinhamento',
            'dataInicial' => now()->addDays(10)->format('d/m/Y'),
            'horarioInicial' => '10:00',
            'local' => 'Auditório de Alinhamento',
            'gratuito' => 1,
            'emiteCertificado' => 0,
            'exigeInscricao' => 0,
            'nomeOrganizador' => 'Organizador de Alinhamento',
            'idiomaID' => LanguageFactory::new()->create()->id,
            'modalidadeID' => ModalityFactory::new()->create()->id,
            'tipo' => KindFactory::new()->create()->nome,
            'descricao' => 'Descrição do evento de alinhamento.',
        ], $overrides);
    }

    public function test_single_day_events_with_empty_final_date_or_time_are_saved()
    {
        Mail::fake();

        $user = UserFactory::new()->create();

        $payloads = [
            ['titulo' => 'Evento sem data e horário finais', 'dataFinal' => '', 'horarioFinal' => ''],
            ['titulo' => 'Evento sem horário final', 'dataFinal' => now()->addDays(11)->format('d/m/Y'), 'horarioFinal' => ''],
            ['titulo' => 'Evento sem data final', 'dataFinal' => '', 'horarioFinal' => '12:00'],
        ];

        foreach ($payloads as $overrides) {
            $this->actingAs($user)
                ->post(route('events.store'), $this->eventPayload($overrides))
                ->assertRedirect('/events')
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(3, Event::count());

        $semFinais = Event::where('titulo', 'Evento sem data e horário finais')->firstOrFail();
        $this->assertNull($semFinais->getRawOriginal('dataFinal'));
        $this->assertNull($semFinais->getRawOriginal('horarioFinal'));

        $semHorario = Event::where('titulo', 'Evento sem horário final')->firstOrFail();
        $this->assertNotNull($semHorario->getRawOriginal('dataFinal'));
        $this->assertNull($semHorario->getRawOriginal('horarioFinal'));

        $semData = Event::where('titulo', 'Evento sem data final')->firstOrFail();
        $this->assertNull($semData->getRawOriginal('dataFinal'));
        $this->assertNotNull($semData->getRawOriginal('horarioFinal'));
    }

    public function test_defense_link_is_optional_and_validated_when_provided()
    {
        $admin = $this->administrator();

        $defense = DefenseFactory::new()->create([
            'data' => now()->addDays(5)->format('d/m/Y'),
            'horario' => '14:00',
            'link' => null,
        ]);
        $committee = CommitteeFactory::new()->create(['defesaID' => $defense->id]);

        $payload = [
            'local' => $defense->local->nome,
            'data' => $defense->data,
            'horario' => $defense->horario,
        ];

        $this->actingAs($admin)
            ->patch(route('defenses.update', $defense), $payload)
            ->assertRedirect('/defenses')
            ->assertSessionHasNoErrors();

        $this->assertNull($defense->fresh()->link);

        $invalid = $this->actingAs($admin)
            ->from(route('defenses.edit', $defense))
            ->patch(route('defenses.update', $defense), array_merge($payload, ['link' => 'endereco-invalido']));

        $invalid->assertSessionHasErrors('link');
        $this->assertNull($defense->fresh()->link);

        $this->actingAs($admin)
            ->patch(route('defenses.update', $defense), array_merge($payload, [
                'link' => 'https://example.test/defesa/123',
            ]))
            ->assertRedirect('/defenses')
            ->assertSessionHasNoErrors();

        $this->assertSame('https://example.test/defesa/123', $defense->fresh()->link);
        $this->assertSame($committee->id, $defense->fresh()->banca->id);
    }

    public function test_user_edit_rejects_malformed_email_and_repopulates_submitted_values()
    {
        $admin = $this->administrator();
        $target = UserFactory::new()->create();

        $this->actingAs($admin)
            ->from(route('users.edit', $target))
            ->patch(route('users.update', $target), [
                'name' => 'Nome Enviado',
                'email' => 'email-invalido',
                'roles' => ['Administrador'],
            ])
            ->assertRedirect(route('users.edit', $target))
            ->assertSessionHasErrors('email');

        $target->refresh();
        $this->assertNotSame('email-invalido', $target->email);

        $this->actingAs($admin)
            ->get(route('users.edit', $target))
            ->assertOk()
            ->assertSee('value="Nome Enviado"', false)
            ->assertSee('value="email-invalido"', false);

        $this->actingAs($admin)
            ->patch(route('users.update', $target), [
                'name' => 'Nome Válido',
                'email' => 'novo-email@example.test',
                'roles' => ['Administrador'],
            ])
            ->assertRedirect('/users')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'name' => 'Nome Válido',
            'email' => 'novo-email@example.test',
        ]);
    }

    public function test_defense_form_does_not_mark_link_as_required()
    {
        $admin = $this->administrator();

        $defense = DefenseFactory::new()->create([
            'data' => now()->addDays(5)->format('d/m/Y'),
            'horario' => '14:00',
            'link' => null,
        ]);
        CommitteeFactory::new()->create(['defesaID' => $defense->id]);

        $this->actingAs($admin)
            ->get(route('defenses.edit', $defense))
            ->assertOk()
            ->assertSee('Link (opcional):', false)
            ->assertDontSee('Link*:', false)
            ->assertSee('type="url"', false);
    }
}
