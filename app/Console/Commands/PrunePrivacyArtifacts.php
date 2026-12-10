<?php

namespace App\Console\Commands;

use App\Models\DataSubjectRequest;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PrunePrivacyArtifacts extends Command
{
    protected $signature = 'privacy:prune-artifacts
        {--dry-run : Relata o que seria descartado sem alterar arquivos nem filas}';

    protected $description = 'Descarta evidências vencidas, quarentenas antigas, logs e tarefas falhas expiradas preservando a trilha mínima';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $evidenceDays = (int) config('privacy.dsar.evidence_retention_days', 30);
        $technicalDays = (int) config('privacy.entities.logs.retention_days', 90);
        $queueDays = (int) config('privacy.entities.queues.retention_days', 30);

        $evidence = $this->pruneEvidence($evidenceDays, $dryRun);
        $quarantine = $this->pruneQuarantine($evidenceDays, $dryRun);
        $logResult = $this->pruneLogs($technicalDays, $dryRun);
        $queueResult = $this->pruneQueues($queueDays, $dryRun);

        $this->table(
            ['Artefato', 'Descartados'],
            [
                ['evidências', $evidence],
                ['quarentenas', $quarantine['sessions']],
                ['arquivos de quarentena', $quarantine['files']],
                ['arquivos de log', $logResult],
                ['jobs pendentes', $queueResult['jobs']],
                ['jobs falhos', $queueResult['failed_jobs']],
            ]
        );

        $summary = [
            'dry_run' => $dryRun,
            'evidence_retention_days' => $evidenceDays,
            'technical_retention_days' => $technicalDays,
            'queue_retention_days' => $queueDays,
            'evidence' => $evidence,
            'quarantine' => $quarantine,
            'logs' => $logResult,
            'queues' => $queueResult,
        ];

        if ($dryRun) {
            $this->info('Dry-run: nenhuma evidência, quarentena, log ou fila foi alterada.');
        } else {
            Log::channel('alerts')->info('Descarte de evidências e artefatos técnicos de privacidade executado.', $summary);
            $this->info('Descarte de evidências e artefatos técnicos concluído.');
        }

        return self::SUCCESS;
    }

    private function pruneEvidence(int $days, bool $dryRun): int
    {
        $cutoff = now()->subDays(max(0, $days));
        $pruned = 0;

        DataSubjectRequest::query()
            ->whereNotNull('evidence_path')
            ->orderBy('id')
            ->chunkById(200, function ($requests) use (&$pruned, $cutoff, $dryRun): void {
                foreach ($requests as $request) {
                    $agedAt = $request->completed_at ?? $request->received_at ?? $request->created_at;

                    if ($agedAt === null || Carbon::instance($agedAt)->greaterThan($cutoff)) {
                        continue;
                    }

                    $path = (string) $request->evidence_path;

                    if ($path === '') {
                        continue;
                    }

                    if (Storage::disk('local')->exists($path)) {
                        if (! $dryRun) {
                            Storage::disk('local')->delete($path);
                        }

                        $pruned++;
                    }
                }
            });

        return $pruned;
    }

    /**
     * @return array{sessions:int,files:int}
     */
    private function pruneQuarantine(int $days, bool $dryRun): array
    {
        $files = Storage::disk('local')->allFiles('privacy/quarantine');

        if ($files === []) {
            return ['sessions' => 0, 'files' => 0];
        }

        $cutoff = now()->subDays(max(0, $days));
        $sessions = [];

        foreach ($files as $file) {
            if (! str_ends_with($file, '/manifest.json')) {
                continue;
            }

            $contents = Storage::disk('local')->get($file);
            $manifest = $contents === null ? null : json_decode($contents, true);

            if (! is_array($manifest)) {
                continue;
            }

            $stamp = $manifest['finished_at'] ?? $manifest['started_at'] ?? null;

            if (! is_string($stamp) || $stamp === '') {
                continue;
            }

            try {
                $agedAt = Carbon::parse($stamp);
            } catch (Throwable) {
                continue;
            }

            if ($agedAt->greaterThan($cutoff)) {
                continue;
            }

            $sessions[dirname($file)] = true;
        }

        $removed = 0;

        foreach (array_keys($sessions) as $directory) {
            foreach ($files as $file) {
                if (! str_starts_with($file, $directory.'/')) {
                    continue;
                }

                if (! $dryRun) {
                    Storage::disk('local')->delete($file);
                }

                $removed++;
            }
        }

        return ['sessions' => count($sessions), 'files' => $removed];
    }

    private function pruneLogs(int $days, bool $dryRun): int
    {
        $cutoff = now()->subDays(max(0, $days))->timestamp;
        $removed = 0;

        foreach (glob(storage_path('logs').'/*.log') ?: [] as $file) {
            $modifiedAt = @filemtime($file);

            if ($modifiedAt === false || $modifiedAt > $cutoff) {
                continue;
            }

            $removed++;

            if (! $dryRun) {
                @unlink($file);
            }
        }

        return $removed;
    }

    /**
     * @return array{jobs:int,failed_jobs:int}
     */
    private function pruneQueues(int $days, bool $dryRun): array
    {
        $cutoff = now()->subDays(max(0, $days));
        $result = ['jobs' => 0, 'failed_jobs' => 0];

        if (Schema::hasTable('failed_jobs')) {
            $query = DB::table('failed_jobs')->where('failed_at', '<=', $cutoff);
            $result['failed_jobs'] = (clone $query)->count();

            if (! $dryRun) {
                $query->delete();
            }
        }

        if (Schema::hasTable('jobs')) {
            $query = DB::table('jobs')->where('created_at', '<=', $cutoff->timestamp);
            $result['jobs'] = (clone $query)->count();

            if (! $dryRun) {
                $query->delete();
            }
        }

        return $result;
    }
}
