<?php

namespace App\Console\Commands;

use App\Services\PrivacyRetentionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AnonymizeAcademicData extends Command
{
    protected $signature = 'privacy:anonymize-academic {--dry-run : Relata o que seria anonimizado sem alterar dados}';

    protected $description = 'Anonimiza dados acadêmicos e usuários após o prazo de guarda, de forma irreversível';

    public function handle(PrivacyRetentionService $retention): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $results = $retention->anonymizeAcademicData($dryRun);

        $rows = [];

        foreach ($results as $entity => $result) {
            $rows[] = [$entity, $result['processed'], $result['skipped']];
        }

        $this->table(['Entidade', 'Elegíveis', 'Ignorados'], $rows);

        if ($dryRun) {
            $this->info('Dry-run: nenhum dado acadêmico ou usuário foi anonimizado.');
        } else {
            Log::channel('alerts')->info('Anonimização de dados acadêmicos e usuários executada.', [
                'dry_run' => false,
                'results' => $results,
            ]);
            $this->info('Anonimização de retenção concluída.');
        }

        return self::SUCCESS;
    }
}
