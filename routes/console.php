<?php

use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Support\BackupManager;
use Illuminate\Support\Facades\Schedule;

/** Run a scheduled backup; email the technical admin address if it fails. */
if (! function_exists('backup_or_alert')) {
function backup_or_alert(string $type): void
{
    try {
        BackupManager::create($type, 'scheduled');
    } catch (\Throwable $e) {
        report($e);
        App\Support\Notifier::person(setting('email_admin') ?: setting('email_chairman'), 'Backup failed on '.config('app.url'), 'The scheduled '.$type.' backup failed at '.now()->format('d M Y, h:i A').' (Dhaka time). Error: '.$e->getMessage());
    }
}
}

/*
| Scheduled jobs. Needs one cPanel cron entry:
|   * * * * * php /home/USER/smartvision/artisan schedule:run >> /dev/null 2>&1
| All times are Asia/Dhaka.
*/

// Daily database backup, weekly full backup with uploads.
Schedule::call(fn () => backup_or_alert('database'))->dailyAt('02:30')->name('backup-daily')->withoutOverlapping();
Schedule::call(function () {
    if ((string) setting('backup_weekly_full', '1') === '1') {
        backup_or_alert('full');
    }
})->weeklyOn(5, '03:00')->name('backup-weekly')->withoutOverlapping();

// Close LMS access when it has expired.
Schedule::call(function () {
    Enrollment::where('status', 'approved')->whereNotNull('access_ends_at')->where('access_ends_at', '<=', now())->update(['status' => 'expired']);
})->hourly()->name('expire-enrollments');

// Auto-submit exam attempts whose timer ran out while the browser was closed.
Schedule::call(function () {
    ExamAttempt::where('status', 'in_progress')->where('deadline_at', '<', now()->subMinutes(2))->get()->each(function ($a) {
        $a->forceFill(['submitted_at' => $a->deadline_at, 'duration_seconds' => $a->started_at->diffInSeconds($a->deadline_at)])->save();
        $a->score();
        $a->exam->recalculateMerit();
    });
})->everyFiveMinutes()->name('auto-submit-attempts');

// "Live class in one hour" reminder (in-app notice, browser push, SMS when the gateway is on).
Schedule::command('classes:remind')->everyFiveMinutes()->name('class-reminders')->withoutOverlapping();

// Feature modules.
Schedule::command('stories:invite')->dailyAt('10:00')->name('stories-invite')->withoutOverlapping();
Schedule::command('exampro:daily-mcq')->dailyAt('06:00')->name('daily-mcq')->withoutOverlapping();
Schedule::command('community:webinar-reminders')->everyFifteenMinutes()->name('webinar-reminders')->withoutOverlapping();
Schedule::command('reminders:abandoned')->everyFifteenMinutes()->name('abandoned-reminders')->withoutOverlapping();
Schedule::command('installments:remind')->dailyAt('10:00')->name('installment-reminders')->withoutOverlapping();
Schedule::command('govnotices:fetch')->everySixHours()->name('govnotices-fetch')->withoutOverlapping();
Schedule::command('jobs:maintain')->dailyAt('09:00')->name('jobs-maintain')->withoutOverlapping();
