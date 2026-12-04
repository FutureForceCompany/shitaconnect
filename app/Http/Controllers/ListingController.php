<?php

namespace App\Http\Controllers;

use App\Enums\ListingCategory;
use App\Models\Listing;
use App\Models\User;
use App\Support\Morocco;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Professional classifieds between members: practice transfers, equipment,
 * premises to share.
 */
class ListingController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $request->query('scope') === 'mine' ? 'mine' : 'all';
        $category = ListingCategory::tryFrom((string) $request->query('category'));
        $region = trim((string) $request->query('region'));
        $search = Str::lower(trim((string) $request->query('q')));

        $listings = Listing::query()->with('author')
            ->when($scope === 'mine', fn ($q) => $q->where('user_id', $user->id))
            ->when($scope === 'all', fn ($q) => $q->whereNull('closed_at')
                ->whereNotIn('user_id', $user->blockedIds())
                ->whereHas('author', fn ($a) => $a->approved())
                ->when($category, fn ($w) => $w->where('category', $category->value))
                ->when($region !== '', fn ($w) => $w->whereIn('city', Morocco::citiesOf($region)))
                ->when($search !== '', fn ($w) => $w->whereRaw('lower(title) like ?', ['%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%'])))
            ->latest()->simplePaginate(24)->withQueryString();

        return Inertia::render('listings/Index', [
            'scope' => $scope,
            'listings' => array_map(fn (Listing $l): array => self::present($l, $user), $listings->items()),
            'nextPageUrl' => $listings->nextPageUrl(),
            'previousPageUrl' => $listings->previousPageUrl(),
            'filters' => ['category' => $category?->value, 'region' => $region, 'q' => trim((string) $request->query('q'))],
            'categories' => ListingCategory::options(),
            'regions' => Morocco::regionOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('listings/Form', [
            'listing' => null,
            'categories' => ListingCategory::options(),
            'defaultCity' => $request->user()->city,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $listing = Listing::create([
            ...$this->validated($request),
            'user_id' => $request->user()->id,
            'image_path' => $request->file('image')?->store('listings', 'public'),
        ]);

        return redirect()->route('listings.show', $listing)->toast('Annonce publiée.');
    }

    public function show(Request $request, Listing $listing): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($listing->user_id === $user->id || ($listing->author->isApproved() && ! $user->hasBlockWith($listing->author)), 404);

        return Inertia::render('listings/Show', ['listing' => self::present($listing, $user)]);
    }

    public function edit(Request $request, Listing $listing): Response
    {
        abort_unless($listing->user_id === $request->user()->id, 403);

        return Inertia::render('listings/Form', [
            'listing' => [
                'id' => $listing->id,
                'category' => $listing->category->value,
                'title' => $listing->title,
                'description' => $listing->description,
                'price' => $listing->price,
                'city' => $listing->city,
                'contact_phone' => $listing->contact_phone,
                'image' => $listing->image_path ? Storage::disk('public')->url($listing->image_path) : null,
            ],
            'categories' => ListingCategory::options(),
            'defaultCity' => null,
        ]);
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->user_id === $request->user()->id, 403);

        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            if ($listing->image_path) {
                Storage::disk('public')->delete($listing->image_path);
            }
            $data['image_path'] = $request->file('image')->store('listings', 'public');
        }

        $listing->update($data);

        return redirect()->route('listings.show', $listing)->toast('Annonce mise à jour.');
    }

    /**
     * Mark as sold / no longer available, or put it back online.
     */
    public function close(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->user_id === $request->user()->id, 403);

        $listing->update(['closed_at' => $listing->closed_at ? null : now()]);

        return back()->toast($listing->closed_at ? 'Annonce retirée de la liste.' : 'Annonce remise en ligne.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->user_id === $request->user()->id || $request->user()->is_admin, 403);

        if ($listing->image_path) {
            Storage::disk('public')->delete($listing->image_path);
        }
        $listing->delete();

        return redirect()->route('listings.index')->toast('Annonce supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category' => ['required', Rule::enum(ListingCategory::class)],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'city' => ['required', 'string', Rule::exists('cities', 'name')],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        unset($data['image']);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private static function present(Listing $listing, User $viewer): array
    {
        return [
            'id' => $listing->id,
            'category' => $listing->category->label(),
            'title' => $listing->title,
            'description' => $listing->description,
            'price' => $listing->price,
            'city' => $listing->city,
            'image' => $listing->image_path ? Storage::disk('public')->url($listing->image_path) : null,
            'contact_phone' => $listing->contact_phone,
            'closed' => $listing->closed_at !== null,
            'created_at' => $listing->created_at->toIso8601String(),
            'author' => Present::member($listing->author),
            'mine' => $listing->user_id === $viewer->id,
            'can_delete' => $listing->user_id === $viewer->id || $viewer->is_admin,
        ];
    }
}
