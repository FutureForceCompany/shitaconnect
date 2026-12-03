<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Event;
use App\Models\Group;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\Post;
use App\Models\User;

/**
 * Shapes models for the frontend. Pages never receive raw models of other
 * members, so private fields (email, phone, licence number) cannot leak.
 */
class Present
{
    /**
     * @return array<string, mixed>
     */
    public static function member(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'headline' => $user->headline,
            'profession' => $user->profession->label(),
            'specialty' => $user->specialty,
            'city' => $user->city,
            'avatar' => $user->avatar,
            'availability' => $user->availability?->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function organization(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'slug' => $organization->slug,
            'name' => $organization->name,
            'type' => $organization->type->label(),
            'city' => $organization->city,
            'logo' => $organization->logo,
            'status' => $organization->status->value,
            'followers_count' => $organization->followers_count ?? null,
        ];
    }

    /**
     * Expects the relations and aggregates PostFeed::query() loads.
     *
     * @return array<string, mixed>
     */
    public static function post(Post $post, User $viewer): array
    {
        return [
            'id' => $post->id,
            'body' => $post->body,
            'image' => $post->imageUrl(),
            'created_at' => $post->created_at->toIso8601String(),
            'author' => self::member($post->author),
            'organization' => $post->organization ? self::organization($post->organization) : null,
            'group' => $post->group ? ['slug' => $post->group->slug, 'name' => $post->group->name] : null,
            'likes_count' => (int) ($post->likers_count ?? 0),
            'comments_count' => (int) ($post->comments_count ?? 0),
            'reposts_count' => (int) ($post->reposts_count ?? 0),
            'reaction' => $post->getAttribute('viewer_reaction'),
            'saved' => (bool) ($post->saved_by_viewer ?? false),
            'is_repost' => $post->is_repost,
            'shared' => self::sharedPost($post),
            'edited' => $post->edited_at !== null,
            'can_edit' => $post->user_id === $viewer->id,
            'can_delete' => $post->user_id === $viewer->id || $viewer->is_admin,
            'comments' => $post->comments->whereNull('parent_id')
                ->map(fn (Comment $comment): array => [
                    ...self::comment($comment, $viewer),
                    'replies' => $post->comments->where('parent_id', $comment->id)
                        ->map(fn (Comment $reply): array => self::comment($reply, $viewer))->values()->all(),
                ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function comment(Comment $comment, User $viewer): array
    {
        return [
            'id' => $comment->id,
            'body' => $comment->body,
            'created_at' => $comment->created_at->toIso8601String(),
            'author' => self::member($comment->author),
            'likes_count' => (int) ($comment->likers_count ?? 0),
            'liked' => (bool) ($comment->liked_by_viewer ?? false),
            'can_delete' => $comment->user_id === $viewer->id || $viewer->is_admin,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function group(Group $group): array
    {
        return [
            'id' => $group->id,
            'slug' => $group->slug,
            'name' => $group->name,
            'description' => $group->description,
            'visibility' => $group->visibility,
            'members_count' => (int) ($group->members_count ?? 0),
        ];
    }

    /**
     * Expects organizer, organization and group loaded, plus attendees_count.
     *
     * @return array<string, mixed>
     */
    public static function event(Event $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'format' => $event->format,
            'location' => $event->location,
            'city' => $event->city,
            'starts_at' => $event->starts_at->toIso8601String(),
            'ends_at' => $event->ends_at?->toIso8601String(),
            'cancelled' => $event->cancelled_at !== null,
            'past' => $event->isPast(),
            'attendees_count' => (int) ($event->attendees_count ?? 0),
            'organizer' => self::member($event->organizer),
            'organization' => $event->organization ? self::organization($event->organization) : null,
            'group' => $event->group ? ['slug' => $event->group->slug, 'name' => $event->group->name] : null,
        ];
    }

    /**
     * The original of a repost. Null when this is not a repost, or when the
     * original was deleted or its author is no longer verified.
     *
     * @return array<string, mixed>|null
     */
    private static function sharedPost(Post $post): ?array
    {
        $shared = $post->sharedPost;

        if ($shared === null || ! $shared->author->isApproved()) {
            return null;
        }

        return [
            'id' => $shared->id,
            'body' => $shared->body,
            'image' => $shared->imageUrl(),
            'created_at' => $shared->created_at->toIso8601String(),
            'author' => self::member($shared->author),
            'organization' => $shared->organization ? self::organization($shared->organization) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function job(JobOffer $job): array
    {
        return [
            'id' => $job->id,
            'title' => $job->title,
            'contract_type' => $job->contract_type->label(),
            'profession' => $job->profession?->label(),
            'city' => $job->city,
            'description' => $job->description,
            'is_open' => $job->isOpen(),
            'closes_on' => $job->closes_on?->toDateString(),
            'created_at' => $job->created_at->toIso8601String(),
            'organization' => self::organization($job->organization),
        ];
    }
}
