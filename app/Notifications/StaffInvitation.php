<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when a super admin creates a staff account. The account starts with no usable password;
 * this email carries a one-time link to set one, after which the person is sent to the login page.
 */
class StaffInvitation extends Notification
{
    public function __construct(public string $token, public string $roleLabel, public string $invitedBy) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false));
        $hours = max(1, intdiv((int) config('auth.passwords.users.expire', 60), 60));

        return (new MailMessage)
            ->subject('You have been invited to Examinus Academy')
            ->view(['emails.branded', 'emails.branded-text'], [
                'preheader' => $this->invitedBy.' created a '.$this->roleLabel.' account for you. Set your password to start.',
                'eyebrow' => 'You are invited',
                'heading' => 'Welcome, '.explode(' ', trim((string) $notifiable->name))[0].'. Set your password.',
                'paragraphs' => [
                    $this->invitedBy.' created a '.$this->roleLabel.' account for you on Examinus Academy.',
                    'First, choose your password. After that you will be taken straight to the sign-in page.',
                ],
                'button' => 'Set your password',
                'url' => $url,
                'expiry' => 'This link works for '.$hours.' '.($hours === 1 ? 'hour' : 'hours').' and can be used once.',
                'footnote' => 'If the link has expired, open the sign-in page and choose "Forgot password" to get a new one. If you were not expecting this invitation, you can ignore this email.',
            ]);
    }
}
