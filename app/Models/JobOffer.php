<?php

namespace App\Models;

use App\Enums\ContractType;
use App\Enums\Profession;
use App\Models\Concerns\AnnouncedInFeed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $user_id
 * @property string $title
 * @property ContractType $contract_type
 * @property Profession|null $profession
 * @property string|null $city
 * @property string $description
 * @property string $status
 * @property Carbon|null $closes_on
 * @property Carbon $created_at
 * @property-read Organization $organization
 */
class JobOffer extends Model
{
    use AnnouncedInFeed;

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'contract_type' => ContractType::class,
            'profession' => Profession::class,
            'closes_on' => 'date',
        ];
    }

    /**
     * @param  Builder<JobOffer>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', self::OPEN)
            ->where(fn (Builder $q) => $q->whereNull('closes_on')->orWhereDate('closes_on', '>=', now()->toDateString()));
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN && ($this->closes_on === null || ! $this->closes_on->endOfDay()->isPast());
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return HasMany<JobApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
