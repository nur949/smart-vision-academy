<?php

namespace App\Console\Commands;

use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\JobSave;
use App\Notifications\StudentNotice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Daily jobs housekeeping: one reminder three days before the deadline for
 * saved jobs whose owner asked for it, and deletion of own-vacancy CVs once
 * the retention period after the deadline has passed.
 */
class JobMaintenance extends Command
{
    protected $signature = 'jobs:maintain';

    protected $description = 'Send saved-job deadline reminders and delete expired applicant CVs';

    public function handle(): int
    {
        $reminded = 0;
        if ((string) setting('jobs_reminders_enabled', '1') === '1') {
            $until = now('Asia/Dhaka')->addDays(3)->toDateString();
            JobSave::where('remind', true)->whereNull('reminded_at')->whereIn('status', ['interested'])
                ->whereHas('job', fn ($q) => $q->open()->whereNotNull('deadline_date')->where('deadline_date', '<=', $until))
                ->with('job', 'user')->chunkById(200, function ($saves) use (&$reminded) {
                    foreach ($saves as $save) {
                        if (! $save->user || ! $save->job) {
                            continue;
                        }
                        $save->user->notify(new StudentNotice(
                            'Deadline soon: '.$save->job->title,
                            $save->job->organisation.' closes applications on '.$save->job->deadlineText().'. Check the original circular before you apply.',
                            $save->job->url(), 'warning'
                        ));
                        $save->forceFill(['reminded_at' => now()])->save();
                        $reminded++;
                    }
                });
        }

        $days = max(30, (int) setting('jobs_cv_retention_days', 180));
        $deleted = 0;
        JobApplication::whereNotNull('cv_path')->whereNull('cv_deleted_at')->whereNotIn('status', ['appointed'])
            ->whereHas('job', fn ($q) => $q->whereNotNull('deadline_date')->where('deadline_date', '<', now()->subDays($days)->toDateString()))
            ->chunkById(100, function ($apps) use (&$deleted) {
                foreach ($apps as $app) {
                    Storage::disk('local')->delete($app->cv_path);
                    $app->forceFill(['cv_path' => null, 'cv_deleted_at' => now()])->saveQuietly();
                    $deleted++;
                }
            });

        $this->info("Reminded {$reminded}; deleted {$deleted} CVs.");

        return self::SUCCESS;
    }
}
