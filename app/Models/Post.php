<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $organization_id
 * @property string $body
 * @property string|null $image_path
 * @property int|null $group_id
 * @property int|null $shared_post_id
 * @property bool $is_repost
 * @property Carbon|null $edited_at
 * @property Carbon $created_at
 * @property-read User $author
 * @property-read Organization|null $organization
 * @property-read Post|null $sharedPost
 * @property-read Group|null $group
 */
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'is_repost' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(function (Post $post): void {
            if ($post->wasRecentlyCreated || $post->wasChanged('body')) {
                $post->syncTags();
            }
        });
    }

    /**
     * Keeps post_tags in step with the #hashtags written in the body.
     */
    public function syncTags(): void
    {
        preg_match_all('/(?<![\p{L}\p{N}_])#([\p{L}\p{N}_]{2,50})/u', $this->body, $matches);

        $tags = array_slice(array_values(array_unique(array_map(mb_strtolower(...), $matches[1]))), 0, 10);

        $this->tags()->whereNotIn('tag', $tags)->delete();

        foreach ($tags as $tag) {
            $this->tags()->firstOrCreate(['tag' => $tag]);
        }
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function likers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_likes')->withPivot('reaction')->withTimestamps();
    }

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * A group post is reserved to the members of the group.
     */
    public function isVisibleTo(User $user): bool
    {
        return $this->group_id === null || in_array($this->group_id, $user->groupIds(), true);
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function sharedPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'shared_post_id');
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function reposts(): HasMany
    {
        return $this->hasMany(Post::class, 'shared_post_id');
    }

    /**
     * @return HasMany<PostTag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(PostTag::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->oldest();
    }
}
