<?php

namespace App\Services;

use App\Models\OsceAttempt;
use App\Models\OsceAttemptStation;
use App\Models\OsceExam;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Runs an OSCE attempt. The server owns the clock: every phase change is
 * worked out from stored timestamps, so a refresh or a lost connection never
 * gives extra time, and scores are always computed here from the item marks.
 */
class OsceRunner
{
    /** Start or resume. $examiner is set when a staff examiner runs the circuit for $candidate. */
    public static function start(OsceExam $exam, User $candidate, ?User $examiner = null): OsceAttempt
    {
        $err = $exam->accessError($candidate);
        if ($err !== null) {
            throw ValidationException::withMessages(['osce' => $err === 'login' ? __('Please log in to start this OSCE.') : $err]);
        }
        if (! $examiner && ! $exam->isPractice()) {
            throw ValidationException::withMessages(['osce' => __('An examiner runs this OSCE. Ask your instructor to start it for you.')]);
        }
        $stations = $exam->stations()->where('osce_checklists.is_active', true)->get();
        if ($stations->count() < OsceExam::MIN_STATIONS || $stations->count() > OsceExam::MAX_STATIONS) {
            throw ValidationException::withMessages(['osce' => __('This OSCE is being updated. Please try again later.')]);
        }

        return DB::transaction(function () use ($exam, $candidate, $examiner, $stations) {
            // Serialises double clicks so a candidate never ends up with two open attempts.
            User::whereKey($candidate->id)->lockForUpdate()->first(['id']);

            $open = OsceAttempt::where('osce_exam_id', $exam->id)->where('user_id', $candidate->id)->where('status', 'in_progress')
                ->when($examiner, fn ($q) => $q->where('examiner_id', $examiner->id), fn ($q) => $q->whereNull('examiner_id'))
                ->first();
            if ($open) {
                return $open;
            }

            $attempt = OsceAttempt::create([
                'code' => self::code(), 'osce_exam_id' => $exam->id, 'user_id' => $candidate->id, 'examiner_id' => $examiner?->id,
                'mode' => $examiner ? 'examined' : 'practice', 'status' => 'in_progress', 'current_position' => 1, 'started_at' => now(),
            ]);
            foreach ($stations->values() as $i => $checklist) {
                $snap = $checklist->snapshot();
                OsceAttemptStation::create([
                    'osce_attempt_id' => $attempt->id, 'position' => $i + 1, 'osce_checklist_id' => $checklist->id, 'station' => $snap,
                    'phase' => 'waiting', 'total' => array_sum(array_column($snap['items'], 'marks')),
                ]);
            }
            self::open($attempt->stations()->first(), $exam->readingSeconds());

            return $attempt;
        });
    }

    /** Moves the current station on when its reading time or station time has run out. */
    public static function sync(OsceAttempt $attempt): ?OsceAttemptStation
    {
        if (! $attempt->isOpen()) {
            return null;
        }

        return DB::transaction(function () use ($attempt) {
            $station = self::current($attempt, true);
            if (! $station) {
                return null;
            }
            if ($station->phase === 'reading' && $station->reading_ends_at && $station->reading_ends_at->lte(now())) {
                self::begin($station, $station->reading_ends_at);
            }
            if ($station->phase === 'station' && $station->ends_at && $station->ends_at->lte(now())) {
                $station->forceFill(['phase' => 'marking', 'finished_at' => $station->ends_at, 'timed_out' => true])->save();
            }

            return $station;
        });
    }

    /** Candidate is ready before the reading time ends. */
    public static function skipReading(OsceAttempt $attempt, int $position): void
    {
        DB::transaction(function () use ($attempt, $position) {
            $station = self::currentAt($attempt, $position);
            if ($station->phase === 'reading') {
                self::begin($station, now());
            }
        });
    }

