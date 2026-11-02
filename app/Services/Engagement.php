<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\Lesson;
use App\Models\User;

/**
 * One-line hooks for the places where learning progress changes. Failures are
 * reported but never break the lesson, exam or answer request that triggered them.
 */
class Engagement
{
    public static function lessonCompleted(?User $user, Lesson $lesson): void
    {
        rescue(function () use ($user, $lesson) {
            Streak::touch($user);
            Badges::evaluate($user, ['lessons_completed', 'course_progress']);
            CourseCertificates::checkUser($user, $lesson->module?->course_id);
        });
    }

    public static function examFinished(ExamAttempt $attempt): void
    {
        if (! $attempt->user_id) {
            return;
        }
        rescue(function () use ($attempt) {
            $user = $attempt->user;
            Streak::touch($user);
            if ($attempt->exam->is_practice) {
                return;
            }
            Badges::evaluate($user, ['tests_passed', 'leaderboard_top']);
            if ($attempt->exam->course_id && (float) setting('engage_cert_min_avg', 0) > 0) {
                CourseCertificates::checkUser($user, $attempt->exam->course_id);
            }
        });
    }

    public static function questionAnswered(?User $user): void
    {
        rescue(function () use ($user) {
            Streak::touch($user);
            Badges::evaluate($user, ['qb_answered']);
        });
    }
}
