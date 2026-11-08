<?php

namespace App\Services;

use App\Models\Paper;
use App\Models\QbInstitution;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The job and recruitment slice of the question bank: papers filed under an active QB category of the
 * "jobs" group. Counts are cached as plain arrays (the cache never holds models) for a few minutes;
 * a learner's own progress is read fresh. Nothing here reveals an answer: pages built on it only link
 * into the existing paper and practice pages, which apply QbAccess and answers_released themselves.
 */
class JobBank
{
    private const TTL = 600;

    private const LATEST = 6;

    /** Listed papers filed under any active jobs category. */
    public static function paperIds(): array
    {
        return Cache::remember('jobprep:papers', self::TTL, fn () => DB::table('papers')
            ->join('paper_qb_category as pc', 'pc.paper_id', '=', 'papers.id')
            ->join('qb_categories as c', 'c.id', '=', 'pc.qb_category_id')
            ->where('papers.is_active', true)->where('c.group', 'jobs')->where('c.is_active', true)
            ->distinct()->pluck('papers.id')->map(fn ($id) => (int) $id)->all());
    }

    /** Totals, newest papers, institutions and subjects for the hub. */
    public static function hub(): array
    {
        $data = Cache::remember('jobprep:hub', self::TTL, function () {
            $ids = self::paperIds() ?: [0];
            $questions = self::questionRows($ids);
            $byPaper = $questions->groupBy('paper_id');
            $owners = self::paperOwners($ids);

            $latest = DB::table('papers')->whereIn('id', $ids)
                ->orderByRaw('exam_date IS NULL')->orderByDesc('exam_date')->orderByDesc('year')->orderByDesc('id')->limit(self::LATEST)
                ->get(['id', 'slug', 'title', 'title_en', 'exam_date', 'year', 'paper_type', 'answers_released', 'is_free', 'qb_institution_id'])
                ->map(fn ($p) => (array) $p + self::typeCounts($byPaper->get($p->id, collect())))->all();

            $institutions = QbInstitution::active()->whereIn('id', $owners->pluck('inst')->unique())->orderBy('sort_order')->orderBy('name')
                ->get(['id', 'slug', 'name', 'name_bn', 'short_name', 'logo'])
                ->map(function ($i) use ($owners, $questions) {
                    $papers = $owners->where('inst', $i->id)->pluck('paper')->unique();

                    return $i->getAttributes() + ['papers' => $papers->count()]
                        + self::typeCounts($questions->whereIn('paper_id', $papers->all())->unique('question_id'));
                })->all();

            $books = self::jobBookCounts();
            $subjectRows = $questions->whereNotNull('subject_id')->groupBy('subject_id');
            $subjects = Subject::whereIn('id', $subjectRows->keys())->orderBy('name')->get(['id', 'name', 'name_bn'])
                ->map(function ($s) use ($subjectRows, $books) {
                    $rows = $subjectRows->get($s->id);

                    return $s->getAttributes() + self::typeCounts($rows->unique('question_id'))
                        + ['papers' => $rows->pluck('paper_id')->unique()->count(), 'books' => (int) ($books[$s->id] ?? 0)];
                })->sortByDesc(fn ($s) => $s['mcq'] + $s['written'])->values()->all();

            $distinct = $questions->unique('question_id');

            return [
                'totals' => self::typeCounts($distinct) + ['papers' => count(self::paperIds()), 'institutions' => count($institutions)],
                'latest' => $latest,
                'institutions' => $institutions,
                'subjects' => $subjects,
            ];
        });

        return [
            'totals' => $data['totals'],
            'latest' => Paper::hydrate($data['latest']),
            'institutions' => QbInstitution::hydrate($data['institutions']),
            'subjects' => Subject::hydrate($data['subjects']),
        ];
    }

