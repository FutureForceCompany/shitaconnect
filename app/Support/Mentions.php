<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Support\Facades\DB;

/**
 * @-mentions of members in posts and comments.
 *
 * The author picks members from the suggestions; the text carries "@Name" and
 * the ids travel beside it. A mention is only kept when the name is really in
 * the text and the member is allowed to see the post.
 */
class Mentions
{
    /**
     * Stores the mentions of a post or comment and notifies the members who
     * were not mentioned in it before.
     *
     * @param  array<int, mixed>  $ids
     */
    public static function sync(Post|Comment $subject, array $ids, User $author): void
    {
        $type = $subject instanceof Post ? 'post' : 'comment';
        $post = $subject instanceof Post ? $subject : $subject->post;

        $mentioned = User::query()->approved()->whereNotIn('id', $author->blockedIds())
            ->whereIn('id', array_slice(array_unique(array_map(intval(...), $ids)), 0, 20))
            ->get()
            ->filter(fn (User $user): bool => str_contains($subject->body, '@'.$user->name) && $post->isVisibleTo($user));

        $existing = DB::table('mentions')->where('mentionable_type', $type)
            ->where('mentionable_id', $subject->id)->pluck('user_id')->all();

        DB::table('mentions')->where('mentionable_type', $type)->where('mentionable_id', $subject->id)
            ->whereNotIn('user_id', $mentioned->modelKeys())->delete();

        foreach ($mentioned as $user) {
            if (in_array($user->id, $existing)) {
                continue;
            }

            DB::table('mentions')->insert([
                'mentionable_type' => $type, 'mentionable_id' => $subject->id, 'user_id' => $user->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            if ($user->id !== $author->id) {
                $user->notify(new ActivityNotification(
                    'mentioned',
                    $type === 'post'
                        ? "{$author->name} vous a mentionné dans une publication."
                        : "{$author->name} vous a mentionné dans un commentaire.",
                    route('posts.show', $post, absolute: false),
                    $author,
                ));
            }
        }
    }
}
