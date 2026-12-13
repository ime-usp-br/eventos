<?php

namespace Tests\Feature\Mail;

use App\Mail\NotifyModeratorAboutEvent;
use App\Mail\NotifyUserAboutEvent;
use Database\Factories\EventFactory;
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

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_new_event_notifies_moderators_by_email()
    {
        Mail::fake();

        $moderator = UserFactory::new()->create();
        Role::findOrCreate('Moderador', 'web');
        $moderator->assignRole('Moderador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $author = UserFactory::new()->create();

        $response = $this->actingAs($author)->post(route('events.store'), [
            'titulo' => 'Evento Pendente de Validação',
            'cadastradorID' => $author->id,
            'dataInicial' => now()->addDays(7)->format('d/m/Y'),
            'horarioInicial' => '09:00',
            'local' => 'Sala de Notificações',
            'nomeOrganizador' => 'Autor do Evento',
            'idiomaID' => LanguageFactory::new()->create()->id,
            'modalidadeID' => ModalityFactory::new()->create()->id,
            'tipo' => KindFactory::new()->create()->nome,
            'descricao' => 'Evento que deve notificar os moderadores.',
        ]);

        $response->assertRedirect('/events');

        Mail::assertQueued(NotifyModeratorAboutEvent::class, function ($mail) use ($moderator) {
            return $mail->hasTo($moderator->email);
        });
        Mail::assertNothingSent();
    }

    public function test_event_approval_notifies_creator_by_email()
    {
        Mail::fake();

        $creator = UserFactory::new()->create();
        $approver = UserFactory::new()->create();
        Role::findOrCreate('Moderador', 'web');
        $approver->assignRole('Moderador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $event = EventFactory::new()->create([
            'cadastradorID' => $creator->id,
            'aprovado' => false,
        ]);

        $response = $this->actingAs($approver)->put(route('events.validate', $event), [
            'sendUserEmail' => 1,
        ]);

        $response->assertRedirect();
        $this->assertTrue((bool) $event->fresh()->aprovado);

        Mail::assertQueued(NotifyUserAboutEvent::class, function ($mail) use ($creator) {
            return $mail->hasTo($creator->email);
        });
        Mail::assertNothingSent();
    }
}
