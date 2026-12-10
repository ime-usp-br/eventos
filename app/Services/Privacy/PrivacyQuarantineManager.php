<?php

namespace App\Services\Privacy;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Contrato único de quarentena e reconciliação pós-commit para operações
 * destrutivas de atendimento a titulares.
 *
 * A intenção e o manifesto de reconciliação são gravados antes de qualquer
 * mutação. Efeitos em disco são copiados para a quarentena antes da transação
 * de banco; em caso de reversão o original é restaurado e a cópia permanece
 * recuperável; após o commit a reconciliação descarta as cópias.
 */
class PrivacyQuarantineManager
{
    private const ROOT = 'privacy/quarantine';

    public function referenceForRequest(int|string $requestId): string
    {
        return 'request-'.$requestId;
    }

    /**
     * Registra a intenção antes da mutação e cria o manifesto de reconciliação.
     *
     * @param array<string,mixed> $intent
     */
    public function begin(string $reference, array $intent): array
    {
        $manifest = [
            'reference' => $reference,
            'status' => 'pending',
            'intent' => $intent,
            'started_at' => now()->toIso8601String(),
            'finished_at' => null,
            'effects' => [],
            'files' => [],
            'logs' => [],
        ];

        $this->writeManifest($reference, $manifest);

        return $manifest;
    }

    /**
     * Copia arquivos do disco local para a quarentena antes da transação.
     * Caminhos já estagiados são ignorados, permitindo reavaliação incremental
     * quando um anexo aparece entre o staging e o commit.
     *
     * @param array<int,string> $paths
     */
    public function stageFiles(string $reference, array $paths): int
    {
        $manifest = $this->requireManifest($reference);
        $staged = count($manifest['files']);

        foreach ($this->newPaths($manifest['files'], $paths) as $path) {
            if (! $this->exists($path)) {
                continue;
            }

            $contents = $this->get($path);

            if ($contents === null) {
                continue;
            }

            $backup = $this->backupPath($reference, 'file', $staged);
            $this->storagePut($backup, $contents);

            $manifest['files'][] = ['original' => $path, 'backup' => $backup];
            $staged++;
        }

        $this->writeManifest($reference, $manifest);

        return $staged;
    }

    /**
     * Copia arquivos de log do sistema de arquivos para a quarentena.
     * Caminhos já estagiados são ignorados.
     *
     * @param array<int,string> $absolutePaths
     */
    public function stageLogFiles(string $reference, array $absolutePaths): int
    {
        $manifest = $this->requireManifest($reference);
        $staged = count($manifest['logs']);

        foreach ($this->newPaths($manifest['logs'], $absolutePaths) as $path) {
            if (! File::exists($path)) {
                continue;
            }

            $contents = File::get($path);
            $backup = $this->backupPath($reference, 'log', $staged);
            $this->storagePut($backup, $contents);

            $manifest['logs'][] = ['original' => $path, 'backup' => $backup];
            $staged++;
        }

        $this->writeManifest($reference, $manifest);

        return $staged;
    }

    /**
     * Candidatos que existem no disco e, portanto, podem ser estagiados.
     * Caminhos ausentes são intencionalmente ignorados (dados legados ou
     * importados), evitando que a ausência do arquivo seja tratada como uma
     * corrida entre o staging e a transação.
     *
     * @param array<int,string> $paths
     * @return array<int,string>
     */
    public function stageablePaths(array $paths): array
    {
        return array_values(array_filter(
            array_unique(array_filter($paths, static fn ($path): bool => is_string($path) && $path !== '')),
            fn (string $path): bool => $this->exists($path)
        ));
    }

    /**
     * Caminhos já presentes no manifesto, para comparação antes da mutação.
     *
     * @return array<int,string>
     */
    public function stagedFiles(string $reference): array
    {
        $manifest = $this->manifest($reference) ?? [];

        return array_values(array_map(
            static fn (array $entry): string => (string) $entry['original'],
            $manifest['files'] ?? []
        ));
    }

