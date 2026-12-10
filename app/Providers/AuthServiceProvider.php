<?php

namespace App\Providers;

use App\Models\Attachment;
use App\Models\Defense;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Policies\AttachmentPolicy;
use App\Policies\DefensePolicy;
use App\Policies\EventPolicy;
use App\Policies\RegistrationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Attachment::class => AttachmentPolicy::class,
        Event::class => EventPolicy::class,
        Defense::class => DefensePolicy::class,
        Registration::class => RegistrationPolicy::class,
        User::class => UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Gate::before(function ($user, $ability) {
            if (! $user) {
                return null;
            }

            try {
                return $user->hasPermissionTo('admin') ? true : null;
            } catch (PermissionDoesNotExist $e) {
                return null;
            }
        });
    }
}
