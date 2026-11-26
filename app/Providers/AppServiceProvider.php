<?php

namespace App\Providers;

use App\Models\HackathonRegistration;
use App\Policies\HackathonRegistrationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(database_path('migrations/1.0.0'));

        Gate::policy(HackathonRegistration::class, HackathonRegistrationPolicy::class);
    }
}
