<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Numbers for the student dashboard, all from the learner's own records: question-bank
 * practice logs, exam attempts, lessons, badges and the daily MCQ. Nothing is estimated;
 * a section with no data shows its empty state instead.
 */
class StudentInsights
{
    public const RANGES = [7, 15, 30];

    public static function build(User $user, int $days): array
    {
        $tz = 'Asia/Dhaka';
        $today = CarbonImmutable::now($tz)->startOfDay();
        $from = $today->subDays($days - 1);
        $prevFrom = $from->subDays($days);

        $logs = DB::table('qb_study_logs')->where('user_id', $user->id)->where('day', '>=', $prevFrom->toDateString())
            ->get(['day', 'seconds', 'answered', 'correct'])->keyBy(fn ($r) => substr((string) $r->day, 0, 10));
        $attempts = ExamAttempt::where('user_id', $user->id)->where('status', '!=', 'in_progress')->whereNotNull('submitted_at')
            ->where('submitted_at', '>=', $prevFrom->utc())->get(['id', 'exam_id', 'submitted_at', 'duration_seconds', 'correct', 'wrong', 'unanswered', 'percentage']);

        $series = [];
        $sum = ['seconds' => 0, 'answered' => 0, 'correct' => 0, 'exams' => 0, 'wrong' => 0, 'skipped' => 0];
        $prev = ['seconds' => 0, 'exams' => 0, 'answered' => 0];
        for ($d = $prevFrom; $d <= $today; $d = $d->addDay()) {
            $key = $d->toDateString();
            $log = $logs[$key] ?? null;
            $dayAttempts = $attempts->filter(fn ($a) => $a->submitted_at->copy()->tz($tz)->toDateString() === $key);
            $seconds = (int) ($log->seconds ?? 0) + (int) $dayAttempts->sum('duration_seconds');
            $answered = (int) ($log->answered ?? 0) + (int) $dayAttempts->sum(fn ($a) => $a->correct + $a->wrong);
            $correct = (int) ($log->correct ?? 0) + (int) $dayAttempts->sum('correct');
            if ($d < $from) {
                $prev['seconds'] += $seconds; $prev['exams'] += $dayAttempts->count(); $prev['answered'] += $answered;
                continue;
            }
            $series[] = ['date' => $d, 'minutes' => (int) round($seconds / 60), 'answered' => $answered, 'correct' => $correct];
            $sum['seconds'] += $seconds;
            $sum['answered'] += $answered;
            $sum['correct'] += $correct;
            $sum['exams'] += $dayAttempts->count();
            $sum['skipped'] += (int) $dayAttempts->sum('unanswered');
        }
        $sum['wrong'] = max(0, $sum['answered'] - $sum['correct']);
        $sum['accuracy'] = $sum['answered'] ? (int) round($sum['correct'] / $sum['answered'] * 100) : null;
        $change = fn ($now, $before) => $before ? (int) round(($now - $before) / $before * 100) : null;

        return [
            'days' => $days,
            'sum' => $sum,
            'change' => ['seconds' => $change($sum['seconds'], $prev['seconds']), 'exams' => $change($sum['exams'], $prev['exams']), 'answered' => $change($sum['answered'], $prev['answered'])],
            'series' => $series,
            'activeDays' => collect($series)->filter(fn ($s) => $s['minutes'] > 0 || $s['answered'] > 0)->count(),
            'missions' => self::missions($user, $today, $logs, $attempts),
            'subjects' => self::subjects($user),
            'recent' => self::recent($user),
            'streak' => class_exists(Streak::class) ? Streak::stats($user) : null,
            'rank' => class_exists(Leaderboard::class) ? rescue(fn () => Leaderboard::rankOf($user, Leaderboard::weekStart()), null, false) : null,
        ];
    }

    /** Today's goals, each measured from real activity. */
    private static function missions(User $user, CarbonImmutable $today, Collection $logs, Collection $attempts): array
    {
        $log = $logs[$today->toDateString()] ?? null;
        $weekStart = $today->startOfWeek(CarbonImmutable::SATURDAY);
        $lessonsToday = DB::table('lesson_progress')->where('user_id', $user->id)->where('completed_at', '>=', $today->utc())->count();
        $examsThisWeek = $attempts->filter(fn ($a) => $a->submitted_at->greaterThanOrEqualTo($weekStart->utc()))->count();
        $missions = [
            ['title' => 'Answer 50 MCQs', 'done' => (int) ($log->answered ?? 0), 'goal' => 50, 'period' => 'Today', 'icon' => 'clipboard-check', 'route' => 'qb.fast'],
            ['title' => 'Get 30 MCQs right', 'done' => (int) ($log->correct ?? 0), 'goal' => 30, 'period' => 'Today', 'icon' => 'target', 'route' => 'qb.fast'],
            ['title' => 'Finish a lesson', 'done' => $lessonsToday, 'goal' => 1, 'period' => 'Today', 'icon' => 'play-circle', 'route' => 'student.courses'],
            ['title' => 'Sit 2 model tests', 'done' => $examsThisWeek, 'goal' => 2, 'period' => 'This week', 'icon' => 'timer', 'route' => 'exams.index'],
        ];
        if (Schema::hasTable('daily_question_answers')) {
            $answered = DB::table('daily_question_answers')->where('user_id', $user->id)->where('date', $today->toDateString())->exists();
            $missions[] = ['title' => "Answer today's question", 'done' => $answered ? 1 : 0, 'goal' => 1, 'period' => 'Today', 'icon' => 'zap', 'route' => 'home', 'anchor' => '#todays-question'];
        }

        return array_map(fn ($m) => $m + ['pct' => min(100, (int) round($m['done'] / $m['goal'] * 100))], $missions);
    }

