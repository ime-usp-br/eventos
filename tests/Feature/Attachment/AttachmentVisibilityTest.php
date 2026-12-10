<?php

namespace Tests\Feature\Attachment;

use App\Models\Attachment;
use Database\Factories\AttachmentFactory;
use Database\Factories\EventFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AttachmentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        Role::findOrCreate('Moderador', 'web');
        Role::findOrCreate('Administrador', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function moderator()
    {
        $moderator = UserFactory::new()->create();
        $moderator->assignRole('Moderador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $moderator;
    }

    private function attachmentFor(bool $aprovado, ?int $creatorId = null): Attachment
    {
        Storage::fake('local');

        $event = EventFactory::new()->create([
            'aprovado' => $aprovado,
            'cadastradorID' => $creatorId ?? UserFactory::new(),
        ]);

        $path = 'attachments/edital.pdf';
        Storage::disk('local')->put($path, 'conteúdo do edital');

        return AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'edital.pdf',
            'caminhoArquivo' => $path,
        ]);
    }

    public function test_approved_event_attachment_is_publicly_downloadable()
    {
        $attachment = $this->attachmentFor(true);

        $this->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertDownload('edital.pdf');
    }

    public function test_pending_event_attachment_is_denied_to_anonymous_visitor()
    {
        $attachment = $this->attachmentFor(false);

        $this->get(route('attachments.download', $attachment))->assertForbidden();
    }

    public function test_pending_event_attachment_is_denied_to_unrelated_authenticated_user()
    {
        $attachment = $this->attachmentFor(false);

        $this->actingAs(UserFactory::new()->create())
            ->get(route('attachments.download', $attachment))
            ->assertForbidden();
    }

    public function test_pending_event_attachment_is_allowed_to_its_creator()
    {
        $creator = UserFactory::new()->create();
        $attachment = $this->attachmentFor(false, $creator->id);

        $this->actingAs($creator)
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertDownload('edital.pdf');
    }

    public function test_pending_event_attachment_is_allowed_to_moderator()
    {
        $attachment = $this->attachmentFor(false);

        $this->actingAs($this->moderator())
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertDownload('edital.pdf');
    }

    public function test_expired_signed_event_link_is_rejected()
    {
        $event = EventFactory::new()->create(['aprovado' => false]);

        $link = URL::temporarySignedRoute('events.show', now()->subMinute(), [
            'event' => $event->id,
        ]);

        $this->get($link)->assertForbidden();
    }

    public function test_signed_link_bound_to_another_user_is_rejected_for_authenticated_actor()
    {
        $creator = UserFactory::new()->create();
        $event = EventFactory::new()->create([
            'aprovado' => false,
            'cadastradorID' => $creator->id,
        ]);

        $link = URL::temporarySignedRoute('events.show', now()->addMinutes(10), [
            'event' => $event->id,
            'usuario' => $creator->id,
        ]);

        $this->actingAs(UserFactory::new()->create())
            ->get($link)
            ->assertForbidden();

        $this->actingAs($creator)->get($link)->assertOk();
    }

    public function test_signed_link_bound_to_a_user_is_rejected_for_anonymous_visitor()
    {
        $creator = UserFactory::new()->create();
        $event = EventFactory::new()->create([
            'aprovado' => false,
            'cadastradorID' => $creator->id,
        ]);

        $link = URL::temporarySignedRoute('events.show', now()->addMinutes(10), [
            'event' => $event->id,
            'usuario' => $creator->id,
        ]);

        $this->get($link)->assertRedirect(route('login'));
    }

    public function test_attachment_destroy_requires_authentication()
    {
        $attachment = $this->attachmentFor(false);

        $this->delete(route('attachments.destroy', $attachment))
            ->assertRedirect(route('login'));
    }

    public function test_attachment_destroy_is_denied_to_unrelated_authenticated_user()
    {
        $attachment = $this->attachmentFor(false);

        $this->actingAs(UserFactory::new()->create())
            ->delete(route('attachments.destroy', $attachment))
            ->assertForbidden();
    }

    public function test_attachment_destroy_is_allowed_to_event_creator()
    {
        $creator = UserFactory::new()->create();
        $attachment = $this->attachmentFor(false, $creator->id);

        $this->actingAs($creator)
            ->delete(route('attachments.destroy', $attachment))
            ->assertRedirect();

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }
}
