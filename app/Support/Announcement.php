<?php

namespace App\Support;

use App\Models\Event;
use App\Models\JobOffer;
use App\Models\Listing;
use App\Models\Post;
use App\Models\Replacement;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * The feed post that announces an event, a job offer, a classified or a
 * replacement, and the card shown under it.
 */
class Announcement
{
    public static function publish(Model $subject): ?Post
    {
        $post = match (true) {
            $subject instanceof Event => [
                'user_id' => $subject->user_id, 'organization_id' => $subject->organization_id, 'group_id' => $subject->group_id,
                'body' => 'Nouvel événement : inscrivez-vous et partagez-le autour de vous. #événement',
            ],
            $subject instanceof JobOffer => [
                'user_id' => $subject->user_id, 'organization_id' => $subject->organization_id,
                'body' => 'Nous recrutons. Consultez l’offre et postulez directement. #recrutement',
            ],
            $subject instanceof Listing => [
                'user_id' => $subject->user_id,
                'body' => 'Nouvelle annonce professionnelle. #annonce',
            ],
            $subject instanceof Replacement => [
                'user_id' => $subject->user_id,
                'body' => $subject->kind === Replacement::DUTY
                    ? 'Je cherche un confrère pour assurer une garde. #garde'
                    : 'Je cherche un remplaçant. #remplacement',
            ],
            default => null,
        };

        if ($post === null) {
            return null;
        }

        return Post::query()->create([...$post, 'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey()]);
    }

    /**
     * @return array{kind: string, title: string, details: list<string>, url: string, action: string, image: string|null, closed: bool}|null
     */
    public static function card(Post $post): ?array
    {
        if ($post->subject_type === null) {
            return null;
        }

        $subject = $post->subject;

        return match (true) {
            $subject instanceof Event => [
                'kind' => 'event',
                'title' => $subject->title,
                'details' => array_values(array_filter([
                    self::moment($subject->starts_at),
                    $subject->format === Event::ONLINE ? 'En ligne' : implode(' · ', array_filter([$subject->location, $subject->city])),
                    $subject->training_hours ? rtrim(rtrim((string) $subject->training_hours, '0'), '.').' h de formation' : null,
                ])),
                'url' => route('events.show', $subject, false),
                'action' => 'Voir l’événement',
                'image' => null,
                'closed' => $subject->cancelled_at !== null,
            ],
            $subject instanceof JobOffer => [
                'kind' => 'job',
                'title' => $subject->title,
                'details' => array_values(array_filter([
                    $subject->contract_type->label(),
                    $subject->profession?->label(),
                    $subject->city,
                ])),
                'url' => route('jobs.show', $subject, false),
                'action' => 'Voir l’offre',
                'image' => null,
                'closed' => $subject->status !== JobOffer::OPEN,
            ],
            $subject instanceof Listing => [
                'kind' => 'listing',
                'title' => $subject->title,
                'details' => array_values(array_filter([
                    $subject->category->label(),
                    $subject->price !== null ? number_format($subject->price, 0, ',', ' ').' MAD' : null,
                    $subject->city,
                ])),
                'url' => route('listings.show', $subject, false),
                'action' => 'Voir l’annonce',
                'image' => $subject->image_path ? Storage::disk('public')->url($subject->image_path) : null,
                'closed' => $subject->closed_at !== null,
            ],
            $subject instanceof Replacement => [
                'kind' => 'replacement',
                'title' => implode(' · ', array_filter([
                    $subject->kind === Replacement::DUTY ? 'Garde / astreinte' : 'Remplacement',
                    $subject->profession->label(),
                    $subject->specialty,
                ])),
                'details' => [
                    'Du '.self::day($subject->starts_on).' au '.self::day($subject->ends_on),
                    $subject->city,
                ],
                'url' => route('replacements.show', $subject, false),
                'action' => 'Voir la demande',
                'image' => null,
                'closed' => ! $subject->isOpen(),
            ],
            // The subject was removed since: the post stays a plain post.
            default => null,
        };
    }

    private static function moment(CarbonInterface $date): string
    {
        return ucfirst($date->translatedFormat('l j F Y')).' à '.$date->format('H\hi');
    }

    private static function day(CarbonInterface $date): string
    {
        return $date->translatedFormat('j F Y');
    }
}
