<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Popup extends Model
{
    use HasActive;

    public const TRIGGERS = ['exit_intent' => 'Exit intent (time delay on phones)', 'time_delay' => 'After a few seconds', 'scroll_percent' => 'After scrolling part of the page'];

    public const PAGES = ['all' => 'All pages', 'home' => 'Home page', 'courses' => 'Course list', 'course' => 'Course detail pages', 'shop' => 'Bookshop'];

    public const AUDIENCES = ['all' => 'Everyone', 'guests' => 'Visitors who are not logged in'];

    public const FREQUENCIES = ['session' => 'Once per visit', 'day' => 'Once a day', 'week' => 'Once a week'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(fn () => cache()->forget('grow.popups'));
        static::deleted(fn () => cache()->forget('grow.popups'));
    }

    /** The first popup for this page, or null. */
    public static function for(?string $page, bool $guest): ?self
    {
        return self::forPage($page, $guest)->first();
    }

    /**
     * Every popup that may show on this page, in order. The page renders them all and the browser
     * opens the first one this visitor has not seen yet, so the promotions take turns page by page.
     */
    public static function forPage(?string $page, bool $guest)
    {
        // Cache plain attributes: this site's cache does not restore model objects.
        $all = self::hydrate(cache()->remember('grow.popups', 300, fn () => self::active()->ordered()->get()->map->getAttributes()->all()));

        return $all->filter(fn (self $p) => (! $p->starts_at || $p->starts_at->isPast())
            && (! $p->ends_at || $p->ends_at->isFuture())
            && ($p->pages === 'all' || $p->pages === $page)
            && ($p->audience === 'all' || $guest))->take(6)->values();
    }
}
