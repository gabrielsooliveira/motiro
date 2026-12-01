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
        $migrationDirs = glob(database_path('migrations/*'), GLOB_ONLYDIR) ?: [];
        usort($migrationDirs, fn (string $a, string $b) => version_compare(basename($a), basename($b)));

        if (!empty($migrationDirs)) {
            $this->loadMigrationsFrom($migrationDirs);
        }

        Gate::policy(HackathonRegistration::class, HackathonRegistrationPolicy::class);
    }
}
