<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * An image or a document attached to a post.
 *
 * @property int $id
 * @property int $post_id
 * @property string $kind
 * @property string $path
 * @property string|null $name
 * @property int $size
 */
class PostMedia extends Model
{
    public const IMAGE = 'image';

    public const DOCUMENT = 'document';

    protected $table = 'post_media';

    protected $guarded = [];

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
