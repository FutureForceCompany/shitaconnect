<?php

namespace Tests\Feature\Connect;

use App\Enums\AccountStatus;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        foreach (['feed', 'network.index', 'organizations.index', 'jobs.index', 'messages.index', 'search.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_guests_cannot_see_a_member_profile(): void
    {
        $member = User::factory()->create();

        $this->get(route('members.show', $member))->assertRedirect(route('login'));
    }

    public function test_pending_members_only_see_the_waiting_page(): void
    {
        $this->actingAs(User::factory()->pending()->create());

        $this->get(route('feed'))->assertRedirect(route('pending'));
        $this->get(route('search.index'))->assertRedirect(route('pending'));
        $this->post(route('posts.store'), ['body' => 'Bonjour'])->assertRedirect(route('pending'));
        $this->get(route('pending'))->assertOk();
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_approved_members_reach_the_feed(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('feed'))->assertOk();
        $this->get(route('pending'))->assertRedirect(route('feed'));
    }

    public function test_unverified_profiles_are_hidden_from_members(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('members.show', User::factory()->pending()->create()))->assertNotFound();
        $this->get(route('members.show', User::factory()->create()))->assertOk();
    }

    public function test_only_admins_reach_the_verification_queue(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.verifications.index'))->assertForbidden();

        $pending = User::factory()->pending()->create();
        $this->patch(route('admin.members.approve', $pending))->assertForbidden();
        $this->assertSame(AccountStatus::Pending, $pending->fresh()->status);
    }

    public function test_an_admin_can_approve_and_reject_members(): void
    {
        $admin = User::factory()->admin()->create();
        $first = User::factory()->pending()->create();
        $second = User::factory()->pending()->create();

        $this->actingAs($admin);
        $this->get(route('admin.verifications.index'))->assertOk();

        $this->patch(route('admin.members.approve', $first))->assertRedirect();
        $this->assertSame(AccountStatus::Approved, $first->fresh()->status);
        $this->assertSame($admin->id, $first->fresh()->reviewed_by);
        $this->assertCount(1, $first->fresh()->notifications);

        $this->patch(route('admin.members.reject', $second), ['reason' => 'Numéro INPE introuvable'])->assertRedirect();
        $this->assertSame(AccountStatus::Rejected, $second->fresh()->status);
        $this->assertSame('Numéro INPE introuvable', $second->fresh()->rejection_reason);
    }

    public function test_pending_organization_pages_are_hidden_until_validated(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        $this->post(route('organizations.store'), ['name' => 'Clinique du Parc', 'type' => 'clinic', 'city' => 'Rabat'])
            ->assertRedirect(route('organizations.show', 'clinique-du-parc'));

        $organization = Organization::firstWhere('slug', 'clinique-du-parc');
        $this->assertSame(AccountStatus::Pending, $organization->status);
        $this->assertTrue($organization->isAdministeredBy($owner));

        $this->get(route('organizations.show', $organization))->assertOk();

        $this->actingAs(User::factory()->create());
        $this->get(route('organizations.show', $organization))->assertNotFound();
        $this->post(route('organizations.follow', $organization))->assertNotFound();

        $this->actingAs(User::factory()->admin()->create());
        $this->patch(route('admin.organizations.approve', $organization))->assertRedirect();

        $this->actingAs(User::factory()->create());
        $this->get(route('organizations.show', $organization))->assertOk();
    }
}