    /** Candidate finished the task before the time ran out. */
    public static function endStation(OsceAttempt $attempt, int $position): void
    {
        DB::transaction(function () use ($attempt, $position) {
            $station = self::currentAt($attempt, $position);
            if ($station->phase === 'station') {
                $station->forceFill(['phase' => 'marking', 'finished_at' => now(), 'timed_out' => false])->save();
            }
        });
    }

    /** Saves ticks without closing the station, so a refresh on the examiner tablet loses nothing. */
    public static function draft(OsceAttempt $attempt, int $position, array $input): void
    {
        DB::transaction(function () use ($attempt, $position, $input) {
            $station = self::currentAt($attempt, $position);
            abort_unless(in_array($station->phase, ['station', 'marking'], true), 409);
            abort_if(! $attempt->isExamined() && $station->phase !== 'marking', 409);
            $station->forceFill(self::clean($station, $input))->save();
        });
    }

    /** Final marks for the current station, then on to the next one. */
    public static function mark(OsceAttempt $attempt, int $position, array $input): OsceAttempt
    {
        return DB::transaction(function () use ($attempt, $position, $input) {
            $station = self::currentAt($attempt, $position);
            $allowed = $attempt->isExamined() ? ['station', 'marking'] : ['marking'];
            if (! in_array($station->phase, $allowed, true)) {
                throw ValidationException::withMessages(['marks' => __('This station is not ready for marking yet.')]);
            }
            $max = (int) $station->snap('rating_max', 0);
            if ($max > 0 && (int) ($input['global_rating'] ?? 0) < 1) {
                throw ValidationException::withMessages(['global_rating' => __('Choose a global rating from 1 to :n.', ['n' => num($max)])]);
            }
            $data = self::clean($station, $input);
            if ($station->phase === 'station') {
                $data += ['finished_at' => now(), 'timed_out' => false];
            }
            $station->forceFill($data + ['phase' => 'done', 'marked_at' => now()] + self::score($station, $data['marks']))->save();

            return self::advance($attempt->fresh());
        });
    }

    /** Ends the attempt now; stations not yet marked score zero. */
    public static function end(OsceAttempt $attempt): OsceAttempt
    {
        return DB::transaction(function () use ($attempt) {
            $attempt = OsceAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if (! $attempt->isOpen()) {
                return $attempt;
            }
            foreach ($attempt->stations()->whereNotIn('phase', ['done', 'missed'])->get() as $station) {
                $station->forceFill(['phase' => 'missed', 'finished_at' => $station->finished_at ?? now(), 'score' => 0, 'percentage' => 0, 'passed' => false])->save();
            }

            return self::complete($attempt);
        });
    }

    /** Score per station type, weakest first: [type => [label, score, total, percentage, stations]]. */
    public static function byType(OsceAttempt $attempt): array
    {
        $out = [];
        foreach ($attempt->stations as $s) {
            $type = (string) $s->snap('type', 'procedure');
            $out[$type] ??= ['label' => $s->typeLabel(), 'score' => 0.0, 'total' => 0.0, 'stations' => 0];
            $out[$type]['score'] += $s->score;
            $out[$type]['total'] += $s->total;
            $out[$type]['stations']++;
        }
        foreach ($out as &$row) {
            $row['percentage'] = $row['total'] > 0 ? round($row['score'] / $row['total'] * 100, 1) : 0.0;
        }
        unset($row);
        uasort($out, fn ($a, $b) => $a['percentage'] <=> $b['percentage']);

        return $out;
    }

    protected static function current(OsceAttempt $attempt, bool $lock = false): ?OsceAttemptStation
    {
        return OsceAttemptStation::where('osce_attempt_id', $attempt->id)->where('position', $attempt->current_position)
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
    }

