<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The weekly email: sources a student keeps have changed. Only sent when they have not turned it off. */
class ReferenceWatchAlert extends Notification
{
    /** @param  list<string>  $lines */
    public function __construct(public readonly array $lines, public readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('Reference Watch: '.count($this->lines).' of your sources '.(count($this->lines) === 1 ? 'needs' : 'need').' attention')
            ->line('Reference Watch re-checked the sources you keep and found:');
        foreach ($this->lines as $l) {
            $mail->line('• '.$l);
        }

        return $mail->action('See them in Reference Watch', $this->url)->line('You can turn these emails off on that page.');
    }
}
