<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PostFeed
{
    /**
     * Base query with everything Present::post() needs. Posts of members who
     * are not (or no longer) verified never show.
     *
     * @return Builder<Post>
     */
    public static function query(User $viewer): Builder
    {
        return Post::query()
            ->whereHas('author', fn (Builder $q) => $q->approved())
            ->with(['author', 'organization', 'comments.author'])
            ->withCount(['likers', 'comments'])
            ->withExists(['likers as liked_by_viewer' => fn (Builder $q) => $q->where('users.id', $viewer->id)])
            ->latest()
            ->latest('id');
    }
}
