<?php

namespace Tests\Feature\Connect;

use App\Models\Comment;
use App\Models\Event;
use App\Models\Group;
use App\Models\Organization;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    private function groupWith(User $admin, string $visibility = Group::OPEN): Group
    {
        $group = Group::factory()->create(['visibility' => $visibility]);
        $group->people()->attach($admin->id, ['role' => Group::ADMIN, 'status' => Group::ACTIVE]);

        return $group;
    }

    /**
     * @return array<string, mixed>
     */
    private function eventData(array $overrides = []): array
    {
        return [
            'title' => 'Journée de dermatologie', 'description' => 'Programme complet.', 'format' => 'in_person',
            'location' => 'Faculté de médecine', 'city' => 'Casablanca',
            'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'), ...$overrides,
        ];
    }

    public function test_comments_can_be_replied_to_and_liked(): void
    {
        [$author, $commenter, $replier] = User::factory(3)->create();
        $post = Post::factory()->for($author, 'author')->create();

        $this->actingAs($commenter)->post(route('posts.comment', $post), ['body' => 'Premier avis']);
        $comment = Comment::query()->sole();

        $this->actingAs($replier)->post(route('posts.comment', $post), ['body' => 'Je réponds', 'parent_id' => $comment->id]);
        $reply = Comment::query()->where('parent_id', $comment->id)->sole();
        $this->assertCount(1, $commenter->notifications);

        // A reply to a reply stays in the same thread.
        $this->actingAs($author)->post(route('posts.comment', $post), ['body' => 'Et moi aussi', 'parent_id' => $reply->id]);
        $this->assertSame(2, Comment::query()->where('parent_id', $comment->id)->count());

        // A comment of another post cannot be used as parent.
        $other = Post::factory()->for($author, 'author')->create();
        $this->actingAs($replier)->post(route('posts.comment', $other), ['body' => 'x', 'parent_id' => $comment->id])->assertNotFound();

        $this->actingAs($author)->post(route('comments.like', $comment))->assertRedirect();

        $this->actingAs($author)->get(route('posts.show', $post))->assertInertia(fn (Assert $page) => $page
            ->has('post.comments', 1)->has('post.comments.0.replies', 2)
            ->where('post.comments.0.likes_count', 1)->where('post.comments.0.liked', true)
            ->where('post.comments_count', 3));

        $this->actingAs($author)->post(route('comments.like', $comment));
        $this->assertDatabaseCount('comment_likes', 0);

        // Deleting a comment removes its replies.
        $this->actingAs($commenter)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_open_groups_are_joined_at_once_and_closed_ones_on_approval(): void
    {
        [$admin, $member, $stranger] = User::factory(3)->create();

        $this->actingAs($admin)->post(route('groups.store'), [
            'name' => 'Dermatologues du Maroc', 'description' => 'Cas cliniques', 'visibility' => 'closed',
        ])->assertRedirect();
        $closed = Group::query()->sole();
        $this->assertSame(Group::ADMIN, $closed->standingOf($admin));

        $this->actingAs($member)->post(route('groups.join', $closed));
        $this->assertSame(Group::PENDING, $closed->standingOf($member));
        $this->assertCount(1, $admin->notifications);

        $this->actingAs($member)->get(route('groups.show', $closed))->assertInertia(fn (Assert $page) => $page
            ->where('standing', 'pending')->where('posts', null)->where('members', null)->where('requests', null));

        $this->actingAs($stranger)->patch(route('groups.members.approve', [$closed, $member]))->assertForbidden();
        $this->actingAs($admin)->patch(route('groups.members.approve', [$closed, $member]))->assertRedirect();
        $this->assertTrue($closed->hasMember($member));

        $open = $this->groupWith($admin);
        $this->actingAs($stranger)->post(route('groups.join', $open));
        $this->assertTrue($open->hasMember($stranger));

        $this->actingAs($stranger)->get(route('groups.index'))
            ->assertInertia(fn (Assert $page) => $page->has('mine', 1)->has('discover', 1));
    }

    public function test_group_posts_stay_inside_the_group(): void
    {
        [$admin, $member, $outsider] = User::factory(3)->create();
        $group = $this->groupWith($admin, Group::CLOSED);
        $group->people()->attach($member->id, ['role' => Group::MEMBER, 'status' => Group::ACTIVE]);

        $this->actingAs($outsider)->post(route('posts.store'), ['body' => 'Intrusion', 'group_id' => $group->id])->assertForbidden();
        $this->actingAs($member)->post(route('posts.store'), ['body' => 'Cas clinique #confidentiel', 'group_id' => $group->id])->assertRedirect();
        $post = Post::query()->sole();
        $this->assertSame($group->id, $post->group_id);

        $this->actingAs($admin)->get(route('groups.show', $group))->assertInertia(fn (Assert $page) => $page
            ->has('posts', 1)->where('posts.0.group.slug', $group->slug)->has('members', 2));
        $this->actingAs($admin)->get(route('feed'))->assertInertia(fn (Assert $page) => $page->has('posts', 1));

        // Nothing leaks to a non-member: feed, topic, profile, search, direct link, actions.
        $this->actingAs($outsider)->get(route('feed', ['scope' => 'all']))->assertInertia(fn (Assert $page) => $page->has('posts', 0));
        $this->actingAs($outsider)->get(route('feed', ['tag' => 'confidentiel']))->assertInertia(fn (Assert $page) => $page->has('posts', 0));
        $this->actingAs($outsider)->get(route('members.show', $member))->assertInertia(fn (Assert $page) => $page->has('posts', 0));
        $this->actingAs($outsider)->get(route('search.index', ['q' => 'clinique']))->assertInertia(fn (Assert $page) => $page->has('posts', 0));
        $this->actingAs($outsider)->get(route('posts.show', $post))->assertNotFound();
        $this->actingAs($outsider)->post(route('posts.like', $post))->assertNotFound();
        $this->actingAs($outsider)->post(route('posts.comment', $post), ['body' => 'x'])->assertNotFound();
        $this->actingAs($outsider)->post(route('saved.toggle'), ['item_type' => 'post', 'item_id' => $post->id])->assertNotFound();
        $this->actingAs($admin)->post(route('posts.share', $post))->assertForbidden();
        $this->actingAs($outsider)->get(route('groups.show', $group))->assertInertia(fn (Assert $page) => $page->where('posts', null));
    }

    public function test_group_administration_and_leaving(): void
    {
        [$admin, $member, $other] = User::factory(3)->create();
        $group = $this->groupWith($admin);
        $group->people()->attach($member->id, ['role' => Group::MEMBER, 'status' => Group::ACTIVE]);

        $this->actingAs($member)->put(route('groups.update', $group), ['name' => 'x', 'description' => 'y', 'visibility' => 'open'])->assertForbidden();
        $this->actingAs($member)->delete(route('groups.members.destroy', [$group, $admin]))->assertForbidden();

        // The only administrator cannot walk away while members remain.
        $this->actingAs($admin)->delete(route('groups.leave', $group))->assertSessionHasErrors('group');
        $this->actingAs($admin)->patch(route('groups.members.role', [$group, $admin]), ['role' => 'member'])->assertSessionHasErrors('group');

        $this->actingAs($admin)->patch(route('groups.members.role', [$group, $member]), ['role' => 'admin'])->assertRedirect();
        $this->actingAs($admin)->delete(route('groups.leave', $group))->assertRedirect();
        $this->assertFalse($group->hasMember($admin));

        $group->people()->attach($other->id, ['role' => Group::MEMBER, 'status' => Group::ACTIVE]);
        $this->actingAs($member)->delete(route('groups.members.destroy', [$group, $other]))->assertRedirect();
        $this->assertFalse($group->hasMember($other));

        // The last member leaving closes the group.
        $this->actingAs($member)->delete(route('groups.leave', $group));
        $this->assertDatabaseCount('groups', 0);
    }

    public function test_events_are_published_attended_and_cancelled(): void
    {
        [$organizer, $guest, $other] = User::factory(3)->create();

        $this->actingAs($organizer)->post(route('events.store'), $this->eventData(['location' => '']))->assertSessionHasErrors('location');
        $this->actingAs($organizer)->post(route('events.store'), $this->eventData(['starts_at' => now()->subDay()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('starts_at');
        $this->actingAs($organizer)->post(route('events.store'), $this->eventData(['format' => 'online', 'location' => '', 'url' => '']))->assertSessionHasErrors('url');

        $this->actingAs($organizer)->post(route('events.store'), $this->eventData())->assertRedirect();
        $event = Event::query()->sole();
        $this->assertSame(1, $event->attendees()->count());

        $event->update(['url' => 'https://visio.example.ma/salle']);
        $this->actingAs($guest)->get(route('events.show', $event))->assertInertia(fn (Assert $page) => $page->where('event.url', null));

        $this->actingAs($guest)->post(route('events.attend', $event))->assertRedirect();
        $this->assertCount(1, $organizer->notifications);

        $this->actingAs($guest)->get(route('events.show', $event))->assertInertia(fn (Assert $page) => $page
            ->component('events/Show')->where('isAttending', true)->where('event.url', 'https://visio.example.ma/salle')->where('canManage', false)
            ->where('event.attendees_count', 2)->has('attendees', 2));
        $this->actingAs($guest)->get(route('events.index', ['scope' => 'mine']))->assertInertia(fn (Assert $page) => $page->has('events', 1));
        $this->actingAs($other)->get(route('events.index', ['scope' => 'mine']))->assertInertia(fn (Assert $page) => $page->has('events', 0));
        $this->actingAs($other)->get(route('events.index'))->assertInertia(fn (Assert $page) => $page->has('events', 1));

        $this->actingAs($guest)->put(route('events.update', $event), $this->eventData())->assertForbidden();
        $this->actingAs($guest)->patch(route('events.cancel', $event))->assertForbidden();
        $this->actingAs($organizer)->put(route('events.update', $event), $this->eventData(['title' => 'Nouveau titre']))->assertRedirect();
        $this->assertSame('Nouveau titre', $event->fresh()->title);

        $this->actingAs($organizer)->patch(route('events.cancel', $event))->assertRedirect();
        $this->assertCount(1, $guest->notifications);
        $this->actingAs($other)->post(route('events.attend', $event))->assertStatus(422);
        $this->actingAs($other)->get(route('events.index'))->assertInertia(fn (Assert $page) => $page->has('events', 0));
    }

    public function test_group_and_page_events_respect_their_owners(): void
    {
        [$admin, $outsider] = User::factory(2)->create();
        $group = $this->groupWith($admin, Group::CLOSED);
        $organization = Organization::factory()->create();

        $this->actingAs($outsider)->post(route('events.store'), $this->eventData(['group_id' => $group->id]))->assertForbidden();
        $this->actingAs($outsider)->post(route('events.store'), $this->eventData(['organization_id' => $organization->id]))->assertForbidden();

        $this->actingAs($admin)->post(route('events.store'), $this->eventData(['group_id' => $group->id]))->assertRedirect();
        $event = Event::query()->sole();

        $this->actingAs($outsider)->get(route('events.show', $event))->assertNotFound();
        $this->actingAs($outsider)->post(route('events.attend', $event))->assertNotFound();
        $this->actingAs($outsider)->get(route('events.index'))->assertInertia(fn (Assert $page) => $page->has('events', 0));
        $this->actingAs($admin)->get(route('groups.show', $group))->assertInertia(fn (Assert $page) => $page->has('events', 1));
        $this->actingAs($admin)->get(route('feed'))->assertInertia(fn (Assert $page) => $page
            ->has('sidebar.events', 1)->has('sidebar.groups', 1));
    }
}
