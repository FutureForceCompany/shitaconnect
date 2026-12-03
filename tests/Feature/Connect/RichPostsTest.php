<?php

namespace Tests\Feature\Connect;

use App\Models\Comment;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RichPostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_post_carries_up_to_four_images_removed_with_it(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $images = fn (int $n) => array_map(fn (int $i) => UploadedFile::fake()->image("photo{$i}.jpg"), range(1, $n));

        $this->actingAs($author)->post(route('posts.store'), ['body' => 'Trop', 'images' => $images(5)])->assertSessionHasErrors('images');
        $this->actingAs($author)->post(route('posts.store'), ['body' => 'Faux', 'images' => [UploadedFile::fake()->create('x.exe', 10)]])->assertSessionHasErrors('images.0');
        $this->actingAs($author)->post(route('posts.store'), ['body' => 'Galerie', 'images' => $images(3)])->assertRedirect();

        $post = Post::query()->sole();
        $this->assertCount(3, Storage::disk('public')->files('posts'));

        $this->actingAs($author)->get(route('posts.show', $post))
            ->assertInertia(fn (Assert $page) => $page->has('post.images', 3)->where('post.document', null));

        $this->actingAs($author)->delete(route('posts.destroy', $post));
        $this->assertCount(0, Storage::disk('public')->files('posts'));
    }

    public function test_a_post_carries_a_pdf_document_but_not_with_images(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $pdf = fn () => UploadedFile::fake()->create('Protocole.pdf', 200, 'application/pdf');

        $this->actingAs($author)->post(route('posts.store'), ['body' => 'x', 'document' => UploadedFile::fake()->create('macro.docm', 10)])->assertSessionHasErrors('document');
        $this->actingAs($author)->post(route('posts.store'), ['body' => 'x', 'document' => $pdf(), 'images' => [UploadedFile::fake()->image('a.jpg')]])->assertSessionHasErrors('document');
        $this->actingAs($author)->post(route('posts.store'), ['body' => 'Nouveau protocole', 'document' => $pdf()])->assertRedirect();

        $this->actingAs($author)->get(route('posts.show', Post::query()->sole()))
            ->assertInertia(fn (Assert $page) => $page->where('post.document.name', 'Protocole.pdf')->has('post.images', 0));
    }

    public function test_mentions_notify_once_and_only_those_really_named(): void
    {
        [$author, $named, $unnamed] = User::factory(3)->create();
        $pending = User::factory()->pending()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'body' => "Merci @{$named->name} pour l’avis. @{$pending->name}",
            'mentions' => [$named->id, $unnamed->id, $pending->id],
        ]);
        $post = Post::query()->sole();

        $this->assertSame([$named->id], $post->mentionedUsers()->pluck('users.id')->all());
        $this->assertCount(1, $named->notifications);
        $this->assertCount(0, $unnamed->notifications);

        // Editing keeps the mention without notifying again, and drops it when the name goes.
        $this->actingAs($author)->patch(route('posts.update', $post), ['body' => "Encore merci @{$named->name}."]);
        $this->assertCount(1, $named->fresh()->notifications);
        $this->actingAs($author)->patch(route('posts.update', $post), ['body' => 'Merci.']);
        $this->assertSame(0, $post->mentionedUsers()->count());

        $this->actingAs($unnamed)->post(route('posts.comment', $post), ['body' => "Qu’en pense @{$named->name} ?", 'mentions' => [$named->id]]);
        $this->assertCount(2, $named->fresh()->notifications);

        $this->actingAs($author)->get(route('posts.show', $post))->assertInertia(fn (Assert $page) => $page
            ->has('post.mentions', 0)->where('post.comments.0.mentions.0.id', $named->id));
    }

    public function test_mentioning_someone_outside_a_group_does_not_reveal_the_post(): void
    {
        [$member, $outsider] = User::factory(2)->create();
        $group = Group::factory()->closed()->create();
        $group->people()->attach($member->id, ['role' => Group::ADMIN, 'status' => Group::ACTIVE]);

        $this->actingAs($member)->post(route('posts.store'), [
            'body' => "Avis de @{$outsider->name} ?", 'group_id' => $group->id, 'mentions' => [$outsider->id],
        ]);

        $this->assertDatabaseCount('mentions', 0);
        $this->assertCount(0, $outsider->notifications);
    }

    public function test_member_and_hashtag_suggestions(): void
    {
        $me = User::factory()->create(['name' => 'Dr Moi']);
        User::factory()->create(['name' => 'Dr Salma Bennani']);
        User::factory()->pending()->create(['name' => 'Dr Salma Attente']);
        Post::factory()->for($me, 'author')->create(['body' => '#vaccination #vaccin']);

        $this->actingAs($me)->getJson(route('suggest.members', ['q' => 'salma']))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'Dr Salma Bennani');
        $this->actingAs($me)->getJson(route('suggest.tags', ['q' => 'vaccina']))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.tag', 'vaccination');
    }

    public function test_followed_hashtags_enter_the_network_feed(): void
    {
        [$me, $stranger] = User::factory(2)->create();
        Post::factory()->for($stranger, 'author')->create(['body' => 'Point #diabete']);
        Post::factory()->for($stranger, 'author')->create(['body' => 'Autre sujet']);

        $this->actingAs($me)->get(route('feed'))->assertInertia(fn (Assert $page) => $page->has('posts', 0));

        $this->actingAs($me)->post(route('tags.follow', 'Diabete'))->assertRedirect();
        $this->actingAs($me)->get(route('feed'))->assertInertia(fn (Assert $page) => $page
            ->has('posts', 1)->where('sidebar.followed_tags', ['diabete']));
        $this->actingAs($me)->get(route('feed', ['tag' => 'diabete']))->assertInertia(fn (Assert $page) => $page->where('followsTag', true));

        $this->actingAs($me)->post(route('tags.follow', 'diabete'));
        $this->assertDatabaseCount('tag_follows', 0);
        $this->actingAs($me)->post(route('tags.follow', 'pas valide'))->assertNotFound();
    }

    public function test_polls_hide_results_until_the_member_votes(): void
    {
        [$author, $voter, $other] = User::factory(3)->create();

        $this->actingAs($author)->post(route('posts.store'), ['body' => 'Q', 'poll_options' => ['Seul'], 'poll_days' => 3])->assertSessionHasErrors('poll_options');
        $this->actingAs($author)->post(route('posts.store'), ['body' => 'Q', 'poll_options' => ['A', 'B']])->assertSessionHasErrors('poll_days');
        $this->actingAs($author)->post(route('posts.store'), [
            'body' => 'Quelle organisation pour les gardes ?', 'poll_options' => ['12 h', '24 h'], 'poll_days' => 3,
        ])->assertRedirect();

        $poll = Poll::query()->sole();
        [$first, $second] = $poll->options->all();

        $this->actingAs($voter)->get(route('posts.show', $poll->post_id))->assertInertia(fn (Assert $page) => $page
            ->where('post.poll.show_results', false)->where('post.poll.options.0.votes', null));

        $this->actingAs($voter)->post(route('polls.vote', $poll), ['option_id' => $first->id])->assertRedirect();
        $this->actingAs($other)->post(route('polls.vote', $poll), ['option_id' => $second->id]);
        $this->actingAs($voter)->post(route('polls.vote', $poll), ['option_id' => $second->id]);
        $this->assertDatabaseCount('poll_votes', 2);

        $this->actingAs($voter)->get(route('posts.show', $poll->post_id))->assertInertia(fn (Assert $page) => $page
            ->where('post.poll.total', 2)->where('post.poll.voted_option_id', $second->id)
            ->where('post.poll.options.1.percent', 100)->where('post.poll.options.0.votes', 0));

        $this->actingAs($voter)->post(route('polls.vote', $poll), ['option_id' => 999999])->assertNotFound();

        $poll->update(['closes_at' => now()->subMinute()]);
        $this->actingAs($voter)->post(route('polls.vote', $poll), ['option_id' => $first->id])->assertStatus(422);
    }

    public function test_a_comment_can_carry_an_image(): void
    {
        Storage::fake('public');
        [$author, $commenter] = User::factory(2)->create();
        $post = Post::factory()->for($author, 'author')->create();

        $this->actingAs($commenter)->post(route('posts.comment', $post), ['body' => 'Voir le cliché', 'image' => UploadedFile::fake()->image('radio.png')]);
        $this->assertCount(1, Storage::disk('public')->files('comments'));

        $this->actingAs($author)->get(route('posts.show', $post))
            ->assertInertia(fn (Assert $page) => $page->whereNot('post.comments.0.image', null));

        $this->actingAs($commenter)->delete(route('comments.destroy', Comment::query()->sole()));
        $this->assertCount(0, Storage::disk('public')->files('comments'));
    }
}
