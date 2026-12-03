<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use App\Support\PostFeed;
use App\Support\Present;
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
        $scope = $request->query('scope') === 'all' ? 'all' : 'network';

        $query = PostFeed::query($user);

        if ($scope === 'network') {
            $authorIds = [...$user->connectionIds(), $user->id];
            $organizationIds = $user->followedOrganizations()->pluck('organizations.id');

            $query->where(fn (Builder $q) => $q
                ->whereIn('user_id', $authorIds)
                ->orWhereIn('organization_id', $organizationIds));
        }

        $posts = $query->simplePaginate(15)->withQueryString();

        return Inertia::render('Feed', [
            'scope' => $scope,
            'posts' => array_map(fn (Post $post): array => Present::post($post, $user), $posts->items()),
            'nextPageUrl' => $posts->nextPageUrl(),
            'previousPageUrl' => $posts->previousPageUrl(),
            'postAs' => $user->administeredOrganizations()->approved()->get()
                ->map(fn ($organization): array => Present::organization($organization))->all(),
            'stats' => [
                'connections' => count($user->connectionIds()),
                'posts' => $user->posts()->count(),
            ],
        ]);
    }
}
