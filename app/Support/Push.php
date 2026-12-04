<?php

namespace App\Support;

use App\Models\PushDevice;
use App\Models\User;
use App\Services\Fcm;

use function Illuminate\Support\defer;

/**
 * Push notifications to a member's phones. Sent once the response has gone,
 * so the member who triggered it never waits on Firebase.
 */
class Push
{
    public static function toUser(User $user, string $title, string $body, string $url): void
    {
        $fcm = app(Fcm::class);

        if (! $fcm->enabled() || ! PushDevice::query()->where('user_id', $user->id)->exists()) {
            return;
        }

        $userId = $user->id;
        $url = url($url);

        defer(function () use ($fcm, $userId, $title, $body, $url): void {
            PushDevice::query()->where('user_id', $userId)->get()
                ->each(fn (PushDevice $device) => $fcm->send($device, $title, $body, $url));
        });
    }
}
