<?php

namespace Tests\Feature\Connect;

use App\Enums\AccountStatus;
use App\Models\Connection;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_author_can_edit_a_post(): void
    {
        [$author, $other] = User::factory(2)->create();
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create(['user_id' => $author->id, 'body' => 'avant']);

        $this->actingAs($other)->patch(route('posts.update', $post), ['body' => 'piraté'])->assertForbidden();
        // Admins may delete a post, never rewrite it.
        $this->actingAs($admin)->patch(route('posts.update', $post), ['body' => 'piraté'])->assertForbidden();

        $this->actingAs($author)->patch(route('posts.update', $post), ['body' => 'après'])->assertRedirect();
        $this->assertSame('après', $post->fresh()->body);
        $this->assertNotNull($post->fresh()->edited_at);
    }

    public function test_skills_can_be_added_once_and_removed_by_their_owner(): void
    {
        [$me, $other] = User::factory(2)->create();

        $this->actingAs($me)->post(route('skills.store'), ['name' => 'Échographie']);
        $this->actingAs($me)->post(route('skills.store'), ['name' => 'Échographie']);
        $this->assertSame(1, $me->skills()->count());

        $skill = $me->skills()->sole();
        $this->actingAs($other)->delete(route('skills.destroy', $skill))->assertForbidden();
        $this->actingAs($me)->delete(route('skills.destroy', $skill))->assertRedirect();
        $this->assertSame(0, $me->skills()->count());
    }

    public function test_members_report_and_admins_moderate(): void
    {
        [$author, $reporter, $second] = User::factory(3)->create();
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $payload = ['target_type' => 'post', 'target_id' => $post->id, 'reason' => 'patient_privacy'];

        $this->actingAs($reporter)->post(route('reports.store'), $payload)->assertRedirect();
        $this->actingAs($reporter)->post(route('reports.store'), $payload);
        $this->actingAs($second)->post(route('reports.store'), $payload);
        $this->assertSame(2, Report::count());

        $this->actingAs($reporter)->post(route('reports.store'), [...$payload, 'target_id' => 999])->assertNotFound();
        $this->actingAs($reporter)->post(route('reports.store'), ['target_type' => 'member', 'target_id' => $reporter->id, 'reason' => 'other'])->assertStatus(422);

        $this->actingAs($reporter)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($reporter)->patch(route('admin.reports.resolve', Report::first()), ['action' => 'remove'])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertInertia(fn (Assert $page) => $page->has('reports', 2));
        $this->actingAs($admin)->patch(route('admin.reports.resolve', Report::first()), ['action' => 'remove'])->assertRedirect();

        $this->assertDatabaseCount('posts', 0);
        // Both reports about that post are closed by the single decision.
        $this->assertSame(0, Report::where('status', Report::OPEN)->count());
    }

    public function test_a_report_can_suspend_its_author_who_then_loses_access(): void
    {
        [$author, $reporter] = User::factory(2)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($reporter)->post(route('reports.store'), ['target_type' => 'member', 'target_id' => $author->id, 'reason' => 'fake_profile']);
        $this->actingAs($admin)->patch(route('admin.reports.resolve', Report::sole()), ['action' => 'suspend'])->assertRedirect();

        $this->assertSame(AccountStatus::Suspended, $author->fresh()->status);
        $this->actingAs($author->fresh())->get(route('feed'))->assertRedirect(route('pending'));
        $this->actingAs($reporter)->get(route('members.show', $author))->assertNotFound();
    }

    public function test_admins_suspend_and_reinstate_members_but_not_each_other(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($member)->patch(route('admin.members.suspend', $admin), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.members.suspend', $admin), ['reason' => 'x'])->assertStatus(422);

        $this->actingAs($admin)->get(route('admin.members.index'))->assertOk();
        $this->actingAs($admin)->patch(route('admin.members.suspend', $member), ['reason' => 'Faux diplôme'])->assertRedirect();
        $this->assertSame(AccountStatus::Suspended, $member->fresh()->status);

        // A suspended member cannot reopen their own request.
        $this->actingAs($member->fresh())->patch(route('pending.update'), ['profession' => 'doctor', 'license_number' => '1', 'city' => 'Rabat'])->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.members.reinstate', $member))->assertRedirect();
        $this->assertSame(AccountStatus::Approved, $member->fresh()->status);
    }

    public function test_a_refused_member_can_correct_and_resubmit(): void
    {
        $member = User::factory()->create();
        $member->forceFill(['status' => AccountStatus::Rejected, 'rejection_reason' => 'Numéro illisible'])->save();

        $this->actingAs($member)->patch(route('pending.update'), [
            'profession' => 'pharmacist', 'license_number' => 'PH-2024', 'city' => 'Fès', 'status' => 'approved',
        ])->assertRedirect();

        $member->refresh();
        $this->assertSame(AccountStatus::Pending, $member->status);
        $this->assertSame('PH-2024', $member->license_number);
        $this->assertNull($member->rejection_reason);
    }

    public function test_job_offers_can_be_edited_reopened_and_applications_withdrawn(): void
    {
        [$admin, $candidate, $other] = User::factory(3)->create();
        $organization = Organization::factory()->create();
        $organization->admins()->attach($admin->id);
        $job = $organization->jobOffers()->create(['user_id' => $admin->id, 'title' => 'Infirmier', 'contract_type' => 'permanent', 'description' => 'x']);

        $update = ['title' => 'Infirmier de nuit', 'contract_type' => 'fixed_term', 'description' => 'y'];
        $this->actingAs($other)->get(route('jobs.edit', $job))->assertForbidden();
        $this->actingAs($other)->put(route('jobs.update', $job), $update)->assertForbidden();
        $this->actingAs($admin)->put(route('jobs.update', $job), $update)->assertRedirect();
        $this->assertSame('Infirmier de nuit', $job->fresh()->title);

        $this->actingAs($candidate)->post(route('jobs.apply', $job));
        $this->actingAs($candidate)->get(route('jobs.mine'))->assertInertia(fn (Assert $page) => $page->has('applications', 1)->has('offers', 0));
        $this->actingAs($admin)->get(route('jobs.mine'))->assertInertia(fn (Assert $page) => $page->has('offers', 1)->where('offers.0.applications_count', 1));

        $this->actingAs($admin)->post(route('jobs.apply', $job))->assertForbidden();

        $this->actingAs($candidate)->delete(route('jobs.withdraw', $job))->assertRedirect();
        $this->assertDatabaseCount('job_applications', 0);

        $this->actingAs($admin)->patch(route('jobs.close', $job));
        $this->actingAs($other)->patch(route('jobs.reopen', $job))->assertForbidden();
        $this->actingAs($admin)->patch(route('jobs.reopen', $job))->assertRedirect();
        $this->assertSame(JobOffer::OPEN, $job->fresh()->status);
    }

    public function test_page_admins_share_the_page_with_a_connection_only(): void
    {
        [$owner, $friend, $stranger] = User::factory(3)->create();
        $organization = Organization::factory()->create();
        $organization->admins()->attach($owner->id);
        Connection::create(['requester_id' => $owner->id, 'addressee_id' => $friend->id, 'status' => Connection::ACCEPTED]);

        $this->actingAs($stranger)->post(route('organizations.admins.store', $organization), ['user_id' => $stranger->id])->assertForbidden();
        $this->actingAs($owner)->post(route('organizations.admins.store', $organization), ['user_id' => $stranger->id])->assertForbidden();
        $this->actingAs($owner)->post(route('organizations.admins.store', $organization), ['user_id' => $friend->id])->assertRedirect();
        $this->assertTrue($organization->isAdministeredBy($friend));

        // Non-admins never receive the management data.
        $this->actingAs($stranger)->get(route('organizations.show', $organization))
            ->assertInertia(fn (Assert $page) => $page->where('admins', null)->where('candidates', null));

        $this->actingAs($friend)->delete(route('organizations.admins.destroy', [$organization, $owner]))->assertRedirect();
        $this->assertFalse($organization->isAdministeredBy($owner));

        // The last administrator cannot be removed.
        $this->actingAs($friend)->delete(route('organizations.admins.destroy', [$organization, $friend]))->assertStatus(422);
    }

    public function test_search_also_finds_offers_and_posts(): void
    {
        $me = User::factory()->create();
        $organization = Organization::factory()->create();
        $organization->jobOffers()->create(['user_id' => $me->id, 'title' => 'Cardiologue interventionnel', 'contract_type' => 'permanent', 'description' => 'x']);
        Post::factory()->create(['user_id' => $me->id, 'body' => 'Congrès de cardiologie à Marrakech']);

        $this->actingAs($me)->get(route('search.index', ['q' => 'cardiolog']))
            ->assertInertia(fn (Assert $page) => $page->has('jobs', 1)->has('posts', 1));
    }
}
