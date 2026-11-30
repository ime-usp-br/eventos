<?php

namespace Tests\Feature\Registration;

use App\Mail\NotifyAboutRegistration;
use App\Models\Event;
use App\Models\Registration;
use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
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

    public function test_registration_form_is_available_for_an_open_event()
    {
        $event = $this->openEvent(['titulo' => 'Workshop de Aceitação']);

        $this->get(route('registration.create', $event->slug))
            ->assertOk()
            ->assertSee('Workshop de Aceitação');
    }

    public function test_valid_registration_is_persisted_and_queues_confirmation_email()
    {
        Mail::fake();

        $event = $this->openEvent();

        $response = $this->post(route('registration.store', $event->slug), $this->validRegistration());

        $response->assertRedirect('/');
        $response->assertSessionHas('alert-success', 'Inscrição realizada com sucesso');

        $this->assertDatabaseHas('registrations', [
            'eventoID' => $event->id,
            'email' => 'inscrito@example.test',
            'fullName' => 'Inscrito de Teste',
        ]);

        Mail::assertQueued(NotifyAboutRegistration::class, function ($mail) {
            return $mail->hasTo('inscrito@example.test');
        });
    }

    public function test_invalid_registration_is_rejected_and_not_persisted()
    {
        Mail::fake();

        $event = $this->openEvent();

        $response = $this->post(route('registration.store', $event->slug), [
            'email' => 'inscrito@example.test',
        ]);

        $response->assertSessionHasErrors([
            'fullName',
            'nickname',
            'phone',
            'affiliation',
            'position',
            'department',
            'cep',
            'address',
            'city',
            'state',
            'country',
        ]);

        $this->assertSame(0, Registration::count());
        Mail::assertNothingQueued();
    }

    public function test_event_outside_registration_window_is_forbidden()
    {
        $event = $this->openEvent([
            'dataInicioInscricoes' => now()->subDays(10)->format('d/m/Y'),
            'dataFimInscricoes' => now()->subDays(5)->format('d/m/Y'),
        ]);

        $this->get(route('registration.create', $event->slug))->assertForbidden();
        $this->post(route('registration.store', $event->slug), $this->validRegistration())->assertForbidden();
    }
}
