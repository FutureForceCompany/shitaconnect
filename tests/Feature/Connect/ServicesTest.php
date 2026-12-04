<?php

namespace Tests\Feature\Connect;

use App\Enums\Availability;
use App\Models\AdviceRequest;
use App\Models\Event;
use App\Models\Listing;
use App\Models\Organization;
use App\Models\Replacement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_advice_reaches_the_right_specialty_and_answers_stay_private(): void
    {
        $doctor = ['profession' => 'doctor'];
        $author = User::factory()->create([...$doctor, 'specialty' => 'Médecine générale']);
        $cardio = User::factory()->create([...$doctor, 'specialty' => 'Cardiologie']);
        $cardio2 = User::factory()->create([...$doctor, 'specialty' => 'cardiologie']);
        $dermato = User::factory()->create([...$doctor, 'specialty' => 'Dermatologie']);
        $payload = ['profession' => 'doctor', 'specialty' => 'Cardiologie', 'title' => 'Avis sur un ECG', 'body' => 'Contexte anonymisé.'];

        $this->actingAs($author)->post(route('advice.store'), $payload)->assertSessionHasErrors('anonymised');
        $this->actingAs($author)->post(route('advice.store'), [...$payload, 'anonymised' => true])->assertRedirect();

        $advice = AdviceRequest::query()->sole();
        $this->assertCount(1, $cardio->notifications);
        $this->assertCount(1, $cardio2->notifications);
        $this->assertCount(0, $dermato->notifications);

        $this->actingAs($dermato)->get(route('advice.show', $advice))->assertNotFound();
        $this->actingAs($dermato)->post(route('advice.reply', $advice), ['body' => 'x'])->assertNotFound();
        $this->actingAs($cardio)->get(route('advice.index'))->assertInertia(fn (Assert $page) => $page->has('requests', 1));
        $this->actingAs($dermato)->get(route('advice.index'))->assertInertia(fn (Assert $page) => $page->has('requests', 0));

        $this->actingAs($cardio)->post(route('advice.reply', $advice), ['body' => 'Avis du premier'])->assertRedirect();
        $this->actingAs($cardio2)->post(route('advice.reply', $advice), ['body' => 'Avis du second']);
        $this->assertCount(2, $author->notifications);

        // Each colleague only reads their own thread; the author reads both.
        $this->actingAs($cardio)->get(route('advice.show', $advice))->assertInertia(fn (Assert $page) => $page
            ->has('threads', 1)->where('threads.0.messages.0.body', 'Avis du premier')->where('isAuthor', false));
        $this->actingAs($author)->get(route('advice.show', $advice))->assertInertia(fn (Assert $page) => $page->has('threads', 2));

        // The author continues one thread, and cannot open one with someone who did not answer.
        $this->actingAs($author)->post(route('advice.reply', $advice), ['body' => 'Merci', 'thread_user_id' => $cardio->id])->assertRedirect();
        $this->actingAs($author)->post(route('advice.reply', $advice), ['body' => 'Et vous ?', 'thread_user_id' => $dermato->id])->assertNotFound();
        $this->actingAs($cardio)->get(route('advice.show', $advice))->assertInertia(fn (Assert $page) => $page->has('threads.0.messages', 2));
        $this->actingAs($cardio2)->get(route('advice.show', $advice))->assertInertia(fn (Assert $page) => $page->has('threads.0.messages', 1));

        $this->actingAs($cardio)->patch(route('advice.close', $advice))->assertForbidden();
        $this->actingAs($author)->patch(route('advice.close', $advice));
        $this->actingAs($cardio)->post(route('advice.reply', $advice), ['body' => 'Encore'])->assertStatus(422);
        $this->actingAs($cardio)->get(route('advice.index'))->assertInertia(fn (Assert $page) => $page->has('requests', 0));
        $this->actingAs($author)->get(route('advice.index', ['tab' => 'mine']))->assertInertia(fn (Assert $page) => $page
            ->has('requests', 1)->where('requests.0.threads_count', 2));
    }

    public function test_replacement_dates_alert_available_colleagues_of_the_region(): void
    {
        $nurse = ['profession' => 'nurse', 'availability' => Availability::Replacement];
        $author = User::factory()->create(['profession' => 'nurse', 'city' => 'Agadir']);
        $near = User::factory()->create([...$nurse, 'city' => 'Tiznit']);
        $far = User::factory()->create([...$nurse, 'city' => 'Oujda']);
        $busy = User::factory()->create(['profession' => 'nurse', 'city' => 'Agadir', 'availability' => null]);
        $payload = ['kind' => 'replacement', 'profession' => 'nurse', 'city' => 'Agadir',
            'starts_on' => now()->addDays(10)->toDateString(), 'ends_on' => now()->addDays(20)->toDateString()];

        $this->actingAs($author)->post(route('replacements.store'), [...$payload, 'ends_on' => now()->addDays(5)->toDateString()])->assertSessionHasErrors('ends_on');
        $this->actingAs($author)->post(route('replacements.store'), [...$payload, 'city' => 'Lyon'])->assertSessionHasErrors('city');
        $this->actingAs($author)->post(route('replacements.store'), $payload)->assertRedirect();

        $replacement = Replacement::query()->sole();
        $this->assertCount(1, $near->notifications);
        $this->assertCount(0, $far->notifications);
        $this->assertCount(0, $busy->notifications);

        $this->actingAs($author)->post(route('replacements.apply', $replacement))->assertStatus(422);
        $this->actingAs($near)->post(route('replacements.apply', $replacement), ['message' => 'Disponible toute la période'])->assertRedirect();
        $this->assertCount(1, $author->notifications);

        // Only the author sees who offered.
        $this->actingAs($author)->get(route('replacements.show', $replacement))->assertInertia(fn (Assert $page) => $page
            ->has('candidates', 1)->where('candidates.0.message', 'Disponible toute la période'));
        $this->actingAs($far)->get(route('replacements.show', $replacement))->assertInertia(fn (Assert $page) => $page
            ->where('candidates', null)->where('applied', false));
        $this->actingAs($near)->get(route('replacements.index', ['region' => 'Souss-Massa']))->assertInertia(fn (Assert $page) => $page
            ->has('replacements', 1)->where('replacements.0.applied', true));
        $this->actingAs($near)->get(route('replacements.index', ['region' => 'L’Oriental']))->assertInertia(fn (Assert $page) => $page->has('replacements', 0));

        $this->actingAs($near)->patch(route('replacements.fill', $replacement))->assertForbidden();
        $this->actingAs($author)->patch(route('replacements.fill', $replacement));
        $this->actingAs($far)->post(route('replacements.apply', $replacement))->assertStatus(422);
        $this->actingAs($far)->get(route('replacements.index'))->assertInertia(fn (Assert $page) => $page->has('replacements', 0));

        // Withdrawing stays possible once filled.
        $this->actingAs($near)->post(route('replacements.apply', $replacement));
        $this->assertDatabaseCount('replacement_candidates', 0);
    }

    public function test_listings_are_published_filtered_closed_and_removed(): void
    {
        Storage::fake('public');
        [$seller, $buyer] = User::factory(2)->create();
        $admin = User::factory()->admin()->create();
        $payload = ['category' => 'equipment', 'title' => 'Échographe portable', 'description' => 'Très bon état.', 'price' => 45000, 'city' => 'Rabat'];

        $this->actingAs($seller)->post(route('listings.store'), [...$payload, 'city' => 'Madrid'])->assertSessionHasErrors('city');
        $this->actingAs($seller)->post(route('listings.store'), [...$payload, 'image' => UploadedFile::fake()->image('echo.jpg')])->assertRedirect();
        $listing = Listing::query()->sole();

        $this->actingAs($buyer)->get(route('listings.index', ['category' => 'equipment', 'region' => 'Rabat-Salé-Kénitra', 'q' => 'portable']))
            ->assertInertia(fn (Assert $page) => $page->has('listings', 1)->where('listings.0.price', 45000)->where('listings.0.mine', false));
        $this->actingAs($buyer)->get(route('listings.index', ['category' => 'premises']))->assertInertia(fn (Assert $page) => $page->has('listings', 0));

        $this->actingAs($buyer)->get(route('listings.edit', $listing))->assertForbidden();
        $this->actingAs($buyer)->post(route('listings.update', $listing), $payload)->assertForbidden();
        $this->actingAs($buyer)->delete(route('listings.destroy', $listing))->assertForbidden();
        $this->actingAs($seller)->post(route('listings.update', $listing), [...$payload, 'price' => 40000])->assertRedirect();
        $this->assertSame(40000, $listing->fresh()->price);

        $this->actingAs($seller)->patch(route('listings.close', $listing));
        $this->actingAs($buyer)->get(route('listings.index'))->assertInertia(fn (Assert $page) => $page->has('listings', 0));
        $this->actingAs($seller)->get(route('listings.index', ['scope' => 'mine']))->assertInertia(fn (Assert $page) => $page->where('listings.0.closed', true));

        // A blocked member no longer sees the listing; the Shita team can remove it.
        DB::table('blocks')->insert(['blocker_id' => $seller->id, 'blocked_id' => $buyer->id]);
        $this->actingAs($buyer)->get(route('listings.show', $listing))->assertNotFound();
        $this->actingAs($admin)->delete(route('listings.destroy', $listing))->assertRedirect();
        $this->assertCount(0, Storage::disk('public')->files('listings'));
    }

    public function test_the_directory_maps_pages_and_highlights_those_on_duty(): void
    {
        $me = User::factory()->create();
        $pharmacy = Organization::factory()->create(['name' => 'Pharmacie de garde', 'type' => 'pharmacy', 'city' => 'Rabat',
            'latitude' => 34.01, 'longitude' => -6.83, 'on_duty_until' => now()->addDay()->toDateString()]);
        Organization::factory()->create(['name' => 'Pharmacie fermée', 'type' => 'pharmacy', 'city' => 'Rabat', 'on_duty_until' => now()->subDay()->toDateString()]);
        Organization::factory()->create(['name' => 'Clinique', 'type' => 'clinic', 'city' => 'Agadir']);
        Organization::factory()->pending()->create(['type' => 'pharmacy', 'city' => 'Rabat']);

        $this->actingAs($me)->get(route('directory'))->assertInertia(fn (Assert $page) => $page->has('organizations', 3));
        $this->actingAs($me)->get(route('directory', ['type' => 'pharmacy', 'city' => 'Rabat']))->assertInertia(fn (Assert $page) => $page->has('organizations', 2));
        $this->actingAs($me)->get(route('directory', ['on_duty' => 1]))->assertInertia(fn (Assert $page) => $page
            ->has('organizations', 1)->where('organizations.0.on_duty', true)->where('organizations.0.latitude', 34.01));

        $this->actingAs($me)->get(route('organizations.show', $pharmacy))->assertInertia(fn (Assert $page) => $page->whereNot('organization.on_duty_until', null));

        // The owner sets duty and booking link from the page form.
        $pharmacy->admins()->attach($me->id);
        $form = ['name' => $pharmacy->name, 'type' => 'pharmacy', 'city' => 'Rabat'];
        $this->actingAs($me)->post(route('organizations.update', $pharmacy), [...$form, 'booking_url' => 'http://pas-https.test'])->assertSessionHasErrors('booking_url');
        $this->actingAs($me)->post(route('organizations.update', $pharmacy), [...$form, 'on_duty_until' => now()->subDay()->toDateString()])->assertSessionHasErrors('on_duty_until');
        $this->actingAs($me)->post(route('organizations.update', $pharmacy), [...$form, 'on_duty_until' => '', 'booking_url' => 'https://shitadoc.test/dr-x'])->assertSessionHasNoErrors();
        $this->actingAs($me)->get(route('organizations.show', $pharmacy))->assertInertia(fn (Assert $page) => $page
            ->where('organization.booking_url', 'https://shitadoc.test/dr-x')->where('organization.on_duty_until', null));

        $this->actingAs($me)->get(route('me.card'))->assertOk();
    }

    public function test_confirmed_attendance_gives_a_training_certificate(): void
    {
        [$organizer, $present, $absent] = User::factory(3)->create();
        $event = Event::create([
            'user_id' => $organizer->id, 'title' => 'Atelier ECG', 'description' => 'Lecture d’ECG.', 'format' => Event::IN_PERSON,
            'location' => 'CHU', 'city' => 'Rabat', 'starts_at' => now()->addDay(), 'training_hours' => 3.5,
        ]);
        $event->attendees()->attach([$present->id, $absent->id]);

        // Not before the event has started, and only by the organiser.
        $this->actingAs($organizer)->patch(route('events.attendance', [$event, $present]))->assertStatus(422);
        $event->update(['starts_at' => now()->subHours(3)]);
        $this->actingAs($present)->patch(route('events.attendance', [$event, $present]))->assertForbidden();
        $this->actingAs($organizer)->patch(route('events.attendance', [$event, $organizer]))->assertNotFound();
        $this->actingAs($organizer)->patch(route('events.attendance', [$event, $present]))->assertRedirect();
        $this->assertCount(1, $present->notifications);

        $this->actingAs($present)->get(route('events.certificate', $event))->assertInertia(fn (Assert $page) => $page
            ->where('certificate.member', $present->name)->where('certificate.hours', 3.5)->where('certificate.organizer', $organizer->name));
        $this->actingAs($absent)->get(route('events.certificate', $event))->assertNotFound();

        $this->actingAs($present)->get(route('events.show', $event->id))->assertInertia(fn (Assert $page) => $page
            ->where('hasCertificate', true)->where('canMarkAttendance', false)->where('attendees.0.attended', null));
        $this->actingAs($organizer)->get(route('events.show', $event->id))->assertInertia(fn (Assert $page) => $page
            ->where('canMarkAttendance', true)->where('attendees', fn ($list) => collect($list)->where('attended', true)->count() === 1));

        $this->actingAs($absent)->get(route('members.show', $present))->assertInertia(fn (Assert $page) => $page
            ->has('trainings', 1)->where('trainings.0.hours', 3.5));
        $this->actingAs($present)->get(route('members.show', $absent))->assertInertia(fn (Assert $page) => $page->has('trainings', 0));

        // Unconfirming withdraws the certificate.
        $this->actingAs($organizer)->patch(route('events.attendance', [$event, $present]));
        $this->actingAs($present)->get(route('events.certificate', $event))->assertNotFound();
    }
}
