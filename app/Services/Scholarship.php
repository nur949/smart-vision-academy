<?php

namespace App\Services;

use App\Models\Course;
use App\Models\ExamAttempt;
use App\Models\ScholarshipAward;
use App\Models\User;
use App\Notifications\StudentNotice;
use Illuminate\Support\Str;

/**
 * Pre-admission scholarship test. A marked attempt earns a fee waiver by score
 * band (settings), one award per student per test, kept at the best band.
 */
class Scholarship
{
    /** @return array<int, int> minimum score percentage => waiver percent, highest first */
    public static function bands(): array
    {
        $bands = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) setting('exampro_scholarship_bands', "80:50\n65:30\n50:15")) as $line) {
            if (preg_match('/^\s*(\d{1,3})\s*[:=]\s*(\d{1,3})\s*$/', $line, $m)) {
                $bands[min(100, (int) $m[1])] = min(100, (int) $m[2]);
            }
        }
        krsort($bands);

        return $bands;
    }

    public static function cap(): int
    {
        return min(100, max(0, (int) setting('exampro_scholarship_cap', 50)));
    }

    public static function percentFor(float $score): int
    {
        foreach (self::bands() as $min => $percent) {
            if ($score >= $min) {
                return $percent;
            }
        }

        return 0;
    }

    public static function awardFor(ExamAttempt $attempt): ?ScholarshipAward
    {
        $exam = $attempt->exam;
        if (! $exam || $exam->kind !== 'scholarship' || ! $attempt->user_id || $attempt->status !== 'marked' || ! $exam->resultsReleased()) {
            return null;
        }
        $percent = self::percentFor((float) $attempt->percentage);
        if ($percent <= 0) {
            return null;
        }
        $award = ScholarshipAward::firstOrNew(['user_id' => $attempt->user_id, 'exam_id' => $exam->id]);
        if ($award->exists && ($award->used_at || $award->percent >= $percent)) {
            return $award;
        }
        $award->fill([
            'exam_attempt_id' => $attempt->id, 'percent' => $percent, 'score_percentage' => $attempt->percentage,
            'expires_at' => now()->addDays(max(1, (int) setting('exampro_scholarship_days', 60))),
        ]);
        $award->code ??= self::code();
        $award->save();
        $attempt->user?->notify(new StudentNotice(
            'Scholarship awarded',
            __('You earned a :p% scholarship on course fees. Code :code, valid until :date.', ['p' => $percent, 'code' => $award->code, 'date' => local_date($award->expires_at, 'd M Y')]),
            route('student.exampro.packs'), 'success'
        ));

        return $award;
    }

    /** Catch attempts marked before results were published (manual result mode). */
    public static function sync(User $user): void
    {
        ExamAttempt::where('user_id', $user->id)->where('status', 'marked')
            ->whereHas('exam', fn ($q) => $q->where('kind', 'scholarship'))
            ->whereNotExists(fn ($q) => $q->from('scholarship_awards')->whereColumn('scholarship_awards.exam_attempt_id', 'exam_attempts.id'))
            ->with('exam')->limit(20)->get()->each(fn ($a) => self::awardFor($a));
    }

    /** Best unused award for this course, if it lowers the price within the cap. */
    public static function quote(User $user, Course $course, float $price): ?array
    {
        $award = ScholarshipAward::where('user_id', $user->id)->usable()
            ->where(fn ($q) => $q->whereNull('course_id')->orWhere('course_id', $course->id))
            ->orderByDesc('percent')->first();
        if (! $award || $price <= 0) {
            return null;
        }
        // The cap is the most any student pays below the listed fee, counting every discount.
        $floor = round((float) $course->fee * (1 - self::cap() / 100), 2);
        $due = max($floor, round($price * (1 - $award->percent / 100), 2));
        if ($due >= $price) {
            return null;
        }

        return ['award' => $award, 'price' => $due, 'saving' => round($price - $due, 2)];
    }

    /** Claim the award atomically so two applications cannot both use it. */
    public static function claim(ScholarshipAward $award): bool
    {
        return ScholarshipAward::whereKey($award->id)->whereNull('used_at')->update(['used_at' => now()]) === 1;
    }

    public static function attach(ScholarshipAward $award, int $enrollmentId): void
    {
        $award->forceFill(['used_enrollment_id' => $enrollmentId])->save();
    }

    protected static function code(): string
    {
        do {
            $code = 'SCH-'.Str::upper(Str::random(6));
        } while (ScholarshipAward::where('code', $code)->exists());

        return $code;
    }
}
