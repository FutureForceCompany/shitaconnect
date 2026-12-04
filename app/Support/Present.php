<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Event;
use App\Models\Group;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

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
            ...self::media($post),
            'mentions' => self::mentions($post->mentionedUsers),
            'poll' => self::poll($post, $viewer),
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
            'subject' => Announcement::card($post),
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
     * @return array{images: list<string>, document: array{name: string, url: string, size: int}|null}
     */
    private static function media(Post $post): array
    {
        $document = $post->media->firstWhere('kind', PostMedia::DOCUMENT);

        return [
            'images' => array_values($post->media->where('kind', PostMedia::IMAGE)->map(fn (PostMedia $m): string => $m->url())->all()),
            'document' => $document ? ['name' => $document->name ?? 'Document', 'url' => $document->url(), 'size' => $document->size] : null,
        ];
    }

    /**
     * @param  Collection<int, User>  $users
     * @return list<array{id: int, name: string}>
     */
    private static function mentions(Collection $users): array
    {
        return array_values($users->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->all());
    }

    /**
     * Results are only revealed once the member voted, when the poll is
     * closed, or to its author.
     *
     * @return array<string, mixed>|null
     */
    private static function poll(Post $post, User $viewer): ?array
    {
        $poll = $post->poll;

        if ($poll === null) {
            return null;
        }

        $vote = $post->getAttribute('viewer_vote');
        $total = (int) $poll->options->sum('votes_count');
        $showResults = $vote !== null || $poll->isClosed() || $post->user_id === $viewer->id;

        return [
            'id' => $poll->id,
            'closes_at' => $poll->closes_at->toIso8601String(),
            'closed' => $poll->isClosed(),
            'total' => $total,
            'voted_option_id' => $vote !== null ? (int) $vote : null,
            'show_results' => $showResults,
            'options' => array_values($poll->options->map(fn (PollOption $option): array => [
                'id' => $option->id,
                'label' => $option->label,
                'votes' => $showResults ? (int) $option->getAttribute('votes_count') : null,
                'percent' => $showResults && $total > 0 ? (int) round($option->getAttribute('votes_count') * 100 / $total) : null,
            ])->all()),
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
            'image' => $comment->image_path ? Storage::disk('public')->url($comment->image_path) : null,
            'mentions' => self::mentions($comment->mentionedUsers),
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
            'training_hours' => $event->training_hours !== null ? (float) $event->training_hours : null,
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
            ...self::media($shared),
            'mentions' => self::mentions($shared->mentionedUsers),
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
