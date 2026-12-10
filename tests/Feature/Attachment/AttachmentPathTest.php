<?php

namespace Tests\Feature\Attachment;

use App\Models\Attachment;
use Database\Factories\EventFactory;
use Database\Factories\KindFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\LocationFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentPathTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_creation_persists_a_relative_attachment_path_and_downloads_from_disk()
    {
        Storage::fake('local');
        Mail::fake();

        $user = UserFactory::new()->create();
        $idioma = LanguageFactory::new()->create();
        $modalidade = ModalityFactory::new()->create();

        $response = $this->actingAs($user)->post(route('events.store'), [
            'titulo' => 'Evento com anexo relativo',
            'cadastradorID' => $user->id,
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
            'descricao' => 'Descrição do evento com anexo.',
            'anexosNovos' => [
                ['arquivo' => UploadedFile::fake()->create('programa.pdf', 100, 'application/pdf')],
            ],
        ]);

        $response->assertRedirect('/events');

        $attachment = Attachment::firstOrFail();

        $this->assertFalse(str_starts_with($attachment->caminhoArquivo, '/'));
        $this->assertFalse(str_starts_with($attachment->caminhoArquivo, DIRECTORY_SEPARATOR));
        $this->assertTrue(Storage::disk('local')->exists($attachment->caminhoArquivo));

        $this->actingAs($user)->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertDownload('programa.pdf');
    }

    public function test_event_update_persists_a_relative_attachment_path()
    {
        Storage::fake('local');
        Mail::fake();

        $user = UserFactory::new()->create();
        $event = EventFactory::new()->create(['cadastradorID' => $user->id]);

        $idioma = LanguageFactory::new()->create();
        $modalidade = ModalityFactory::new()->create();
        $local = LocationFactory::new()->create();
        $tipo = KindFactory::new()->create();

        $response = $this->actingAs($user)->patch(route('events.update', $event), [
            'titulo' => 'Evento atualizado com anexo',
            'cadastradorID' => $user->id,
            'dataInicial' => now()->addDays(12)->format('d/m/Y'),
            'horarioInicial' => '14:00',
            'local' => $local->nome,
            'gratuito' => 1,
            'emiteCertificado' => 1,
            'exigeInscricao' => 0,
            'nomeOrganizador' => 'Organizador de Teste',
            'idiomaID' => $idioma->id,
            'modalidadeID' => $modalidade->id,
            'tipo' => $tipo->nome,
            'descricao' => 'Descrição atualizada do evento.',
            'anexosIDs' => [],
            'anexosNovos' => [
                ['arquivo' => UploadedFile::fake()->create('relatorio.pdf', 100, 'application/pdf')],
            ],
        ]);

        $response->assertRedirect('/events');

        $attachment = Attachment::firstOrFail();

        $this->assertFalse(str_starts_with($attachment->caminhoArquivo, '/'));
        $this->assertFalse(str_starts_with($attachment->caminhoArquivo, DIRECTORY_SEPARATOR));
        $this->assertTrue(Storage::disk('local')->exists($attachment->caminhoArquivo));
    }
}
