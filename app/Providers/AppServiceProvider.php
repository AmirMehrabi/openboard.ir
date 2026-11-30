<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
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
        VerifyEmail::toMailUsing(fn (User $user, string $url): MailMessage => $this->authMail(
            'verify', $url, (int) config('auth.verification.expire', 60),
        ));

        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => $this->authMail(
            'reset',
            route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]),
            (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
        ));

        Gate::define('moderate', fn (User $user): bool => $user->hasVerifiedEmail()
            && (bool) $user->moderator && $user->moderator_secret !== null);
    }

    private function authMail(string $type, string $url, int $minutes): MailMessage
    {
        $copy = __('mail.'.$type, [], 'fa');

        return (new MailMessage)
            ->subject($copy['subject'])
            ->view(['mail.auth', 'mail.auth-text'], [
                'copy' => $copy,
                'url' => $url,
                'brand' => __('mail.brand', [], 'fa'),
                'expiry' => __('mail.expiry', ['minutes' => Number::format($minutes, locale: 'fa')], 'fa'),
                'fallback' => __('mail.fallback', [], 'fa'),
            ]);
    }
}