    /** The current station, locked, after catching up on time. A stale position (double submit) is refused. */
    protected static function currentAt(OsceAttempt $attempt, int $position): OsceAttemptStation
    {
        $attempt = OsceAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
        if (! $attempt->isOpen() || $attempt->current_position !== $position) {
            throw ValidationException::withMessages(['position' => __('This station has already moved on. The page shows where you are now.')]);
        }
        $station = self::current($attempt, true);
        if ($station->phase === 'reading' && $station->reading_ends_at?->lte(now())) {
            self::begin($station, $station->reading_ends_at);
        }
        if ($station->phase === 'station' && $station->ends_at?->lte(now())) {
            $station->forceFill(['phase' => 'marking', 'finished_at' => $station->ends_at, 'timed_out' => true])->save();
        }

        return $station;
    }

    protected static function open(?OsceAttemptStation $station, int $readingSeconds): void
    {
        if (! $station) {
            return;
        }
        if ($readingSeconds > 0) {
            $station->forceFill(['phase' => 'reading', 'reading_ends_at' => now()->addSeconds($readingSeconds)])->save();
        } else {
            self::begin($station, now());
        }
    }

    protected static function begin(OsceAttemptStation $station, $from): void
    {
        $from = $from->copy();
        $station->forceFill([
            'phase' => 'station', 'started_at' => $from,
            'ends_at' => $from->copy()->addMinutes((int) $station->snap('minutes', 10)),
        ])->save();
    }

    protected static function advance(OsceAttempt $attempt): OsceAttempt
    {
        $next = $attempt->stations()->where('position', '>', $attempt->current_position)->where('phase', 'waiting')->first();
        if (! $next) {
            return self::complete($attempt);
        }
        $attempt->forceFill(['current_position' => $next->position])->save();
        self::open($next, $attempt->exam?->readingSeconds() ?? (int) setting('osce_reading_seconds', 60));

        return $attempt;
    }

    protected static function complete(OsceAttempt $attempt): OsceAttempt
    {
        $stations = $attempt->stations()->get(['id', 'score', 'total', 'passed']);
        $score = round((float) $stations->sum('score'), 2);
        $total = round((float) $stations->sum('total'), 2);
        $pct = $total > 0 ? round($score / $total * 100, 2) : 0.0;
        $pass = (int) ($attempt->exam?->pass_percent ?? 60);
        $attempt->forceFill([
            'status' => 'completed', 'completed_at' => now(), 'score' => $score, 'total' => $total, 'percentage' => $pct,
            'stations_passed' => $stations->where('passed', true)->count(), 'passed' => $pct >= $pass,
        ])->save();

        return $attempt;
    }

    /** Only marks for items that exist, only known values; rating within the station scale. */
    protected static function clean(OsceAttemptStation $station, array $input): array
    {
        $marks = [];
        $given = (array) ($input['marks'] ?? []);
        foreach (array_keys($station->items()) as $i) {
            $v = $given[$i] ?? null;
            $marks[$i] = is_string($v) && array_key_exists($v, OsceAttemptStation::MARKS) ? $v : 'not';
        }
        $max = (int) $station->snap('rating_max', 0);
        $rating = (int) ($input['global_rating'] ?? 0);

        return [
            'marks' => $marks,
            'global_rating' => $max > 0 && $rating >= 1 ? min($rating, $max) : null,
            'comment' => filled($input['comment'] ?? null) ? Str::limit(clean_dashes(trim((string) $input['comment'])), 2000, '') : null,
        ];
    }

    protected static function score(OsceAttemptStation $station, array $marks): array
    {
        $score = 0.0;
        $total = 0.0;
        foreach ($station->items() as $i => $item) {
            $total += (float) $item['marks'];
            $score += (float) $item['marks'] * OsceAttemptStation::MARKS[$marks[$i] ?? 'not'];
        }
        $pct = $total > 0 ? round($score / $total * 100, 2) : 0.0;

        return ['score' => round($score, 2), 'total' => round($total, 2), 'percentage' => $pct, 'passed' => $pct >= (int) $station->snap('pass_percent', 60)];
    }

    protected static function code(): string
    {
        do {
            $code = Str::upper(Str::random(10));
        } while (OsceAttempt::where('code', $code)->exists());

        return $code;
    }
}
