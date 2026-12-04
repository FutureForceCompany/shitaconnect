<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Group;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Present;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $scope = in_array($request->query('scope'), ['mine', 'past'], true) ? $request->query('scope') : 'upcoming';
        $city = Str::lower(trim((string) $request->query('city')));

        $query = Event::query()->visibleTo($user)->with(['organizer', 'organization', 'group'])->withCount('attendees')
            ->when($city !== '', fn ($q) => $q->whereRaw('lower(city) like ?', ["%{$city}%"]));

        match ($scope) {
            // Events the member attends or organises, past ones included.
            'mine' => $query->where(fn ($q) => $q->where('user_id', $user->id)
                ->orWhereHas('attendees', fn ($a) => $a->where('users.id', $user->id)))->orderByDesc('starts_at'),
            'past' => $query->where('starts_at', '<', now())->orderByDesc('starts_at'),
            default => $query->upcoming()->orderBy('starts_at'),
        };

        $events = $query->simplePaginate(15)->withQueryString();

        return Inertia::render('events/Index', [
            'events' => array_map(fn (Event $e): array => Present::event($e), $events->items()),
            'nextPageUrl' => $events->nextPageUrl(),
            'previousPageUrl' => $events->previousPageUrl(),
            'filters' => ['scope' => $scope, 'city' => trim((string) $request->query('city'))],
            'attending' => $user->attendedEventIds(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('events/Form', ['event' => null, ...$this->formOptions($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $event = Event::query()->create([...$this->validated($request, $user), 'user_id' => $user->id]);
        $event->attendees()->attach($user->id);

        return redirect()->route('events.show', $event)->toast('Événement publié.');
    }

    public function show(Request $request, int $event): Response
    {
        /** @var User $user */
        $user = $request->user();

        $event = Event::query()->visibleTo($user)->with(['organizer', 'organization', 'group'])
            ->withCount('attendees')->findOrFail($event);

        $isAttending = $event->attendees()->whereKey($user->id)->exists();
        $canManage = $event->isManagedBy($user);

        return Inertia::render('events/Show', [
            // The connection link is only sent to those who registered.
            'event' => [...Present::event($event), 'url' => $isAttending || $canManage ? $event->url : null],
            'isAttending' => $isAttending,
            'canManage' => $canManage,
            'attendees' => $event->attendees()->approved()->orderBy('name')->limit($canManage ? 500 : 60)->get()
                ->map(fn (User $u): array => [
                    ...Present::member($u),
                    // Attendance is the organiser's business, and each member's own.
                    'attended' => $canManage ? $u->getRelationValue('pivot')->attended_at !== null : null,
                ])->all(),
            'hasCertificate' => $event->training_hours !== null
                && $event->attendees()->whereKey($user->id)->whereNotNull('event_attendees.attended_at')->exists(),
            'canMarkAttendance' => $canManage && $event->starts_at->isPast() && $event->cancelled_at === null,
        ]);
    }

    /**
     * The organiser confirms (or unconfirms) that a registered member was there.
     */
    public function attendance(Request $request, Event $event, User $user): RedirectResponse
    {
        abort_unless($event->isManagedBy($request->user()), 403);
        abort_unless($event->starts_at->isPast() && $event->cancelled_at === null, 422, 'La présence se confirme une fois l’événement commencé.');

        $pivot = DB::table('event_attendees')->where('event_id', $event->id)->where('user_id', $user->id);
        abort_unless($pivot->exists(), 404);

        $present = $pivot->value('attended_at') === null;
        $pivot->update(['attended_at' => $present ? now() : null]);

        if ($present && $event->training_hours !== null) {
            $user->notify(new ActivityNotification(
                'certificate_available',
                "Votre attestation de participation à « {$event->title} » est disponible.",
                route('events.certificate', $event, absolute: false),
            ));
        }

        return back();
    }

    /**
     * Printable certificate of attendance, for the member who attended.
     */
    public function certificate(Request $request, Event $event): Response
    {
        /** @var User $user */
        $user = $request->user();

        $attendedAt = DB::table('event_attendees')->where('event_id', $event->id)->where('user_id', $user->id)->value('attended_at');
        abort_unless($event->training_hours !== null && $attendedAt !== null, 404);

        $event->load(['organizer', 'organization']);

        return Inertia::render('events/Certificate', [
            'certificate' => [
                'reference' => sprintf('SC-%05d-%05d', $event->id, $user->id),
                'member' => $user->name,
                'profession' => $user->profession->label(),
                'title' => $event->title,
                'date' => $event->starts_at->toDateString(),
                'hours' => (float) $event->training_hours,
                'city' => $event->city,
                'organizer' => $event->organization_id ? $event->organization->name : $event->organizer->name,
                'issued_on' => Carbon::parse($attendedAt)->toDateString(),
            ],
            'eventId' => $event->id,
        ]);
    }

    public function edit(Request $request, Event $event): Response
    {
        abort_unless($event->isManagedBy($request->user()), 403);

        return Inertia::render('events/Form', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'description' => $event->description,
                'format' => $event->format,
                'location' => $event->location,
                'city' => $event->city,
                'url' => $event->url,
                'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at?->format('Y-m-d\TH:i'),
                'training_hours' => $event->training_hours !== null ? (float) $event->training_hours : null,
                'organization_id' => $event->organization_id,
                'group_id' => $event->group_id,
            ],
            ...$this->formOptions($request),
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($event->isManagedBy($user), 403);

        $event->update($this->validated($request, $user));

        return redirect()->route('events.show', $event)->toast('Événement mis à jour.');
    }

    /**
     * Cancelling keeps the page so that attendees understand what happened.
     */
    public function cancel(Request $request, Event $event): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($event->isManagedBy($user) || $user->is_admin, 403);
        abort_if($event->cancelled_at !== null, 422);

        $event->update(['cancelled_at' => now()]);

        foreach ($event->attendees()->whereKeyNot($user->id)->get() as $attendee) {
            $attendee->notify(new ActivityNotification(
                'event_cancelled',
                "L’événement « {$event->title} » est annulé.",
                route('events.show', $event, absolute: false),
                $user,
            ));
        }

        return back()->toast('Événement annulé. Les participants sont prévenus.');
    }

    public function attend(Request $request, int $event): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $event = Event::query()->visibleTo($user)->findOrFail($event);

        abort_if($event->cancelled_at !== null || $event->isPast(), 422, 'Cet événement n’accepte plus d’inscriptions.');

        $changes = $event->attendees()->toggle($user->id);

        if ($changes['attached'] !== [] && $event->user_id !== $user->id) {
            $event->organizer->notify(new ActivityNotification(
                'event_attendee',
                "{$user->name} participe à « {$event->title} ».",
                route('events.show', $event, absolute: false),
                $user,
            ));
        }

        return back()->toast($changes['attached'] !== [] ? 'Votre participation est enregistrée.' : 'Participation annulée.');
    }

    /**
     * Pages and groups the member may publish an event for.
     *
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return [
            'organizations' => $user->administeredOrganizations()->approved()->orderBy('name')->get()
                ->map(fn (Organization $o): array => ['value' => (string) $o->id, 'label' => $o->name])->all(),
            'groups' => Group::query()->whereIn('id', $user->groupIds())->orderBy('name')->get()
                ->map(fn (Group $g): array => ['value' => (string) $g->id, 'label' => $g->name])->all(),
            'preselectedGroup' => $request->query('group') ? (string) $request->query('group') : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, User $user): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'format' => ['required', Rule::in([Event::IN_PERSON, Event::ONLINE])],
            'location' => ['nullable', 'required_if:format,in_person', 'string', 'max:200'],
            'city' => ['nullable', 'string', Rule::exists('cities', 'name')],
            'url' => ['nullable', 'required_if:format,online', 'url:https', 'max:255'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'training_hours' => ['nullable', 'numeric', 'between:0.5,99'],
            'organization_id' => ['nullable', 'integer'],
            'group_id' => ['nullable', 'integer'],
        ]);

        if (! empty($data['organization_id'])) {
            $organization = Organization::query()->approved()->findOrFail((int) $data['organization_id']);
            abort_unless($organization->isAdministeredBy($user), 403);
        }

        if (! empty($data['group_id'])) {
            abort_unless(in_array((int) $data['group_id'], $user->groupIds(), true), 403);
        }

        $data['organization_id'] = empty($data['organization_id']) ? null : (int) $data['organization_id'];
        $data['group_id'] = empty($data['group_id']) ? null : (int) $data['group_id'];

        return $data;
    }
}