    /** One institution's recruitment papers broken down by subject, topic and year; null when it has none. */
    public static function analysis(QbInstitution $institution): ?array
    {
        $data = Cache::remember('jobprep:analysis:'.$institution->id, self::TTL, function () use ($institution) {
            $ids = self::paperOwners(self::paperIds() ?: [0])->where('inst', $institution->id)->pluck('paper')->unique()->values()->all();
            if (! $ids) {
                return null;
            }
            $papers = DB::table('papers')->whereIn('id', $ids)
                ->orderByRaw('exam_date IS NULL')->orderByDesc('exam_date')->orderByDesc('year')->orderByDesc('id')
                ->get(['id', 'slug', 'title', 'title_en', 'exam_date', 'year', 'paper_type', 'answers_released', 'is_free', 'qb_institution_id']);
            $yearOf = $papers->mapWithKeys(fn ($p) => [$p->id => $p->year ?: ($p->exam_date ? (int) substr($p->exam_date, 0, 4) : null)]);
            $questions = self::questionRows($ids)->map(fn ($r) => $r + ['year' => $yearOf[$r['paper_id']] ?? null]);
            $byPaper = $questions->groupBy('paper_id');
            $distinct = $questions->unique('question_id');
            $years = $yearOf->filter()->unique()->sortDesc()->values()->all();
            $names = Subject::whereIn('id', $distinct->pluck('subject_id')->filter()->unique())->get(['id', 'name', 'name_bn'])->keyBy('id');

            $subjects = $questions->groupBy(fn ($r) => (int) $r['subject_id'])->map(function ($rows, $subjectId) use ($names, $distinct, $years) {
                $unique = $rows->unique('question_id');
                $byYear = [];
                foreach ($years as $year) {
                    $byYear[$year] = $rows->where('year', $year)->unique('question_id')->count();
                }

                return [
                    'subject' => $subjectId && $names->has($subjectId) ? $names[$subjectId]->getAttributes() : null,
                    'total' => $unique->count(),
                    'share' => $distinct->count() ? round($unique->count() / $distinct->count() * 100, 1) : 0,
                    'years' => $byYear,
                    'topics' => $unique->groupBy(fn ($r) => $r['topic'] ?: '')->map->count()->sortDesc()->all(),
                ] + self::typeCounts($unique);
            })->sortByDesc('total')->values()->all();

            return [
                'totals' => self::typeCounts($distinct) + ['papers' => count($ids), 'subjects' => collect($subjects)->whereNotNull('subject')->count()],
                'years' => $years,
                'subjects' => $subjects,
                'papers' => $papers->map(fn ($p) => (array) $p + self::typeCounts($byPaper->get($p->id, collect())))->all(),
            ];
        });
        if (! $data) {
            return null;
        }
        foreach ($data['subjects'] as &$row) {
            $row['subject'] = $row['subject'] ? (new Subject)->newFromBuilder($row['subject']) : null;
        }

        return ['papers' => Paper::hydrate($data['papers'])] + $data;
    }

    /**
     * paper id => share of its questions this learner has read or answered in practice (0-100).
     * A paper sat as a full exam counts as complete.
     */
    public static function paperProgress(?User $user, Collection $papers): array
    {
        if (! $user || $papers->isEmpty()) {
            return [];
        }
        $ids = $papers->pluck('id')->all();
        $covered = DB::table('paper_question as pq')->join('questions as q', 'q.id', '=', 'pq.question_id')
            ->joinSub(self::coveredQuestions($user), 'cv', 'cv.question_id', '=', 'q.id')
            ->whereIn('pq.paper_id', $ids)->where('q.is_active', true)
            ->select('pq.paper_id', DB::raw('COUNT(DISTINCT q.id) as n'))->groupBy('pq.paper_id')->pluck('n', 'paper_id');
        $sat = DB::table('papers')->join('exam_attempts', 'exam_attempts.exam_id', '=', 'papers.exam_id')->whereIn('papers.id', $ids)
            ->where('exam_attempts.user_id', $user->id)->where('exam_attempts.status', '!=', 'in_progress')->distinct()->pluck('papers.id')->map(fn ($id) => (int) $id)->all();

        return $papers->mapWithKeys(function ($p) use ($covered, $sat) {
            $total = $p->mcq + $p->written;

            return [$p->id => in_array($p->id, $sat, true) ? 100 : ($total ? (int) round(min($total, (int) ($covered[$p->id] ?? 0)) / $total * 100) : 0)];
        })->all();
    }

