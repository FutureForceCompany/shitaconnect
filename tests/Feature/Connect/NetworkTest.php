<?php

namespace Tests\Feature\Connect;

use App\Models\Connection;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NetworkTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_can_invite_and_the_other_can_accept(): void
    {
        [$a, $b] = User::factory(2)->create();

        $this->actingAs($a)->post(route('connections.store', $b))->assertRedirect();
        $connection = Connection::sole();
        $this->assertSame(Connection::PENDING, $connection->status);
        $this->assertFalse($a->isConnectedTo($b));
        $this->assertCount(1, $b->notifications);

        // Only the invited member can accept.
        $this->actingAs($a)->patch(route('connections.accept', $connection))->assertForbidden();

        $this->actingAs($b)->patch(route('connections.accept', $connection))->assertRedirect();
        $this->assertTrue($a->isConnectedTo($b));
        $this->assertSame([$a->id], $b->connectionIds());
    }

    public function test_inviting_twice_or_back_does_not_duplicate(): void
    {
        [$a, $b] = User::factory(2)->create();

        $this->actingAs($a)->post(route('connections.store', $b));
        $this->actingAs($a)->post(route('connections.store', $b));
        $this->assertDatabaseCount('connections', 1);

        // Inviting back accepts the pending invitation.
        $this->actingAs($b)->post(route('connections.store', $a));
        $this->assertDatabaseCount('connections', 1);
        $this->assertTrue($a->isConnectedTo($b));
    }

    public function test_members_cannot_invite_themselves_or_unverified_accounts(): void
    {
        $a = User::factory()->create();

        $this->actingAs($a)->post(route('connections.store', $a))->assertStatus(422);
        $this->actingAs($a)->post(route('connections.store', User::factory()->pending()->create()))->assertNotFound();
        $this->assertDatabaseCount('connections', 0);
    }

    public function test_a_third_member_cannot_touch_a_connection(): void
    {
        [$a, $b, $c] = User::factory(3)->create();
        $connection = Connection::create(['requester_id' => $a->id, 'addressee_id' => $b->id]);

        $this->actingAs($c)->delete(route('connections.destroy', $connection))->assertForbidden();
        $this->actingAs($b)->delete(route('connections.destroy', $connection))->assertRedirect();
        $this->assertDatabaseCount('connections', 0);
    }

    public function test_messages_are_reserved_to_connections(): void
    {
        [$a, $b, $c] = User::factory(3)->create();
        Connection::create(['requester_id' => $a->id, 'addressee_id' => $b->id, 'status' => Connection::ACCEPTED]);

        $this->actingAs($a)->post(route('messages.start', $c))->assertForbidden();

        $this->actingAs($a)->post(route('messages.start', $b))->assertRedirect();
        $conversation = Conversation::sole();

        $this->actingAs($a)->post(route('messages.store', $conversation), ['body' => 'Bonjour'])->assertRedirect();
        $this->assertDatabaseHas('messages', ['sender_id' => $a->id, 'body' => 'Bonjour', 'read_at' => null]);

        // Outsiders can neither read nor write.
        $this->actingAs($c)->get(route('messages.show', $conversation))->assertNotFound();
        $this->actingAs($c)->post(route('messages.store', $conversation), ['body' => 'Intrus'])->assertNotFound();
        $this->assertDatabaseCount('messages', 1);

        // Reading marks the message as read.
        $this->actingAs($b)->get(route('messages.show', $conversation))->assertOk();
        $this->assertDatabaseMissing('messages', ['read_at' => null]);
    }

    public function test_messaging_stops_when_the_connection_is_removed(): void
    {
        [$a, $b] = User::factory(2)->create();
        $connection = Connection::create(['requester_id' => $a->id, 'addressee_id' => $b->id, 'status' => Connection::ACCEPTED]);
        $conversation = Conversation::betweenUsers($a, $b);

        $connection->delete();

        $this->actingAs($a)->post(route('messages.store', $conversation), ['body' => 'Encore là ?'])->assertForbidden();
    }
}
