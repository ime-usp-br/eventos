<?php

namespace Tests\Feature\Registration;

use App\Mail\NotifyAboutRegistration;
use App\Models\Event;
use App\Models\Registration;
use Database\Factories\EventFactory;
use Database\Factories\RegistrationFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PrivacyNoticeTest extends TestCase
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
        ];
    }

    public function test_registration_form_shows_privacy_notice_legal_basis_and_version(): void
    {
        $event = $this->openEvent();

        $this->get(route('registration.create', $event->slug))
            ->assertOk()
            ->assertSee('Aviso de Privacidade')
            ->assertSee('Base legal')
            ->assertSee('Declaro ciência do Aviso de Privacidade')
            ->assertSee('privacy_consent')
            ->assertSee(Registration::privacyNoticeVersion());
    }

    public function test_registration_form_collects_only_cep_in_the_address_block(): void
    {
        $event = $this->openEvent();

        $this->get(route('registration.create', $event->slug))
            ->assertOk()
            ->assertSee('name="cep"', false)
            ->assertDontSee('name="department"', false)
            ->assertDontSee('name="address"', false)
            ->assertDontSee('name="city"', false)
            ->assertDontSee('name="state"', false)
            ->assertDontSee('name="country"', false);
    }

    public function test_registration_is_rejected_without_privacy_acceptance(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $response = $this->post(route('registration.store', $event->slug), $this->validRegistration());

        $response->assertSessionHasErrors(['privacy_consent']);
        $this->assertSame(0, Registration::count());
        Mail::assertNothingQueued();
    }

    public function test_registration_persists_consent_version_and_timestamp_when_accepted(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $response = $this->post(route('registration.store', $event->slug), array_merge(
            $this->validRegistration(),
            [
                'privacy_consent' => '1',
                'consent_version' => Registration::privacyNoticeVersion(),
            ]
        ));

        $response->assertRedirect('/');

        $this->assertDatabaseHas('registrations', [
            'eventoID' => $event->id,
            'email' => 'inscrito@example.test',
            'consent_version' => Registration::privacyNoticeVersion(),
        ]);

        $registration = Registration::where('email', 'inscrito@example.test')->firstOrFail();
        $this->assertNotNull($registration->consent_at);
        $this->assertSame(Registration::privacyNoticeVersion(), $registration->consent_version);

        Mail::assertQueued(NotifyAboutRegistration::class);
    }

    public function test_legacy_registration_with_full_address_remains_readable(): void
    {
        $event = $this->openEvent();

        $registration = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'department' => 'Matemática',
            'address' => 'Rua Antiga, 100',
            'city' => 'São Paulo',
            'state' => 'SP',
            'country' => 'Brasil',
        ]);

        $this->actingAs($event->criador)
            ->get(route('registration.show', $registration))
            ->assertOk()
            ->assertSee('Rua Antiga, 100')
            ->assertSee('Matemática')
            ->assertSee($registration->cep);
    }

    public function test_registration_is_rejected_when_notice_version_is_stale(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $response = $this->post(route('registration.store', $event->slug), array_merge(
            $this->validRegistration(),
            [
                'privacy_consent' => '1',
                'consent_version' => '1999.1',
            ]
        ));

        $response->assertSessionHasErrors(['consent_version']);
        $this->assertSame(0, Registration::count());
        Mail::assertNothingQueued();
    }
}
