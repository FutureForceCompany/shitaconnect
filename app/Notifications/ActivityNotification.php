<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Support\Present;
use Illuminate\Notifications\Notification;

/**
 * In-app notification shown in the bell menu, also pushed to the member's
 * phones when the store app is installed.
 */
class ActivityNotification extends Notification
{
    public function __construct(
        public string $kind,
        public string $message,
        public string $url,
        public ?User $actor = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', PushChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'message' => $this->message,
            'url' => $this->url,
            'actor' => $this->actor ? Present::member($this->actor) : null,
        ];
    }
}
