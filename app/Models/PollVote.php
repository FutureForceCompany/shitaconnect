<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $poll_id
 * @property int $poll_option_id
 * @property int $user_id
 */
class PollVote extends Model
{
    protected $guarded = [];
}
