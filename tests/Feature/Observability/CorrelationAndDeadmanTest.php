<?php

namespace Tests\Feature\Observability;

use App\Console\Commands\CheckSchedulerHealth;
use App\Http\Middleware\AttachCorrelationId;
use Cron\CronExpression;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Monolog\Handler\TestHandler;
use Tests\TestCase;

class CorrelationAndDeadmanTest extends TestCase
{
    use RefreshDatabase;

    public function test_http_request_and_the_job_it_dispatches_share_the_same_correlation_id(): void
    {
        config(['queue.default' => 'database']);

        Route::get('/_observability/correlation', function () {
            Log::info('correlation-request-probe');

            dispatch(new CorrelationProbeJob());

            return response('ok');
        });

        $handler = new TestHandler();
        Log::channel(config('logging.default'))->getLogger()->pushHandler($handler);

        $response = $this->get('/_observability/correlation');

        $response->assertOk();

        $correlationId = $response->headers->get(AttachCorrelationId::HEADER);

        $this->assertNotNull($correlationId);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9._-]{1,128}$/', $correlationId);

        $this->assertSame(1, DB::table('jobs')->count());

        $payload = json_decode((string) DB::table('jobs')->value('payload'), true);

        $this->assertSame($correlationId, $payload[AttachCorrelationId::CONTEXT_KEY] ?? null);

        $requestRecord = collect($handler->getRecords())
            ->first(fn ($record) => str_contains($record->message, 'correlation-request-probe'));

        $this->assertNotNull($requestRecord);
        $this->assertSame(
            $correlationId,
            $requestRecord->extra[AttachCorrelationId::CONTEXT_KEY] ?? null
        );

