<?php

namespace App\Console\Commands;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Notifications\StudentNotice;
use App\Services\Sms;
use Illuminate\Console\Command;

/**
 * "Live class at 8 tonight" one hour before it starts: an in-app notice (which
 * also goes out as a browser push) and, when the SMS gateway is on, an SMS to
 * every approved student of that course or batch. Each class is reminded once.
 */
class RemindLiveClasses extends Command
{
    protected $signature = 'classes:remind {--minutes=60 : How long before the start to remind}';

    protected $description = 'Remind enrolled students before a live class starts';

    public function handle(): int
    {
        $minutes = max(10, (int) $this->option('minutes'));
        $lessons = Lesson::active()->whereNull('reminder_sent_at')
            ->whereBetween('live_at', [now(), now()->addMinutes($minutes)])
            ->with('module:id,course_id,batch_id', 'module.course:id,title,title_bn')
            ->get();

        $smsOn = Sms::enabled() && (string) setting('sms_class_reminder', '1') === '1';
        $sent = 0;

        foreach ($lessons as $lesson) {
            // Claim the lesson first so an overlapping run cannot remind twice.
            if (! Lesson::whereKey($lesson->id)->whereNull('reminder_sent_at')->update(['reminder_sent_at' => now()])) {
                continue;
            }

            $course = $lesson->module?->course;
            if (! $course) {
                continue;
            }
            $time = dhaka_time($lesson->live_at, 'h:i A');
            $title = 'Live class at '.$time;
            $message = $lesson->title.' ('.$course->title.') starts at '.$time.'. Join from your dashboard.';

            Enrollment::where('course_id', $course->id)->where('status', 'approved')
                ->when($lesson->module->batch_id, fn ($q) => $q->where('batch_id', $lesson->module->batch_id))
                ->with('user:id,name,phone,email')
                ->chunkById(200, function ($enrollments) use ($title, $message, $smsOn, &$sent) {
                    foreach ($enrollments as $enrollment) {
                        if (! $enrollment->user) {
                            continue;
                        }
                        $enrollment->user->notify(new StudentNotice($title, $message, route('student.classes'), 'class'));
                        if ($smsOn && $enrollment->user->phone) {
                            Sms::send($enrollment->user->phone, $message);
                        }
                        $sent++;
                    }
                });
        }

        $this->info("Reminded {$sent} students about {$lessons->count()} classes.");

        return self::SUCCESS;
    }
}
