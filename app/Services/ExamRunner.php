<?php

namespace App\Services;

use App\Models\AttemptAnswer;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Support\Numbering;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Starting, answering and finishing exam attempts (website and API). */
class ExamRunner
{
    /**
     * Start or resume an attempt. $guest holds guest_name, guest_phone, guest_email for public tests.
     */
    public static function start(Exam $exam, ?User $user, array $guest = [], ?string $ip = null): ExamAttempt
    {
        $exam->loadMissing('questions');
        if ($err = $exam->accessError($user)) {
            throw ValidationException::withMessages(['exam' => $err === 'login' ? __('Please log in to take this exam.') : $err]);
        }
        if ($exam->questions->isEmpty()) {
            throw ValidationException::withMessages(['exam' => __('This exam has no questions yet.')]);
        }

        $previous = ExamAttempt::where('exam_id', $exam->id)
            ->when($user, fn ($q) => $q->where('user_id', $user->id), fn ($q) => $q->whereNull('user_id')->where('guest_phone', $guest['guest_phone'] ?? '__none__'));
        if ($open = (clone $previous)->where('status', 'in_progress')->where('deadline_at', '>', now())->first()) {
            return $open;
        }
        if ((clone $previous)->where('status', '!=', 'in_progress')->count() >= $exam->max_attempts) {
            throw ValidationException::withMessages(['exam' => __('You have used all :n attempts for this exam.', ['n' => num((int) $exam->max_attempts)])]);
        }

        $ids = $exam->questions->pluck('id')->all();
        if ($exam->shuffle_questions) {
            shuffle($ids);
        }
        $optionOrders = [];
        foreach ($exam->questions as $q) {
            if ($q->isMcq()) {
                $perm = array_keys($q->options ?? []);
                if ($exam->shuffle_options) {
                    shuffle($perm);
                }
                $optionOrders[$q->id] = $perm;
            }
        }
        $deadline = now()->addMinutes($exam->duration_minutes);
        if ($exam->ends_at && $exam->ends_at->lt($deadline)) {
            $deadline = $exam->ends_at->copy();
        }

        return ExamAttempt::create($guest + [
            'attempt_code' => Numbering::attempt(), 'exam_id' => $exam->id, 'user_id' => $user?->id,
            'token' => Str::random(48), 'status' => 'in_progress', 'question_order' => $ids, 'option_orders' => $optionOrders,
            'started_at' => now(), 'deadline_at' => $deadline, 'ip' => $ip,
        ]);
    }

    /** Save one answer. Returns false when the attempt is closed. */
    public static function save(ExamAttempt $attempt, int $questionId, array $vals): bool
    {
        if ($attempt->status !== 'in_progress' || $attempt->deadline_at->copy()->addSeconds(20)->isPast()) {
            return false;
        }
        if (! in_array($questionId, $attempt->question_order ?? [], true)) {
            throw ValidationException::withMessages(['question_id' => __('This question is not part of the attempt.')]);
        }
        AttemptAnswer::updateOrCreate(['exam_attempt_id' => $attempt->id, 'question_id' => $questionId], $vals);
        return true;
    }

    public static function finish(ExamAttempt $attempt): ExamAttempt
    {
        if ($attempt->status !== 'in_progress') {
            return $attempt;
        }
        $end = now()->min($attempt->deadline_at);
        $attempt->forceFill(['submitted_at' => now(), 'duration_seconds' => max(1, (int) $attempt->started_at->diffInSeconds($end))])->save();
        $attempt->score();
        $attempt->exam->recalculateMerit();
        \App\Services\Engagement::examFinished($attempt);
        return $attempt->refresh();
    }
}
