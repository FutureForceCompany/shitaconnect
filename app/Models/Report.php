<?php

namespace App\Models;

use App\Enums\ReportReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $reporter_id
 * @property string $target_type
 * @property int $target_id
 * @property ReportReason $reason
 * @property string|null $details
 * @property string $status
 * @property string|null $resolution
 * @property Carbon $created_at
 * @property-read User $reporter
 */
class Report extends Model
{
    public const OPEN = 'open';

    public const RESOLVED = 'resolved';

    public const DISMISSED = 'dismissed';

    public const TARGETS = ['post' => Post::class, 'comment' => Comment::class, 'member' => User::class];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['reason' => ReportReason::class, 'resolved_at' => 'datetime'];
    }

    /**
     * The reported post, comment or member, or null when it no longer exists.
     */
    public function target(): Post|Comment|User|null
    {
        /** @var class-string<Post|Comment|User> $class */
        $class = self::TARGETS[$this->target_type];

        return $class::query()->find($this->target_id);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
