<?php

namespace App\Services;

use App\Models\CourseAnnouncement;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\StudentNotice;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tells the students of a course (or one batch of it) about a scheduled live
 * class or a new announcement. In-app notice always; SMS only when the
 * "Text students about live classes" setting is on and a gateway is ready.
 */
class TeachNotifier
{
    public static function students(int $courseId, ?int $batchId = null): Builder
    {
        return User::students()->where('status', 'active')->whereHas('enrollments', fn ($e) => $e
            ->where('course_id', $courseId)->where('status', 'approved')
            ->where(fn ($q) => $q->whereNull('access_ends_at')->orWhere('access_ends_at', '>', now()))
            ->when($batchId, fn ($q) => $q->where('batch_id', $batchId)));
    }

    /** Sends once per lesson, and only for an approved, active class that has not started. */
    public static function liveClass(Lesson $lesson): int
    {
        if ($lesson->students_notified_at || ! $lesson->isApproved() || ! $lesson->is_active || ! $lesson->live_at || $lesson->live_at->isPast()) {
            return 0;
        }
        $lesson->loadMissing('module.course');
        $module = $lesson->module;
        if (! $module?->course) {
            return 0;
        }
        $title = 'Live class: '.$lesson->title;
        $message = $module->course->title.', '.dhaka_time($lesson->live_at).'. The join link opens 30 minutes before the class.';
        $sent = self::send($module->course_id, $module->batch_id, $title, $message, route('student.lessons.show', $lesson), (string) setting('teach_live_sms', '0') === '1');
        $lesson->forceFill(['students_notified_at' => now()])->saveQuietly();

        return $sent;
    }

    public static function announcement(CourseAnnouncement $announcement): int
    {
        $announcement->loadMissing('course');

        return self::send($announcement->course_id, $announcement->batch_id, $announcement->course->title.': '.$announcement->title,
            \Illuminate\Support\Str::limit($announcement->body, 300), route('student.courses'), false);
    }

    protected static function send(int $courseId, ?int $batchId, string $title, string $message, string $url, bool $sms): int
    {
        $sms = $sms && Sms::enabled();
        $sent = 0;
        self::students($courseId, $batchId)->select(['id', 'name', 'email', 'phone'])->chunkById(200, function ($chunk) use ($title, $message, $url, $sms, &$sent) {
            foreach ($chunk as $student) {
                $student->notify(new StudentNotice($title, $message, $url, 'info'));
                if ($sms && $student->phone) {
                    // Hook for push notifications can sit next to this once the app ships FCM.
                    Sms::send($student->phone, $title.'. '.$message);
                }
                $sent++;
            }
        });

        return $sent;
    }

    /** The student's own enrollment page for a course, used as a reply link. */
    public static function courseUrl(int $userId, int $courseId): string
    {
        $enrollment = Enrollment::where('user_id', $userId)->where('course_id', $courseId)->where('status', 'approved')->latest('id')->value('id');

        return $enrollment ? route('student.courses.show', $enrollment) : route('student.courses');
    }
}
