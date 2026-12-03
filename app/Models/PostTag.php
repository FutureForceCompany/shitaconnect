<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $post_id
 * @property string $tag
 */
class PostTag extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
