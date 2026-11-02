<?php

namespace App\Services;

use App\Models\FeedSource;
use App\Models\GovNotice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Pulls notice titles and links from official RSS/Atom feeds or plain HTML
 * notice-list pages. Only the title, absolute URL and date are stored; fetched
 * markup is parsed, never saved or rendered.
 */
class GovNoticeFetcher
{
    public const MAX_PER_RUN = 40;

    /** @return int number of new notices stored */
    public function fetch(FeedSource $source): int
    {
        try {
            $this->assertPublicHost($source->url);
            $res = Http::timeout(15)->retry(2, 500, throw: false)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; NoticeBot/1.0; +'.config('app.url').')'])
                ->get($source->url);
            if (! $res->successful()) {
                throw new \RuntimeException('HTTP '.$res->status());
            }
            $body = substr($res->body(), 0, 3_000_000);
            $items = $source->type === 'html' ? $this->fromHtml($body, $source) : $this->fromFeed($body);

            $added = 0;
            foreach (array_slice($items, 0, self::MAX_PER_RUN) as $item) {
                $notice = GovNotice::firstOrNew(['url_hash' => sha1($item['url'])]);
                if ($notice->exists) {
                    continue;
                }
                $notice->fill([
                    'source' => $source->source,
                    'title' => $item['title'],
                    'url' => $item['url'],
                    'published_on' => $item['date'] ?? now()->toDateString(),
                    'feed_source_id' => $source->id,
                    'is_active' => $source->auto_publish,
                ])->save();
                $added++;
            }
            $source->forceFill(['last_fetched_at' => now(), 'last_error' => null])->save();

            return $added;
        } catch (\Throwable $e) {
            $source->forceFill(['last_fetched_at' => now(), 'last_error' => Str::limit($e->getMessage(), 480)])->save();

            return 0;
        }
    }

    /** Feed URLs are admin-entered; still refuse internal addresses so the fetcher cannot probe the server network. */
    protected function assertPublicHost(string $url): void
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        $ip = $host !== '' ? gethostbyname($host) : '';
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new \RuntimeException('Host does not resolve to a public address');
        }
    }

    protected function fromFeed(string $xml): array
    {
        $prev = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_use_internal_errors($prev);
        if (! $doc) {
            throw new \RuntimeException('Not a valid RSS or Atom feed');
        }

        $out = [];
        // RSS 2.0
        foreach ($doc->channel->item ?? [] as $item) {
            $out[] = $this->item((string) $item->title, (string) $item->link, (string) $item->pubDate ?: (string) $item->children('dc', true)->date);
        }
        // Atom
        foreach ($doc->entry ?? [] as $entry) {
            $href = '';
            foreach ($entry->link as $link) {
                $rel = (string) $link['rel'];
                if ($rel === '' || $rel === 'alternate') {
                    $href = (string) $link['href'];
                    break;
                }
            }
            $out[] = $this->item((string) $entry->title, $href, (string) $entry->published ?: (string) $entry->updated);
        }

        return array_values(array_filter($out));
    }

    protected function fromHtml(string $html, FeedSource $source): array
    {
        $regex = $this->patternRegex((string) $source->link_pattern);
        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_use_internal_errors($prev);

        $out = [];
        foreach ($dom->getElementsByTagName('a') as $a) {
            $url = $this->absolute(trim($a->getAttribute('href')), $source->url);
            if (! $url || ! preg_match($regex, $url)) {
                continue;
            }
            $title = $a->textContent ?: $a->getAttribute('title');
            $date = $this->dateNear($a);
            if ($item = $this->item($title, $url, $date)) {
                $out[$item['url']] = $item;
            }
        }

        return array_values($out);
    }

    /** "*" is the only wildcard admins type; everything else matches literally. */
    protected function patternRegex(string $pattern): string
    {
        $pattern = trim($pattern) ?: '*';

        return '~'.str_replace('\*', '.*', preg_quote($pattern, '~')).'~i';
    }

    protected function absolute(string $href, string $base): ?string
    {
        if ($href === '' || str_starts_with($href, '#') || preg_match('~^(javascript|mailto|tel|data):~i', $href)) {
            return null;
        }
        if (preg_match('~^https?://~i', $href)) {
            return $href;
        }
        $p = parse_url($base);
        if (empty($p['scheme']) || empty($p['host'])) {
            return null;
        }
        $origin = $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
        if (str_starts_with($href, '//')) {
            return $p['scheme'].':'.$href;
        }
        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }
        $dir = rtrim(preg_replace('~/[^/]*$~', '/', $p['path'] ?? '/'), '/');

        return $origin.$dir.'/'.$href;
    }

    /** Notice tables usually put the date in the same row as the link. */
    protected function dateNear(\DOMNode $a): ?string
    {
        $row = $a;
        for ($i = 0; $i < 4 && $row->parentNode; $i++) {
            $row = $row->parentNode;
            if (in_array(strtolower($row->nodeName), ['tr', 'li'], true)) {
                break;
            }
        }
        if (preg_match('~(?<!\d)(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})(?!\d)|(?<!\d)(\d{4})-(\d{2})-(\d{2})(?!\d)~', $row->textContent, $m)) {
            return ! empty($m[4]) ? "$m[4]-$m[5]-$m[6]" : sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return null;
    }

    protected function item(string $title, string $url, ?string $date): ?array
    {
        $title = Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 290, '');
        $url = trim($url);
        if ($title === '' || mb_strlen($title) < 4 || ! preg_match('~^https?://~i', $url) || strlen($url) > 500) {
            return null;
        }
        try {
            $parsed = $date ? Carbon::parse($date, 'Asia/Dhaka') : null;
            $day = $parsed && $parsed->year > 2000 && $parsed->lte(now()->addDay()) ? $parsed->toDateString() : null;
        } catch (\Throwable) {
            $day = null;
        }

        return ['title' => clean_dashes($title), 'url' => $url, 'date' => $day];
    }
}
