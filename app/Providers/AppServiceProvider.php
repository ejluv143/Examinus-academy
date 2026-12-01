<?php

namespace App\Providers;

use App\Mail\GmailTransport;
use App\Services\Permissions;
use App\Support\RateLimits;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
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

        RateLimits::register();

        // The verification email: branded wording around Laravel's signed link.
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject('Verify your email address')
            ->view(['emails.branded', 'emails.branded-text'], [
                'preheader' => 'One tap to confirm your email and start your capstone journey.',
                'eyebrow' => 'Almost there',
                'heading' => 'Welcome, '.explode(' ', trim((string) $notifiable->name))[0].'. Confirm your email.',
                'paragraphs' => ['One quick step before you start: confirm that this email address is yours. It keeps your team, proposal and grades tied to the right person.'],
                'button' => 'Verify email address',
                'url' => $url,
                'expiry' => 'This link works for '.config('auth.verification.expire', 60).' minutes.',
                'footnote' => 'You are getting this because someone registered on Examinus Academy with this address. If that was not you, you can ignore this email.',
            ]));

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
