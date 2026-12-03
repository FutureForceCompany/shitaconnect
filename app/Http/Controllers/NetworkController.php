<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NetworkController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $received = Connection::query()->with('requester')
            ->where('addressee_id', $user->id)->where('status', Connection::PENDING)
            ->whereHas('requester', fn ($q) => $q->approved())->latest()->get();

        $sent = Connection::query()->with('addressee')
            ->where('requester_id', $user->id)->where('status', Connection::PENDING)
            ->whereHas('addressee', fn ($q) => $q->approved())->latest()->get();

        $accepted = Connection::query()->with(['requester', 'addressee'])
            ->where('status', Connection::ACCEPTED)
            ->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
            ->latest('accepted_at')->get();

        $knownIds = Connection::query()
            ->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
            ->get(['requester_id', 'addressee_id'])
            ->flatMap(fn (Connection $c): array => [$c->requester_id, $c->addressee_id])
            ->push($user->id)->unique()->all();

        // Same profession or same city first: the people a member most likely knows.
        $suggestions = User::query()->approved()->whereNotIn('id', $knownIds)
            ->orderByRaw('(case when profession = ? then 0 else 1 end), (case when city = ? then 0 else 1 end)', [
                $user->profession->value, (string) $user->city,
            ])
            ->latest('id')->limit(12)->get();

        return Inertia::render('network/Index', [
            'received' => $received->map(fn (Connection $c): array => [
                'id' => $c->id, 'member' => Present::member($c->requester),
            ])->all(),
            'sent' => $sent->map(fn (Connection $c): array => [
                'id' => $c->id, 'member' => Present::member($c->addressee),
            ])->all(),
            'connections' => $accepted->filter(fn (Connection $c): bool => ($c->requester_id === $user->id ? $c->addressee : $c->requester)->isApproved())
                ->map(fn (Connection $c): array => [
                    'id' => $c->id,
                    'member' => Present::member($c->requester_id === $user->id ? $c->addressee : $c->requester),
                ])->values()->all(),
            'suggestions' => $suggestions->map(fn (User $u): array => Present::member($u))->all(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();

        abort_if($viewer->is($user), 422, 'Vous ne pouvez pas vous inviter vous-même.');
        abort_unless($user->isApproved(), 404);

        $existing = $viewer->connectionWith($user);

        if ($existing !== null) {
            // The other member had already invited us: accept instead of duplicating.
            if ($existing->status === Connection::PENDING && $existing->addressee_id === $viewer->id) {
                return $this->accept($request, $existing);
            }

            return back();
        }

        Connection::create(['requester_id' => $viewer->id, 'addressee_id' => $user->id]);

        $user->notify(new ActivityNotification(
            'connection_request',
            "{$viewer->name} souhaite rejoindre votre réseau.",
            route('network.index', absolute: false),
            $viewer,
        ));

        return back()->toast('Invitation envoyée.');
    }

    public function accept(Request $request, Connection $connection): RedirectResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();

        abort_unless($connection->addressee_id === $viewer->id, 403);

        if ($connection->status === Connection::PENDING) {
            $connection->update(['status' => Connection::ACCEPTED, 'accepted_at' => now()]);

            $connection->requester->notify(new ActivityNotification(
                'connection_accepted',
                "{$viewer->name} a accepté votre invitation.",
                route('members.show', $viewer, absolute: false),
                $viewer,
            ));
        }

        return back()->toast('Invitation acceptée.');
    }

    /**
     * Decline an invitation, cancel one we sent, or remove a connection.
     */
    public function destroy(Request $request, Connection $connection): RedirectResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();

        if ($connection->requester_id !== $viewer->id && $connection->addressee_id !== $viewer->id) {
            abort(403);
        }

        $connection->delete();

        return back();
    }
}
