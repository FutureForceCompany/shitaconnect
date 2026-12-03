<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Models\Connection;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'counters' => fn (): ?array => $this->counters($request->user()),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Badges of the navigation bar.
     *
     * @return array{moderation: int, notifications: int, messages: int, invitations: int}|null
     */
    protected function counters(?User $user): ?array
    {
        if ($user === null || ! $user->isApproved()) {
            return null;
        }

        return [
            'moderation' => $user->is_admin
                ? Report::query()->where('status', Report::OPEN)->count()
                    + User::query()->where('status', AccountStatus::Pending->value)->count()
                    + Organization::query()->where('status', AccountStatus::Pending->value)->count()
                : 0,
            'notifications' => $user->unreadNotifications()->count(),
            'messages' => Message::query()
                ->whereNull('read_at')
                ->where('sender_id', '!=', $user->id)
                ->whereHas('conversation', fn (Builder $q) => $q->forUser($user))
                ->count(),
            'invitations' => Connection::query()
                ->where('addressee_id', $user->id)
                ->where('status', Connection::PENDING)
                ->count(),
        ];
    }
}
