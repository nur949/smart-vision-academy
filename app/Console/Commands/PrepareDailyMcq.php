<?php

namespace App\Console\Commands;

use App\Services\DailyMcq;
use Illuminate\Console\Command;

class PrepareDailyMcq extends Command
{
    protected $signature = 'exampro:daily-mcq {--date= : Y-m-d, defaults to today in Dhaka}';

    protected $description = 'Pick the daily MCQ set and notify students who opted in';

    public function handle(): int
    {
        $date = $this->option('date') ?: DailyMcq::today();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->error('Use the format Y-m-d.');

            return self::INVALID;
        }
        $sent = DailyMcq::prepareAndNotify($date);
        $this->info(count(DailyMcq::questionIds($date)).' questions ready for '.$date.', '.$sent.' students notified.');

        return self::SUCCESS;
    }
}