    /** Accuracy per subject from question-bank practice and exam answers together. */
    private static function subjects(User $user): Collection
    {
        $practice = DB::table('qb_practice_answers as p')->join('questions as q', 'q.id', '=', 'p.question_id')
            ->where('p.user_id', $user->id)->whereNotNull('q.subject_id')
            ->selectRaw('q.subject_id, COUNT(*) as total, SUM(CASE WHEN p.is_correct = 1 THEN 1 ELSE 0 END) as correct')
            ->groupBy('q.subject_id')->get();
        $exams = DB::table('attempt_answers as a')->join('exam_attempts as t', 't.id', '=', 'a.exam_attempt_id')->join('questions as q', 'q.id', '=', 'a.question_id')
            ->where('t.user_id', $user->id)->where('t.status', '!=', 'in_progress')->where('q.type', 'mcq')->whereNotNull('a.selected_option')->whereNotNull('q.subject_id')
            ->selectRaw('q.subject_id, COUNT(*) as total, SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) as correct')
            ->groupBy('q.subject_id')->get();

        $rows = [];
        foreach ($practice->concat($exams) as $r) {
            $rows[$r->subject_id]['total'] = ($rows[$r->subject_id]['total'] ?? 0) + (int) $r->total;
            $rows[$r->subject_id]['correct'] = ($rows[$r->subject_id]['correct'] ?? 0) + (int) $r->correct;
        }
        if (! $rows) {
            return collect();
        }
        $subjects = \App\Models\Subject::whereIn('id', array_keys($rows))->get()->keyBy('id');

        return collect($rows)->map(fn ($r, $id) => [
            'id' => $id, 'name' => $subjects[$id]?->label() ?? __('General'),
            'total' => $r['total'], 'correct' => $r['correct'], 'wrong' => $r['total'] - $r['correct'],
            'pct' => $r['total'] ? (int) round($r['correct'] / $r['total'] * 100) : 0,
        ])->sortByDesc('total')->take(8)->values();
    }

    /** The learner's latest actions across the site. */
    private static function recent(User $user): Collection
    {
        $since = now()->subDays(60);
        $items = collect();

        DB::table('lesson_progress as p')->join('lessons as l', 'l.id', '=', 'p.lesson_id')
            ->where('p.user_id', $user->id)->whereNotNull('p.completed_at')->where('p.completed_at', '>=', $since)
            ->orderByDesc('p.completed_at')->limit(5)->get(['l.title', 'p.completed_at'])
            ->each(fn ($r) => $items->push(['icon' => 'play-circle', 'title' => __('Finished a lesson'), 'detail' => $r->title, 'at' => $r->completed_at, 'tone' => 'violet']));

        ExamAttempt::with('exam:id,title')->where('user_id', $user->id)->whereNotNull('submitted_at')->where('submitted_at', '>=', $since)
            ->latest('submitted_at')->limit(5)->get()
            ->each(fn ($a) => $items->push(['icon' => 'timer', 'title' => __('Finished an exam'), 'detail' => $a->exam?->title, 'at' => $a->submitted_at, 'badge' => $a->resultVisible() ? num((int) $a->percentage).'%' : null, 'tone' => 'blue']));

        DB::table('qb_study_logs')->where('user_id', $user->id)->where('answered', '>', 0)->where('day', '>=', $since->toDateString())
            ->orderByDesc('day')->limit(5)->get()
            ->each(fn ($r) => $items->push(['icon' => 'clipboard-check', 'title' => __('MCQ practice'), 'detail' => __(':n answered, :c correct', ['n' => num($r->answered), 'c' => num($r->correct)]), 'at' => $r->day.' 12:00:00', 'tone' => 'green']));

        if (Schema::hasTable('user_badges')) {
            DB::table('user_badges as u')->join('badges as b', 'b.id', '=', 'u.badge_id')->where('u.user_id', $user->id)->where('u.earned_at', '>=', $since)
                ->orderByDesc('u.earned_at')->limit(3)->get(['b.name', 'b.name_bn', 'u.earned_at'])
                ->each(fn ($r) => $items->push(['icon' => 'award', 'title' => __('Earned a badge'), 'detail' => is_bn() && $r->name_bn ? $r->name_bn : $r->name, 'at' => $r->earned_at, 'tone' => 'gold']));
        }
        if (Schema::hasTable('daily_mcq_results')) {
            DB::table('daily_mcq_results')->where('user_id', $user->id)->where('created_at', '>=', $since)->orderByDesc('created_at')->limit(3)->get()
                ->each(fn ($r) => $items->push(['icon' => 'zap', 'title' => __('Daily 10 MCQ'), 'detail' => __(':s of :t correct', ['s' => num($r->score), 't' => num($r->total)]), 'at' => $r->created_at, 'tone' => 'pink']));
        }

        return $items->map(fn ($i) => $i + ['when' => CarbonImmutable::parse($i['at'])])->sortByDesc('when')->take(8)->values();
    }
}
