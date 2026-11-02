<?php

namespace App\Console\Commands;

use App\Services\Grow\Reminders;
use Illuminate\Console\Command;

class RemindAbandoned extends Command
{
    protected $signature = 'reminders:abandoned';

    protected $description = 'Send one reminder for left-behind book carts and unpaid online enrollments';

    public function handle(): int
    {
        $carts = Reminders::carts();
        $enrollments = Reminders::enrollments();
        $this->info("Cart reminders: {$carts}, enrollment reminders: {$enrollments}");

        return self::SUCCESS;
    }
}