    /** subject id => share of the subject's job bank questions this learner has read or answered (0-100). */
    public static function subjectProgress(?User $user, Collection $subjects): array
    {
        if (! $user || $subjects->isEmpty()) {
            return [];
        }
        $covered = DB::table('paper_question as pq')->join('questions as q', 'q.id', '=', 'pq.question_id')
            ->joinSub(self::coveredQuestions($user), 'cv', 'cv.question_id', '=', 'q.id')
            ->whereIn('pq.paper_id', self::paperIds() ?: [0])->where('q.is_active', true)->whereIn('q.subject_id', $subjects->pluck('id'))
            ->select('q.subject_id', DB::raw('COUNT(DISTINCT q.id) as n'))->groupBy('q.subject_id')->pluck('n', 'subject_id');

        return $subjects->mapWithKeys(function ($s) use ($covered) {
            $total = $s->mcq + $s->written;

            return [$s->id => $total ? (int) round(min($total, (int) ($covered[$s->id] ?? 0)) / $total * 100) : 0];
        })->all();
    }

    /** Question ids the learner has read or answered in practice. */
    private static function coveredQuestions(User $user): Builder
    {
        return DB::table('qb_reads')->where('user_id', $user->id)->select('question_id')
            ->union(DB::table('qb_practice_answers')->where('user_id', $user->id)->select('question_id'));
    }

    /** Every active question placement in the given papers, as plain rows. */
    private static function questionRows(array $paperIds): Collection
    {
        return DB::table('paper_question as pq')->join('questions as q', 'q.id', '=', 'pq.question_id')
            ->whereIn('pq.paper_id', $paperIds)->where('q.is_active', true)
            ->get(['pq.paper_id', 'q.id as question_id', 'q.type', 'q.subject_id', 'q.topic'])
            ->map(fn ($r) => ['paper_id' => (int) $r->paper_id, 'question_id' => (int) $r->question_id, 'type' => $r->type,
                'subject_id' => $r->subject_id ? (int) $r->subject_id : null, 'topic' => $r->topic]);
    }

    /** Paper to institution pairs, counting both the awarding body and the one that held the exam. */
    private static function paperOwners(array $paperIds): Collection
    {
        return DB::table('papers')->whereIn('id', $paperIds)->get(['id', 'qb_institution_id', 'examining_institution_id'])
            ->flatMap(fn ($p) => collect([$p->qb_institution_id, $p->examining_institution_id])->filter()->unique()
                ->map(fn ($inst) => ['paper' => (int) $p->id, 'inst' => (int) $inst]))->values();
    }

    /** Active books in the shop's job preparation menu (or its sub-menus), per subject. */
    private static function jobBookCounts(): Collection
    {
        $root = DB::table('categories')->where('type', 'book')->where('slug', 'pub-job')->value('id');
        if (! $root) {
            return collect();
        }
        $cats = DB::table('categories')->where('type', 'book')->where(fn ($w) => $w->where('id', $root)->orWhere('parent_id', $root))->pluck('id');

        return DB::table('books')->where('is_active', true)->whereNotNull('subject_id')
            ->where(fn ($w) => $w->whereIn('category_id', $cats)->orWhereExists(fn ($e) => $e->from('book_category')
                ->whereColumn('book_category.book_id', 'books.id')->whereIn('book_category.category_id', $cats)))
            ->select('subject_id', DB::raw('COUNT(*) as n'))->groupBy('subject_id')->pluck('n', 'subject_id');
    }

    private static function typeCounts(Collection $rows): array
    {
        return ['mcq' => $rows->where('type', 'mcq')->count(), 'written' => $rows->where('type', 'written')->count()];
    }
}
