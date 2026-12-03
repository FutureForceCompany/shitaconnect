<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use App\Support\PostFeed;
use App\Support\Present;
use App\Support\Sidebar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeedController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $tag = mb_strtolower(ltrim(trim((string) $request->query('tag')), '#'));
        // A hashtag is followed across the whole community.
        $scope = $tag !== '' || $request->query('scope') === 'all' ? 'all' : 'network';

        $query = PostFeed::query($user);

        if ($scope === 'network') {
            $authorIds = [...$user->connectionIds(), $user->id];
            $organizationIds = $user->followedOrganizations()->pluck('organizations.id');

            $query->where(fn (Builder $q) => $q
                ->whereIn('user_id', $authorIds)
                ->orWhereIn('organization_id', $organizationIds)
                ->orWhereIn('group_id', $user->groupIds())
                ->orWhereHas('tags', fn (Builder $t) => $t->whereIn('tag', $user->followedTags())));
        }

        if ($tag !== '') {
            $query->whereHas('tags', fn (Builder $q) => $q->where('tag', $tag));
        }

        $posts = $query->simplePaginate(15)->withQueryString();

        return Inertia::render('Feed', [
            'scope' => $scope,
            'tag' => $tag !== '' ? $tag : null,
            'followsTag' => $tag !== '' && in_array($tag, $user->followedTags(), true),
            'posts' => array_map(fn (Post $post): array => Present::post($post, $user), $posts->items()),
            'nextPageUrl' => $posts->nextPageUrl(),
            'previousPageUrl' => $posts->previousPageUrl(),
            'postAs' => $user->administeredOrganizations()->approved()->get()
                ->map(fn ($organization): array => Present::organization($organization))->all(),
            'sidebar' => Sidebar::for($user),
        ]);
    }
}
