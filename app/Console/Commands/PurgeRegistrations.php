<?php

namespace App\Console\Commands;

use App\Services\PrivacyRetentionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PurgeRegistrations extends Command
{
    protected $signature = 'privacy:purge-registrations {--dry-run : Relata o que seria expurgado sem alterar dados}';

    protected $description = 'Expurga inscrições e anexos vencidos conforme a política de retenção';

    public function handle(PrivacyRetentionService $retention): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $registrations = $retention->purgeRegistrations($dryRun);
        $attachments = $retention->purgeAttachments($dryRun);

        $this->table(
            ['Entidade', 'Elegíveis', 'Ignorados', 'Filas', 'Arquivos'],
            [
                [
                    'registrations',
                    $registrations['processed'],
                    $registrations['skipped'],
                    $registrations['queues'],
                    '-',
                ],
                [
                    'attachments',
                    $attachments['processed'],
                    $attachments['skipped'],
                    '-',
                    $attachments['files'],
                ],
            ]
        );

        $summary = [
            'dry_run' => $dryRun,
            'registrations' => $registrations,
            'attachments' => $attachments,
        ];

        if ($dryRun) {
            $this->info('Dry-run: nenhuma inscrição, anexo, fila ou arquivo foi alterado.');
        } else {
            Log::channel('alerts')->info('Expurgo de retenção de inscrições e anexos executado.', $summary);
            $this->info('Expurgo de retenção concluído.');
        }

        return self::SUCCESS;
    }
}