    /**
     * Reconciliação pós-commit: descarta as cópias e congela o manifesto.
     *
     * @param array<string,mixed> $effects
     */
    public function reconcile(string $reference, array $effects = []): array
    {
        $manifest = $this->requireManifest($reference);

        $removed = $this->deleteBackups($manifest);

        $manifest['status'] = 'committed';
        $manifest['finished_at'] = now()->toIso8601String();
        $manifest['effects'] = $effects;
        $manifest['removed_backups'] = $removed;

        $this->writeManifest($reference, $manifest);

        return $manifest;
    }

    /**
     * Reversão: restaura os arquivos de anexo a partir da quarentena e mantém
     * as cópias de log e de arquivo para recuperação posterior. Logs já
     * higienizados não são sobrescritos para não perder escritas concorrentes.
     */
    public function rollback(string $reference, array $effects = []): array
    {
        $manifest = $this->requireManifest($reference);
        $restored = 0;

        foreach ($manifest['files'] as $entry) {
            $contents = $this->get($entry['backup']);

            if ($contents === null) {
                continue;
            }

            $this->storagePut($entry['original'], $contents);
            $restored++;
        }

        $manifest['status'] = 'rolled_back';
        $manifest['finished_at'] = now()->toIso8601String();
        $manifest['effects'] = $effects;
        $manifest['restored'] = $restored;
        $manifest['logs_preserved'] = count($manifest['logs']);

        $this->writeManifest($reference, $manifest);

        return $manifest;
    }

    public function manifest(string $reference): ?array
    {
        $path = $this->manifestPath($reference);

        if (! $this->exists($path)) {
            return null;
        }

        $contents = $this->get($path);
        $decoded = $contents === null ? null : json_decode($contents, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<int,array{original:string,backup:string}> $staged
     * @param array<int,string> $paths
     * @return array<int,string>
     */
    private function newPaths(array $staged, array $paths): array
    {
        $known = array_map(static fn (array $entry): string => (string) $entry['original'], $staged);

        return array_values(array_diff(
            array_unique(array_filter($paths, static fn ($path): bool => is_string($path) && $path !== '')),
            $known
        ));
    }

    /**
     * @param array<string,mixed> $manifest
     * @return int quantidade de cópias descartadas
     */
    private function deleteBackups(array $manifest): int
    {
        $removed = 0;

        foreach (array_merge($manifest['files'] ?? [], $manifest['logs'] ?? []) as $entry) {
            if (! isset($entry['backup'])) {
                continue;
            }

            if ($this->exists($entry['backup'])) {
                $this->storageDelete($entry['backup']);
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * @return array<string,mixed>
     */
    private function requireManifest(string $reference): array
    {
        $manifest = $this->manifest($reference);

        if ($manifest === null) {
            throw new RuntimeException("Manifesto de quarentena ausente para {$reference}.");
        }

        return $manifest;
    }

    /**
     * @param array<string,mixed> $manifest
     */
    private function writeManifest(string $reference, array $manifest): void
    {
        $this->storagePut(
            $this->manifestPath($reference),
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
        );
    }

    private function exists(string $path): bool
    {
        return Storage::disk('local')->exists($path);
    }

    private function get(string $path): ?string
    {
        return $this->exists($path) ? Storage::disk('local')->get($path) : null;
    }

    private function storagePut(string $path, string $contents): bool
    {
        return Storage::disk('local')->put($path, $contents);
    }

    private function storageDelete(string $path): bool
    {
        return Storage::disk('local')->delete($path);
    }

    private function manifestPath(string $reference): string
    {
        return self::ROOT.'/'.$reference.'/manifest.json';
    }

    private function backupPath(string $reference, string $kind, int $index): string
    {
        return self::ROOT.'/'.$reference.'/'.$kind.'-'.$index.'.bak';
    }
}
