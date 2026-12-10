<?php

namespace Tests\Feature\Event;

use App\Models\Event;
use Database\Factories\EventFactory;
use Database\Factories\KindFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\LocationFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_authenticated_user_can_create_an_event()
    {
        Mail::fake();

        $user = UserFactory::new()->create();
        $otherUser = UserFactory::new()->create();
        $idioma = LanguageFactory::new()->create();
        $modalidade = ModalityFactory::new()->create();

        $response = $this->actingAs($user)->post(route('events.store'), [
            'titulo' => 'Colóquio de Aceitação',
            'cadastradorID' => $otherUser->id,
            'dataInicial' => now()->addDays(10)->format('d/m/Y'),
            'horarioInicial' => '10:00',
            'local' => 'Auditório de Teste',
            'gratuito' => 1,
            'emiteCertificado' => 1,
            'exigeInscricao' => 1,
            'nomeOrganizador' => 'Organizador de Teste',
            'idiomaID' => $idioma->id,
            'modalidadeID' => $modalidade->id,
            'tipo' => 'Colóquio',
            'descricao' => 'Descrição do evento de aceitação.',
        ]);

        $response->assertRedirect('/events');
        $this->assertDatabaseHas('events', [
            'titulo' => 'Colóquio de Aceitação',
            'cadastradorID' => $user->id,
        ]);

        $event = Event::where('titulo', 'Colóquio de Aceitação')->firstOrFail();

        $this->assertSame($user->id, $event->cadastradorID);
        $this->assertSame('Auditório de Teste', $event->local->nome);
        $this->assertSame('Colóquio', $event->tipo->nome);
        $this->assertFalse((bool) $event->aprovado);
    }

    public function test_event_creation_is_rejected_when_required_fields_are_missing()
    {
        $user = UserFactory::new()->create();

        $response = $this->actingAs($user)->post(route('events.store'), []);

        $response->assertSessionHasErrors([
            'titulo',
            'dataInicial',
            'horarioInicial',
            'local',
            'nomeOrganizador',
            'idiomaID',
            'modalidadeID',
            'tipo',
            'descricao',
        ]);

        $this->assertSame(0, Event::count());
    }

    public function test_event_owner_can_open_edit_form_and_update_event()
    {
        Mail::fake();

        $user = UserFactory::new()->create();
        $event = EventFactory::new()->create([
            'cadastradorID' => $user->id,
            'titulo' => 'Evento Original',
        ]);

        $this->actingAs($user)
            ->get(route('events.edit', $event))
            ->assertOk()
            ->assertSee('Evento Original');

        $idioma = LanguageFactory::new()->create();
        $modalidade = ModalityFactory::new()->create();
        $local = LocationFactory::new()->create();
        $tipo = KindFactory::new()->create();

        $response = $this->actingAs($user)->patch(route('events.update', $event), [
            'titulo' => 'Evento Atualizado',
            'cadastradorID' => $user->id,
            'dataInicial' => now()->addDays(12)->format('d/m/Y'),
            'horarioInicial' => '14:00',
            'local' => $local->nome,
            'gratuito' => 1,
            'nomeOrganizador' => 'Novo Organizador',
            'idiomaID' => $idioma->id,
            'modalidadeID' => $modalidade->id,
            'tipo' => $tipo->nome,
            'descricao' => 'Descrição atualizada do evento.',
            'anexosIDs' => [],
        ]);

        $response->assertRedirect('/events');
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'titulo' => 'Evento Atualizado',
            'nomeOrganizador' => 'Novo Organizador',
        ]);
    }
}
