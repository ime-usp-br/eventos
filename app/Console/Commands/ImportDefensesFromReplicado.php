<?php

namespace App\Console\Commands;

use App\Services\ReplicadoDefenseImporter;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ImportDefensesFromReplicado extends Command
{
    public const LOCK_KEY = 'import:defenses';

    public const TIMEOUT_EXIT_CODE = ReplicadoDefenseImporter::TIMEOUT_EXIT_CODE;

    protected $signature = 'import:defenses';

    protected $description = 'Importa as defesas do Replicado para a base local';

    public function handle(ReplicadoDefenseImporter $importer): int
    {
        $lock = Cache::lock(self::LOCK_KEY, (int) config('import.defenses.lock_ttl', 3600));

        if (! $lock->get()) {
            $message = 'Importação de defesas do Replicado já em execução; execução sobreposta ignorada.';

            Log::channel('alerts')->warning($message);
            $this->warn($message);

            return self::SUCCESS;
        }

        try {
            $result = $this->importWithTimeoutAndRetry($importer);
        } catch (Throwable $exception) {
            return $this->failWithAlert($exception);
        } finally {
            $lock->release();
        }

        $rejected = count($result['rejected'] ?? []);

        $this->info(sprintf(
            'Importação concluída: %d aluno(s) processado(s), %d ignorado(s), %d rejeitado(s).',
            $result['processed'],
            $result['skipped'],
            $rejected
        ));

        if ($rejected > 0) {
            Log::channel('alerts')->warning('Importação de defesas concluída com registros rejeitados.', [
                'processed' => $result['processed'],
                'skipped' => $result['skipped'],
                'rejected' => $rejected,
            ]);
        }

        return self::SUCCESS;
    }

    /**
     * @return array{processed:int,skipped:int,rejected:array<int,array<string,mixed>>}
     */
    private function importWithTimeoutAndRetry(ReplicadoDefenseImporter $importer): array
    {
        $attempts = max(1, (int) config('import.defenses.retry_attempts', 3));
        $sleepMilliseconds = max(0, (int) config('import.defenses.retry_sleep_ms', 1000));
        $timeout = max(1, (int) config('import.defenses.timeout', 300));

        $lastException = null;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                return $this->runWithTimeout($timeout, fn () => $importer->import());
            } catch (Throwable $exception) {
                if ($exception instanceof RuntimeException && $exception->getCode() === self::TIMEOUT_EXIT_CODE) {
                    Log::channel('alerts')->error('Importação de defesas do Replicado excedeu o tempo limite.', [
                        'timeout' => $timeout,
                        'exception' => $exception::class,
                    ]);

                    throw $exception;
                }

                $lastException = $exception;

                Log::channel('alerts')->warning('Tentativa de importação de defesas do Replicado falhou.', [
                    'attempt' => $attempt,
                    'attempts' => $attempts,
                    'exception' => $exception::class,
                ]);

                if ($attempt < $attempts && $sleepMilliseconds > 0) {
                    usleep($sleepMilliseconds * 1000);
                }
            }
        }

        throw $lastException;
    }

    /**
     * @return array{processed:int,skipped:int,rejected:array<int,array<string,mixed>>}
     */
    private function runWithTimeout(int $seconds, Closure $callback): array
    {
        if (! function_exists('pcntl_alarm') || ! function_exists('pcntl_signal')) {
            $previousLimit = (int) ini_get('max_execution_time');
            set_time_limit($seconds);

            try {
                return $callback();
            } finally {
                set_time_limit($previousLimit);
            }
        }

        $previousHandler = pcntl_signal_get_handler(SIGALRM);
        $previousAsync = pcntl_async_signals(true);

        pcntl_signal(SIGALRM, function () use ($seconds): void {
            throw new RuntimeException(
                "A importação excedeu o tempo limite de {$seconds} segundos.",
                self::TIMEOUT_EXIT_CODE
            );
        });

        pcntl_alarm($seconds);

        try {
            return $callback();
        } finally {
            pcntl_alarm(0);
            pcntl_signal(SIGALRM, $previousHandler ?: SIG_DFL);
            pcntl_async_signals($previousAsync);
        }
    }

    private function failWithAlert(Throwable $exception): int
    {
        $message = 'Falha ao importar defesas do Replicado.';

        Log::channel('alerts')->error($message, [
            'exception' => $exception::class,
        ]);

        $this->error($message);

        return self::FAILURE;
    }
}
