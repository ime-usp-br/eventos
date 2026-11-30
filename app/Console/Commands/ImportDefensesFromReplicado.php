<?php

namespace App\Console\Commands;

use App\Services\ReplicadoDefenseImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImportDefensesFromReplicado extends Command
{
    protected $signature = 'import:defenses';

    protected $description = 'Importa as defesas do Replicado para a base local';

    public function handle(ReplicadoDefenseImporter $importer): int
    {
        try {
            $result = $importer->import();
        } catch (Throwable $exception) {
            Log::error('Falha ao importar defesas do Replicado.', [
                'exception' => $exception,
            ]);

            $this->error('Falha ao importar defesas do Replicado: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Importação concluída: %d aluno(s) processado(s), %d ignorado(s).',
            $result['processed'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
