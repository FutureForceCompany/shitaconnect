<?php

namespace Tests\Feature\Connect;

use App\Models\Connection;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageDockTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_floating_window_lists_sends_and_shows_read_receipts(): void
    {
        [$salma, $youssef, $stranger] = User::factory()->count(3)->create();
        Connection::create(['requester_id' => $salma->id, 'addressee_id' => $youssef->id, 'status' => Connection::ACCEPTED, 'accepted_at' => now()]);
        $conversation = Conversation::betweenUsers($salma, $youssef);

        // Sent from the window: the answer is JSON, and the message is not read yet.
        $this->actingAs($salma)->postJson(route('messages.store', $conversation), ['body' => 'Bonjour Youssef'])
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'Bonjour Youssef')
            ->assertJsonPath('messages.0.mine', true)
            ->assertJsonPath('messages.0.read', false);

        // Youssef sees one unread conversation…
        $this->actingAs($youssef)->getJson(route('messages.dock'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('conversations.0.member.id', $salma->id)
            ->assertJsonPath('conversations.0.last_message_mine', false);

        // …opening it marks the message as read…
        $this->actingAs($youssef)->getJson(route('messages.thread', $conversation))
            ->assertOk()
            ->assertJsonPath('can_reply', true)
            ->assertJsonPath('messages.0.mine', false);
        $this->actingAs($youssef)->getJson(route('messages.dock'))->assertJsonPath('unread', 0);

        // …which Salma sees as "Lu".
        $this->actingAs($salma)->getJson(route('messages.thread', $conversation))->assertJsonPath('messages.0.read', true);

        $this->actingAs($stranger)->getJson(route('messages.thread', $conversation))->assertNotFound();
        $this->actingAs($stranger)->getJson(route('messages.dock'))->assertJsonPath('conversations', []);
    }
}
