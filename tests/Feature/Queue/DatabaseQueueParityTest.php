<?php

namespace Tests\Feature\Queue;

use App\Mail\NotifyAboutRegistration;
use App\Mail\NotifyModeratorAboutEvent;
use App\Mail\NotifyUserAboutEvent;
use Database\Factories\EventFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DatabaseQueueParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_mailables_are_queueable()
    {
        $this->assertTrue(is_subclass_of(NotifyAboutRegistration::class, ShouldQueue::class));
        $this->assertTrue(is_subclass_of(NotifyUserAboutEvent::class, ShouldQueue::class));
        $this->assertTrue(is_subclass_of(NotifyModeratorAboutEvent::class, ShouldQueue::class));
    }

    public function test_queue_visibility_timeout_exceeds_worker_timeout()
    {
        $workerTimeout = (int) config('queue.worker_timeout');
        $retryAfter = (int) config('queue.connections.database.retry_after');

        $this->assertGreaterThan(0, $workerTimeout);
        $this->assertGreaterThan(
            $workerTimeout,
            $retryAfter,
            'O retry_after da fila deve ser estritamente maior que o timeout do trabalhador.'
        );

        foreach (['beanstalkd', 'redis'] as $connection) {
            $this->assertGreaterThan(
                $workerTimeout,
                (int) config("queue.connections.{$connection}.retry_after"),
                "O retry_after da conexão {$connection} deve exceder o timeout do trabalhador."
            );
        }
    }

    public function test_entrypoint_rejects_retry_after_not_greater_than_worker_timeout()
    {
        $process = $this->entrypoint([
            'DEPLOY_ENV' => 'prod',
            'CONTAINER_ROLE' => 'worker',
            'QUEUE_WORKER_TIMEOUT' => '300',
            'QUEUE_RETRY_AFTER' => '300',
        ]);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('estritamente maior', $process->getErrorOutput());
    }

    public function test_production_entrypoint_blocks_silent_failed_job_discard()
    {
        $process = $this->entrypoint([
            'DEPLOY_ENV' => 'prod',
            'CONTAINER_ROLE' => 'worker',
            'QUEUE_FAILED_DRIVER' => 'null',
        ]);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('descarta tarefas falhas silenciosamente', $process->getErrorOutput());
    }

    public function test_serialized_notifications_are_processed_by_database_worker()
    {
        config([
            'queue.default' => 'database',
            'mail.default' => 'array',
        ]);

        $event = EventFactory::new()->create();

        Mail::to('inscrito@example.test')->queue(new NotifyAboutRegistration($event));
        Mail::to('criador@example.test')->queue(new NotifyUserAboutEvent($event));

        $this->assertSame(2, DB::table('jobs')->count());

        $payloads = DB::table('jobs')->pluck('payload')->implode("\n");
        $this->assertStringContainsString('NotifyAboutRegistration', $payloads);
        $this->assertStringContainsString('NotifyUserAboutEvent', $payloads);

        $transport = Mail::mailer()->getSymfonyTransport();
        $sentBefore = $transport->messages()->count();

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--queue' => 'default',
            '--stop-when-empty' => true,
            '--tries' => 1,
        ]);

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->assertSame($sentBefore + 2, $transport->messages()->count());
    }

    public function test_failed_worker_task_is_recorded_in_failed_jobs()
    {
        config(['queue.default' => 'database']);

        dispatch(new FailingDatabaseQueueJob);

        $this->assertSame(1, DB::table('jobs')->count());

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--once' => true,
            '--queue' => 'default',
            '--tries' => 1,
        ]);

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertStringContainsString(
            'Falha simulada na tarefa de fila.',
            (string) DB::table('failed_jobs')->value('exception')
        );
    }

    private function entrypoint(array $environment): Process
    {
        $process = new Process(
            ['sh', base_path('docker/entrypoint.sh')],
            base_path(),
            $environment
        );

        $process->run();

        return $process;
    }
}

class FailingDatabaseQueueJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        throw new RuntimeException('Falha simulada na tarefa de fila.');
    }
}
