<?php

namespace Tests\Feature\Connect;

use App\Enums\AccountStatus;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Post;
use App\Models\User;
use App\Support\Demo\DemoNetwork;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoAndAnnouncementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_event_is_announced_in_the_feed(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)->post(route('events.store'), [
            'title' => 'Journée de formation', 'description' => 'Ateliers pratiques.', 'format' => Event::IN_PERSON,
            'location' => 'Salle 2', 'city' => 'Casablanca', 'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $event = Event::query()->sole();

        $this->actingAs($me)->get(route('feed'))->assertInertia(fn (Assert $page) => $page
            ->has('posts', 1)
            ->where('posts.0.subject.kind', 'event')
            ->where('posts.0.subject.title', 'Journée de formation')
            ->where('posts.0.subject.url', route('events.show', $event, absolute: false)));
    }

    public function test_the_announcement_disappears_with_what_it_announces(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)->post(route('listings.store'), [
            'category' => 'equipment', 'title' => 'Échographe portable', 'description' => 'Très bon état.', 'city' => 'Rabat',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Post::query()->whereNotNull('subject_type')->count());

        Listing::query()->sole()->delete();

        $this->assertSame(0, Post::query()->count());
    }

    public function test_registration_works_without_a_mail_server_and_waits_for_the_admin(): void
    {
        config(['app.require_email_verification' => false]);

        $this->post(route('register.store'), [
            'name' => 'Dr Test', 'email' => 'test@example.com', 'password' => 'password', 'password_confirmation' => 'password',
            'profession' => 'doctor', 'specialty' => 'Cardiologie', 'license_number' => '123456789', 'city' => 'Casablanca',
        ]);

        $member = User::query()->where('email', 'test@example.com')->sole();
        $this->assertNull($member->email_verified_at);

        // No e-mail to confirm: straight to the "waiting for verification" page.
        $this->actingAs($member)->get(route('feed'))->assertRedirect(route('pending'));
        $this->actingAs($member)->get(route('pending'))->assertOk();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->patch(route('admin.members.approve', $member))->assertSessionHasNoErrors();

        $this->assertSame(AccountStatus::Approved, $member->refresh()->status);
        $this->actingAs($member)->get(route('feed'))->assertOk();
    }

    public function test_e_mail_confirmation_is_still_required_when_switched_on(): void
    {
        config(['app.require_email_verification' => true]);

        $member = User::factory()->unverified()->create();

        $this->actingAs($member)->get(route('feed'))->assertRedirect(route('verification.notice'));
    }

    public function test_the_demo_network_is_built_and_removed_without_touching_real_members(): void
    {
        Storage::fake('public');
        $real = User::factory()->create(['email' => 'vrai@membre.ma']);

        $this->artisan('shita:demo', ['--members' => 40, '--password' => 'demo-password-1'])->assertSuccessful();

        $doctor = User::query()->where('email', 'medecin@'.DemoNetwork::DOMAIN)->sole();
        $this->assertGreaterThanOrEqual(40, User::query()->approved()->count());
        $this->assertGreaterThan(5, count($doctor->connectionIds()));
        $this->assertTrue(User::query()->where('email', 'admin@'.DemoNetwork::DOMAIN)->sole()->is_admin);
        $this->assertTrue(User::query()->where('status', AccountStatus::Pending)->exists());
        $this->assertTrue(Post::query()->where('subject_type', (new Event)->getMorphClass())->exists());

        $this->post(route('login.store'), ['email' => $doctor->email, 'password' => 'demo-password-1']);
        $this->assertAuthenticatedAs($doctor);

        foreach (['feed', 'events.index', 'jobs.index', 'groups.index', 'directory', 'notifications.index', 'messages.index', 'network.index', 'replacements.index', 'listings.index', 'advice.index', 'organizations.index'] as $route) {
            $this->actingAs($doctor)->get(route($route))->assertOk();
        }

        $this->artisan('shita:demo', ['--members' => 40])->assertFailed();
        $this->artisan('shita:demo', ['--purge' => true])->assertSuccessful();

        $this->assertSame([$real->id], User::query()->pluck('id')->all());
        $this->assertSame(0, Post::query()->count());
    }

    public function test_the_demo_network_needs_a_real_password_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('shita:demo', ['--members' => 20])->assertFailed();
        $this->assertSame(0, User::query()->count());
    }
}
