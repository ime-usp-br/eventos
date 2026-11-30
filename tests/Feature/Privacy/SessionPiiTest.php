<?php

namespace Tests\Feature\Privacy;

use App\Models\Event;
use App\Models\Registration;
use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\EncryptedStore;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SessionPiiTest extends TestCase
{
    use RefreshDatabase;

    private function openEvent(): Event
    {
        return EventFactory::new()->create([
            'inscricaoPeloSistema' => true,
            'dataInicioInscricoes' => now()->subDay()->format('d/m/Y'),
            'dataFimInscricoes' => now()->addDay()->format('d/m/Y'),
        ]);
    }

    private function validRegistration(): array
    {
        return [
            'fullName' => 'Inscrito de Teste',
            'nickname' => 'Inscrito',
            'email' => 'inscrito@example.test',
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

    private function rawSessionPayload(): string
    {
        $session = $this->app['session']->driver();

        return (string) $session->getHandler()->read($session->getId());
    }

    public function test_session_payload_is_encrypted_and_does_not_expose_registration_pii(): void
    {
        Mail::fake();

        $this->assertTrue(
            config('session.encrypt'),
            'A sessão deve estar criptografada por padrão (config session.encrypt / SESSION_ENCRYPT).'
        );

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['fullName'] = '';

        $this->post(route('registration.store', $event->slug), $payload)
            ->assertSessionHasErrors(['fullName']);

        $this->assertSame(0, Registration::count());

        $session = $this->app['session']->driver();

        $this->assertInstanceOf(
            EncryptedStore::class,
            $session,
            'O driver de sessão deveria criptografar o payload em repouso.'
        );

        $raw = $this->rawSessionPayload();

        $this->assertNotSame('', $raw, 'O driver de sessão deveria conter o payload gravado.');

        foreach (['inscrito@example.test', '12.345.678-9', '+55 11 99999-0000', 'Rua do Matão, 1010', 'São Paulo'] as $plainPii) {
            $this->assertStringNotContainsString(
                $plainPii,
                $raw,
                "PII em claro encontrada no payload bruto da sessão: {$plainPii}"
            );
        }

        $decrypted = $session->getEncrypter()->decrypt($raw);

        $this->assertStringContainsString('_old_input', $decrypted);
        $this->assertStringContainsString('inscrito@example.test', $decrypted);
    }

    public function test_old_input_is_reduced_to_form_fields_and_cleared_after_use(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['fullName'] = '';
        $payload['campoExtra'] = 'nao-deve-ir-para-sessao';

        $this->post(route('registration.store', $event->slug), $payload)
            ->assertSessionHasErrors(['fullName']);

        $session = $this->app['session']->driver();

        $this->assertTrue($session->has('_old_input'), 'O erro de validação deveria reter o old input.');

        $oldInput = $session->get('_old_input');

        $this->assertArrayHasKey('email', $oldInput);
        $this->assertArrayNotHasKey('campoExtra', $oldInput, 'Campos fora do formulário não devem ir para a sessão.');

        $this->get(route('registration.create', $event->slug))
            ->assertOk()
            ->assertSee('inscrito@example.test');

        $this->assertFalse(
            $this->app['session']->driver()->has('_old_input'),
            'O old input deve ser limpo após a view consumir a repopulação.'
        );
    }
}
