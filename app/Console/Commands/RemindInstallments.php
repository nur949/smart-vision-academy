<?php

namespace App\Console\Commands;

use App\Services\Grow\Installments;
use Illuminate\Console\Command;

class RemindInstallments extends Command
{
    protected $signature = 'installments:remind';

    protected $description = 'Remind students 3 days before an installment is due and pause access when one is overdue';

    public function handle(): int
    {
        $r = Installments::run();
        $this->info("Reminded: {$r['reminded']}, access paused: {$r['paused']}");

        return self::SUCCESS;
    }
}
