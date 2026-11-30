<?php

namespace Tests\Feature\Locale;

use App\Models\Event;
use Database\Factories\EventFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PortugueseMessagesTest extends TestCase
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

    public function test_application_uses_pt_br_and_supported_lang_path(): void
    {
        $this->assertSame('pt_BR', app()->getLocale());
        $this->assertSame(base_path('lang'), app()->langPath());
        $this->assertFileExists(lang_path('pt_BR/validation.php'));
        $this->assertFileExists(lang_path('pt_BR/auth.php'));
    }

    public function test_validation_and_authentication_messages_are_in_portuguese(): void
    {
        $this->assertStringContainsString('obrigatório', __('validation.required'));
        $this->assertStringContainsString('credenciais', __('auth.failed'));
        $this->assertStringContainsString('senha', __('auth.password'));
        $this->assertSame('Sua senha foi redefinida.', __('passwords.reset'));
        $this->assertStringContainsString('Anterior', __('pagination.previous'));
    }

    public function test_invalid_registration_displays_portuguese_validation_message(): void
    {
        Mail::fake();

        $event = $this->openEvent();

        $response = $this->post(route('registration.store', $event->slug), [
            'email' => 'inscrito@example.test',
        ]);

        $response->assertSessionHasErrors(['fullName']);

        $message = session('errors')->first('fullName');

        $this->assertStringContainsString('obrigatório', $message);
    }
}