        Context::flush();

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--once' => true,
            '--queue' => 'default',
            '--tries' => 1,
        ]);

        $jobRecord = collect($handler->getRecords())
            ->first(fn ($record) => str_contains($record->message, 'correlation-job-probe'));

        $this->assertNotNull($jobRecord);
        $this->assertSame(
            $correlationId,
            $jobRecord->extra[AttachCorrelationId::CONTEXT_KEY] ?? null
        );

        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_scheduler_health_command_is_scheduled_and_monitored(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('observability:check-scheduler')
            ->assertSuccessful();

        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) ($event->command ?? ''), 'observability:check-scheduler'));

        $this->assertNotNull($event);
        $this->assertSame('*/15 * * * *', $event->expression);
        $this->assertSame('CheckSchedulerHealthTask', $event->description);
    }

    public function test_scheduled_routine_marks_success_after_a_clean_run(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) ($event->command ?? ''), 'privacy:purge-registrations'));

        $this->assertNotNull($event);

        Cache::forget(CheckSchedulerHealth::CACHE_PREFIX.'PurgeRegistrationsTask');

        $event->finish(app(), 0);

        $this->assertIsNumeric(Cache::get(CheckSchedulerHealth::CACHE_PREFIX.'PurgeRegistrationsTask'));
    }

    public function test_deadman_alerts_when_a_scheduled_routine_is_stale(): void
    {
        $handler = $this->alertsTestHandler();

        $this->recordAllRoutinesAsHealthy();

        Cache::forever(
            CheckSchedulerHealth::CACHE_PREFIX.'PurgeRegistrationsTask',
            now()->subSeconds(CheckSchedulerHealth::DEFAULT_MAX_AGE_SECONDS + 60)->timestamp
        );

        $this->artisan('observability:check-scheduler')->assertExitCode(1);

        $this->assertTrue($handler->hasErrorThatContains('PurgeRegistrationsTask'));
    }

    public function test_deadman_alerts_when_failed_queue_accumulates(): void
    {
        $handler = $this->alertsTestHandler();

        $this->recordAllRoutinesAsHealthy();

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'RuntimeException: falha simulada na fila.',
            'failed_at' => now(),
        ]);

        $this->artisan('observability:check-scheduler', [
            '--failed-jobs-threshold' => 1,
        ])->assertExitCode(1);

        $this->assertTrue($handler->hasErrorThatContains('Fila falha acumulada'));
    }

    public function test_deadman_is_silent_when_routines_and_failed_queue_are_healthy(): void
    {
        $handler = $this->alertsTestHandler();

        $this->recordAllRoutinesAsHealthy();

        $this->artisan('observability:check-scheduler')->assertExitCode(0);

        $this->assertFalse($handler->hasErrorRecords());
    }

    public function test_each_monitored_routine_threshold_exceeds_its_schedule_gap(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->keyBy(fn ($event) => $event->description);

        foreach (CheckSchedulerHealth::TASKS as $task => $threshold) {
            $event = $events->get($task);

            $this->assertNotNull(
                $event,
                sprintf('Rotina monitorada "%s" não está agendada em routes/console.php.', $task)
            );

            $maxGap = $this->maxScheduleGapSeconds($event->getExpression());

            $this->assertGreaterThan(
                $maxGap,
                $threshold,
                sprintf(
                    'O limiar de "%s" (%ds) não supera a maior lacuna do agendamento "%s" (%ds).',
                    $task,
                    $threshold,
                    $event->getExpression(),
                    $maxGap
                )
            );
        }
    }

    public function test_weekday_import_routine_tolerates_the_weekend_gap_without_false_alerts(): void
    {
        $handler = $this->alertsTestHandler();

        $importTask = 'ImportDefesesFromReplicadoTask';
        $fridayRun = Carbon::parse('2026-01-02 18:00:00');

        $refreshRoutines = function (Carbon $instant) use ($importTask, $fridayRun): void {
            $this->travelTo($instant);

            foreach (array_keys(CheckSchedulerHealth::TASKS) as $task) {
                Cache::forever(
                    CheckSchedulerHealth::CACHE_PREFIX.$task,
                    $task === $importTask ? $fridayRun->timestamp : $instant->timestamp
                );
            }
        };

        $healthyWeekendInstants = [
            $fridayRun->copy()->addHours(27),
            $fridayRun->copy()->addHours(50),
            $fridayRun->copy()->addHours(61),
            $fridayRun->copy()->addHours(62),
        ];

        foreach ($healthyWeekendInstants as $instant) {
            $refreshRoutines($instant);

            $this->artisan('observability:check-scheduler')->assertExitCode(0);

            $this->assertFalse(
                $handler->hasErrorThatContains($importTask),
                sprintf('Falso alerta para %s em %s.', $importTask, $instant->toDateTimeString())
            );
        }

        $refreshRoutines($fridayRun->copy()->addSeconds(CheckSchedulerHealth::TASKS[$importTask] + 60));

        $this->artisan('observability:check-scheduler')->assertExitCode(1);

        $this->assertTrue($handler->hasErrorThatContains($importTask));
    }

    private function maxScheduleGapSeconds(string $expression, int $days = 21): int
    {
        $cron = new CronExpression($expression);
        $cursor = Carbon::parse('2026-01-01 00:00:00');
        $horizon = $cursor->copy()->addDays($days);
        $previous = null;
        $maxGap = 0;

        while (($next = Carbon::instance(
            $cron->getNextRunDate($cursor->toDateTimeString(), 0, false)
        ))->lessThanOrEqualTo($horizon)) {
            if ($previous !== null) {
                $maxGap = max($maxGap, $next->getTimestamp() - $previous->getTimestamp());
            }

            $previous = $next->copy();
            $cursor = $next->copy();
        }

        $this->assertGreaterThan(
            0,
            $maxGap,
            sprintf('Não foi possível derivar a lacuna do agendamento "%s".', $expression)
        );

        return $maxGap;
    }

    private function alertsTestHandler(): TestHandler
    {
        $handler = new TestHandler();
        Log::channel('alerts')->getLogger()->setHandlers([$handler]);

        return $handler;
    }

    private function recordAllRoutinesAsHealthy(): void
    {
        foreach (array_keys(CheckSchedulerHealth::TASKS) as $task) {
            Cache::forever(CheckSchedulerHealth::CACHE_PREFIX.$task, now()->timestamp);
        }
    }
}

class CorrelationProbeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public function handle(): void
    {
        Log::info('correlation-job-probe');
    }
}
