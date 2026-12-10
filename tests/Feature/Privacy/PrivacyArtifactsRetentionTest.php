<?php

namespace Tests\Feature\Privacy;

use App\Models\DataSubjectRequest;
use App\Models\PrivacyAuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivacyArtifactsRetentionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<int,string>
     */
    private array $tempLogFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempLogFiles as $file) {
            if (File::exists($file)) {
                File::delete($file);
            }
        }

        parent::tearDown();
    }

    private function requestWithEvidence(?\DateTimeInterface $agedAt = null): DataSubjectRequest
    {
        $agedAt = $agedAt ?? now()->subDays(60);
        $path = 'privacy/dsar/test-'.uniqid('', true).'.json';

        Storage::disk('local')->put($path, '{"titular":"titular@example.test"}');

        $request = DataSubjectRequest::create([
            'request_type' => 'export',
            'subject_type' => 'registration',
            'subject_id' => '1',
            'status' => 'completed',
            'received_at' => $agedAt,
            'due_at' => $agedAt,
            'completed_at' => $agedAt,
            'operator' => 'dpo@example.test',
            'scope' => ['registrations'],
            'evidence_path' => $path,
        ]);

        PrivacyAuditLog::create([
            'data_subject_request_id' => $request->id,
            'action' => 'dsar_export',
            'entity' => 'dsar',
            'result' => 'success',
            'scope' => ['registrations'],
            'evidence_path' => $path,
            'occurred_at' => $agedAt,
        ]);

        return $request;
    }

    public function test_prune_removes_expired_evidence_and_preserves_minimal_trail(): void
    {
        $old = $this->requestWithEvidence(now()->subDays(60));
        $recent = $this->requestWithEvidence(now());

        config(['privacy.dsar.evidence_retention_days' => 30]);

        $this->artisan('privacy:prune-artifacts')->assertExitCode(0);

        Storage::disk('local')->assertMissing($old->evidence_path);
        Storage::disk('local')->assertExists($recent->evidence_path);

        $this->assertDatabaseHas('data_subject_requests', ['id' => $old->id]);
        $this->assertDatabaseHas('privacy_audit_logs', [
            'data_subject_request_id' => $old->id,
            'action' => 'dsar_export',
        ]);
    }

    public function test_prune_removes_old_logs_and_expired_jobs_but_keeps_recent_and_trail(): void
    {
        $oldLog = $this->writeLog('old-'.uniqid('', true).'.log', 'INFO registro antigo', now()->subDays(120));
        $recentLog = $this->writeLog('recent-'.uniqid('', true).'.log', 'INFO registro recente', now());

        DB::table('failed_jobs')->insert([
            'uuid' => 'old-failed-job',
            'connection' => 'database',
            'queue' => 'default',
            'payload' => 'old-failed-payload',
            'exception' => 'falha antiga',
            'failed_at' => now()->subDays(40),
        ]);

        DB::table('failed_jobs')->insert([
            'uuid' => 'recent-failed-job',
            'connection' => 'database',
            'queue' => 'default',
            'payload' => 'recent-failed-payload',
            'exception' => 'falha recente',
            'failed_at' => now()->subDay(),
        ]);

        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => 'old-job-payload',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->subDays(40)->timestamp,
            'created_at' => now()->subDays(40)->timestamp,
        ]);

        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => 'recent-job-payload',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);

        $audit = PrivacyAuditLog::create([
            'action' => 'purge',
            'entity' => 'registrations',
            'result' => 'success',
            'scope' => ['registrations'],
            'occurred_at' => now()->subDays(400),
        ]);

        $this->artisan('privacy:prune-artifacts')->assertExitCode(0);

        $this->assertFalse(File::exists($oldLog));
        $this->assertTrue(File::exists($recentLog));

        $this->assertDatabaseMissing('failed_jobs', ['uuid' => 'old-failed-job']);
        $this->assertDatabaseHas('failed_jobs', ['uuid' => 'recent-failed-job']);

        $this->assertDatabaseMissing('jobs', ['payload' => 'old-job-payload']);
        $this->assertDatabaseHas('jobs', ['payload' => 'recent-job-payload']);

        $this->assertDatabaseHas('privacy_audit_logs', ['id' => $audit->id]);
    }

    public function test_prune_removes_expired_quarantine_sessions_and_keeps_recent(): void
    {
        $this->writeQuarantineSession('request-1', now()->subDays(60));
        $this->writeQuarantineSession('request-2', now());

        $this->artisan('privacy:prune-artifacts')->assertExitCode(0);

        Storage::disk('local')->assertMissing('privacy/quarantine/request-1/manifest.json');
        Storage::disk('local')->assertMissing('privacy/quarantine/request-1/file-0.bak');

        Storage::disk('local')->assertExists('privacy/quarantine/request-2/manifest.json');
        Storage::disk('local')->assertExists('privacy/quarantine/request-2/file-0.bak');
    }

    public function test_prune_dry_run_reports_without_deleting(): void
    {
        $old = $this->requestWithEvidence(now()->subDays(60));

        config(['privacy.dsar.evidence_retention_days' => 30]);

        $this->artisan('privacy:prune-artifacts', ['--dry-run' => true])->assertExitCode(0);

        Storage::disk('local')->assertExists($old->evidence_path);
        $this->assertDatabaseHas('data_subject_requests', ['id' => $old->id]);
    }

    public function test_assisted_channel_config_exposes_designated_responsible(): void
    {
        $this->assertSame(
            'Ayrton Douglas Freitas Guimarães',
            config('privacy.dsar.channels.assisted_responsible')
        );
        $this->assertNotEmpty(config('privacy.dsar.channels.assisted_email'));
        $this->assertSame(config('privacy.dsar.channels.email'), config('privacy.dsar.channels.assisted_email'));
    }

    private function writeLog(string $name, string $contents, \DateTimeInterface $modifiedAt): string
    {
        $path = storage_path('logs/'.$name);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents.PHP_EOL);
        touch($path, $modifiedAt->getTimestamp());
        $this->tempLogFiles[] = $path;

        return $path;
    }

    private function writeQuarantineSession(string $reference, \DateTimeInterface $agedAt): void
    {
        $manifest = [
            'reference' => $reference,
            'status' => 'rolled_back',
            'intent' => ['request_id' => $reference],
            'started_at' => $agedAt->format(\DateTimeInterface::ATOM),
            'finished_at' => $agedAt->format(\DateTimeInterface::ATOM),
            'effects' => [],
            'files' => [],
            'logs' => [],
        ];

        Storage::disk('local')->put(
            'privacy/quarantine/'.$reference.'/manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
        Storage::disk('local')->put('privacy/quarantine/'.$reference.'/file-0.bak', 'conteudo recuperavel');
    }
}
