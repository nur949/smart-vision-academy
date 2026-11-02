<?php

namespace App\Console\Commands;

use App\Models\FeedSource;
use App\Services\GovNoticeFetcher;
use Illuminate\Console\Command;

class FetchGovNotices extends Command
{
    protected $signature = 'govnotices:fetch {--source= : Only this feed source id}';

    protected $description = 'Import new government notices (title, link, date) from the active feed sources';

    public function handle(GovNoticeFetcher $fetcher): int
    {
        $sources = FeedSource::active()
            ->when($this->option('source'), fn ($q, $id) => $q->whereKey((int) $id))
            ->orderBy('sort_order')
            ->get();

        foreach ($sources as $source) {
            $added = $fetcher->fetch($source);
            $source->refresh();
            $this->line(sprintf('%s: %d new%s', $source->name, $added, $source->last_error ? ' (error: '.$source->last_error.')' : ''));
        }

        return self::SUCCESS;
    }
}
