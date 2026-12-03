<?php

namespace Tests\Feature\Connect;

use App\Models\Connection;
use App\Models\Organization;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EngagementTest extends TestCase
{
    use RefreshDatabase;

    private function connect(User $a, User $b): void
    {
        Connection::query()->create([
            'requester_id' => $a->id, 'addressee_id' => $b->id,
            'status' => Connection::ACCEPTED, 'accepted_at' => now(),
        ]);
    }

    public function test_a_member_reacts_changes_and_removes_a_reaction(): void
    {
        [$author, $reader] = User::factory(2)->create();
        $post = Post::factory()->for($author, 'author')->create();

        $this->actingAs($reader)->post(route('posts.like', $post), ['reaction' => 'bravo']);
        $this->assertDatabaseHas('post_likes', ['post_id' => $post->id, 'user_id' => $reader->id, 'reaction' => 'bravo']);
        $this->assertCount(1, $author->notifications);

        $this->actingAs($reader)->post(route('posts.like', $post), ['reaction' => 'support']);
        $this->assertDatabaseHas('post_likes', ['post_id' => $post->id, 'reaction' => 'support']);
        $this->assertDatabaseCount('post_likes', 1);
        $this->assertCount(1, $author->fresh()->notifications);

        $this->actingAs($reader)->get(route('posts.show', $post))
            ->assertInertia(fn (Assert $page) => $page->where('post.reaction', 'support')->where('post.likes_count', 1));

        $this->actingAs($reader)->post(route('posts.like', $post), ['reaction' => 'support']);
        $this->assertDatabaseCount('post_likes', 0);

        $this->actingAs($reader)->post(route('posts.like', $post), ['reaction' => 'angry'])->assertSessionHasErrors('reaction');
    }

    public function test_a_repost_points_to_the_original_and_survives_its_deletion(): void
    {
        [$author, $fan, $other] = User::factory(3)->create();
        $original = Post::factory()->for($author, 'author')->create(['body' => 'Texte original']);

        $this->actingAs($fan)->post(route('posts.share', $original), ['body' => 'À lire'])->assertRedirect();
        $repost = Post::query()->where('user_id', $fan->id)->sole();
        $this->assertSame($original->id, $repost->shared_post_id);
        $this->assertCount(1, $author->notifications);

        // Reposting a repost still credits the original.
        $this->actingAs($other)->post(route('posts.share', $repost));
        $this->assertSame($original->id, Post::query()->where('user_id', $other->id)->sole()->shared_post_id);

        $this->actingAs($other)->get(route('posts.show', $repost))->assertInertia(fn (Assert $page) => $page
            ->where('post.is_repost', true)->where('post.shared.body', 'Texte original'));
        $this->actingAs($other)->get(route('posts.show', $original))
            ->assertInertia(fn (Assert $page) => $page->where('post.reposts_count', 2));

        $original->delete();

        $this->actingAs($other)->get(route('posts.show', $repost))->assertInertia(fn (Assert $page) => $page
            ->where('post.is_repost', true)->where('post.shared', null));
    }

    public function test_hashtags_are_indexed_and_filter_the_feed(): void
    {
        [$author, $reader] = User::factory(2)->create();

        $this->actingAs($author)->post(route('posts.store'), ['body' => 'Campagne #Vaccination et #grippe, pas un#faux']);
        $post = Post::query()->sole();
        $this->assertEqualsCanonicalizing(['vaccination', 'grippe'], $post->tags()->pluck('tag')->all());

        $this->actingAs($author)->patch(route('posts.update', $post), ['body' => 'Seulement #grippe']);
        $this->assertSame(['grippe'], $post->tags()->pluck('tag')->all());

        Post::factory()->for($author, 'author')->create(['body' => 'Sans sujet']);

        // Not connected: a hashtag feed still covers the whole community.
        $this->actingAs($reader)->get(route('feed', ['tag' => '#Grippe']))->assertInertia(fn (Assert $page) => $page
            ->where('tag', 'grippe')->has('posts', 1)
            ->where('sidebar.trends.0.tag', 'grippe'));
    }

    public function test_posts_and_jobs_can_be_saved_and_listed_privately(): void
    {
        [$author, $reader] = User::factory(2)->create();
        $post = Post::factory()->for($author, 'author')->create();
        $organization = Organization::factory()->create();
        $job = $organization->jobOffers()->create(['user_id' => $author->id, 'title' => 'Garde', 'contract_type' => 'permanent', 'description' => 'x']);

        $this->actingAs($reader)->post(route('saved.toggle'), ['item_type' => 'post', 'item_id' => $post->id])->assertRedirect();
        $this->actingAs($reader)->post(route('saved.toggle'), ['item_type' => 'job', 'item_id' => $job->id])->assertRedirect();
        $this->actingAs($reader)->post(route('saved.toggle'), ['item_type' => 'post', 'item_id' => 999999])->assertNotFound();

        $this->actingAs($reader)->get(route('saved.index'))
            ->assertInertia(fn (Assert $page) => $page->component('saved/Index')->has('posts', 1)->where('posts.0.saved', true)->has('jobs', 1));
        $this->actingAs($author)->get(route('saved.index'))
            ->assertInertia(fn (Assert $page) => $page->has('posts', 0)->has('jobs', 0));
        $this->actingAs($reader)->get(route('jobs.show', $job))->assertInertia(fn (Assert $page) => $page->where('isSaved', true));

        $this->actingAs($reader)->post(route('saved.toggle'), ['item_type' => 'post', 'item_id' => $post->id]);
        $this->assertDatabaseCount('saved_items', 1);
    }

    public function test_profile_views_are_counted_once_per_viewer_and_listed_to_the_owner(): void
    {
        [$owner, $visitor] = User::factory(2)->create();

        $this->actingAs($owner)->get(route('members.show', $owner));
        $this->actingAs($visitor)->get(route('members.show', $owner));
        $this->actingAs($visitor)->get(route('members.show', $owner));

        $this->assertDatabaseCount('profile_views', 1);
        $this->assertSame(1, $owner->profileViewsCount());

        $this->actingAs($owner)->get(route('me.views'))->assertInertia(fn (Assert $page) => $page
            ->component('members/Views')->has('views', 1)->where('views.0.member.id', $visitor->id));
        $this->actingAs($visitor)->get(route('me.views'))->assertInertia(fn (Assert $page) => $page->has('views', 0));
    }

    public function test_only_connections_endorse_a_skill(): void
    {
        [$owner, $friend, $stranger] = User::factory(3)->create();
        $this->connect($owner, $friend);
        $skill = $owner->skills()->create(['name' => 'Échographie']);

        $this->actingAs($stranger)->post(route('skills.endorse', $skill))->assertForbidden();
        $this->actingAs($owner)->post(route('skills.endorse', $skill))->assertForbidden();
        $this->actingAs($friend)->post(route('skills.endorse', $skill))->assertRedirect();

        $this->actingAs($friend)->get(route('members.show', $owner))->assertInertia(fn (Assert $page) => $page
            ->where('canEndorse', true)->where('skills.0.endorsements', 1)->where('skills.0.endorsed', true));
        $this->actingAs($stranger)->get(route('members.show', $owner))->assertInertia(fn (Assert $page) => $page
            ->where('canEndorse', false)->where('skills.0.endorsed', false));

        $this->actingAs($friend)->post(route('skills.endorse', $skill));
        $this->assertDatabaseCount('skill_endorsements', 0);
    }

    public function test_the_feed_carries_its_widgets_and_availability_shows_on_the_profile(): void
    {
        [$me, $friend, $unknown] = User::factory(3)->create();
        $this->connect($me, $friend);
        Organization::factory()->create();

        $this->actingAs($me)->get(route('feed'))->assertInertia(fn (Assert $page) => $page
            ->where('sidebar.stats.connections', 1)
            ->has('sidebar.suggestions', 1)->where('sidebar.suggestions.0.id', $unknown->id)
            ->has('sidebar.organizations', 1));

        $this->actingAs($me)->post(route('me.update'), ['profession' => $me->profession->value, 'availability' => 'replacement'])->assertSessionHasNoErrors();
        $this->actingAs($friend)->get(route('members.show', $me))
            ->assertInertia(fn (Assert $page) => $page->where('member.availability', 'Disponible pour des remplacements'));
    }
}
