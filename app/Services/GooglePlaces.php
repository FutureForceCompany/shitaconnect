<?php

namespace App\Services;

use App\Models\Organization;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Links an organisation page to its Google Maps listing to show its public
 * rating and exact location. Does nothing without GOOGLE_PLACES_API_KEY.
 * Failures are swallowed: a page never breaks because Google is unreachable.
 */
class GooglePlaces
{
    private const FIELDS = ['id', 'rating', 'userRatingCount', 'location', 'googleMapsUri'];

    public function enabled(): bool
    {
        return (string) config('services.google.places_key') !== '';
    }

    /**
     * Find the listing from the page's name and address.
     */
    public function link(Organization $organization): void
    {
        if (! $this->enabled()) {
            return;
        }

        try {
            $place = Http::timeout(4)->withHeaders([
                'X-Goog-Api-Key' => (string) config('services.google.places_key'),
                'X-Goog-FieldMask' => implode(',', array_map(fn (string $f): string => "places.{$f}", self::FIELDS)),
            ])->post('https://places.googleapis.com/v1/places:searchText', [
                'textQuery' => implode(', ', array_filter([$organization->name, $organization->address, $organization->city, 'Maroc'])),
                'regionCode' => 'MA',
                'languageCode' => 'fr',
                'pageSize' => 1,
            ])->throw()->json('places.0');

            $this->store($organization, is_array($place) ? $place : null);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Refresh the rating at most once a day.
     */
    public function refresh(Organization $organization): void
    {
        if (! $this->enabled() || $organization->google_place_id === null
            || $organization->google_synced_at?->gt(now()->subDay())) {
            return;
        }

        try {
            $place = Http::timeout(3)->withHeaders([
                'X-Goog-Api-Key' => (string) config('services.google.places_key'),
                'X-Goog-FieldMask' => implode(',', self::FIELDS),
            ])->get("https://places.googleapis.com/v1/places/{$organization->google_place_id}", ['languageCode' => 'fr'])
                ->throw()->json();

            $this->store($organization, is_array($place) ? $place : null);
        } catch (Throwable $e) {
            report($e);
            // Do not hammer Google on every page view while it fails.
            $organization->forceFill(['google_synced_at' => now()])->saveQuietly();
        }
    }

    /**
     * @param  array<string, mixed>|null  $place
     */
    private function store(Organization $organization, ?array $place): void
    {
        $organization->forceFill([
            'google_place_id' => $place['id'] ?? null,
            'google_maps_url' => $place['googleMapsUri'] ?? null,
            'google_rating' => $place['rating'] ?? null,
            'google_reviews' => $place['userRatingCount'] ?? null,
            'google_synced_at' => now(),
            // The pin set by the page administrator wins over Google's.
            'latitude' => $organization->latitude ?? ($place['location']['latitude'] ?? null),
            'longitude' => $organization->longitude ?? ($place['location']['longitude'] ?? null),
        ])->saveQuietly();
    }
}
