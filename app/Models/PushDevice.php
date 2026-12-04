<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A phone running the store app, identified by its push token.
 *
 * @property int $id
 * @property int $user_id
 * @property string $platform
 * @property string $token
 */
class PushDevice extends Model
{
    protected $guarded = [];

    public const PLATFORMS = ['android', 'ios'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
