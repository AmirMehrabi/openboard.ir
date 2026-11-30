<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    public function boot(): void
    {
        Gate::define('moderate', fn (User $user): bool => $user->hasVerifiedEmail()
            && (bool) $user->moderator && $user->moderator_secret !== null);
    }
}
