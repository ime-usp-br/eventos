<?php

namespace App\Services\Privacy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrivacyQueueAdapter
{
    /**
     * Remove jobs e jobs falhos cujo payload contenha algum dos identificadores.
     *
     * @param array<int,string> $needles
     * @return int quantidade de payloads afetados
     */
    public function scrub(array $needles, bool $dryRun = false): int
    {
        $count = $this->scrubTable('jobs', $needles, $dryRun);

        return $count + $this->scrubTable('failed_jobs', $needles, $dryRun);
    }

    /**
     * Conta payloads de fila que contenham algum dos identificadores.
     *
     * @param array<int,string> $needles
     */
    public function matches(array $needles): int
    {
        return $this->scrubTable('jobs', $needles, true)
            + $this->scrubTable('failed_jobs', $needles, true);
    }

    /**
     * @param array<int,string> $needles
     */
    private function scrubTable(string $table, array $needles, bool $dryRun): int
    {
        if ($needles === [] || ! Schema::hasTable($table)) {
            return 0;
        }

        $count = 0;

        DB::table($table)
            ->select('id', 'payload')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($table, $needles, $dryRun, &$count): void {
                $ids = [];

                foreach ($rows as $row) {
                    if ($this->containsAny((string) $row->payload, $needles)) {
                        $ids[] = $row->id;
                        $count++;
                    }
                }

                if (! $dryRun && $ids !== []) {
                    DB::table($table)->whereIn('id', $ids)->delete();
                }
            });

        return $count;
    }

    /**
     * @param array<int,string> $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (mb_stripos($haystack, $needle) !== false) {
                return true;
            }
        }

        return false;
    }
}
