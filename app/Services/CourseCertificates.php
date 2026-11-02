<?php

namespace App\Services;

use App\Models\CourseCertificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\StudentNotice;
use Illuminate\Support\Facades\DB;

/**
 * Course completion certificate: every visible lesson completed and, when the admin
 * sets one, a minimum average across the student's marked exams for the course.
 */
class CourseCertificates
{
    public static function checkUser(?User $user, ?int $courseId = null): void
    {
        if (! $user || $user->isStaff()) {
            return;
        }
        $enrollments = $user->enrollments()->whereIn('status', ['approved', 'completed'])
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->whereNotIn('id', CourseCertificate::select('enrollment_id'))->with('course')->get();
        foreach ($enrollments as $enrollment) {
            self::issueIfEligible($enrollment);
        }
    }

    public static function issueIfEligible(Enrollment $enrollment): ?CourseCertificate
    {
        if ($enrollment->progress() < 100) {
            return null;
        }
        $min = (float) setting('engage_cert_min_avg', 0);
        $average = self::examAverage($enrollment);
        if ($min > 0 && ($average === null || $average < $min)) {
            return null;
        }

        $cert = DB::transaction(function () use ($enrollment, $average) {
            $cert = CourseCertificate::firstOrCreate(['enrollment_id' => $enrollment->id], [
                'user_id' => $enrollment->user_id, 'course_id' => $enrollment->course_id,
                'name' => $enrollment->user->name, 'exam_average' => $average, 'issued_at' => now(),
            ]);
            if (! $cert->number) {
                $cert->forceFill(['number' => 'SVA-CC-'.now()->format('y').'-'.str_pad((string) $cert->id, 5, '0', STR_PAD_LEFT)])->save();
            }

            return $cert;
        });

        if ($cert->wasRecentlyCreated) {
            $enrollment->user->notify(new StudentNotice(
                'Course certificate issued',
                "You completed {$enrollment->course?->title}. Certificate no. {$cert->number}.",
                route('student.course-certificate', $cert),
                'success',
            ));
        }

        return $cert;
    }

    /** Average percentage across the student's marked attempts on the course's exams (best per exam). */
    public static function examAverage(Enrollment $enrollment): ?float
    {
        $best = DB::table('exam_attempts')->join('exams', 'exams.id', '=', 'exam_attempts.exam_id')
            ->where('exam_attempts.user_id', $enrollment->user_id)->where('exam_attempts.status', 'marked')
            ->where('exams.course_id', $enrollment->course_id)->where('exams.is_practice', false)
            ->groupBy('exam_attempts.exam_id')->selectRaw('MAX(exam_attempts.percentage) as pct');
        $avg = DB::query()->fromSub($best, 'b')->avg('pct');

        return $avg === null ? null : round((float) $avg, 2);
    }
}
