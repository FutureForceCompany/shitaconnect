<?php

namespace App\Models;

use App\Models\Concerns\AnnouncedInFeed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $organization_id
 * @property int|null $group_id
 * @property string $title
 * @property string $description
 * @property string $format
 * @property string|null $location
 * @property string|null $city
 * @property string|null $url
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $cancelled_at
 * @property string|null $training_hours
 * @property-read User $organizer
 * @property-read Organization|null $organization
 * @property-read Group|null $group
 */
class Event extends Model
{
    use AnnouncedInFeed;

    public const IN_PERSON = 'in_person';

    public const ONLINE = 'online';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    /**
     * Events the member may see: public ones, and those of the groups they
     * belong to. Events of unverified organizers never show.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('organizer', fn (Builder $q) => $q->approved())
            ->where(fn (Builder $q) => $q->whereNull('group_id')->orWhereIn('group_id', $user->groupIds()));
    }

    /**
     * @param  Builder<Event>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereNull('cancelled_at')
            ->where(fn (Builder $q) => $q->where('starts_at', '>=', now())->orWhere('ends_at', '>=', now()));
    }

    public function isPast(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->isPast();
    }

    public function isManagedBy(User $user): bool
    {
        return $this->user_id === $user->id || ($this->organization?->isAdministeredBy($user) ?? false);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function organizer(): BelongsTo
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
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_attendees')->withPivot('attended_at')->withTimestamps();
    }
}
