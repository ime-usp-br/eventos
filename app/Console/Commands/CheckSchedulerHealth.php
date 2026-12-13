<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckSchedulerHealth extends Command
{
    public const CACHE_PREFIX = 'scheduler:last_success:';

    public const DEFAULT_MAX_AGE_SECONDS = 93600;

    public const DEFAULT_FAILED_JOBS_THRESHOLD = 25;

    public const TASKS = [
        'ImportDefesesFromReplicadoTask' => 259200,
        'PurgeRegistrationsTask' => 93600,
        'AnonymizeAcademicDataTask' => 691200,
        'PrunePrivacyArtifactsTask' => 93600,
    ];

    protected $signature = 'observability:check-scheduler
        {--max-age= : Idade máxima em segundos aplicada a todas as rotinas monitoradas}
        {--failed-jobs-threshold= : Quantidade de tarefas falhas que dispara o alerta}';

    protected $description = 'Alerta quando rotinas agendadas deixam de rodar ou a fila falha acumula';

    public function handle(): int
    {
        $maxAgeOverride = (int) ($this->option('max-age') ?? 0);
        $failedJobsThreshold = $this->failedJobsThreshold();
        $now = now()->timestamp;

        $problems = [];

        foreach (self::TASKS as $task => $taskMaxAge) {
            $maxAge = $maxAgeOverride > 0 ? $maxAgeOverride : $taskMaxAge;
            $lastSuccess = Cache::get(self::CACHE_PREFIX.$task);

            if (! is_int($lastSuccess) && ! is_numeric($lastSuccess)) {
                $problems[] = [
                    'message' => sprintf('Rotina agendada "%s" não registrou execução bem-sucedida.', $task),
                    'context' => ['task' => $task, 'max_age_seconds' => $maxAge],
                ];

                continue;
            }

            $age = $now - (int) $lastSuccess;

            if ($age > $maxAge) {
                $problems[] = [
                    'message' => sprintf(
                        'Rotina agendada "%s" atrasada: última execução há %d segundos (limite %d).',
                        $task,
                        $age,
                        $maxAge
                    ),
                    'context' => ['task' => $task, 'age_seconds' => $age, 'max_age_seconds' => $maxAge],
                ];
            }
        }

        $failedJobs = (int) DB::table(config('queue.failed.table', 'failed_jobs'))->count();

        if ($failedJobs >= $failedJobsThreshold) {
            $problems[] = [
                'message' => sprintf(
                    'Fila falha acumulada: %d tarefa(s) (limite %d).',
                    $failedJobs,
                    $failedJobsThreshold
                ),
                'context' => ['failed_jobs' => $failedJobs, 'threshold' => $failedJobsThreshold],
            ];
        }

        foreach ($problems as $problem) {
            Log::channel('alerts')->error($problem['message'], $problem['context']);
        }

        if ($problems !== []) {
            $this->error('Saúde operacional comprometida: alerta emitido no canal configurado.');

            return self::FAILURE;
        }

        $this->info('Rotinas agendadas e fila falha dentro dos limites operacionais.');

        return self::SUCCESS;
    }

    private function failedJobsThreshold(): int
    {
        $option = $this->option('failed-jobs-threshold');

        if ($option === null || $option === '') {
            return self::DEFAULT_FAILED_JOBS_THRESHOLD;
        }

        return max(1, (int) $option);
    }
}
