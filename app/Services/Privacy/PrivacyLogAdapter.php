<?php

namespace App\Services\Privacy;

class PrivacyLogAdapter
{
    private const REDACTION = '[REDACTED]';

    public function __construct(private ?string $directory = null)
    {
    }

    /**
     * Expurga identificadores dos arquivos de log, opcionalmente em dry-run.
     *
     * @param array<int,string> $needles
     * @return array{files:int,touched:int,redacted:int}
     */
    public function redact(array $needles, bool $dryRun = false): array
    {
        $files = $this->files();
        $redacted = 0;
        $touched = 0;

        foreach ($files as $file) {
            $contents = @file_get_contents($file);

            if ($contents === false) {
                continue;
            }

            $lines = preg_split('/\r\n|\r|\n/', $contents) ?: [];
            $changed = false;

            foreach ($lines as &$line) {
                foreach ($needles as $needle) {
                    if (mb_stripos($line, $needle) === false) {
                        continue;
                    }

                    $line = preg_replace('/'.preg_quote($needle, '/').'/iu', self::REDACTION, $line) ?? $line;
                    $changed = true;
                    $redacted++;

                    break;
                }
            }
            unset($line);

            if ($changed) {
                $touched++;

                if (! $dryRun) {
                    $this->rewrite($file, $lines);
                }
            }
        }

        return ['files' => count($files), 'touched' => $touched, 'redacted' => $redacted];
    }

    /**
     * Conta ocorrências dos identificadores nos arquivos de log.
     *
     * @param array<int,string> $needles
     * @return array{files:int,matches:int}
     */
    public function scan(array $needles): array
    {
        $files = $this->files();
        $matches = 0;

        foreach ($files as $file) {
            $contents = @file_get_contents($file);

            if ($contents === false) {
                continue;
            }

            foreach ($needles as $needle) {
                $matches += substr_count(mb_strtolower($contents), mb_strtolower($needle));
            }
        }

        return ['files' => count($files), 'matches' => $matches];
    }

    /**
     * Reescreve o arquivo via temporário + rename atômico para não corromper
     * o log caso o processo seja interrompido.
     *
     * @param array<int,string> $lines
     */
    private function rewrite(string $file, array $lines): void
    {
        $payload = implode(PHP_EOL, $lines);
        $temporary = $file.'.'.getmypid().'.tmp';

        if (@file_put_contents($temporary, $payload, LOCK_EX) === false) {
            @file_put_contents($file, $payload, LOCK_EX);

            return;
        }

        if (! @rename($temporary, $file)) {
            @file_put_contents($file, $payload, LOCK_EX);
            @unlink($temporary);
        }
    }

    /**
     * @return array<int,string>
     */
    private function files(): array
    {
        $directory = $this->directory ?? storage_path('logs');

        return glob(rtrim($directory, '/').'/*.log') ?: [];
    }
}
