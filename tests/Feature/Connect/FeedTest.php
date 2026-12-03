<?php

namespace Tests\Feature\Connect;

use App\Enums\AccountStatus;
use App\Models\Connection;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_network_feed_shows_own_connections_and_followed_pages(): void
    {
        [$me, $friend, $stranger] = User::factory(3)->create();
        Connection::create(['requester_id' => $me->id, 'addressee_id' => $friend->id, 'status' => Connection::ACCEPTED]);
        $organization = Organization::factory()->create();
        $organization->followers()->attach($me->id);

        Post::factory()->create(['user_id' => $me->id, 'body' => 'mine']);
        Post::factory()->create(['user_id' => $friend->id, 'body' => 'friend']);
        Post::factory()->create(['user_id' => $stranger->id, 'body' => 'stranger']);
        Post::factory()->create(['user_id' => $stranger->id, 'organization_id' => $organization->id, 'body' => 'page']);

        $this->actingAs($me)->get(route('feed'))->assertInertia(fn (Assert $page) => $page
            ->component('Feed')
            ->has('posts', 3)
            ->where('posts', fn ($posts) => collect($posts)->pluck('body')->sort()->values()->all() === ['friend', 'mine', 'page']));

        $this->actingAs($me)->get(route('feed', ['scope' => 'all']))
            ->assertInertia(fn (Assert $page) => $page->has('posts', 4));
    }

    public function test_posts_of_suspended_members_disappear(): void
    {
        $me = User::factory()->create();
        $author = User::factory()->create();
        Post::factory()->create(['user_id' => $author->id]);

        $author->forceFill(['status' => AccountStatus::Suspended])->save();

        $this->actingAs($me)->get(route('feed', ['scope' => 'all']))
            ->assertInertia(fn (Assert $page) => $page->has('posts', 0));
    }

    public function test_member_cards_never_expose_private_fields(): void
    {
        $me = User::factory()->create();
        $author = User::factory()->create(['phone' => '0600000000', 'license_number' => 'SECRET-INPE']);
        Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($me)->get(route('feed', ['scope' => 'all']))->assertInertia(fn (Assert $page) => $page
            ->missing('posts.0.author.email')
            ->missing('posts.0.author.phone')
            ->missing('posts.0.author.license_number'));

        $this->actingAs($me)->get(route('members.show', $author))->assertInertia(fn (Assert $page) => $page
            ->missing('member.email')
            ->missing('member.phone')
            ->missing('member.license_number'));
    }

    public function test_like_comment_and_delete_rules(): void
    {
        [$author, $reader] = User::factory(2)->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($reader)->post(route('posts.like', $post))->assertRedirect();
        $this->assertSame(1, $post->likers()->count());
        $this->actingAs($reader)->post(route('posts.like', $post));
        $this->assertSame(0, $post->likers()->count());

        $this->actingAs($reader)->post(route('posts.comment', $post), ['body' => 'Merci'])->assertRedirect();
        $this->assertSame(1, $post->comments()->count());
        // One like notification + one comment notification.
        $this->assertCount(2, $author->notifications);

        $this->actingAs($reader)->delete(route('posts.destroy', $post))->assertForbidden();
        $this->actingAs($author)->delete(route('posts.destroy', $post))->assertRedirect();
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_only_page_admins_can_post_as_the_page(): void
    {
        [$admin, $other] = User::factory(2)->create();
        $organization = Organization::factory()->create();
        $organization->admins()->attach($admin->id);

        $this->actingAs($other)->post(route('posts.store'), ['body' => 'x', 'organization_id' => $organization->id])->assertForbidden();
        $this->actingAs($admin)->post(route('posts.store'), ['body' => 'Annonce', 'organization_id' => $organization->id])->assertRedirect();

        $this->assertDatabaseHas('posts', ['body' => 'Annonce', 'organization_id' => $organization->id]);
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_job_offers_and_applications(): void
    {
        [$admin, $candidate, $other] = User::factory(3)->create();
        $organization = Organization::factory()->create();
        $organization->admins()->attach($admin->id);

        $payload = ['organization_id' => $organization->id, 'title' => 'Infirmier', 'contract_type' => 'permanent', 'description' => 'Poste de jour'];

        $this->actingAs($other)->get(route('jobs.create'))->assertForbidden();
        $this->actingAs($other)->post(route('jobs.store'), $payload)->assertForbidden();
        $this->actingAs($admin)->post(route('jobs.store'), $payload)->assertRedirect();

        $job = JobOffer::sole();

        $this->actingAs($candidate)->post(route('jobs.apply', $job), ['message' => 'Motivé'])->assertRedirect();
        $this->actingAs($candidate)->post(route('jobs.apply', $job), ['message' => 'Encore']);
        $this->assertDatabaseCount('job_applications', 1);
        $this->assertCount(1, $admin->notifications);

        // Applications are visible to page admins only.
        $this->actingAs($other)->get(route('jobs.show', $job))
            ->assertInertia(fn (Assert $page) => $page->where('applications', null));
        $this->actingAs($admin)->get(route('jobs.show', $job))
            ->assertInertia(fn (Assert $page) => $page->has('applications', 1));

        $this->actingAs($other)->patch(route('jobs.close', $job))->assertForbidden();
        $this->actingAs($admin)->patch(route('jobs.close', $job))->assertRedirect();
        $this->actingAs($other)->post(route('jobs.apply', $job))->assertStatus(422);
    }

    public function test_profile_sections_belong_to_their_owner(): void
    {
        [$me, $other] = User::factory(2)->create();

        $this->actingAs($me)->post(route('experiences.store'), [
            'title' => 'Médecin', 'organization_name' => 'CHU', 'started_on' => '2020-01-01',
        ])->assertRedirect();

        $experience = $me->experiences()->sole();

        $this->actingAs($other)->delete(route('experiences.destroy', $experience))->assertForbidden();
        $this->actingAs($other)->put(route('experiences.update', $experience), [
            'title' => 'Pirate', 'organization_name' => 'X', 'started_on' => '2020-01-01',
        ])->assertForbidden();

        $this->actingAs($me)->post(route('me.update'), ['profession' => 'doctor', 'headline' => 'Cardiologue'])->assertRedirect();
        $this->assertSame('Cardiologue', $me->fresh()->headline);
    }

    public function test_search_only_returns_verified_members(): void
    {
        $me = User::factory()->create();
        User::factory()->create(['name' => 'Dr Amina Verified']);
        User::factory()->pending()->create(['name' => 'Dr Amina Pending']);

        $this->actingAs($me)->get(route('search.index', ['q' => 'amina']))
            ->assertInertia(fn (Assert $page) => $page->has('members', 1)->where('members.0.name', 'Dr Amina Verified'));
    }
}
