<?php

namespace Tests\Feature\Connect;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_city_list_is_public_and_grouped_by_region(): void
    {
        $this->getJson(route('reference.cities'))->assertOk()
            ->assertJsonCount(12)
            ->assertJsonPath('5.region', 'Casablanca-Settat')
            ->assertJsonFragment(['name' => 'Casablanca']);
    }

    public function test_forms_only_accept_cities_of_the_list(): void
    {
        $me = User::factory()->create();
        $profile = ['profession' => $me->profession->value];

        $this->actingAs($me)->post(route('me.update'), [...$profile, 'city' => 'Casa'])->assertSessionHasErrors('city');
        $this->actingAs($me)->post(route('me.update'), [...$profile, 'city' => 'Tétouan'])->assertSessionHasNoErrors();
        $this->assertSame('Tétouan', $me->fresh()->city);

        $this->actingAs($me)->post(route('organizations.store'), ['name' => 'Cabinet X', 'type' => 'practice', 'city' => 'Paris'])
            ->assertSessionHasErrors('city');
    }

    public function test_search_filters_members_and_pages_by_region_or_city(): void
    {
        $me = User::factory()->create(['city' => 'Rabat']);
        User::factory()->create(['name' => 'Dr Agadir', 'city' => 'Agadir']);
        User::factory()->create(['name' => 'Dr Tiznit', 'city' => 'Tiznit']);
        User::factory()->create(['name' => 'Dr Oujda', 'city' => 'Oujda']);
        Organization::factory()->create(['name' => 'Clinique du Souss', 'city' => 'Agadir']);
        Organization::factory()->create(['name' => 'Clinique de l’Oriental', 'city' => 'Oujda']);

        $this->actingAs($me)->get(route('search.index', ['region' => 'Souss-Massa']))->assertInertia(fn (Assert $page) => $page
            ->has('members', 2)->has('organizations', 1)->where('organizations.0.name', 'Clinique du Souss')->has('regions', 12));

        $this->actingAs($me)->get(route('search.index', ['region' => 'Souss-Massa', 'city' => 'Tiznit']))
            ->assertInertia(fn (Assert $page) => $page->has('members', 1)->where('members.0.name', 'Dr Tiznit'));
    }

    public function test_profile_completion_grows_with_each_step(): void
    {
        $me = User::factory()->create(['headline' => null, 'bio' => null, 'specialty' => null, 'city' => 'Rabat', 'profession' => 'doctor']);

        $this->actingAs($me)->get(route('me.edit'))->assertInertia(fn (Assert $page) => $page
            ->where('completion.percent', 5)->where('completion.next', 'Ajouter une photo de profil')->has('completion.steps', 9));

        $me->update(['headline' => 'Cardiologue', 'bio' => 'Présentation', 'specialty' => 'Cardiologie']);
        $me->experiences()->create(['title' => 'Cardiologue', 'organization_name' => 'CHU', 'started_on' => '2020-01-01']);
        foreach (['ECG', 'Échographie', 'Holter'] as $name) {
            $me->skills()->create(['name' => $name]);
        }

        $this->actingAs($me)->get(route('feed'))->assertInertia(fn (Assert $page) => $page->where('sidebar.completion.percent', 65));

        // Completion is private; the verified badge is public.
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('members.show', $me))->assertInertia(fn (Assert $page) => $page
            ->where('completion', null)->whereNot('member.verified_since', null));
        $this->actingAs($me)->get(route('members.show', $me))->assertInertia(fn (Assert $page) => $page->where('completion.percent', 65));
    }

    public function test_a_page_shows_its_location_hours_and_owner_pages(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)->post(route('organizations.store'), [
            'name' => 'Cabinet Dr Test', 'type' => 'practice', 'city' => 'Rabat', 'address' => '12 avenue Fal Ould Oumeir',
            'phone' => '0537000000', 'latitude' => 33.99, 'longitude' => -6.85, 'opening_hours' => 'Lun–Ven 9 h–18 h',
        ])->assertSessionHasNoErrors();

        $page = Organization::query()->sole();
        $this->actingAs($me)->post(route('organizations.update', $page), ['name' => 'Cabinet Dr Test', 'type' => 'practice', 'latitude' => 48.85, 'longitude' => 2.35])
            ->assertSessionHasErrors(['latitude', 'longitude']);
        $this->actingAs($me)->post(route('organizations.update', $page), ['name' => 'Cabinet Dr Test', 'type' => 'practice', 'latitude' => 33.99])
            ->assertSessionHasErrors('longitude');

        $this->actingAs($me)->get(route('organizations.show', $page))->assertInertia(fn (Assert $p) => $p
            ->where('organization.latitude', 33.99)->where('organization.opening_hours', 'Lun–Ven 9 h–18 h')
            ->where('organization.google', null)
            ->where('organization.maps_url', fn (string $url) => str_contains($url, 'query=33.99')));

        // Pending pages stay private; once validated they show on the member's profile.
        $this->actingAs($me)->get(route('members.show', $me))->assertInertia(fn (Assert $p) => $p->has('pages', 0));
        $page->update(['status' => 'approved']);
        $this->actingAs($me)->get(route('members.show', $me))->assertInertia(fn (Assert $p) => $p->where('pages.0.name', 'Cabinet Dr Test'));
        $this->actingAs($me)->get(route('feed'))->assertInertia(fn (Assert $p) => $p->where('sidebar.pages.0.slug', $page->slug));
    }

    public function test_the_google_rating_is_fetched_only_with_a_key_and_survives_failures(): void
    {
        $me = User::factory()->create();
        $payload = ['name' => 'Clinique Test', 'type' => 'clinic', 'city' => 'Rabat', 'address' => '1 rue A'];

        // Without a key nothing leaves the server (a stray request would fail the test).
        Http::preventStrayRequests();
        $this->actingAs($me)->post(route('organizations.store'), $payload)->assertSessionHasNoErrors();
        $this->assertNull(Organization::query()->sole()->google_synced_at);

        config(['services.google.places_key' => 'test-key']);
        Http::fake(['places.googleapis.com/v1/places:searchText' => Http::response(['places' => [[
            'id' => 'place-123', 'rating' => 4.6, 'userRatingCount' => 128,
            'location' => ['latitude' => 34.01, 'longitude' => -6.83], 'googleMapsUri' => 'https://maps.google.com/?cid=1',
        ]]])]);

        $page = Organization::query()->sole();
        $this->actingAs($me)->post(route('organizations.update', $page), [...$payload, 'address' => '2 rue B'])->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request->hasHeader('X-Goog-Api-Key', 'test-key') && str_contains($request['textQuery'], 'Clinique Test'));
        $this->actingAs($me)->get(route('organizations.show', $page))->assertInertia(fn (Assert $p) => $p
            ->where('organization.google.rating', 4.6)->where('organization.google.reviews', 128)
            ->where('organization.latitude', 34.01)->where('organization.maps_url', 'https://maps.google.com/?cid=1'));

        // A day later Google is down: the page still renders with the last known rating.
        $page->fresh()->forceFill(['google_synced_at' => now()->subDays(2)])->save();
        Http::swap(new Factory);
        Http::fake(['places.googleapis.com/*' => Http::response([], 500)]);
        $this->actingAs($me)->get(route('organizations.show', $page))->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('organization.google.rating', 4.6));
    }
}
