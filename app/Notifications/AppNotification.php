<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** One line in the bell: what happened, a sentence about it, where to go, and an icon. Stored in the database only. */
class AppNotification extends Notification
{
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
        public readonly string $icon = 'notifications',
        public readonly string $kind = 'general',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'icon' => $this->icon, 'kind' => $this->kind];
    }
}
