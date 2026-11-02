<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired once a day after the daily MCQ set is ready and in-app notices are sent.
 * Listeners for web push or SMS should query users with daily_mcq_alerts = true.
 */
class DailyMcqReady
{
    use Dispatchable;

    public function __construct(public string $date, public int $questionCount)
    {
    }
}
