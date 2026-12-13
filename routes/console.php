<?php

use App\Console\Commands\CheckSchedulerHealth;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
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

$recordSuccess = static function (string $task): void {
    Cache::forever(CheckSchedulerHealth::CACHE_PREFIX.$task, now()->timestamp);
};

Schedule::command('import:defenses')
    ->weekdays()
    ->hourly()
    ->between('8:00', '18:00')
    ->withoutOverlapping(60)
    ->onOneServer()
    ->onSuccess(fn () => $recordSuccess('ImportDefesesFromReplicadoTask'))
    ->onFailure(function (): void {
        Log::channel('alerts')->error('A importação agendada de defesas do Replicado falhou.');
    })
    ->name('ImportDefesesFromReplicadoTask');

Schedule::command('privacy:purge-registrations')
    ->dailyAt('03:15')
    ->withoutOverlapping(120)
    ->onOneServer()
    ->onSuccess(fn () => $recordSuccess('PurgeRegistrationsTask'))
    ->onFailure(function (): void {
        Log::channel('alerts')->error('O expurgo agendado de inscrições e anexos falhou.');
    })
    ->name('PurgeRegistrationsTask');

Schedule::command('privacy:anonymize-academic')
    ->weeklyOn(1, '04:15')
    ->withoutOverlapping(120)
    ->onOneServer()
    ->onSuccess(fn () => $recordSuccess('AnonymizeAcademicDataTask'))
    ->onFailure(function (): void {
        Log::channel('alerts')->error('A anonimização agendada de dados acadêmicos falhou.');
    })
    ->name('AnonymizeAcademicDataTask');

Schedule::command('privacy:prune-artifacts')
    ->dailyAt('03:45')
    ->withoutOverlapping(120)
    ->onOneServer()
    ->onSuccess(fn () => $recordSuccess('PrunePrivacyArtifactsTask'))
    ->onFailure(function (): void {
        Log::channel('alerts')->error('O descarte agendado de evidências e artefatos técnicos de privacidade falhou.');
    })
    ->name('PrunePrivacyArtifactsTask');

Schedule::command('observability:check-scheduler')
    ->everyFifteenMinutes()
    ->withoutOverlapping(10)
    ->onOneServer()
    ->onFailure(function (): void {
        Log::channel('alerts')->error('A verificação de saúde do agendador falhou.');
    })
    ->name('CheckSchedulerHealthTask');
