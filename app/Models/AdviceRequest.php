<?php

namespace App\Models;

use App\Enums\Profession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Profession|null $profession
 * @property string|null $specialty
 * @property string $title
 * @property string $body
 * @property Carbon|null $closed_at
 * @property Carbon $created_at
 * @property-read User $author
 */
class AdviceRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['profession' => Profession::class, 'closed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<AdviceReply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(AdviceReply::class)->oldest()->oldest('id');
    }

    /**
     * Requests addressed to this member: same profession and, when one is
     * named, same specialty. Never their own, never from a blocked member.
     *
     * @param  Builder<AdviceRequest>  $query
     */
    public function scopeAddressedTo(Builder $query, User $user): void
    {
        $query->where('user_id', '!=', $user->id)
            ->whereNotIn('user_id', $user->blockedIds())
            ->whereHas('author', fn (Builder $q) => $q->approved())
            ->where(fn (Builder $q) => $q->whereNull('profession')->orWhere('profession', $user->profession->value))
            ->where(fn (Builder $q) => $q->whereNull('specialty')
                ->orWhereRaw('lower(specialty) = ?', [mb_strtolower((string) $user->specialty)]));
    }

    public function isAddressedTo(User $user): bool
    {
        return self::query()->whereKey($this->id)->addressedTo($user)->exists();
    }
}
