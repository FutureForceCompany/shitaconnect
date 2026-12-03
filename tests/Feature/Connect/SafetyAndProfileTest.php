<?php

namespace Tests\Feature\Connect;

use App\Models\Connection;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SafetyAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocking_hides_both_members_from_each_other(): void
    {
        [$me, $other, $third] = User::factory(3)->create();
        Connection::create(['requester_id' => $me->id, 'addressee_id' => $other->id, 'status' => Connection::ACCEPTED, 'accepted_at' => now()]);
        $conversation = Conversation::betweenUsers($me, $other);
        $conversation->messages()->create(['sender_id' => $other->id, 'body' => 'Bonjour']);
        $conversation->update(['last_message_at' => now()]);

        $theirs = Post::factory()->for($other, 'author')->create(['body' => 'Publication du membre bloqué']);
        $mine = Post::factory()->for($me, 'author')->create();
        $neutral = Post::factory()->for($third, 'author')->create();
        $neutral->comments()->create(['user_id' => $other->id, 'body' => 'Commentaire du bloqué']);
        $neutral->comments()->create(['user_id' => $third->id, 'body' => 'Autre commentaire']);

        $this->actingAs($me)->post(route('blocks.store', $other))->assertRedirect(route('blocks.index'));

        $this->assertDatabaseCount('connections', 0);
        $this->actingAs($me)->get(route('blocks.index'))->assertInertia(fn (Assert $page) => $page->has('members', 1));

        // Each side: no profile, no posts, no comments, no search result, no suggestion.
        foreach ([[$me, $other, $theirs], [$other, $me, $mine]] as [$viewer, $hidden, $post]) {
            $this->actingAs($viewer)->get(route('members.show', $hidden))->assertNotFound();
            $this->actingAs($viewer)->get(route('posts.show', $post))->assertNotFound();
            $this->actingAs($viewer)->post(route('posts.like', $post))->assertNotFound();
            $this->actingAs($viewer)->post(route('connections.store', $hidden))->assertNotFound();
            $this->actingAs($viewer)->post(route('messages.start', $hidden))->assertNotFound();
            $this->actingAs($viewer)->get(route('messages.show', $conversation))->assertNotFound();
            $this->actingAs($viewer)->get(route('messages.index'))->assertInertia(fn (Assert $page) => $page->has('conversations', 0));
            $this->actingAs($viewer)->get(route('search.index', ['q' => $hidden->name]))->assertInertia(fn (Assert $page) => $page->has('members', 0));
            $this->actingAs($viewer)->getJson(route('suggest.members', ['q' => $hidden->name]))->assertJsonCount(0);
            $this->actingAs($viewer)->get(route('feed', ['scope' => 'all']))->assertInertia(fn (Assert $page) => $page
                ->where('posts', fn ($posts) => collect($posts)->every(fn ($p) => $p['author']['id'] !== $hidden->id)));
        }

        $this->actingAs($me)->get(route('posts.show', $neutral))->assertInertia(fn (Assert $page) => $page
            ->has('post.comments', 1)->where('post.comments_count', 1));
        $this->actingAs($third)->get(route('posts.show', $neutral))->assertInertia(fn (Assert $page) => $page->has('post.comments', 2));

        // A mention of the blocked member is dropped silently.
        $this->actingAs($me)->post(route('posts.store'), ['body' => "Voir @{$other->name}", 'mentions' => [$other->id]]);
        $this->assertDatabaseCount('mentions', 0);

        // Only the blocker can lift the block.
        $this->actingAs($other)->delete(route('blocks.destroy', $me));
        $this->actingAs($me)->get(route('members.show', $other))->assertNotFound();
        $this->actingAs($me)->delete(route('blocks.destroy', $other))->assertRedirect();
        $this->actingAs($me)->get(route('members.show', $other))->assertOk();
    }

    public function test_oneself_and_the_shita_team_cannot_be_blocked(): void
    {
        $me = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($me)->post(route('blocks.store', $me))->assertStatus(422);
        $this->actingAs($me)->post(route('blocks.store', $admin))->assertStatus(422);
        $this->assertDatabaseCount('blocks', 0);
    }

    public function test_a_supporting_document_follows_the_request_and_only_admins_read_it(): void
    {
        Storage::fake('local');

        $this->post(route('register.store'), [
            'name' => 'Dr Test Justificatif', 'email' => 'justif@example.com',
            'password' => 'Un-Mot-De-Passe-Solide-42', 'password_confirmation' => 'Un-Mot-De-Passe-Solide-42',
            'profession' => 'doctor', 'license_number' => '123456', 'city' => 'Rabat',
            'proof' => UploadedFile::fake()->create('carte.pdf', 300, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'justif@example.com')->sole();
        $this->assertNotNull($user->proof_path);
        Storage::disk('local')->assertExists($user->proof_path);
        $this->assertArrayNotHasKey('proof_path', $user->toArray());

        $user->forceFill(['email_verified_at' => now()])->save();
        $first = $user->proof_path;

        $this->actingAs($user)->get(route('pending'))->assertInertia(fn (Assert $page) => $page->where('hasProof', true));
        $this->actingAs($user)->patch(route('pending.update'), [
            'profession' => 'doctor', 'license_number' => '123456', 'city' => 'Rabat',
            'proof' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors('proof');
        $this->actingAs($user)->patch(route('pending.update'), [
            'profession' => 'doctor', 'license_number' => '123456', 'city' => 'Rabat',
            'proof' => UploadedFile::fake()->image('carte.jpg'),
        ])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($first);

        $member = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($user)->get(route('admin.members.proof', $user))->assertRedirect(route('pending'));
        $this->actingAs($member)->get(route('admin.members.proof', $user))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.members.proof', $user))->assertOk();
        $this->actingAs($admin)->get(route('admin.verifications.index'))->assertInertia(fn (Assert $page) => $page->where('members.0.has_proof', true));

        // Once verified, the document is destroyed.
        $path = $user->fresh()->proof_path;
        $this->actingAs($admin)->patch(route('admin.members.approve', $user));
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($user->fresh()->proof_path);
        $this->actingAs($admin)->get(route('admin.members.proof', $user))->assertNotFound();
    }

    public function test_a_member_sets_and_removes_a_cover_photo(): void
    {
        Storage::fake('public');
        $me = User::factory()->create();
        $profile = ['profession' => $me->profession->value];

        $this->actingAs($me)->post(route('me.update'), [...$profile, 'cover' => UploadedFile::fake()->image('cover.jpg', 1600, 400)])->assertSessionHasNoErrors();
        $this->assertCount(1, Storage::disk('public')->files('covers'));
        $this->actingAs($me)->get(route('members.show', $me))->assertInertia(fn (Assert $page) => $page->whereNot('member.cover', null));

        $this->actingAs($me)->post(route('me.update'), [...$profile, 'cover' => UploadedFile::fake()->image('new.jpg')]);
        $this->assertCount(1, Storage::disk('public')->files('covers'));

        $this->actingAs($me)->post(route('me.update'), [...$profile, 'remove_cover' => true]);
        $this->assertCount(0, Storage::disk('public')->files('covers'));
        $this->assertNull($me->fresh()->cover_path);
    }
}
