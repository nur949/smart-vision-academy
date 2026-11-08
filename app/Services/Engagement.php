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
            Xp::award($user, 'lesson', (string) $lesson->id, Xp::POINTS['lesson']);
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
            Xp::award($user, 'exam', (string) $attempt->id, Xp::examPoints($attempt->percentage !== null ? (float) $attempt->percentage : null, (bool) $attempt->exam->is_practice));
            if ($attempt->exam->is_practice) {
                return;
            }
            Badges::evaluate($user, ['tests_passed', 'leaderboard_top']);
            if ($attempt->exam->course_id && (float) setting('engage_cert_min_avg', 0) > 0) {
                CourseCertificates::checkUser($user, $attempt->exam->course_id);
            }
        });
    }

    /** A question-bank or daily-set MCQ; XP only when the question is known. */
    public static function questionAnswered(?User $user, ?int $questionId = null, bool $correct = false, string $xpPrefix = 'q'): void
    {
        rescue(function () use ($user, $questionId, $correct, $xpPrefix) {
            Streak::touch($user);
            if ($questionId) {
                Xp::mcqAnswered($user, $questionId, $correct, $xpPrefix);
            }
            Badges::evaluate($user, ['qb_answered']);
        });
    }

    public static function dailyQuestionAnswered(User $user, string $date, bool $correct): void
    {
        self::questionAnswered($user);
        rescue(fn () => Xp::award($user, 'daily', $date, Xp::POINTS['daily_question'] + ($correct ? Xp::POINTS['daily_question_correct'] : 0)));
    }
}
