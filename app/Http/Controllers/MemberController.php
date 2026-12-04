<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Organization;
use App\Models\Post;
use App\Models\ProfileView;
use App\Models\Skill;
use App\Models\User;
use App\Support\PostFeed;
use App\Support\Present;
use App\Support\ProfileCompletion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function show(Request $request, User $user): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();

        abort_unless($user->isApproved() || $viewer->is_admin, 404);
        abort_if($viewer->hasBlockWith($user), 404);

        $connection = $viewer->is($user) ? null : $viewer->connectionWith($user);

        if (! $viewer->is($user)) {
            ProfileView::query()->updateOrCreate(
                ['viewer_id' => $viewer->id, 'viewed_id' => $user->id, 'viewed_on' => now()->toDateString()],
                ['updated_at' => now()],
            );
        }

        $canEndorse = $connection?->status === Connection::ACCEPTED;

        $posts = PostFeed::query($viewer)->where('user_id', $user->id)->limit(10)->get();

        return Inertia::render('members/Show', [
            'member' => [
                ...Present::member($user),
                'cover' => $user->cover,
                'bio' => $user->bio,
                'member_since' => $user->created_at?->toDateString(),
                'verified_since' => $user->isApproved() ? ($user->reviewed_at ?? $user->created_at)?->toDateString() : null,
                'connections_count' => count($user->connectionIds()),
                'mutual_count' => $viewer->is($user) ? 0 : count(array_intersect($viewer->connectionIds(), $user->connectionIds())),
            ],
            'skills' => $user->skills()->withCount('endorsers')
                ->withExists(['endorsers as endorsed' => fn ($q) => $q->where('users.id', $viewer->id)])->get()
                ->map(fn (Skill $skill): array => [
                    'id' => $skill->id,
                    'name' => $skill->name,
                    'endorsements' => (int) $skill->getAttribute('endorsers_count'),
                    'endorsed' => (bool) $skill->getAttribute('endorsed'),
                ])->all(),
            'canEndorse' => $canEndorse,
            'profileViews' => $viewer->is($user) ? $user->profileViewsCount() : null,
            'experiences' => $user->experiences->map(fn (Experience $e): array => self::experience($e))->all(),
            'educations' => $user->educations->map(fn (Education $e): array => self::education($e))->all(),
            'posts' => $posts->map(fn (Post $post): array => Present::post($post, $viewer))->all(),
            'isSelf' => $viewer->is($user),
            'completion' => $viewer->is($user) ? ProfileCompletion::for($user) : null,
            'pages' => $user->administeredOrganizations()->approved()->get()
                ->map(fn (Organization $o): array => Present::organization($o))->all(),
            'trainings' => DB::table('event_attendees')->join('events', 'events.id', '=', 'event_attendees.event_id')
                ->where('event_attendees.user_id', $user->id)->whereNotNull('event_attendees.attended_at')
                ->whereNotNull('events.training_hours')->whereNull('events.cancelled_at')
                ->orderByDesc('events.starts_at')->limit(30)
                ->get(['events.id', 'events.title', 'events.starts_at', 'events.training_hours'])
                ->map(fn (object $row): array => [
                    'id' => (int) $row->id, 'title' => (string) $row->title,
                    'date' => substr((string) $row->starts_at, 0, 10), 'hours' => (float) $row->training_hours,
                ])->all(),
            'canBlock' => ! $viewer->is($user) && ! $user->is_admin,
            'connection' => $connection ? [
                'id' => $connection->id,
                'status' => $connection->status,
                'sent_by_viewer' => $connection->requester_id === $viewer->id,
            ] : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function experience(Experience $experience): array
    {
        return [
            'id' => $experience->id,
            'title' => $experience->title,
            'organization_name' => $experience->organization_name,
            'city' => $experience->city,
            'started_on' => $experience->started_on->toDateString(),
            'ended_on' => $experience->ended_on?->toDateString(),
            'description' => $experience->description,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function education(Education $education): array
    {
        return [
            'id' => $education->id,
            'school' => $education->school,
            'degree' => $education->degree,
            'field' => $education->field,
            'start_year' => $education->start_year,
            'end_year' => $education->end_year,
        ];
    }
}
