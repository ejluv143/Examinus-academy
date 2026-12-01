<?php

namespace App\Providers;

use App\Mail\GmailTransport;
use App\Services\Permissions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Permissions::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Safe on older shared-host MySQL/MariaDB (index key limit with utf8mb4).
        Schema::defaultStringLength(191);

        // MAIL_MAILER=gmail sends through the Gmail API over HTTPS (Render blocks SMTP).
        Mail::extend('gmail', fn () => new GmailTransport(
            (string) config('services.gmail.client_id'),
            (string) config('services.gmail.client_secret'),
            (string) config('services.gmail.refresh_token'),
        ));

        // One password rule for registration, reset, change, the super admin and the academy:user command.
        // Length matters most, so a passphrase is welcome; letters and a number keep out the laziest picks.
        // In production the password is also checked against known breaches (only a 5-character hash prefix leaves the server).
        Password::defaults(fn () => Password::min(12)->letters()->numbers()->when(app()->isProduction(), fn (Password $rule) => $rule->uncompromised(3)));
    }
}
