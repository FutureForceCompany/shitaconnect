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
     * are not (or no longer) verified never show, nor anything written by
     * a member the viewer blocked or was blocked by.
     *
     * @return Builder<Post>
     */
    public static function query(User $viewer): Builder
    {
        $blocked = $viewer->blockedIds();

        return Post::query()
            ->whereNotIn('posts.user_id', $blocked)
            ->whereHas('author', fn (Builder $q) => $q->approved())
            ->where(fn (Builder $q) => $q->whereNull('posts.group_id')->orWhereIn('posts.group_id', $viewer->groupIds()))
            ->with(['author', 'organization', 'group', 'subject', 'media', 'mentionedUsers', 'poll.options' => fn ($q) => $q->withCount('votes'),
                'comments' => fn ($q) => $q->whereNotIn('user_id', $blocked)->with(['author', 'mentionedUsers'])->withCount('likers')
                    ->withExists(['likers as liked_by_viewer' => fn ($l) => $l->where('users.id', $viewer->id)]), 'sharedPost' => fn ($q) => $q->whereNotIn('user_id', $blocked), 'sharedPost.author', 'sharedPost.organization', 'sharedPost.media', 'sharedPost.mentionedUsers'])
            ->withCount(['likers', 'comments' => fn ($q) => $q->whereNotIn('user_id', $blocked), 'reposts'])
            ->addSelect(['viewer_reaction' => DB::table('post_likes')->select('reaction')
                ->whereColumn('post_id', 'posts.id')->where('user_id', $viewer->id)->limit(1)])
            ->addSelect(['viewer_vote' => DB::table('poll_votes')->join('polls', 'polls.id', '=', 'poll_votes.poll_id')
                ->select('poll_votes.poll_option_id')->whereColumn('polls.post_id', 'posts.id')
                ->where('poll_votes.user_id', $viewer->id)->limit(1)])
            ->addSelect(['saved_by_viewer' => DB::table('saved_items')->selectRaw('1')
                ->whereColumn('item_id', 'posts.id')->where('item_type', SavedItem::POST)
                ->where('user_id', $viewer->id)->limit(1)])
            ->latest()
            ->latest('id');
    }
}
