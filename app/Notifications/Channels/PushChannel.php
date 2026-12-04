<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Push;

class PushChannel
{
    public function send(object $notifiable, ActivityNotification $notification): void
    {
        if ($notifiable instanceof User) {
            Push::toUser($notifiable, 'ShitaConnect', $notification->message, $notification->url);
        }
    }
}
