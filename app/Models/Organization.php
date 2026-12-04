<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\OrganizationType;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property OrganizationType $type
 * @property string|null $city
 * @property string|null $address
 * @property string|null $website
 * @property string|null $phone
 * @property string|null $description
 * @property string|null $logo_path
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $opening_hours
 * @property string|null $google_place_id
 * @property string|null $google_maps_url
 * @property string|null $google_rating
 * @property int|null $google_reviews
 * @property Carbon|null $google_synced_at
 * @property Carbon|null $on_duty_until
 * @property string|null $booking_url
 * @property AccountStatus $status
 * @property int|null $created_by
 * @property-read string|null $logo
 */
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => OrganizationType::class,
            'status' => AccountStatus::class,
            'reviewed_at' => 'datetime',
            'google_synced_at' => 'datetime',
            'on_duty_until' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getLogoAttribute(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /**
     * @param  Builder<Organization>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', AccountStatus::Approved->value);
    }

    /**
     * Link to the listing or, failing that, to the pin or the address in Google Maps.
     */
    public function mapsUrl(): ?string
    {
        if ($this->google_maps_url) {
            return $this->google_maps_url;
        }

        $query = $this->latitude !== null
            ? "{$this->latitude},{$this->longitude}"
            : implode(', ', array_filter([$this->address ? $this->name : null, $this->address, $this->address ? $this->city : null]));

        return $query !== '' ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query) : null;
    }

    /**
     * On call today (duty pharmacy, on-call practice…).
     */
    public function isOnDuty(): bool
    {
        return $this->on_duty_until !== null && $this->on_duty_until->endOfDay()->isFuture();
    }

    public function isAdministeredBy(User $user): bool
    {
        return $this->admins()->whereKey($user->id)->exists();
    }

    /**
     * Whether the page can be seen by this member (approved, or own pending page).
     */
    public function isVisibleTo(User $user): bool
    {
        return $this->status === AccountStatus::Approved || $user->is_admin || $this->isAdministeredBy($user);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function admins(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_admins')->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_followers')->withTimestamps();
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * @return HasMany<JobOffer, $this>
     */
    public function jobOffers(): HasMany
    {
        return $this->hasMany(JobOffer::class);
    }
}
