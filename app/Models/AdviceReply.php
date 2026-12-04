<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $advice_request_id
 * @property int $thread_user_id
 * @property int $user_id
 * @property string $body
 * @property Carbon $created_at
 * @property-read User $author
 * @property-read User $colleague
 */
class AdviceReply extends Model
{
    protected $guarded = [];

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function colleague(): BelongsTo
    {
        return $this->belongsTo(User::class, 'thread_user_id');
    }
}
