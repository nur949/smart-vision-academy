<?php

namespace App\Services\Grow;

use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Support\Carbon;

/** Real enrollment counts and real deadlines only. Nothing here is estimated. */
class Proof
{
    /** @return array{day: int, week: ?int} */
    public static function counts(?int $courseId = null): array
    {
        return cache()->remember('grow.proof.'.($courseId ?: 'all'), 600, function () use ($courseId) {
            $live = fn () => Enrollment::whereIn('status', ['pending', 'approved', 'completed']);

            return [
                'day' => $live()->where('created_at', '>=', now()->subDay())->count(),
                'week' => $courseId ? $live()->where('course_id', $courseId)->where('created_at', '>=', now()->subWeek())->count() : null,
            ];
        });
    }

    /** One line, or null when the number is below the threshold (then nothing is shown). */
    public static function line(?Course $course = null): ?string
    {
        if ((string) setting('grow_proof_enabled', '1') !== '1') {
            return null;
        }
        $min = max(1, (int) setting('grow_proof_threshold', 3));
        $c = self::counts($course?->id);
        if ($course && $c['week'] >= $min) {
            return __(':n students joined this course this week', ['n' => num($c['week'])]);
        }

        return $c['day'] >= $min ? __(':n students enrolled in the last 24 hours', ['n' => num($c['day'])]) : null;
    }

    /**
     * Closest real admission deadline: the course deadline, else the start of
     * the next open batch. Returns [moment, batch name or null] or null.
     *
     * @return array{at: Carbon, batch: ?string}|null
     */
    public static function deadline(Course $course): ?array
    {
        $batch = $course->relationLoaded('openBatches')
            ? $course->openBatches->first(fn (Batch $b) => $b->start_date && $b->start_date->isFuture())
            : $course->openBatches()->whereDate('start_date', '>', now()->toDateString())->first();
        if ($course->deadline && $course->deadline->copy()->endOfDay()->isFuture()) {
            return ['at' => $course->deadline->copy()->endOfDay(), 'batch' => $batch?->name];
        }
        if ($batch) {
            return ['at' => $batch->start_date->copy()->startOfDay(), 'batch' => $batch->name];
        }

        return null;
    }

    /** Featured open course with the nearest deadline, for the home page offer. */
    public static function homeCourse(): ?Course
    {
        $id = cache()->remember('grow.home-countdown', 600, function () {
            return Course::active()->whereNotNull('deadline')->whereDate('deadline', '>=', now()->toDateString())
                ->orderByDesc('is_featured')->orderBy('deadline')->value('id') ?? 0;
        });

        return $id ? Course::with('openBatches')->find($id) : null;
    }
}
