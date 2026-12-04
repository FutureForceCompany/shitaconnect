<?php

namespace App\Models;

use App\Enums\Profession;
use App\Models\Concerns\AnnouncedInFeed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $kind
 * @property Profession $profession
 * @property string|null $specialty
 * @property string $city
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property string|null $details
 * @property Carbon|null $filled_at
 * @property-read User $author
 */
class Replacement extends Model
{
    use AnnouncedInFeed;

    public const REPLACEMENT = 'replacement';

    public const DUTY = 'duty';

    public const KINDS = [self::REPLACEMENT => 'Remplacement', self::DUTY => 'Garde / astreinte'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['profession' => Profession::class, 'starts_on' => 'date', 'ends_on' => 'date', 'filled_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'replacement_candidates')->withPivot('message')->withTimestamps();
    }

    /**
     * Still to fill and not over.
     *
     * @param  Builder<Replacement>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('filled_at')->where('ends_on', '>=', now()->toDateString());
    }

    public function isOpen(): bool
    {
        return $this->filled_at === null && $this->ends_on->endOfDay()->isFuture();
    }
}
