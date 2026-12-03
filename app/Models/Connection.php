<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $requester_id
 * @property int $addressee_id
 * @property string $status
 * @property Carbon|null $accepted_at
 * @property-read User $requester
 * @property-read User $addressee
 */
class Connection extends Model
{
    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    /**
     * @param  Builder<Connection>  $query
     */
    public function scopeBetween(Builder $query, int $a, int $b): void
    {
        $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $w) => $w->where('requester_id', $a)->where('addressee_id', $b))
            ->orWhere(fn (Builder $w) => $w->where('requester_id', $b)->where('addressee_id', $a)));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function addressee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'addressee_id');
    }
}
