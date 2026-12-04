<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Availability;
use App\Enums\Profession;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Profession $profession
 * @property string|null $specialty
 * @property string|null $license_number
 * @property string|null $city
 * @property string|null $phone
 * @property string|null $headline
 * @property string|null $bio
 * @property string|null $avatar_path
 * @property AccountStatus $status
 * @property Carbon|null $reviewed_at
 * @property int|null $reviewed_by
 * @property string|null $rejection_reason
 * @property bool $is_admin
 * @property Availability|null $availability
 * @property-read string|null $avatar
 * @property string|null $cover_path
 * @property string|null $proof_path
 * @property-read string|null $cover
 * @property-read Collection<int, Experience> $experiences
 * @property-read Collection<int, Education> $educations
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'profession', 'specialty', 'license_number', 'city', 'phone', 'headline', 'bio', 'avatar_path', 'availability', 'cover_path', 'proof_path'])]
#[Hidden(['proof_path', 'password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @var list<string> */
    /** Professional card, diploma or order certificate: PDF or photo, 5 MB at most. */
    public const PROOF_RULES = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];

    protected $appends = ['avatar', 'cover'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'profession' => Profession::class,
            'status' => AccountStatus::class,
            'reviewed_at' => 'datetime',
            'is_admin' => 'boolean',
            'availability' => Availability::class,
            /* @chisel-2fa */
            'two_factor_confirmed_at' => 'datetime',
            /* @end-chisel-2fa */
        ];
    }

    public function getAvatarAttribute(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function getCoverAttribute(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /**
     * While e-mail confirmation is switched off (no mail server yet), every
     * address counts as confirmed: the Shita team's approval is the gate.
     */
    public function hasVerifiedEmail(): bool
    {
        return ! config('app.require_email_verification') || $this->email_verified_at !== null;
    }

    public function sendEmailVerificationNotification(): void
    {
        if (config('app.require_email_verification')) {
            parent::sendEmailVerificationNotification();
        }
    }

    /**
     * Ids of the members hidden from this one: those they blocked and those
     * who blocked them.
     *
     * @return list<int>
     */
    public function blockedIds(): array
    {
        return array_values(array_unique(array_map(intval(...), DB::table('blocks')
            ->where('blocker_id', $this->id)->orWhere('blocked_id', $this->id)
            ->get(['blocker_id', 'blocked_id'])
            ->flatMap(fn (object $row): array => [$row->blocker_id, $row->blocked_id])
            ->reject(fn (mixed $id): bool => (int) $id === $this->id)->all())));
    }

    public function hasBlockWith(User $other): bool
    {
        return in_array($other->id, $this->blockedIds(), true);
    }

    public function isApproved(): bool
    {
        return $this->status === AccountStatus::Approved;
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        // Qualified: the scope is also applied through pivot tables that have a status.
        $query->where($query->qualifyColumn('status'), AccountStatus::Approved->value);
    }

    /**
     * @return HasMany<Experience, $this>
     */
    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class)->orderByDesc('started_on');
    }

    /**
     * @return HasMany<Education, $this>
     */
    public function educations(): HasMany
    {
        return $this->hasMany(Education::class)->orderByDesc('end_year');
    }

    /**
     * Ids of the groups the member belongs to (active membership only).
     *
     * @return list<int>
     */
    public function groupIds(): array
    {
        return array_values(array_map(intval(...), DB::table('group_members')
            ->where('user_id', $this->id)->where('status', Group::ACTIVE)->pluck('group_id')->all()));
    }

    /**
     * @return list<string>
     */
    public function followedTags(): array
    {
        return array_values(array_map(strval(...), DB::table('tag_follows')
            ->where('user_id', $this->id)->orderBy('tag')->pluck('tag')->all()));
    }

    /**
     * @return list<int>
     */
    public function attendedEventIds(): array
    {
        return array_values(array_map(intval(...), DB::table('event_attendees')
            ->where('user_id', $this->id)->pluck('event_id')->all()));
    }

    /**
     * Ids of saved posts or job offers.
     *
     * @return list<int>
     */
    public function savedIds(string $type): array
    {
        return array_values(array_map(intval(...), SavedItem::query()->where('user_id', $this->id)
            ->where('item_type', $type)->latest('id')->pluck('item_id')->all()));
    }

    /**
     * Distinct members who opened this profile over the last 90 days.
     */
    public function profileViewsCount(): int
    {
        return ProfileView::query()->where('viewed_id', $this->id)
            ->where('viewed_on', '>=', now()->subDays(90)->toDateString())
            ->distinct()->count('viewer_id');
    }

    /**
     * @return HasMany<Skill, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class)->orderBy('name');
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * @return BelongsToMany<Organization, $this>
     */
    public function administeredOrganizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_admins')->withTimestamps();
    }

    /**
     * @return BelongsToMany<Organization, $this>
     */
    public function followedOrganizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_followers')->withTimestamps();
    }

    /**
     * Ids of every member this user has an accepted connection with.
     *
     * @return list<int>
     */
    public function connectionIds(): array
    {
        return array_values(Connection::query()
            ->where('status', Connection::ACCEPTED)
            ->where(fn (Builder $q) => $q->where('requester_id', $this->id)->orWhere('addressee_id', $this->id))
            ->get(['requester_id', 'addressee_id'])
            ->map(fn (Connection $c): int => $c->requester_id === $this->id ? $c->addressee_id : $c->requester_id)
            ->all());
    }

    public function connectionWith(User $other): ?Connection
    {
        return Connection::between($this->id, $other->id)->first();
    }

    public function isConnectedTo(User $other): bool
    {
        return Connection::between($this->id, $other->id)->where('status', Connection::ACCEPTED)->exists();
    }
}
