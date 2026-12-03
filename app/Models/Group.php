<?php

namespace App\Models;

use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A discussion space between verified members.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string|null $rules
 * @property string $visibility
 * @property int|null $created_by
 */
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    public const ADMIN = 'admin';

    public const MEMBER = 'member';

    public const ACTIVE = 'active';

    public const PENDING = 'pending';

    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Everyone with a row: active members and pending requests.
     *
     * @return BelongsToMany<User, $this>
     */
    public function people(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')->withPivot(['role', 'status'])->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->people()->wherePivot('status', self::ACTIVE);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function requests(): BelongsToMany
    {
        return $this->people()->wherePivot('status', self::PENDING);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function admins(): BelongsToMany
    {
        return $this->members()->wherePivot('role', self::ADMIN);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * null (no link), "pending", "member" or "admin".
     */
    public function standingOf(User $user): ?string
    {
        $pivot = $this->people()->whereKey($user->id)->first()?->getRelationValue('pivot');

        if ($pivot === null) {
            return null;
        }

        return $pivot->getAttribute('status') === self::PENDING ? self::PENDING : (string) $pivot->getAttribute('role');
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    public function isAdministeredBy(User $user): bool
    {
        return $this->admins()->whereKey($user->id)->exists();
    }
}
