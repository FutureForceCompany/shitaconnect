<?php

namespace App\Http\Controllers;

use App\Enums\Profession;
use App\Models\Event;
use App\Models\Group;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Post;
use App\Models\User;
use App\Support\Morocco;
use App\Support\PostFeed;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(Request $request): Response
    {
        $search = Str::lower(trim((string) $request->query('q')));
        $profession = Profession::tryFrom((string) $request->query('profession'));
        $region = trim((string) $request->query('region'));
        $city = trim((string) $request->query('city'));
        // A city narrows more than its region: it wins when both are given.
        $cities = $city !== '' ? [$city] : ($region !== '' ? Morocco::citiesOf($region) : null);
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';

        $members = [];
        $organizations = [];

        if ($search !== '' || $profession !== null || $cities !== null) {
            $members = User::query()->approved()->whereNotIn('id', $request->user()->blockedIds())
                ->when($profession, fn ($q) => $q->where('profession', $profession->value))
                ->when($cities !== null, fn ($q) => $q->whereIn('city', $cities))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(headline) like ?', [$like])
                    ->orWhereRaw('lower(specialty) like ?', [$like])
                    ->orWhereRaw('lower(city) like ?', [$like])))
                ->orderBy('name')->limit(30)->get()
                ->map(fn (User $u): array => Present::member($u))->all();
        }

        if ($search !== '' || $cities !== null) {
            $organizations = Organization::query()->approved()->withCount('followers')
                ->when($cities !== null, fn ($q) => $q->whereIn('city', $cities))
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(city) like ?', [$like])))
                ->orderBy('name')->limit(20)->get()
                ->map(fn (Organization $o): array => Present::organization($o))->all();
        }

        $jobs = [];
        $posts = [];

        if ($search !== '') {
            $jobs = JobOffer::query()->open()->with('organization')
                ->whereHas('organization', fn ($q) => $q->approved())
                ->where(fn ($w) => $w
                    ->whereRaw('lower(title) like ?', [$like])
                    ->orWhereRaw('lower(city) like ?', [$like]))
                ->latest()->limit(20)->get()
                ->map(fn (JobOffer $job): array => Present::job($job))->all();

            /** @var User $viewer */
            $viewer = $request->user();
            $posts = PostFeed::query($viewer)->whereRaw('lower(body) like ?', [$like])->limit(20)->get()
                ->map(fn (Post $post): array => Present::post($post, $viewer))->all();
        }

        $groups = [];
        $events = [];

        if ($search !== '') {
            $groups = Group::query()->withCount('members')
                ->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(description) like ?', [$like]))
                ->orderBy('name')->limit(20)->get()
                ->map(fn (Group $g): array => Present::group($g))->all();

            $events = Event::query()->visibleTo($viewer)->upcoming()->with(['organizer', 'organization', 'group'])
                ->withCount('attendees')
                ->where(fn ($w) => $w->whereRaw('lower(title) like ?', [$like])->orWhereRaw('lower(city) like ?', [$like]))
                ->orderBy('starts_at')->limit(20)->get()
                ->map(fn (Event $e): array => Present::event($e))->all();
        }

        return Inertia::render('search/Index', [
            'groups' => $groups,
            'events' => $events,
            'jobs' => $jobs,
            'posts' => $posts,
            'filters' => ['q' => trim((string) $request->query('q')), 'profession' => $profession?->value, 'region' => $region, 'city' => $city],
            'regions' => Morocco::regionOptions(),
            'professions' => Profession::options(),
            'members' => $members,
            'organizations' => $organizations,
        ]);
    }
}
