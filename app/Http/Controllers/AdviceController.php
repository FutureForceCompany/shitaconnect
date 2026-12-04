<?php

namespace App\Http\Controllers;

use App\Enums\Profession;
use App\Models\AdviceReply;
use App\Models\AdviceRequest;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Peer advice: a member puts a professional question to the colleagues of
 * one profession or specialty. Each colleague answers in a private thread
 * that only they and the author can read.
 */
class AdviceController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->query('tab') === 'mine' ? 'mine' : 'inbox';

        $requests = $tab === 'mine'
            ? AdviceRequest::query()->where('user_id', $user->id)
            : AdviceRequest::query()->addressedTo($user)->whereNull('closed_at');

        $requests = $requests->with('author')
            ->withCount(['replies as threads_count' => fn ($q) => $q->select(DB::raw('count(distinct thread_user_id)'))])
            ->withExists(['replies as answered' => fn ($q) => $q->where('user_id', $user->id)])
            ->latest()->simplePaginate(20)->withQueryString();

        return Inertia::render('advice/Index', [
            'tab' => $tab,
            'requests' => array_map(fn (AdviceRequest $r): array => [
                ...self::present($r),
                'threads_count' => (int) $r->getAttribute('threads_count'),
                'answered' => (bool) $r->getAttribute('answered'),
                'mine' => $r->user_id === $user->id,
            ], $requests->items()),
            'nextPageUrl' => $requests->nextPageUrl(),
            'previousPageUrl' => $requests->previousPageUrl(),
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('advice/Form', [
            'professions' => Profession::options(),
            'specialties' => User::query()->approved()->whereNotNull('specialty')->distinct()->orderBy('specialty')
                ->limit(300)->pluck('specialty')->all(),
            'defaults' => ['profession' => $user->profession->value],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'profession' => ['nullable', Rule::enum(Profession::class)],
            'specialty' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
            // The author states that nothing identifies a patient.
            'anonymised' => ['accepted'],
        ], ['anonymised.accepted' => 'Confirmez que votre demande ne contient aucune donnée permettant d’identifier un patient.']);

        unset($data['anonymised']);
        $advice = AdviceRequest::create([...$data, 'user_id' => $user->id]);

        $recipients = User::query()->whereIn('id', $this->recipientIds($advice, $user))->get();

        foreach ($recipients as $recipient) {
            $recipient->notify(new ActivityNotification(
                'advice_requested',
                "{$user->name} demande un avis : « {$advice->title} »",
                route('advice.show', $advice, absolute: false),
                $user,
            ));
        }

        return redirect()->route('advice.show', $advice)
            ->toast('Demande envoyée à '.$recipients->count().' confrère'.($recipients->count() > 1 ? 's' : '').'.');
    }

    public function show(Request $request, AdviceRequest $advice): Response
    {
        /** @var User $user */
        $user = $request->user();
        $isAuthor = $advice->user_id === $user->id;

        abort_unless($isAuthor || $advice->isAddressedTo($user), 404);

        // The author reads every thread; a colleague only their own.
        $replies = $advice->replies()->with(['author', 'colleague'])
            ->when(! $isAuthor, fn ($q) => $q->where('thread_user_id', $user->id))
            ->whereNotIn('thread_user_id', $user->blockedIds())->get();

        return Inertia::render('advice/Show', [
            'advice' => self::present($advice->load('author')),
            'isAuthor' => $isAuthor,
            'threads' => $replies->groupBy('thread_user_id')->map(fn (Collection $thread): array => [
                'colleague' => Present::member($thread->first()->colleague),
                'messages' => $thread->map(fn (AdviceReply $reply): array => [
                    'id' => $reply->id,
                    'body' => $reply->body,
                    'mine' => $reply->user_id === $user->id,
                    'author' => $reply->author->name,
                    'created_at' => $reply->created_at->toIso8601String(),
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }

    public function reply(Request $request, AdviceRequest $advice): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isAuthor = $advice->user_id === $user->id;

        abort_unless($isAuthor || $advice->isAddressedTo($user), 404);
        abort_if($advice->closed_at !== null, 422, 'Cette demande est close.');

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'thread_user_id' => [$isAuthor ? 'required' : 'nullable', 'integer'],
        ]);

        // The author can only continue a thread a colleague opened.
        $threadUserId = $isAuthor ? (int) $data['thread_user_id'] : $user->id;
        abort_if($isAuthor && ! $advice->replies()->where('thread_user_id', $threadUserId)->exists(), 404);

        $advice->replies()->create(['thread_user_id' => $threadUserId, 'user_id' => $user->id, 'body' => $data['body']]);

        $recipient = $isAuthor ? User::query()->find($threadUserId) : $advice->author;
        $recipient?->notify(new ActivityNotification(
            'advice_replied',
            $isAuthor ? "{$user->name} a répondu à votre avis : « {$advice->title} »" : "{$user->name} a donné son avis : « {$advice->title} »",
            route('advice.show', $advice, absolute: false),
            $user,
        ));

        return back()->toast('Réponse envoyée.');
    }

    public function close(Request $request, AdviceRequest $advice): RedirectResponse
    {
        abort_unless($advice->user_id === $request->user()->id, 403);

        $advice->update(['closed_at' => $advice->closed_at ? null : now()]);

        return back()->toast($advice->closed_at ? 'Demande close.' : 'Demande rouverte.');
    }

    public function destroy(Request $request, AdviceRequest $advice): RedirectResponse
    {
        abort_unless($advice->user_id === $request->user()->id, 403);
        $advice->delete();

        return redirect()->route('advice.index', ['tab' => 'mine'])->toast('Demande supprimée.');
    }

    /**
     * @return list<int>
     */
    private function recipientIds(AdviceRequest $advice, User $author): array
    {
        return array_values(User::query()->approved()->whereKeyNot($author->id)
            ->whereNotIn('id', $author->blockedIds())
            ->when($advice->profession, fn ($q) => $q->where('profession', $advice->profession->value))
            ->when($advice->specialty, fn ($q) => $q->whereRaw('lower(specialty) = ?', [mb_strtolower((string) $advice->specialty)]))
            ->limit(150)->pluck('id')->all());
    }

    /**
     * @return array<string, mixed>
     */
    private static function present(AdviceRequest $advice): array
    {
        return [
            'id' => $advice->id,
            'title' => $advice->title,
            'body' => $advice->body,
            'profession' => $advice->profession?->label(),
            'specialty' => $advice->specialty,
            'closed' => $advice->closed_at !== null,
            'created_at' => $advice->created_at->toIso8601String(),
            'author' => Present::member($advice->author),
        ];
    }
}
