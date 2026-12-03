<?php

namespace App\Support;

use App\Models\Post;
use App\Models\SavedItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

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
            ->where(fn (Builder $q) => $q->whereNull('posts.group_id')->orWhereIn('posts.group_id', $viewer->groupIds()))
            ->with(['author', 'organization', 'group', 'comments' => fn ($q) => $q->with('author')->withCount('likers')
                ->withExists(['likers as liked_by_viewer' => fn ($l) => $l->where('users.id', $viewer->id)]), 'sharedPost.author', 'sharedPost.organization'])
            ->withCount(['likers', 'comments', 'reposts'])
            ->addSelect(['viewer_reaction' => DB::table('post_likes')->select('reaction')
                ->whereColumn('post_id', 'posts.id')->where('user_id', $viewer->id)->limit(1)])
            ->addSelect(['saved_by_viewer' => DB::table('saved_items')->selectRaw('1')
                ->whereColumn('item_id', 'posts.id')->where('item_type', SavedItem::POST)
                ->where('user_id', $viewer->id)->limit(1)])
            ->latest()
            ->latest('id');
    }
}
