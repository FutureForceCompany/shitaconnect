<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $item_type
 * @property int $item_id
 */
class SavedItem extends Model
{
    public const POST = 'post';

    public const JOB = 'job';

    protected $guarded = [];
}
