<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Support\Present;
use App\Support\Push;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('messages/Index', [
            'conversations' => $this->conversations($request->user()),
            'conversation' => null,
            'messages' => [],
        ]);
    }

    public function show(Request $request, Conversation $conversation): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($conversation->hasParticipant($user), 404);
        abort_if($user->hasBlockWith($conversation->otherParticipant($user)), 404);

        $conversation->messages()->where('sender_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        $other = $conversation->otherParticipant($user);

        return Inertia::render('messages/Index', [
            'conversations' => $this->conversations($user),
            'conversation' => [
                'id' => $conversation->id,
                'member' => Present::member($other),
                'can_reply' => $other->isApproved() && $user->isConnectedTo($other),
            ],
            'messages' => $this->messagesOf($conversation, $user, 200),
        ]);
    }

    /**
     * Conversations of the floating message window, with the unread total.
     */
    public function dock(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $conversations = $this->conversations($user, 30);

        return response()->json([
            'conversations' => $conversations,
            'unread' => array_sum(array_column($conversations, 'unread_count')),
        ]);
    }

    /**
     * One conversation for the floating window. Opening it marks what was received as read.
     */
    public function thread(Request $request, Conversation $conversation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($conversation->hasParticipant($user), 404);
        $other = $conversation->otherParticipant($user);
        abort_if($user->hasBlockWith($other), 404);

        $conversation->messages()->where('sender_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json([
            'id' => $conversation->id,
            'member' => Present::member($other),
            'can_reply' => $other->isApproved() && $user->isConnectedTo($other),
            'messages' => $this->messagesOf($conversation, $user, 60),
        ]);
    }

    /**
     * Open (or create) the conversation with a connection.
     */
    public function start(Request $request, User $user): RedirectResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();

        abort_if($viewer->hasBlockWith($user), 404);
        abort_unless($user->isApproved() && $viewer->isConnectedTo($user), 403, 'Vous ne pouvez écrire qu’aux membres de votre réseau.');

        return redirect()->route('messages.show', Conversation::betweenUsers($viewer, $user));
    }

    public function store(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($conversation->hasParticipant($user), 404);

        $other = $conversation->otherParticipant($user);
        abort_unless($other->isApproved() && $user->isConnectedTo($other), 403, 'Vous ne pouvez écrire qu’aux membres de votre réseau.');

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $conversation->messages()->create(['sender_id' => $user->id, 'body' => $data['body']]);
        $conversation->update(['last_message_at' => now()]);

        // The text itself stays off the lock screen.
        Push::toUser($other, 'ShitaConnect', "Nouveau message de {$user->name}", route('messages.show', $conversation, false));

        return $request->expectsJson()
            ? response()->json(['messages' => $this->messagesOf($conversation, $user, 60)])
            : back();
    }

    /**
     * @return list<array{id: int, body: string, mine: bool, read: bool, created_at: string}>
     */
    private function messagesOf(Conversation $conversation, User $user, int $limit): array
    {
        return array_values($conversation->messages()->latest()->latest('id')->limit($limit)->get()->reverse()
            ->map(fn (Message $m): array => [
                'id' => $m->id,
                'body' => $m->body,
                'mine' => $m->sender_id === $user->id,
                'read' => $m->read_at !== null,
                'created_at' => $m->created_at->toIso8601String(),
            ])->all());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function conversations(User $user, int $limit = 100): array
    {
        $blocked = $user->blockedIds();

        return Conversation::query()->forUser($user)->whereNotNull('last_message_at')
            ->with(['userOne', 'userTwo', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '!=', $user->id)])
            ->latest('last_message_at')->limit($limit)->get()
            ->reject(fn (Conversation $c): bool => in_array($c->otherParticipant($user)->id, $blocked, true))
            ->map(fn (Conversation $c): array => [
                'id' => $c->id,
                'member' => Present::member($c->otherParticipant($user)),
                'last_message' => $c->latestMessage?->body,
                'last_message_mine' => $c->latestMessage?->sender_id === $user->id,
                'last_message_at' => $c->last_message_at?->toIso8601String(),
                'unread_count' => (int) $c->getAttribute('unread_count'),
            ])->values()->all();
    }
}
