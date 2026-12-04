<?php

namespace Tests\Feature\Connect;

use App\Models\Connection;
use App\Models\Conversation;
use App\Models\PushDevice;
use App\Models\User;
use App\Services\Fcm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PushTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->withoutDefer();
    }

    private function configureFirebase(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($key);
        openssl_pkey_export($key, $pem);

        $path = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($path, json_encode([
            'project_id' => 'shita-test', 'client_email' => 'push@shita-test.iam.gserviceaccount.com', 'private_key' => $pem,
        ]));

        config(['services.firebase.credentials' => $path]);
        $this->app->forgetInstance(Fcm::class);
        Cache::flush();
    }

    public function test_the_app_registers_the_phone_of_the_signed_in_member(): void
    {
        [$first, $second] = User::factory()->count(2)->create();

        $this->actingAs($first)->postJson(route('push.devices.store'), ['token' => 'tok-1', 'platform' => 'windows'])->assertJsonValidationErrors('platform');
        $this->actingAs($first)->postJson(route('push.devices.store'), ['token' => 'tok-1', 'platform' => 'android'])->assertNoContent();
        $this->assertSame($first->id, PushDevice::query()->sole()->user_id);

        // Someone else signs in on the same phone: it follows them.
        $this->actingAs($second)->postJson(route('push.devices.store'), ['token' => 'tok-1', 'platform' => 'android'])->assertNoContent();
        $this->assertSame($second->id, PushDevice::query()->sole()->user_id);

        $this->post(route('logout'));
        $this->assertSame(0, PushDevice::query()->count());
    }

    public function test_guests_cannot_register_a_phone(): void
    {
        $this->postJson(route('push.devices.store'), ['token' => 'tok', 'platform' => 'ios'])->assertUnauthorized();
    }

    public function test_nothing_is_sent_without_firebase_credentials(): void
    {
        [$me, $other] = User::factory()->count(2)->create();
        PushDevice::query()->create(['user_id' => $other->id, 'platform' => 'android', 'token' => 'tok']);

        $this->actingAs($me)->post(route('connections.store', $other))->assertRedirect();

        Http::assertNothingSent();
        $this->assertSame(1, $other->notifications()->count());
    }

    public function test_an_invitation_is_pushed_to_the_phone(): void
    {
        $this->configureFirebase();
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/shita-test/messages/1']),
        ]);

        [$me, $other] = User::factory()->count(2)->create();
        PushDevice::query()->create(['user_id' => $other->id, 'platform' => 'ios', 'token' => 'tok-ios']);

        $this->actingAs($me)->post(route('connections.store', $other))->assertRedirect();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://fcm.googleapis.com/v1/projects/shita-test/messages:send'
            && $request->hasHeader('Authorization', 'Bearer ya29.test')
            && $request['message']['token'] === 'tok-ios'
            && str_contains($request['message']['notification']['body'], $me->name)
            && str_starts_with($request['message']['data']['url'], 'http'));
    }

    public function test_a_message_is_pushed_without_its_text(): void
    {
        $this->configureFirebase();
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test']),
            'fcm.googleapis.com/*' => Http::response(['name' => 'ok']),
        ]);

        [$me, $other] = User::factory()->count(2)->create();
        Connection::query()->create(['requester_id' => $me->id, 'addressee_id' => $other->id, 'status' => Connection::ACCEPTED, 'accepted_at' => now()]);
        PushDevice::query()->create(['user_id' => $other->id, 'platform' => 'android', 'token' => 'tok']);

        $this->actingAs($me)->post(route('messages.start', $other));
        $conversation = Conversation::query()->firstOrFail();
        $this->actingAs($me)->post(route('messages.store', $conversation), ['body' => 'Résultat confidentiel'])->assertRedirect();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'fcm.googleapis.com')
            && $request['message']['notification']['body'] === "Nouveau message de {$me->name}"
            && ! str_contains($request->body(), 'confidentiel'));
    }

    public function test_an_uninstalled_app_is_forgotten(): void
    {
        $this->configureFirebase();
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test']),
            'fcm.googleapis.com/*' => Http::response(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404),
        ]);

        [$me, $other] = User::factory()->count(2)->create();
        PushDevice::query()->create(['user_id' => $other->id, 'platform' => 'android', 'token' => 'gone']);

        $this->actingAs($me)->post(route('connections.store', $other))->assertRedirect();

        $this->assertSame(0, PushDevice::query()->count());
    }
}
