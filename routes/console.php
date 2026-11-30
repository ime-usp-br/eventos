<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('import:defenses')
    ->weekdays()
    ->hourly()
    ->between('8:00', '18:00')
    ->withoutOverlapping(60)
    ->onOneServer()
    ->onFailure(function (): void {
        Log::channel('alerts')->error('A importação agendada de defesas do Replicado falhou.');
    })
    ->name('ImportDefesesFromReplicadoTask');
