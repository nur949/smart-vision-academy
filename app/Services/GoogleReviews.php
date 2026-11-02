<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Rating and up to five recent reviews from Google Place Details. Returns null
 * when the place or key is missing or Google answers with an error, so the
 * widget only ever shows real data.
 */
class GoogleReviews
{
    public static function get(): ?array
    {
        $place = trim((string) setting('google_place_id'));
        $key = trim((string) setting('google_places_api_key'));
        if ($place === '' || $key === '' || ! preg_match('/^[A-Za-z0-9_-]{10,300}$/', $place)) {
            return null;
        }

        // The key is part of the cache key so a corrected key takes effect without waiting 12 hours.
        $data = Cache::remember('content.google_reviews.'.sha1($place.'|'.$key.'|'.app()->getLocale()), now()->addHours(12), function () use ($place, $key) {
            try {
                $res = Http::timeout(10)->get('https://maps.googleapis.com/maps/api/place/details/json', [
                    'place_id' => $place,
                    'fields' => 'name,rating,user_ratings_total,reviews,url',
                    'reviews_sort' => 'newest',
                    'language' => app()->getLocale() === 'bn' ? 'bn' : 'en',
                    'key' => $key,
                ]);
                $r = $res->json('result');
                if (! $res->successful() || $res->json('status') !== 'OK' || ! is_array($r) || empty($r['rating'])) {
                    return [];
                }

                return [
                    'name' => (string) ($r['name'] ?? ''),
                    'rating' => round((float) $r['rating'], 1),
                    'total' => (int) ($r['user_ratings_total'] ?? 0),
                    'url' => str_starts_with((string) ($r['url'] ?? ''), 'https://') ? $r['url'] : null,
                    'reviews' => collect($r['reviews'] ?? [])->take(5)->map(fn ($v) => [
                        'author' => mb_substr(strip_tags((string) ($v['author_name'] ?? '')), 0, 80),
                        'photo' => str_starts_with((string) ($v['profile_photo_url'] ?? ''), 'https://') ? $v['profile_photo_url'] : null,
                        'rating' => (int) ($v['rating'] ?? 0),
                        'text' => mb_substr(strip_tags((string) ($v['text'] ?? '')), 0, 600),
                        'when' => mb_substr(strip_tags((string) ($v['relative_time_description'] ?? '')), 0, 40),
                    ])->filter(fn ($v) => $v['text'] !== '')->values()->all(),
                ];
            } catch (\Throwable $e) {
                report($e);

                return [];
            }
        });

        return $data ?: null;
    }
}
