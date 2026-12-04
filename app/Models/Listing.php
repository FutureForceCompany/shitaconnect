<?php

namespace App\Models;

use App\Enums\ListingCategory;
use App\Models\Concerns\AnnouncedInFeed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property ListingCategory $category
 * @property string $title
 * @property string $description
 * @property int|null $price
 * @property string $city
 * @property string|null $image_path
 * @property string|null $contact_phone
 * @property Carbon|null $closed_at
 * @property Carbon $created_at
 * @property-read User $author
 */
class Listing extends Model
{
    use AnnouncedInFeed;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['category' => ListingCategory::class, 'closed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
