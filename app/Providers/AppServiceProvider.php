<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        if (env('FORCE_HTTPS') === true) {
            $this->app['request']->server->set('HTTPS', true);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('registration', function (Request $request) {
            $perIp = max(1, (int) env('REGISTRATION_RATE_LIMIT_PER_IP', 20));
            $perEmail = max(1, (int) env('REGISTRATION_RATE_LIMIT_PER_EMAIL', 5));
            $email = strtolower(trim((string) $request->input('email')));

            return [
                Limit::perMinute($perIp)->by('ip:'.$request->ip()),
                Limit::perMinute($perEmail)->by($email !== '' ? 'email:'.$email : 'email-missing'),
            ];
        });

        Schema::defaultStringLength(191);
        
        if ($this->app->environment('local') || $this->app->environment('development')) {
            Mail::alwaysTo(env('MAIL_DEV_TEST'));
        }

        if (env('FORCE_HTTPS', false)){
            URL::forceScheme('https');
        }    
    }
    
}
