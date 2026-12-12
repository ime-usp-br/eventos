<?php

namespace Tests\Feature\Registration;

use App\Mail\NotifyAboutRegistration;
use App\Models\Event;
use App\Models\Registration;
use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Middleware\TrustProxies as BaseTrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use ReflectionClass;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Tests\TestCase;

class RegistrationRateLimitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Host exclusivo deste arquivo para provar que o host de APP_URL entra na
     * allowlist e que um Host forjado fora dela é rejeitado.
     */
    private const APP_URL = 'http://eventos.example.test';

    /**
     * @var array{0: string|false, 1: string|null, 2: string|null}|null
     */
    private ?array $previousAppUrl = null;

    protected function setUp(): void
    {
        $this->previousAppUrl = [
            getenv('APP_URL'),
            $_ENV['APP_URL'] ?? null,
            $_SERVER['APP_URL'] ?? null,
        ];

        putenv('APP_URL='.self::APP_URL);
        $_ENV['APP_URL'] = self::APP_URL;
        $_SERVER['APP_URL'] = self::APP_URL;

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        BaseTrustProxies::flushState();
        TrustHosts::flushState();
        Request::setTrustedHosts([]);

        if ($this->previousAppUrl !== null) {
            [$putenvValue, $envValue, $serverValue] = $this->previousAppUrl;

            if ($putenvValue === false) {
                putenv('APP_URL');
            } else {
                putenv('APP_URL='.$putenvValue);
            }

            if ($envValue === null) {
                unset($_ENV['APP_URL']);
            } else {
                $_ENV['APP_URL'] = $envValue;
            }

            if ($serverValue === null) {
                unset($_SERVER['APP_URL']);
            } else {
                $_SERVER['APP_URL'] = $serverValue;
            }
        }
    }

    private function openEvent(): Event
    {
        return EventFactory::new()->create([
            'inscricaoPeloSistema' => true,
            'dataInicioInscricoes' => now()->subDay()->format('d/m/Y'),
            'dataFimInscricoes' => now()->addDay()->format('d/m/Y'),
        ]);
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
            'department' => 'Matemática',
            'cep' => '05508-090',
            'address' => 'Rua do Matão, 1010',
            'city' => 'São Paulo',
            'state' => 'SP',
            'country' => 'Brasil',
            'privacy_consent' => '1',
            'consent_version' => Registration::privacyNoticeVersion(),
        ];
    }

    private function registerProbeRoute(): void
    {
        Route::middleware('web')->get('/__trust_probe', function (Request $request) {
            return response()->json([
                'ip' => $request->ip(),
                'host' => $request->getHost(),
                'signed_host' => parse_url(
                    URL::temporarySignedRoute('events.show', now()->addMinutes(5), ['event' => 1]),
                    PHP_URL_HOST
                ),
            ]);
        });
    }

    public function test_untrusted_forwarded_headers_are_ignored_for_client_ip_and_signed_urls(): void
    {
        $this->registerProbeRoute();

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.10',
        ])->withHeaders([
            'X-Forwarded-For' => '198.51.100.99',
            'X-Forwarded-Host' => 'atacante.example.org',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '443',
        ])->get('/__trust_probe');

        $response->assertOk()->assertJson([
            'ip' => '203.0.113.10',
            'host' => 'eventos.example.test',
            'signed_host' => 'eventos.example.test',
        ]);
    }

    public function test_app_url_host_is_explicitly_trusted_and_forged_host_is_rejected(): void
    {
        $patterns = (new ReflectionClass(TrustHosts::class))
            ->getStaticPropertyValue('alwaysTrust');

        $this->assertIsArray($patterns);
        $this->assertContains(
            '^eventos\\.example\\.test$',
            $patterns,
            'O host de APP_URL deve constar explicitamente na allowlist de hosts confiáveis.'
        );

        Request::setTrustedHosts($patterns);

        $accepted = Request::create(self::APP_URL.'/');
        $accepted->headers->set('HOST', 'eventos.example.test');
        $this->assertSame('eventos.example.test', $accepted->getHost());

        $this->expectException(SuspiciousOperationException::class);

        $forged = Request::create(self::APP_URL.'/');
        $forged->headers->set('HOST', 'atacante.example.org');
        $forged->getHost();
    }

    public function test_forwarded_headers_are_honored_only_for_configured_proxies(): void
    {
        BaseTrustProxies::at(['203.0.113.10']);

        $this->registerProbeRoute();

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.10',
        ])->withHeaders([
            'X-Forwarded-For' => '198.51.100.99',
            'X-Forwarded-Host' => 'painel.example.org',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '443',
        ])->get('/__trust_probe');

        $response->assertOk()->assertJson([
            'ip' => '198.51.100.99',
            'host' => 'painel.example.org',
            'signed_host' => 'painel.example.org',
        ]);
    }

    public function test_burst_above_ip_limit_is_throttled_without_queueing_extra_emails(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $ipLimit = max(1, (int) env('REGISTRATION_RATE_LIMIT_PER_IP', 20));

        // Endereços distintos por tentativa garantem que o limite agregado por IP
        // seja o fator restritivo, exercitando a rajada original sem esbarrar na
        // unicidade por e-mail.
        $limit = $ipLimit;

        $accepted = 0;
        $throttled = 0;

        for ($attempt = 0; $attempt < $limit + 3; $attempt++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
                ->post(
                    route('registration.store', $event->slug),
                    $this->validRegistration('rajada-'.$attempt.'@example.test')
                );

            if ($response->status() === 429) {
                $throttled++;

                continue;
            }

            $response->assertRedirect('/');
            $accepted++;
        }

        $this->assertSame($limit, $accepted, 'Somente as submissões dentro do limite devem ser aceitas.');
        $this->assertSame(3, $throttled, 'As submissões excedentes devem receber bloqueio por taxa.');
        $this->assertSame($accepted, Registration::where('eventoID', $event->id)->count());
        Mail::assertQueuedTimes(NotifyAboutRegistration::class, $accepted);
    }

    public function test_burst_above_email_limit_is_throttled_for_same_address(): void
    {
        Mail::fake();

        $event = $this->openEvent();
        $email = 'rajada-mesmo-email@example.test';

        $emailLimit = max(1, (int) env('REGISTRATION_RATE_LIMIT_PER_EMAIL', 5));
        $ipLimit = max(1, (int) env('REGISTRATION_RATE_LIMIT_PER_IP', 20));

        $this->assertGreaterThan(
            $emailLimit,
            $ipLimit,
            'O limite por IP precisa ser mais folgado que o por e-mail para isolar o bucket de endereço.'
        );

        $accepted = 0;
        $throttled = 0;

        // O middleware de taxa opera antes da unicidade, então a mesma rajada de
        // e-mail é exercitada até o bucket por endereço estourar, provando o
        // limite por e-mail independentemente da idempotência da inscrição.
        for ($attempt = 0; $attempt < $emailLimit + 3; $attempt++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.88'])
                ->post(route('registration.store', $event->slug), $this->validRegistration($email));

            if ($response->status() === 429) {
                $throttled++;

                continue;
            }

            $response->assertRedirect('/');
            $accepted++;
        }

        $this->assertSame($emailLimit, $accepted, 'Somente as submissões dentro do limite por e-mail devem ser aceitas.');
        $this->assertSame(3, $throttled, 'As submissões excedentes devem receber bloqueio por taxa.');

        // A idempotência garante que a rajada aceita não duplique a inscrição.
        $this->assertSame(1, Registration::where('email', $email)->count());
        Mail::assertQueuedTimes(NotifyAboutRegistration::class, 1);
    }
}
