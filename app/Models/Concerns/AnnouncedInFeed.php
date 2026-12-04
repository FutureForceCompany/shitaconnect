<?php

namespace App\Models\Concerns;

use App\Models\Post;
use App\Support\Announcement;
use Illuminate\Database\Eloquent\Model;

/**
 * Publishing one of these (event, job offer, classified, replacement) also
 * puts it in the news feed, as a post of its author that links to it.
 * Deleting it removes that post.
 */
trait AnnouncedInFeed
{
    public static function bootAnnouncedInFeed(): void
    {
        static::created(fn (Model $subject) => Announcement::publish($subject));

        static::deleting(function (Model $subject): void {
            Post::query()->where('subject_type', $subject->getMorphClass())->where('subject_id', $subject->getKey())
                ->get()->each->delete();
        });
    }
}
