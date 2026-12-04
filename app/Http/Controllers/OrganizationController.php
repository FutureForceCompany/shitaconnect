<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\OrganizationType;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Post;
use App\Models\User;
use App\Services\GooglePlaces;
use App\Support\PostFeed;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    public function __construct(private readonly GooglePlaces $places) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $type = OrganizationType::tryFrom((string) $request->query('type'));
        $search = trim((string) $request->query('q'));

        $organizations = Organization::query()->approved()->withCount('followers')
            ->when($type, fn ($q) => $q->where('type', $type->value))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('lower(name) like ?', ['%'.Str::lower($search).'%'])
                ->orWhereRaw('lower(city) like ?', ['%'.Str::lower($search).'%'])))
            ->orderBy('name')->simplePaginate(24)->withQueryString();

        return Inertia::render('organizations/Index', [
            'organizations' => array_map(fn (Organization $o): array => Present::organization($o), $organizations->items()),
            'nextPageUrl' => $organizations->nextPageUrl(),
            'previousPageUrl' => $organizations->previousPageUrl(),
            'mine' => $user->administeredOrganizations()->get()
                ->map(fn (Organization $o): array => Present::organization($o))->all(),
            'types' => OrganizationType::options(),
            'filters' => ['type' => $type?->value, 'q' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('organizations/Form', [
            'organization' => null,
            'types' => OrganizationType::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->validated($request);

        $base = Str::slug($data['name']) ?: 'organisme';
        $slug = $base;
        for ($i = 2; Organization::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        $organization = Organization::create([
            ...$data,
            'slug' => $slug,
            'created_by' => $user->id,
            'logo_path' => $request->file('logo')?->store('logos', 'public'),
        ]);
        $this->places->link($organization);
        $organization->admins()->attach($user->id);
        $organization->followers()->attach($user->id);

        return redirect()->route('organizations.show', $organization)
            ->toast('Page créée. Elle sera visible des membres après validation par l’équipe Shita.');
    }

    public function show(Request $request, Organization $organization): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($organization->isVisibleTo($user), 404);

        $organization->loadCount('followers');
        $this->places->refresh($organization);

        $posts = PostFeed::query($user)->where('organization_id', $organization->id)->limit(10)->get();

        return Inertia::render('organizations/Show', [
            'organization' => [
                ...Present::organization($organization),
                'address' => $organization->address,
                'website' => $organization->website,
                'phone' => $organization->phone,
                'description' => $organization->description,
                'opening_hours' => $organization->opening_hours,
                'latitude' => $organization->latitude !== null ? (float) $organization->latitude : null,
                'longitude' => $organization->longitude !== null ? (float) $organization->longitude : null,
                'maps_url' => $organization->mapsUrl(),
                'on_duty_until' => $organization->isOnDuty() ? $organization->on_duty_until?->toDateString() : null,
                'booking_url' => $organization->booking_url,
                'google' => $organization->google_rating !== null ? [
                    'rating' => (float) $organization->google_rating,
                    'reviews' => (int) $organization->google_reviews,
                ] : null,
            ],
            'isAdmin' => $isAdmin = $organization->isAdministeredBy($user),
            // Page management is only sent to the page administrators.
            'admins' => $isAdmin ? $organization->admins->map(fn (User $u): array => Present::member($u))->all() : null,
            'candidates' => $isAdmin
                ? User::query()->approved()->whereIn('id', $user->connectionIds())
                    ->whereNotIn('id', $organization->admins->pluck('id'))->orderBy('name')->get()
                    ->map(fn (User $u): array => ['value' => (string) $u->id, 'label' => $u->name])->all()
                : null,
            'isFollowing' => $organization->followers()->whereKey($user->id)->exists(),
            'posts' => $posts->map(fn (Post $post): array => Present::post($post, $user))->all(),
            'jobs' => $organization->jobOffers()->open()->with('organization')->latest()->get()
                ->map(fn (JobOffer $job): array => Present::job($job))->all(),
        ]);
    }

    public function edit(Request $request, Organization $organization): Response
    {
        abort_unless($organization->isAdministeredBy($request->user()), 403);

        return Inertia::render('organizations/Form', [
            'organization' => [
                'slug' => $organization->slug,
                'name' => $organization->name,
                'type' => $organization->type->value,
                'city' => $organization->city,
                'address' => $organization->address,
                'website' => $organization->website,
                'phone' => $organization->phone,
                'description' => $organization->description,
                'opening_hours' => $organization->opening_hours,
                'on_duty_until' => $organization->isOnDuty() ? $organization->on_duty_until?->toDateString() : null,
                'booking_url' => $organization->booking_url,
                'latitude' => $organization->latitude !== null ? (float) $organization->latitude : null,
                'longitude' => $organization->longitude !== null ? (float) $organization->longitude : null,
                'logo' => $organization->logo,
            ],
            'types' => OrganizationType::options(),
        ]);
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        abort_unless($organization->isAdministeredBy($request->user()), 403);

        $data = $this->validated($request);

        if ($request->hasFile('logo')) {
            if ($organization->logo_path) {
                Storage::disk('public')->delete($organization->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $organization->update($data);

        // The listing may change with the name or the address.
        if ($organization->wasChanged(['name', 'address', 'city']) || $organization->google_place_id === null) {
            $this->places->link($organization);
        }

        return redirect()->route('organizations.show', $organization)->toast('Page mise à jour.');
    }

    public function follow(Request $request, Organization $organization): RedirectResponse
    {
        abort_unless($organization->status === AccountStatus::Approved, 404);

        $organization->followers()->toggle($request->user()->id);

        return back();
    }

    /**
     * A page administrator shares the page with one of their connections.
     */
    public function addAdmin(Request $request, Organization $organization): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($organization->isAdministeredBy($user), 403);

        $data = $request->validate(['user_id' => ['required', 'integer']]);
        $member = User::query()->approved()->findOrFail((int) $data['user_id']);

        abort_unless($user->isConnectedTo($member), 403, 'Vous ne pouvez ajouter qu’une de vos relations.');

        $organization->admins()->syncWithoutDetaching([$member->id]);

        return back()->toast("{$member->name} administre maintenant la page.");
    }

    public function removeAdmin(Request $request, Organization $organization, User $user): RedirectResponse
    {
        abort_unless($organization->isAdministeredBy($request->user()), 403);
        abort_if($organization->admins()->count() <= 1, 422, 'Une page doit garder au moins un administrateur.');

        $organization->admins()->detach($user->id);

        return $user->is($request->user())
            ? redirect()->route('organizations.show', $organization)
            : back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::enum(OrganizationType::class)],
            'city' => ['nullable', 'string', Rule::exists('cities', 'name')],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:20,37'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-18,0'],
            'opening_hours' => ['nullable', 'string', 'max:500'],
            'on_duty_until' => ['nullable', 'date', 'after_or_equal:today'],
            'booking_url' => ['nullable', 'url:https', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        unset($data['logo']);

        return $data;
    }
}
