<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Notifications\StudentNotice;
use Illuminate\Console\Command;

/** Ask students who just finished a batch for a review or their exam result. Each enrollment is asked once. */
class InviteStoryReviews extends Command
{
    protected $signature = 'stories:invite {--days=14 : Look back this many days}';

    protected $description = 'Invite students whose batch finished recently to share a review or result';

    public function handle(): int
    {
        $since = now()->subDays(max(1, (int) $this->option('days')));
        $sent = 0;

        Enrollment::query()
            ->whereNull('review_invited_at')
            ->whereIn('status', ['approved', 'completed', 'expired'])
            ->where(fn ($q) => $q
                ->where(fn ($c) => $c->where('status', 'completed')->whereBetween('completed_at', [$since, now()]))
                ->orWhereHas('batch', fn ($b) => $b->whereBetween('end_date', [$since->toDateString(), now()->toDateString()])))
            ->with(['user:id,name,email,role,status', 'course:id,title'])
            ->chunkById(200, function ($enrollments) use (&$sent) {
                foreach ($enrollments as $enrollment) {
                    $user = $enrollment->user;
                    if ($user && $user->status === 'active' && ! $user->isStaff()) {
                        $user->notify(new StudentNotice(
                            __('How did your course go?'),
                            __('You finished :course. Share a short review or your exam result. It helps the next batch choose.', ['course' => $enrollment->course?->title ?? __('your course')]),
                            route('stories.share'),
                            'info',
                        ));
                        $sent++;
                    }
                    // Marked even when skipped so a staff or suspended account is not re-checked every day.
                    $enrollment->forceFill(['review_invited_at' => now()])->saveQuietly();
                }
            });

        $this->info("Invitations sent: {$sent}");

        return self::SUCCESS;
    }
}
