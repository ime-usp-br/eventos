<?php

namespace Tests\Feature\Import;

use App\Console\Commands\ImportDefensesFromReplicado;
use App\Models\Student;
use App\Services\ReplicadoDefenseImporter;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use RuntimeException;
use Tests\TestCase;

class ImportScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_defenses_config_file_wires_the_four_operational_keys(): void
    {
        $config = require base_path('config/import.php');

        $this->assertSame(3600, $config['defenses']['lock_ttl']);
        $this->assertSame(300, $config['defenses']['timeout']);
        $this->assertSame(3, $config['defenses']['retry_attempts']);
        $this->assertSame(1000, $config['defenses']['retry_sleep_ms']);

        $this->assertSame(3600, config('import.defenses.lock_ttl'));
        $this->assertSame(300, config('import.defenses.timeout'));
        $this->assertSame(3, config('import.defenses.retry_attempts'));
        $this->assertSame(1000, config('import.defenses.retry_sleep_ms'));
    }

    public function test_import_defenses_config_exposes_official_course_and_level_catalog(): void
    {
        $config = require base_path('config/import.php');

        $this->assertSame([
            'ME' => 'Mestrado',
            'DO' => 'Doutorado',
            'DD' => 'Doutorado Direto',
        ], $config['defenses']['levels']);

        $this->assertSame([
            'Matemática Aplicada' => 'MAP',
            'Estatística' => 'MAE',
            'Probabilidade e Estatística' => 'MAE',
            'Ciência da Computação' => 'MAC',
            'Mestrado Profissional em Ensino de Matemática' => 'MPEM',
            'Ensino de Matemática' => 'MPEM',
            'Bioinformática' => 'BIOINFO',
            'Matemática' => 'MAT',
        ], $config['defenses']['courses']);

        $this->assertSame($config['defenses']['levels'], config('import.defenses.levels'));
        $this->assertSame($config['defenses']['courses'], config('import.defenses.courses'));
    }

    public function test_import_defenses_config_reads_environment_overrides(): void
    {
        $keys = [
            'IMPORT_DEFENSES_LOCK_TTL' => '7200',
            'IMPORT_DEFENSES_TIMEOUT' => '600',
            'IMPORT_DEFENSES_RETRY_ATTEMPTS' => '5',
            'IMPORT_DEFENSES_RETRY_SLEEP_MS' => '250',
        ];

        $previous = [];
        foreach (array_keys($keys) as $key) {
            $previous[$key] = [
                getenv($key),
                $_ENV[$key] ?? null,
                $_SERVER[$key] ?? null,
            ];
        }

        try {
            foreach ($keys as $key => $raw) {
                putenv("{$key}={$raw}");
                $_ENV[$key] = $raw;
                $_SERVER[$key] = $raw;
            }

            $config = require base_path('config/import.php');

            $this->assertSame(7200, $config['defenses']['lock_ttl']);
            $this->assertSame(600, $config['defenses']['timeout']);
            $this->assertSame(5, $config['defenses']['retry_attempts']);
            $this->assertSame(250, $config['defenses']['retry_sleep_ms']);
        } finally {
            foreach ($previous as $key => [$putenvValue, $envValue, $serverValue]) {
                if ($putenvValue === false) {
                    putenv($key);
                } else {
                    putenv("{$key}={$putenvValue}");
                }

                if ($envValue === null) {
                    unset($_ENV[$key]);
                } else {
                    $_ENV[$key] = $envValue;
                }

                if ($serverValue === null) {
                    unset($_SERVER[$key]);
                } else {
                    $_SERVER[$key] = $serverValue;
                }
            }
        }
    }

    public function test_schedule_list_exposes_import_defenses_command(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('import:defenses')
            ->assertSuccessful();
    }

    public function test_scheduled_event_has_overlap_lock_single_server_and_alert(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();

        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command ?? '', 'import:defenses'));

        $this->assertNotNull($event);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertTrue($event->onOneServer);
        $this->assertSame(60, $event->expiresAt);
        $this->assertSame('0 * * * 1-5', $event->expression);
        $this->assertSame('ImportDefesesFromReplicadoTask', $event->description);
    }

    public function test_concurrent_invocation_is_blocked_by_command_lock(): void
    {
        $this->app->bind(ReplicadoDefenseImporter::class, fn () => new class extends ReplicadoDefenseImporter
        {
            public function import(): array
            {
                throw new RuntimeException('a importação não deveria rodar com o lock tomado');
            }
        });

        $lock = Cache::lock(ImportDefensesFromReplicado::LOCK_KEY, 60);
        $this->assertTrue($lock->get());

        try {
            $this->artisan('import:defenses')
                ->expectsOutputToContain('sobreposta ignorada')
                ->assertExitCode(0);
        } finally {
            $lock->release();
        }

        $this->assertSame(0, Student::count());
    }

    public function test_command_retries_a_transient_failure_and_succeeds(): void
    {
        config([
            'import.defenses.retry_attempts' => 2,
            'import.defenses.retry_sleep_ms' => 0,
        ]);

        $counter = new \stdClass();
        $counter->attempts = 0;

        $this->app->bind(ReplicadoDefenseImporter::class, fn () => new class($counter) extends ReplicadoDefenseImporter
        {
            public function __construct(private \stdClass $counter)
            {
            }

            public function import(): array
            {
                $this->counter->attempts++;

                if ($this->counter->attempts === 1) {
                    throw new RuntimeException('falha transitória');
                }

                return ['processed' => 0, 'skipped' => 0];
            }
        });

        $this->artisan('import:defenses')->assertExitCode(0);

        $this->assertSame(2, $counter->attempts);
    }

    public function test_timeout_aborts_import_and_emits_alert(): void
    {
        if (! function_exists('pcntl_alarm')) {
            $this->markTestSkipped('pcntl indisponível para aplicar o timeout da importação.');
        }

        config([
            'import.defenses.timeout' => 1,
            'import.defenses.retry_attempts' => 1,
        ]);

        $this->app->bind(ReplicadoDefenseImporter::class, fn () => new class extends ReplicadoDefenseImporter
        {
            public function import(): array
            {
                sleep(5);

                return ['processed' => 0, 'skipped' => 0];
            }
        });

        $handler = new TestHandler();
        Log::channel('alerts')->getLogger()->pushHandler($handler);

        $this->artisan('import:defenses')->assertExitCode(1);

        $this->assertTrue($handler->hasErrorThatContains('tempo limite'));
    }
}
