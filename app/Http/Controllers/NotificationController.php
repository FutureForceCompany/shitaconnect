<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $notifications = $user->notifications()->limit(50)->get()
            ->map(fn (DatabaseNotification $n): array => [
                'id' => $n->id,
                'kind' => $n->data['kind'] ?? 'info',
                'message' => $n->data['message'] ?? '',
                'url' => $n->data['url'] ?? null,
                'actor' => $n->data['actor'] ?? null,
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->all();

        // Opening the page is what marks them as seen.
        $user->unreadNotifications()->update(['read_at' => now()]);

        return Inertia::render('notifications/Index', ['notifications' => $notifications]);
    }

    public function read(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
