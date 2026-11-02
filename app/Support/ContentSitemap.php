<?php

namespace App\Support;

use App\Models\AbroadGuide;
use App\Models\BlogPost;
use App\Models\Branch;

/**
 * Sitemap rows for the content module in the same [loc, lastmod, priority]
 * shape PageController::sitemap() uses, so the lead can merge them in one line.
 */
class ContentSitemap
{
    public static function urls(): array
    {
        $urls = [
            [route('blog.index'), now(), '0.7'],
            [route('examcal.index'), now(), '0.7'],
            [route('govnotice.index'), now(), '0.6'],
            [route('salary.index'), null, '0.6'],
            [route('abroad.index'), null, '0.6'],
            [route('branch.index'), null, '0.5'],
        ];
        foreach (BlogPost::published()->get(['slug', 'updated_at']) as $p) {
            $urls[] = [route('blog.show', $p->slug), $p->updated_at, '0.6'];
        }
        foreach (AbroadGuide::active()->get(['slug', 'updated_at']) as $g) {
            $urls[] = [route('abroad.show', $g->slug), $g->updated_at, '0.6'];
        }
        foreach (Branch::active()->get(['slug', 'updated_at']) as $b) {
            $urls[] = [route('branch.show', $b->slug), $b->updated_at, '0.5'];
        }

        return $urls;
    }
}
