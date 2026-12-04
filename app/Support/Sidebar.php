<?php

namespace App\Support;

use App\Models\Connection;
use App\Models\Event;
use App\Models\Group;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\PostTag;
use App\Models\SavedItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

/**
 * Data of the widgets shown around the feed.
 */
class Sidebar
{
    /**
     * @return array<string, mixed>
     */
    public static function for(User $user): array
    {
        return [
            'stats' => [
                'connections' => count($user->connectionIds()),
                'profile_views' => $user->profileViewsCount(),
                'posts' => $user->posts()->count(),
                'saved' => SavedItem::query()->where('user_id', $user->id)->count(),
            ],
            'completion' => Arr::only(ProfileCompletion::for($user), ['percent', 'next']),
            'pages' => $user->administeredOrganizations()->get()
                ->map(fn (Organization $o): array => ['slug' => $o->slug, 'name' => $o->name])->all(),
            'suggestions' => self::suggestions($user, 3)->map(fn (User $u): array => Present::member($u))->all(),
            'organizations' => Organization::query()->approved()->withCount('followers')
                ->whereDoesntHave('followers', fn (Builder $q) => $q->where('users.id', $user->id))
                ->orderByDesc('followers_count')->limit(3)->get()
                ->map(fn (Organization $o): array => Present::organization($o))->all(),
            'jobs' => JobOffer::query()->open()->with('organization')
                ->orderByRaw('(case when profession = ? then 0 else 1 end)', [$user->profession->value])
                ->latest()->limit(3)->get()
                ->map(fn (JobOffer $job): array => Present::job($job))->all(),
            'trends' => self::trends(),
            'followed_tags' => $user->followedTags(),
            'groups' => Group::query()->whereIn('id', $user->groupIds())->withCount('members')->orderBy('name')->limit(5)->get()
                ->map(fn (Group $g): array => Present::group($g))->all(),
            'events' => Event::query()->visibleTo($user)->upcoming()->with(['organizer', 'organization', 'group'])
                ->withCount('attendees')->orderBy('starts_at')->limit(3)->get()
                ->map(fn (Event $e): array => Present::event($e))->all(),
        ];
    }

    /**
     * Verified members the user has no connection or pending invitation with,
     * same profession or same city first.
     *
     * @return Collection<int, User>
     */
    public static function suggestions(User $user, int $limit)
    {
        $knownIds = Connection::query()
            ->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
            ->get(['requester_id', 'addressee_id'])
            ->flatMap(fn (Connection $c): array => [$c->requester_id, $c->addressee_id])
            ->push($user->id)->merge($user->blockedIds())->unique()->all();

        return User::query()->approved()->whereNotIn('id', $knownIds)
            ->orderByRaw('(case when profession = ? then 0 else 1 end), (case when city = ? then 0 else 1 end)', [
                $user->profession->value, (string) $user->city,
            ])
            ->latest('id')->limit($limit)->get();
    }

    /**
     * Most used hashtags of the last 30 days.
     *
     * @return list<array{tag: string, posts: int}>
     */
    public static function trends(): array
    {
        return array_values(PostTag::query()
            ->join('posts', 'posts.id', '=', 'post_tags.post_id')
            ->where('posts.created_at', '>=', now()->subDays(30))
            ->whereIn('posts.user_id', User::query()->approved()->select('id'))
            ->selectRaw('post_tags.tag as tag, count(*) as posts')
            ->groupBy('post_tags.tag')->orderByDesc('posts')->orderBy('tag')->limit(5)
            ->get()->map(fn (PostTag $t): array => ['tag' => $t->tag, 'posts' => (int) $t->getAttribute('posts')])->all());
    }
}
