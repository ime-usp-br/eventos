<?php

namespace Tests\Unit\Services;

use App\Models\Attachment;
use App\Services\Privacy\PrivacyDatabaseAdapter;
use App\Services\Privacy\PrivacyLogAdapter;
use App\Services\Privacy\PrivacyQueueAdapter;
use App\Services\Privacy\PrivacyStorageAdapter;
use App\Services\PrivacyRetentionService;
use Mockery;
use Tests\TestCase;

class PrivacyAdaptersTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    private function adapters(
        ?PrivacyDatabaseAdapter $db = null,
        ?PrivacyStorageAdapter $storage = null,
        ?PrivacyLogAdapter $logs = null,
        ?PrivacyQueueAdapter $queues = null
    ): array {
        return [
            $db ?? Mockery::mock(PrivacyDatabaseAdapter::class)->shouldIgnoreMissing(),
            $storage ?? Mockery::mock(PrivacyStorageAdapter::class)->shouldIgnoreMissing(),
            $logs ?? Mockery::mock(PrivacyLogAdapter::class)->shouldIgnoreMissing(),
            $queues ?? Mockery::mock(PrivacyQueueAdapter::class)->shouldIgnoreMissing(),
        ];
    }

    public function test_retention_delegates_log_redaction_with_normalized_needles(): void
    {
        $logs = Mockery::mock(PrivacyLogAdapter::class);
        $logs->shouldReceive('redact')
            ->once()
            ->with(['abcde'], false)
            ->andReturn(['files' => 2, 'touched' => 1, 'redacted' => 1]);

        [$db, $storage, , $queues] = $this->adapters(logs: $logs);
        $retention = new PrivacyRetentionService($db, $storage, $logs, $queues);

        $result = $retention->redactLogsContaining(['abcde', 'ab', ' abcde ']);

        $this->assertSame(['files' => 2, 'touched' => 1, 'redacted' => 1], $result);
    }

    public function test_retention_delegates_log_scan_and_queue_hygiene(): void
    {
        $logs = Mockery::mock(PrivacyLogAdapter::class);
        $logs->shouldReceive('scan')
            ->once()
            ->with(['xyz123'])
            ->andReturn(['files' => 3, 'matches' => 2]);

        $queues = Mockery::mock(PrivacyQueueAdapter::class);
        $queues->shouldReceive('matches')
            ->once()
            ->with(['xyz123'])
            ->andReturn(4);
        $queues->shouldReceive('scrub')
            ->once()
            ->with(['xyz123'], true)
            ->andReturn(3);

        [$db, $storage, , ] = $this->adapters(logs: $logs, queues: $queues);
        $retention = new PrivacyRetentionService($db, $storage, $logs, $queues);

        $this->assertSame(['files' => 3, 'matches' => 2], $retention->scanLogsContaining(['xyz123', 'x']));
        $this->assertSame(['files' => 0, 'matches' => 4], $retention->queueMatches(['xyz123']));
        $this->assertSame(3, $retention->scrubQueuesContaining(['xyz123'], true));
    }

    public function test_retention_delegates_google_calendar_presence_to_database_adapter(): void
    {
        $db = Mockery::mock(PrivacyDatabaseAdapter::class);
        $db->shouldReceive('hasTable')
            ->once()
            ->with('google_calendars')
            ->andReturn(false);

        [$db, $storage, $logs, $queues] = $this->adapters(db: $db);
        $retention = new PrivacyRetentionService($db, $storage, $logs, $queues);

        $this->assertFalse($retention->googleCalendarPresent());
    }

    public function test_delete_attachment_removes_file_and_row_through_adapters(): void
    {
        $attachment = (new Attachment())->forceFill([
            'id' => 99,
            'nome' => 'documento.pdf',
            'caminhoArquivo' => 'attachments/documento.pdf',
        ]);

        $storage = Mockery::mock(PrivacyStorageAdapter::class);
        $storage->shouldReceive('delete')
            ->once()
            ->with('attachments/documento.pdf')
            ->andReturn(true);

        $db = Mockery::mock(PrivacyDatabaseAdapter::class);
        $db->shouldReceive('hasTable')
            ->once()
            ->with('privacy_audit_logs')
            ->andReturn(false);
        $db->shouldReceive('deleteModel')
            ->once()
            ->with(Mockery::on(fn ($model) => $model === $attachment));

        [$db, $storage, $logs, $queues] = $this->adapters(db: $db, storage: $storage);
        $retention = new PrivacyRetentionService($db, $storage, $logs, $queues);

        $this->assertSame(['files' => 1], $retention->deleteAttachment($attachment));
    }

    public function test_log_adapter_redacts_and_scans_an_isolated_directory(): void
    {
        $directory = sys_get_temp_dir().'/privacy-log-'.uniqid('', true);
        mkdir($directory, 0777, true);
        $file = $directory.'/app.log';
        file_put_contents($file, "INFO atendimento titular@example.test".PHP_EOL.'INFO outro registro'.PHP_EOL);

        try {
            $adapter = new PrivacyLogAdapter($directory);

            $this->assertSame(['files' => 1, 'matches' => 1], $adapter->scan(['titular@example.test']));

            $result = $adapter->redact(['titular@example.test']);

            $this->assertSame(['files' => 1, 'touched' => 1, 'redacted' => 1], $result);

            $contents = (string) file_get_contents($file);
            $this->assertStringNotContainsString('titular@example.test', $contents);
            $this->assertStringContainsString('[REDACTED]', $contents);
        } finally {
            @unlink($file);
            @rmdir($directory);
        }
    }
}
