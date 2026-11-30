<?php

namespace App\Mail;

use App\Models\ImpersonationLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ImpersonationStarted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ImpersonationLog $log)
    {
    }

    public function build()
    {
        return $this->view('emails.impersonationStarted')
            ->subject('[Sistema de Eventos] Acesso em seu nome foi registrado');
    }
}
