<?php

namespace Tests\Feature\Registration;

use App\Mail\NotifyAboutRegistration;
use App\Models\Event;
use App\Models\Registration;
use App\Services\PrivacyRetentionService;
use Database\Factories\EventFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationIdempotencyAndCapacityTest extends TestCase
{
    use DatabaseTruncation;

    protected function tearDown(): void
    {
        if ($this->app !== null) {
            $this->truncateDatabaseTables();
        }

        parent::tearDown();
    }

    private function openEvent(array $attributes = []): Event
    {
        $event = EventFactory::new()->create(array_merge([
            'inscricaoPeloSistema' => true,
            'exigeInscricao' => true,
            'dataInicioInscricoes' => now()->subDay()->format('d/m/Y'),
            'dataFimInscricoes' => now()->addDay()->format('d/m/Y'),
        ], $attributes));

        if (array_key_exists('capacidadeMaxima', $attributes)) {
            $event->capacidadeMaxima = $attributes['capacidadeMaxima'];
            $event->save();
        }

        return $event;
    }

    private function validEventPayload(): array
    {
        $idioma = LanguageFactory::new()->create();
        $modalidade = ModalityFactory::new()->create();

        return [
            'titulo' => 'Evento com Inscrição Coerente',
            'dataInicial' => now()->addDays(10)->format('d/m/Y'),
            'horarioInicial' => '10:00',
            'local' => 'Auditório de Teste',
            'gratuito' => 1,
            'emiteCertificado' => 0,
            'exigeInscricao' => 1,
            'nomeOrganizador' => 'Organizador de Teste',
            'idiomaID' => $idioma->id,
            'modalidadeID' => $modalidade->id,
            'tipo' => 'Colóquio',
            'descricao' => 'Descrição do evento de teste.',
            'inscricaoPeloSistema' => 1,
            'dataInicioInscricoes' => now()->addDay()->format('d/m/Y'),
            'dataFimInscricoes' => now()->addDays(5)->format('d/m/Y'),
            'capacidadeMaxima' => 2,
            'idempotency_token' => 'event-token-1',
        ];
    }

    private function validRegistration(string $email): array
    {
        return [
            'fullName' => 'Inscrito de Teste',
            'nickname' => 'Inscrito',
            'email' => $email,
            'passport' => 'AB123456',
            'rg' => '12.345.678-9',
            'phone' => '+55 11 99999-0000',
            'affiliation' => 'Instituto de Teste',
            'position' => 'Professor',
            'cep' => '05508-090',
            'privacy_consent' => '1',
            'consent_version' => Registration::privacyNoticeVersion(),
        ];
    }

    private function insertLegacyRegistration(Event $event, string $email): void
    {
        $now = now();

        DB::table('registrations')->insert([
            'eventoID' => $event->id,
            'fullName' => 'Inscrito Legado',
            'nickname' => 'Legado',
            'email' => $email,
            'email_normalizado' => mb_strtolower(trim($email)),
            'passport' => null,
            'rg' => '12.345.678-9',
            'phone' => '+55 11 99999-0000',
            'affiliation' => 'Instituto de Teste',
            'position' => 'Professor',
            'department' => null,
            'cep' => '05508-090',
            'address' => null,
            'city' => null,
            'state' => null,
            'country' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_event_with_system_registration_requires_consistency(): void
    {
        Mail::fake();

        $user = UserFactory::new()->create();
        $payload = $this->validEventPayload();
        unset($payload['idempotency_token']);
        $payload['exigeInscricao'] = 0;
        $payload['dataInicioInscricoes'] = '';
        $payload['dataFimInscricoes'] = '';

        $response = $this->actingAs($user)->post(route('events.store'), $payload);

        $response->assertSessionHasErrors([
            'exigeInscricao',
            'dataInicioInscricoes',
            'dataFimInscricoes',
        ]);

        $this->assertSame(0, Event::count());
    }

    public function test_event_update_with_system_registration_requires_consistency(): void
    {
        Mail::fake();

        $user = UserFactory::new()->create();
        $event = EventFactory::new()->create([
            'cadastradorID' => $user->id,
            'exigeInscricao' => false,
            'inscricaoPeloSistema' => false,
        ]);

        $payload = $this->validEventPayload();
        unset($payload['idempotency_token']);
        $payload['exigeInscricao'] = 0;
        $payload['inscricaoPeloSistema'] = 1;
        $payload['dataInicioInscricoes'] = '';
        $payload['dataFimInscricoes'] = '';
        $payload['anexosIDs'] = [];

        $response = $this->actingAs($user)->patch(route('events.update', $event), $payload);

        $response->assertSessionHasErrors([
            'exigeInscricao',
            'dataInicioInscricoes',
            'dataFimInscricoes',
        ]);
    }

    public function test_event_submission_is_idempotent_by_server_token(): void
    {
        Mail::fake();

        $user = UserFactory::new()->create();
        $payload = $this->validEventPayload();

        $this->actingAs($user)->post(route('events.store'), $payload)
            ->assertRedirect('/events');

        $retry = $payload;
        $retry['nomeOrganizador'] = 'Outro Organizador no Reenvio';

        $this->actingAs($user)->post(route('events.store'), $retry)
            ->assertRedirect('/events');

        $this->assertSame(1, Event::where('titulo', $payload['titulo'])->count());
    }

    public function test_repeated_email_on_same_event_is_idempotent(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $this->post(route('registration.store', $event->slug), $this->validRegistration('Inscrito@Example.Test'))
            ->assertRedirect('/')
            ->assertSessionHas('alert-success', 'Inscrição realizada com sucesso');

        $this->post(route('registration.store', $event->slug), $this->validRegistration('INSCRITO@example.TEST'))
            ->assertRedirect('/')
            ->assertSessionHas('alert-success', 'Sua inscrição já está registrada para este evento');

        $this->assertSame(1, Registration::where('eventoID', $event->id)->count());
        $this->assertSame(
            'inscrito@example.test',
            DB::table('registrations')->where('eventoID', $event->id)->value('email_normalizado')
        );
        Mail::assertQueuedTimes(NotifyAboutRegistration::class, 1);
    }

    public function test_registration_above_capacity_is_rejected(): void
    {
        Mail::fake();

        $event = $this->openEvent(['capacidadeMaxima' => 1]);

        $this->post(route('registration.store', $event->slug), $this->validRegistration('primeiro@example.test'))
            ->assertRedirect('/');

        $this->post(route('registration.store', $event->slug), $this->validRegistration('segundo@example.test'))
            ->assertSessionHasErrors(['email']);

        $this->assertSame(1, Registration::where('eventoID', $event->id)->count());
    }

    public function test_forged_anonymized_email_is_rejected_on_public_registration(): void
    {
        Mail::fake();

        $event = $this->openEvent(['capacidadeMaxima' => 1]);

        $this->post(
            route('registration.store', $event->slug),
            $this->validRegistration('anonimizado+999@anonimizado.local')
        )->assertSessionHasErrors(['email']);

        $this->assertSame(
            0,
            Registration::where('eventoID', $event->id)->count(),
            'Um endereço forjado no padrão de anonimização não pode ser admitido.'
        );
        Mail::assertNothingQueued();
    }

    public function test_legacy_forged_anonymized_email_still_consumes_capacity(): void
    {
        Mail::fake();

        $event = $this->openEvent(['capacidadeMaxima' => 1]);

        $this->insertLegacyRegistration($event, 'anonimizado+0@anonimizado.local');

        $legacy = Registration::where('eventoID', $event->id)->firstOrFail();
        $forgedEmail = 'anonimizado+'.(((int) $legacy->id) + 1000).'@anonimizado.local';

        DB::table('registrations')->where('id', $legacy->id)->update([
            'email' => $forgedEmail,
            'email_normalizado' => $forgedEmail,
        ]);

        $this->post(route('registration.store', $event->slug), $this->validRegistration('segundo@example.test'))
            ->assertSessionHasErrors(['email']);

        $this->assertSame(
            1,
            Registration::where('eventoID', $event->id)->count(),
            'Uma linha forjada no padrão de anonimização continua ocupando a capacidade do evento.'
        );
        $this->assertSame(
            $forgedEmail,
            Registration::where('eventoID', $event->id)->value('email')
        );
    }

    public function test_event_idempotency_token_is_released_when_post_transaction_step_fails(): void
    {
        Role::findOrCreate('Moderador', 'web');

        $user = UserFactory::new()->create();
        $moderator = UserFactory::new()->create();
        $moderator->assignRole('Moderador');

        $attempts = 0;

        Mail::shouldReceive('to')->andReturnSelf();
        Mail::shouldReceive('send')->andReturnUsing(function () use (&$attempts): void {
            $attempts++;

            if ($attempts === 1) {
                throw new RuntimeException('SMTP indisponível');
            }
        });

        $payload = $this->validEventPayload();
        $cacheKey = 'events:store:idempotency:'.$user->id.':'.hash('sha256', $payload['idempotency_token']);

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($user)->post(route('events.store'), $payload);
            $this->fail('A falha de notificação deveria interromper a submissão.');
        } catch (RuntimeException $exception) {
            $this->assertSame('SMTP indisponível', $exception->getMessage());
        }

        $this->assertFalse(
            Cache::has($cacheKey),
            'O token de idempotência deve ser liberado quando o ciclo de gravação falha após a transação.'
        );
        $this->assertSame(1, Event::where('titulo', $payload['titulo'])->count());

        $this->actingAs($user)->post(route('events.store'), $payload)
            ->assertRedirect('/events');

        $this->assertSame(
            1,
            Event::where('titulo', $payload['titulo'])->count(),
            'O reenvio não deve duplicar o evento.'
        );
        $this->assertSame(
            2,
            $attempts,
            'O reenvio deve concluir a etapa pendente em vez de ser descartado silenciosamente.'
        );
    }

    public function test_anonymized_registration_does_not_consume_capacity(): void
    {
        Mail::fake();

        $retention = $this->app->make(PrivacyRetentionService::class);
        $event = $this->openEvent(['capacidadeMaxima' => 1]);

        $this->post(route('registration.store', $event->slug), $this->validRegistration('primeiro@example.test'))
            ->assertRedirect('/')
            ->assertSessionHas('alert-success', 'Inscrição realizada com sucesso');

        $first = Registration::where('eventoID', $event->id)->firstOrFail();
        $retention->anonymizeRegistration($first);

        $anonymized = $first->fresh();
        $this->assertStringStartsWith('anonimizado+', (string) $anonymized->email);

        $this->post(route('registration.store', $event->slug), $this->validRegistration('segundo@example.test'))
            ->assertRedirect('/')
            ->assertSessionHas('alert-success', 'Inscrição realizada com sucesso');

        $this->post(route('registration.store', $event->slug), $this->validRegistration('terceiro@example.test'))
            ->assertSessionHasErrors(['email']);

        $this->assertSame(2, Registration::where('eventoID', $event->id)->count());
        $this->assertSame(
            1,
            Registration::where('eventoID', $event->id)->where('email', 'segundo@example.test')->count(),
            'A inscrição não anonimizada deve ocupar a única vaga.'
        );
        $this->assertSame(
            1,
            Registration::where('eventoID', $event->id)
                ->where('email', 'like', 'anonimizado+%@anonimizado.local')
                ->count(),
            'A inscrição anonimizada permanece para estatística sem bloquear a vaga.'
        );
    }

    public function test_anonymized_registration_can_be_re_registered(): void
    {
        Mail::fake();

        $retention = $this->app->make(PrivacyRetentionService::class);
        $event = $this->openEvent();

        $payload = $this->validRegistration('Retorno@Example.Test');

        $this->post(route('registration.store', $event->slug), $payload)
            ->assertRedirect('/')
            ->assertSessionHas('alert-success', 'Inscrição realizada com sucesso');

        $registration = Registration::where('eventoID', $event->id)->firstOrFail();
        $retention->anonymizeRegistration($registration);

        $this->assertStringStartsWith('anonimizado+', (string) $registration->fresh()->email);

        $this->post(route('registration.store', $event->slug), $this->validRegistration('retorno@example.test'))
            ->assertRedirect('/')
            ->assertSessionHas('alert-success', 'Inscrição realizada com sucesso');

        $this->assertSame(1, Registration::where('eventoID', $event->id)->count());
        $this->assertSame(
            'retorno@example.test',
            DB::table('registrations')->where('eventoID', $event->id)->value('email_normalizado')
        );
        Mail::assertQueuedTimes(NotifyAboutRegistration::class, 2);
    }

    public function test_concurrent_distinct_emails_cannot_oversell_last_slot(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->fail('A extensão pcntl é obrigatória no runner canônico para provar a ausência de oversell.');
        }

        Mail::fake();

        $event = $this->openEvent(['capacidadeMaxima' => 1]);
        $basePath = base_path();
        $startFile = tempnam(sys_get_temp_dir(), 'eventos-start-');

        if ($startFile === false) {
            $this->fail('Não foi possível criar o arquivo de sincronização do teste concorrente.');
        }

        unlink($startFile);

        $payloads = [
            $this->validRegistration('concorrente-a@example.test'),
            $this->validRegistration('concorrente-b@example.test'),
        ];

        $children = [];

        foreach ($payloads as $payload) {
            $pid = pcntl_fork();

            if ($pid === -1) {
                $this->fail('Não foi possível criar processo filho para o teste concorrente.');
            }

            if ($pid === 0) {
                while (! file_exists($startFile)) {
                    usleep(1000);
                }

                try {
                    $app = require $basePath.'/bootstrap/app.php';
                    $kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
                    $request = \Illuminate\Http\Request::create(
                        '/inscricao/'.$event->slug,
                        'POST',
                        $payload
                    );
                    $request->headers->set('Accept', 'text/html');

                    $response = $kernel->handle($request);
                    $kernel->terminate($request, $response);

                    exit(0);
                } catch (\Throwable $exception) {
                    fwrite(STDERR, $exception->getMessage());

                    exit(1);
                }
            }

            $children[] = $pid;
        }

        touch($startFile);

        $statuses = [];

        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
            $statuses[] = pcntl_wifexited($status) ? pcntl_wexitstatus($status) : -1;
        }

        @unlink($startFile);

        $this->assertSame([0, 0], $statuses, 'Ambos os processos concorrentes devem concluir sem erro fatal.');
        $this->assertSame(
            1,
            Registration::where('eventoID', $event->id)->count(),
            'A capacidade deve ser respeitada mesmo com inscrições simultâneas de e-mails distintos.'
        );
    }

    public function test_migration_deduplicates_existing_registrations_and_applies_unique_index(): void
    {
        $event = $this->openEvent();

        Schema::table('registrations', function ($table): void {
            $table->dropForeign(['eventoID']);
        });

        Schema::table('registrations', function ($table): void {
            $table->index('eventoID', 'registrations_eventoID_support_index');
        });

        Schema::table('registrations', function ($table): void {
            $table->dropUnique('registrations_evento_email_normalizado_unique');
        });

        $now = now();

        foreach ([
            ['email' => 'Duplicado@Example.Test', 'normalizado' => 'duplicado@example.test'],
            ['email' => 'duplicado@example.TEST', 'normalizado' => 'duplicado@example.test'],
            ['email' => '  DUPLICADO@example.test ', 'normalizado' => 'duplicado@example.test'],
        ] as $index => $row) {
            DB::table('registrations')->insert([
                'eventoID' => $event->id,
                'fullName' => 'Duplicado '.$index,
                'nickname' => 'Duplicado',
                'email' => $row['email'],
                'email_normalizado' => $row['normalizado'],
                'passport' => null,
                'rg' => '12.345.678-9',
                'phone' => '+55 11 99999-0000',
                'affiliation' => 'Instituto de Teste',
                'position' => 'Professor',
                'department' => null,
                'cep' => '05508-090',
                'address' => null,
                'city' => null,
                'state' => null,
                'country' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $ids = DB::table('registrations')->orderBy('id')->pluck('id')->all();

        $migration = require database_path('migrations/2026_12_10_000600_add_capacity_and_unique_registration_constraints.php');
        $migration->up();

        $this->assertSame(3, DB::table('registrations')->where('eventoID', $event->id)->count());

        $kept = DB::table('registrations')->where('id', $ids[0])->first();
        $this->assertSame('Duplicado@Example.Test', $kept->email);
        $this->assertSame('duplicado@example.test', $kept->email_normalizado);

        foreach ([$ids[1], $ids[2]] as $duplicatedId) {
            $anonymized = DB::table('registrations')->where('id', $duplicatedId)->first();

            $this->assertSame('anonimizado+'.$duplicatedId.'@anonimizado.local', $anonymized->email);
            $this->assertSame('Anonimizado', $anonymized->fullName);
            $this->assertNull($anonymized->rg);
            $this->assertSame('00000000', $anonymized->cep);
        }

        $uniqueIndex = collect(Schema::getIndexes('registrations'))->first(
            fn (array $index): bool => $index['unique']
                && $index['columns'] === ['eventoID', 'email_normalizado']
        );

        $this->assertNotNull($uniqueIndex, 'O índice único por evento e e-mail normalizado deve existir.');

        Schema::table('registrations', function ($table): void {
            $table->dropIndex('registrations_eventoID_support_index');
        });

        Schema::table('registrations', function ($table): void {
            $table->foreign('eventoID')->references('id')->on('events')->nullOnDelete();
        });
    }
}
