<?php

namespace Tests\Feature\Registration;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    private function openEvent(array $attributes = []): Event
    {
        return EventFactory::new()->create(array_merge([
            'inscricaoPeloSistema' => true,
            'dataInicioInscricoes' => now()->subDay()->format('d/m/Y'),
            'dataFimInscricoes' => now()->addDay()->format('d/m/Y'),
        ], $attributes));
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
            'cep' => '05508-090',
            'privacy_consent' => '1',
            'consent_version' => Registration::privacyNoticeVersion(),
        ];
    }

    public function test_registration_without_removed_address_fields_is_accepted(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $this->post(route('registration.store', $event->slug), $this->validRegistration())
            ->assertRedirect('/');

        $registration = Registration::firstOrFail();
        $this->assertSame('05508-090', $registration->cep);
        $this->assertNull($registration->department);
        $this->assertNull($registration->address);
        $this->assertNull($registration->city);
        $this->assertNull($registration->state);
        $this->assertNull($registration->country);
    }

    public function test_removed_address_fields_are_not_persisted_even_when_submitted(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = array_merge($this->validRegistration(), [
            'department' => 'Matemática',
            'address' => 'Rua do Matão, 1010',
            'city' => 'São Paulo',
            'state' => 'SP',
            'country' => 'Brasil',
        ]);

        $this->post(route('registration.store', $event->slug), $payload)
            ->assertRedirect('/');

        $registration = Registration::firstOrFail();
        $this->assertSame('05508-090', $registration->cep);
        $this->assertNull($registration->department);
        $this->assertNull($registration->address);
        $this->assertNull($registration->city);
        $this->assertNull($registration->state);
        $this->assertNull($registration->country);
    }

    public function test_invalid_email_is_rejected_by_the_form_request()
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['email'] = 'email-invalido';

        $response = $this->post(route('registration.store', $event->slug), $payload);

        $response->assertSessionHasErrors('email');
        $this->assertSame(0, Registration::count());
    }

    public function test_registration_without_rg_or_passport_is_rejected()
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['rg'] = '';
        $payload['passport'] = '';

        $response = $this->post(route('registration.store', $event->slug), $payload);

        $response->assertSessionHasErrors(['rg', 'passport']);
        $this->assertSame(0, Registration::count());
    }

    public function test_registration_with_only_rg_is_accepted()
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['passport'] = '';

        $this->post(route('registration.store', $event->slug), $payload)
            ->assertRedirect('/');

        $this->assertSame(1, Registration::count());
    }

    public function test_registration_with_only_passport_is_accepted()
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['rg'] = '';

        $this->post(route('registration.store', $event->slug), $payload)
            ->assertRedirect('/');

        $this->assertSame(1, Registration::count());
    }

    public function test_field_above_the_column_limit_is_rejected()
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['fullName'] = str_repeat('a', 256);

        $response = $this->post(route('registration.store', $event->slug), $payload);

        $response->assertSessionHasErrors('fullName');
        $this->assertSame(0, Registration::count());
    }

    public function test_old_input_with_space_is_repopulated_with_quoted_attribute()
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['fullName'] = 'Maria Silva';
        $payload['email'] = 'email-invalido';

        $response = $this
            ->from(route('registration.create', $event->slug))
            ->post(route('registration.store', $event->slug), $payload);

        $response->assertRedirect(route('registration.create', $event->slug));
        $response->assertSessionHasErrors('email');
        $response->assertSessionHasInput('fullName', 'Maria Silva');

        $this->get(route('registration.create', $event->slug))
            ->assertOk()
            ->assertSee('value="Maria Silva"', false)
            ->assertDontSee('value=Maria Silva', false);
    }

    public function test_form_reflects_server_rules_with_native_constraints()
    {
        $event = $this->openEvent();

        $this->get(route('registration.create', $event->slug))
            ->assertOk()
            ->assertSee('type="email"', false)
            ->assertSee('maxlength="255"', false);
    }

    public function test_valid_identity_document_formats_are_accepted()
    {
        Mail::fake();

        $event = $this->openEvent();

        $formats = ['12.345.678-9', '123456789', '12345678-9', '12.345.678-X', '1.234.567-8'];

        foreach ($formats as $index => $format) {
            $payload = $this->validRegistration();
            $payload['email'] = "rg-{$index}@example.test";
            $payload['passport'] = '';
            $payload['rg'] = $format;

            $this->post(route('registration.store', $event->slug), $payload)
                ->assertRedirect('/')
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(count($formats), Registration::count());
    }

    public function test_invalid_identity_document_format_is_rejected()
    {
        Mail::fake();

        $event = $this->openEvent();

        $payload = $this->validRegistration();
        $payload['passport'] = '';
        $payload['rg'] = 'RG-INVALIDO';

        $response = $this->post(route('registration.store', $event->slug), $payload);

        $response->assertSessionHasErrors('rg');
        $this->assertSame(0, Registration::count());
    }

    public function test_registration_form_exposes_the_aligned_identity_pattern()
    {
        $event = $this->openEvent();

        $this->get(route('registration.create', $event->slug))
            ->assertOk()
            ->assertSee(StoreRegistrationRequest::RG_PATTERN, false);
    }
}
