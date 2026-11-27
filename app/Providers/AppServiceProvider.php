<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Behind the host's HTTPS proxy: make sure generated links and assets use https.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Role permissions (checked on the server by routes and in Blade with @can).
        Gate::define('admin', fn (User $user) => $user->is_active && $user->role === 'administrator');
        Gate::define('manage', fn (User $user) => $user->is_active && in_array($user->role, ['administrator', 'manager'], true));
    }
}
