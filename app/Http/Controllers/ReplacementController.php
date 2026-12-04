<?php

namespace App\Http\Controllers;

use App\Enums\Availability;
use App\Enums\Profession;
use App\Models\Replacement;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Morocco;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Calendar of replacements and on-call shifts posted by members
 * themselves (job offers stay with organisation pages).
 */
class ReplacementController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $request->query('scope') === 'mine' ? 'mine' : 'open';
        $profession = Profession::tryFrom((string) $request->query('profession'));
        $region = trim((string) $request->query('region'));

        $replacements = Replacement::query()->with('author')->withCount('candidates')
            ->withExists(['candidates as applied' => fn ($q) => $q->where('users.id', $user->id)])
            ->when($scope === 'mine', fn ($q) => $q->where('user_id', $user->id)->latest('starts_on'))
            ->when($scope === 'open', fn ($q) => $q->open()
                ->whereNotIn('user_id', $user->blockedIds())
                ->whereHas('author', fn ($a) => $a->approved())
                ->when($profession, fn ($w) => $w->where('profession', $profession->value))
                ->when($region !== '', fn ($w) => $w->whereIn('city', Morocco::citiesOf($region)))
                ->orderBy('starts_on'))
            ->simplePaginate(20)->withQueryString();

        return Inertia::render('replacements/Index', [
            'scope' => $scope,
            'replacements' => array_map(fn (Replacement $r): array => [
                ...self::present($r),
                'candidates_count' => (int) $r->getAttribute('candidates_count'),
                'applied' => (bool) $r->getAttribute('applied'),
                'mine' => $r->user_id === $user->id,
            ], $replacements->items()),
            'nextPageUrl' => $replacements->nextPageUrl(),
            'previousPageUrl' => $replacements->previousPageUrl(),
            'filters' => ['profession' => $profession?->value, 'region' => $region],
            'professions' => Profession::options(),
            'regions' => Morocco::regionOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('replacements/Form', [
            'professions' => Profession::options(),
            'kinds' => self::kinds(),
            'defaults' => ['profession' => $user->profession->value, 'specialty' => $user->specialty, 'city' => $user->city],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Replacement::KINDS))],
            'profession' => ['required', Rule::enum(Profession::class)],
            'specialty' => ['nullable', 'string', 'max:120'],
            'city' => ['required', 'string', Rule::exists('cities', 'name')],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'details' => ['nullable', 'string', 'max:3000'],
        ]);

        $replacement = Replacement::create([...$data, 'user_id' => $user->id]);

        // Members of the same profession and region who said they are available.
        $region = DB::table('cities')->where('name', $replacement->city)->value('region_id');
        $recipients = User::query()->approved()->whereKeyNot($user->id)
            ->whereNotIn('id', $user->blockedIds())
            ->where('profession', $replacement->profession->value)
            ->whereIn('availability', [Availability::Replacement->value, Availability::Shifts->value])
            ->whereIn('city', DB::table('cities')->where('region_id', $region)->pluck('name'))
            ->limit(150)->get();

        $label = mb_strtolower(Replacement::KINDS[$replacement->kind]);

        foreach ($recipients as $recipient) {
            $recipient->notify(new ActivityNotification(
                'replacement_posted',
                "{$user->name} cherche un confrère ({$label}) à {$replacement->city} du {$replacement->starts_on->format('d/m')} au {$replacement->ends_on->format('d/m')}.",
                route('replacements.show', $replacement, absolute: false),
                $user,
            ));
        }

        return redirect()->route('replacements.show', $replacement)
            ->toast('Annonce publiée. '.$recipients->count().' confrère'.($recipients->count() > 1 ? 's' : '').' disponible'.($recipients->count() > 1 ? 's' : '').' prévenu'.($recipients->count() > 1 ? 's' : '').'.');
    }

    public function show(Request $request, Replacement $replacement): Response
    {
        /** @var User $user */
        $user = $request->user();
        $isAuthor = $replacement->user_id === $user->id;

        abort_unless($isAuthor || ($replacement->author->isApproved() && ! $user->hasBlockWith($replacement->author)), 404);

        return Inertia::render('replacements/Show', [
            'replacement' => self::present($replacement),
            'isAuthor' => $isAuthor,
            'applied' => $replacement->candidates()->whereKey($user->id)->exists(),
            // Only the author sees who offered to come.
            'candidates' => $isAuthor ? $replacement->candidates()->approved()->whereNotIn('users.id', $user->blockedIds())
                ->orderByPivot('created_at')->get()
                ->map(fn (User $u): array => [
                    'member' => Present::member($u),
                    'message' => $u->getRelationValue('pivot')->message,
                ])->all() : null,
        ]);
    }

    /**
     * Offer to take the replacement, or withdraw the offer.
     */
    public function apply(Request $request, Replacement $replacement): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($replacement->user_id === $user->id, 422);
        abort_unless($replacement->author->isApproved() && ! $user->hasBlockWith($replacement->author), 404);

        if ($replacement->candidates()->detach($user->id) > 0) {
            return back()->toast('Proposition retirée.');
        }

        abort_unless($replacement->isOpen(), 422, 'Cette annonce n’est plus ouverte.');

        $data = $request->validate(['message' => ['nullable', 'string', 'max:1000']]);
        $replacement->candidates()->attach($user->id, ['message' => $data['message'] ?? null]);

        $replacement->author->notify(new ActivityNotification(
            'replacement_candidate',
            "{$user->name} se propose pour votre annonce à {$replacement->city}.",
            route('replacements.show', $replacement, absolute: false),
            $user,
        ));

        return back()->toast('Votre proposition a été transmise.');
    }

    public function fill(Request $request, Replacement $replacement): RedirectResponse
    {
        abort_unless($replacement->user_id === $request->user()->id, 403);

        $replacement->update(['filled_at' => $replacement->filled_at ? null : now()]);

        return back()->toast($replacement->filled_at ? 'Annonce marquée comme pourvue.' : 'Annonce rouverte.');
    }

    public function destroy(Request $request, Replacement $replacement): RedirectResponse
    {
        abort_unless($replacement->user_id === $request->user()->id || $request->user()->is_admin, 403);
        $replacement->delete();

        return redirect()->route('replacements.index')->toast('Annonce supprimée.');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function kinds(): array
    {
        return array_map(fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys(Replacement::KINDS), array_values(Replacement::KINDS));
    }

    /**
     * @return array<string, mixed>
     */
    private static function present(Replacement $replacement): array
    {
        return [
            'id' => $replacement->id,
            'kind' => Replacement::KINDS[$replacement->kind] ?? $replacement->kind,
            'profession' => $replacement->profession->label(),
            'specialty' => $replacement->specialty,
            'city' => $replacement->city,
            'starts_on' => $replacement->starts_on->toDateString(),
            'ends_on' => $replacement->ends_on->toDateString(),
            'details' => $replacement->details,
            'filled' => $replacement->filled_at !== null,
            'open' => $replacement->isOpen(),
            'author' => Present::member($replacement->author),
        ];
    }
}
