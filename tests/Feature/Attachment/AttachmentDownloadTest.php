<?php

namespace Tests\Feature\Attachment;

use Database\Factories\AttachmentFactory;
use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_attachment_is_read_from_the_local_disk_and_downloaded()
    {
        Storage::fake('local');

        $event = EventFactory::new()->create(['aprovado' => true]);
        $path = 'attachments/documento.pdf';

        Storage::disk('local')->put($path, 'conteúdo do anexo de teste');

        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'documento.pdf',
            'caminhoArquivo' => $path,
        ]);

        $response = $this->get(route('attachments.download', $attachment));

        $response->assertOk();
        $response->assertDownload('documento.pdf');
    }

    public function test_attachment_without_extension_in_name_receives_extension_from_stored_path()
    {
        Storage::fake('local');

        $event = EventFactory::new()->create(['aprovado' => true]);
        $path = 'attachments/relatorio.pdf';

        Storage::disk('local')->put($path, 'relatório de teste');

        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'nome' => 'relatorio',
            'caminhoArquivo' => $path,
        ]);

        $response = $this->get(route('attachments.download', $attachment));

        $response->assertOk();
        $response->assertDownload('relatorio.pdf');
    }
}
