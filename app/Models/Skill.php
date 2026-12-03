<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 */
class Skill extends Model
{
    protected $guarded = [];

    /**
     * @return BelongsToMany<User, $this>
     */
    public function endorsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'skill_endorsements')->withTimestamps();
    }
}
