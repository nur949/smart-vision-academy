<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Latest uploads from the channel's public Atom feed (no API key). Any failure
 * returns an empty list so the home page section simply does not render.
 */
class YouTubeFeed
{
    public static function latest(int $limit = 6): array
    {
        $channel = trim((string) setting('youtube_channel_id'));
        if (! preg_match('/^UC[A-Za-z0-9_-]{22}$/', $channel)) {
            return [];
        }

        $videos = Cache::remember('content.youtube.'.$channel, now()->addHours(6), function () use ($channel) {
            try {
                $res = Http::timeout(10)->retry(2, 500, throw: false)
                    ->get('https://www.youtube.com/feeds/videos.xml', ['channel_id' => $channel]);
                if (! $res->successful()) {
                    return [];
                }

                return self::parse($res->body());
            } catch (\Throwable $e) {
                report($e);

                return [];
            }
        });

        return array_slice($videos, 0, max(1, min(15, $limit)));
    }

    protected static function parse(string $xml): array
    {
        $prev = libxml_use_internal_errors(true);
        $feed = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_use_internal_errors($prev);
        if (! $feed) {
            return [];
        }

        $out = [];
        foreach ($feed->entry as $entry) {
            $id = (string) $entry->children('yt', true)->videoId;
            if (! preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
                continue;
            }
            $out[] = [
                'id' => $id,
                'title' => mb_substr(trim(strip_tags((string) $entry->title)), 0, 200),
                'published' => (string) $entry->published,
                'thumbnail' => 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg',
            ];
        }

        return $out;
    }
}
