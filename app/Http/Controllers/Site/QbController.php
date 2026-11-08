<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Paper;
use App\Models\PaperComment;
use App\Models\Programme;
use App\Models\QbCategory;
use App\Models\QbInstitution;
use App\Models\QbPost;
use App\Models\QbPracticeAnswer;
use App\Models\QbStudyLog;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\Subject;
use App\Models\SyllabusChapter;
use App\Services\ExamRunner;
use App\Services\QbAccess;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Question Bank & Practice: paper catalogue, read and solve, navigation and learner actions. */
class QbController extends Controller
{
    /** Programme slugs shown as their own groups on the hub, after the four exam groups. */
    private const HUB_PROGRAMMES = ['post-basic', 'mph-msn'];

    /** Admission categories the hub shows under the Post Basic group instead of Admission. */
    private const POST_BASIC_CATEGORIES = ['adm-post-basic', 'adm-msn', 'adm-mph'];

    /** Under Post Basic, the admission MSN and MPH read as admission so they are not mistaken for the Academic MSN and MPH. */
    private const MOVED_LABELS = [
        'adm-msn' => ['name' => 'MSN admission', 'name_bn' => 'এমএসএন ভর্তি'],
        'adm-mph' => ['name' => 'MPH admission', 'name_bn' => 'এমপিএইচ ভর্তি'],
    ];

    /** Order of the exam groups on the hub, as in the client's category table. */
    private const HUB_GROUPS = ['admission', 'jobs', 'academic', 'licensing'];

    /** Question bank tab: every paper as an exam card, with type, institution, post, year and progress filters. */
    public function hub(Request $request)
    {
        $overview = $this->hubOverview();

        $query = $this->cardQuery();
        $this->applyCardFilters($query, $request);
        $papers = $query->paginate(24)->withQueryString();

        $instCounts = $this->institutionPaperCounts();
        $institutions = QbInstitution::active()->whereIn('id', $instCounts->keys())->orderBy('sort_order')->get()
            ->each(fn ($i) => $i->papers_count = (int) $instCounts[$i->id]);
        $posts = QbPost::active()->withCount(['papers' => fn ($q) => $q->listed()])->having('papers_count', '>', 0)->orderBy('sort_order')->get();
        $years = Paper::listed()->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year');
        $done = $this->donePaperIds($request->user());

        return view('site.qb.hub', compact('papers', 'overview', 'institutions', 'posts', 'years', 'done'));
    }

    /**
     * Hub overview in the same shape as the question bank menu: one card per
     * category in each group, the programme shortcuts, browse counts and
     * totals. Plain arrays (the cache never stores models), kept ten minutes.
     */
    private function hubOverview(): array
    {
        return Cache::remember('qb.hub.overview.v7', 600, function () {
            $papers = DB::table('papers')->where('is_active', true)->get(['id', 'qb_institution_id', 'programme_id', 'year', 'exam_date'])->keyBy('id');
            $questions = DB::table('paper_question as pq')->join('papers', 'papers.id', '=', 'pq.paper_id')->join('questions as q', 'q.id', '=', 'pq.question_id')
                ->where('papers.is_active', true)
                ->select('pq.paper_id', DB::raw("SUM(q.type = 'mcq') as mcq"), DB::raw("SUM(q.type = 'written') as cq"))->groupBy('pq.paper_id')->get()->keyBy('paper_id');
            $institutionIds = QbInstitution::active()->whereIn('id', $this->institutionPaperCounts()->keys())->pluck('id');
            $setters = QbInstitution::whereIn('id', $papers->pluck('qb_institution_id')->filter()->unique())->get(['id', 'name', 'name_bn', 'short_name'])
                ->mapWithKeys(fn ($i) => [$i->id => ['short' => $i->short_name, 'name' => $i->name, 'name_bn' => $i->name_bn]])->all();

            $summary = function (array $ids) use ($papers, $questions): array {
                $rows = $papers->only($ids);
                $years = $rows->pluck('year')->filter()->map(fn ($y) => (int) $y);

                return [
                    'papers' => $rows->count(),
                    'mcq' => (int) $rows->sum(fn ($p) => $questions[$p->id]->mcq ?? 0),
                    'cq' => (int) $rows->sum(fn ($p) => $questions[$p->id]->cq ?? 0),
                    'latest_date' => $rows->pluck('exam_date')->filter()->max(),
                    'latest_year' => $years->max(),
                    'first_year' => $years->min(),
                    // The bodies that set most of these papers, for the "set by" line.
                    'by' => $rows->pluck('qb_institution_id')->filter()->countBy()->sortDesc()->keys()->take(3)->all(),
                ];
            };
            $card = fn (QbCategory $cat) => ['slug' => $cat->slug, 'name' => $cat->name, 'name_bn' => $cat->name_bn] + $summary($cat->paper_ids);

            $tree = $this->categoryTree();
            $groups = [];
            foreach (array_unique(array_merge(self::HUB_GROUPS, array_keys(QbCategory::GROUPS))) as $group) {
                $top = $tree->filter(fn ($c) => $c->group === $group && ! ($c->parent_id && $tree->has($c->parent_id)) && ! in_array($c->slug, self::POST_BASIC_CATEGORIES, true));
                $groups[$group] = $summary($top->pluck('paper_ids')->flatten()->unique()->all()) + [
                    'cards' => $top->map(fn ($c) => $card($c) + ['children' => $c->children->map($card)->values()->all()])->values()->all(),
                ];
            }

            $programmes = [];
            $programmeIds = Programme::whereIn('slug', self::HUB_PROGRAMMES)->pluck('id', 'slug');
            foreach (self::HUB_PROGRAMMES as $slug) {
                if ($id = $programmeIds[$slug] ?? null) {
                    // Every category has one home group, so a programme lists only the categories moved to it:
                    // Post Basic gets the three admission ones; MSN / MPH shows its own papers and no repeated rows.
                    $moved = $slug === 'post-basic' ? collect(self::POST_BASIC_CATEGORIES)->map(fn ($s) => $tree->firstWhere('slug', $s))->filter() : collect();
                    $ids = $moved->isNotEmpty() ? $moved->pluck('paper_ids')->flatten()->unique()->all() : $papers->where('programme_id', $id)->keys()->all();
                    $cats = $moved->map(fn ($c) => ['slug' => $c->slug, 'papers' => $c->papers_total] + (self::MOVED_LABELS[$c->slug] ?? ['name' => $c->name, 'name_bn' => $c->name_bn]))->values()->all();
                    $programmes[$slug] = ['id' => $id, 'cats' => $cats] + $summary($ids);
                }
            }

            $subjects = DB::table('questions')->where('is_active', true)->whereNotNull('subject_id')
                ->selectRaw('COUNT(DISTINCT subject_id) as subjects, COUNT(*) as questions')->first();
            // Totals count each question once, even when it appeared in several papers.
            $distinct = DB::table('paper_question as pq')->join('papers', 'papers.id', '=', 'pq.paper_id')->join('questions as q', 'q.id', '=', 'pq.question_id')
                ->where('papers.is_active', true)
                ->selectRaw("COUNT(DISTINCT CASE WHEN q.type = 'mcq' THEN q.id END) as mcq, COUNT(DISTINCT CASE WHEN q.type = 'written' THEN q.id END) as cq")->first();

            return [
                'totals' => ['papers' => $papers->count(), 'mcq' => (int) $distinct->mcq, 'cq' => (int) $distinct->cq, 'institutions' => $institutionIds->count()],
                'groups' => $groups,
                'programmes' => $programmes,
                'setters' => $setters,
                'browse' => [
                    'institutions' => $institutionIds->count(),
                    'posts' => QbPost::active()->whereIn('id', $this->questionCountsBy('post')->keys())->count(),
                    'subjects' => (int) $subjects->subjects,
                    'subject_questions' => (int) $subjects->questions,
                    'chapters' => SyllabusChapter::active()->count(),
                ],
            ];
        });
    }

    /** One institution or one post: its papers as exam cards with type, progress and year filters. */
    public function browse(Request $request, string $slug, string $kind)
    {
        $owner = $kind === 'post'
            ? QbPost::active()->where('slug', $slug)->firstOrFail()
            : QbInstitution::active()->where('slug', $slug)->firstOrFail();
        $query = $this->cardQuery();
        if ($kind === 'post') {
            $query->whereHas('posts', fn ($q) => $q->where('qb_posts.id', $owner->id));
        } else {
            $query->where(fn ($w) => $w->where('qb_institution_id', $owner->id)->orWhere('examining_institution_id', $owner->id));
        }
        $years = (clone $query)->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year');
        $this->applyCardFilters($query, $request);
        $papers = $query->paginate(30)->withQueryString();
        $done = $this->donePaperIds($request->user());
        $back = $kind === 'post' ? route('qb.posts') : route('qb.institutions');
        $postSummary = $kind === 'post' ? $this->postSummary($owner) : null;

        return view('site.qb.browse', compact('owner', 'kind', 'papers', 'years', 'done', 'back', 'postSummary'));
    }

    /** Prepared model tests as cards: questions, time, marks, participants and status. */
    public function models(Request $request)
    {
        $marks = DB::table('exam_question')->join('questions', 'questions.id', '=', 'exam_question.question_id')
            ->whereColumn('exam_question.exam_id', 'exams.id')->selectRaw('COALESCE(SUM(COALESCE(exam_question.marks, questions.marks)), 0)');
        $tests = Exam::listed()->where('category', 'model_test')->whereHas('questions')
            ->withCount(['questions', 'attempts' => fn ($q) => $q->where('status', '!=', 'in_progress')])
            ->addSelect(['marks_total' => $marks])
            ->when(trim((string) $request->get('q')), fn ($q, $s) => $q->where('title', 'like', '%'.addcslashes($s, '%_\\').'%'))
            ->orderByDesc('is_featured')->latest()->paginate(24)->withQueryString();

        return view('site.qb.models', compact('tests'));
    }

    private function cardQuery()
    {
        return Paper::listed()->with('institution:id,name,name_bn,short_name')->withCount([
            'questions as mcq_count' => fn ($q) => $q->where('questions.type', 'mcq'),
            'questions as cq_count' => fn ($q) => $q->where('questions.type', 'written'),
        ]);
    }

    private function applyCardFilters($query, Request $request): void
    {
        if (($type = $request->get('type')) && isset(Paper::TYPES[$type])) {
            $query->where('paper_type', $type);
        }
        $insts = array_filter((array) $request->get('inst', []), 'is_string');
        if ($insts) {
            $ids = QbInstitution::whereIn('slug', $insts)->pluck('id');
            $query->where(fn ($w) => $w->whereIn('qb_institution_id', $ids)->orWhereIn('examining_institution_id', $ids));
        }
        $postSlugs = array_filter((array) $request->get('post', []), 'is_string');
        if ($postSlugs) {
            $query->whereHas('posts', fn ($q) => $q->whereIn('qb_posts.slug', $postSlugs));
        }
        $years = array_filter(array_map('intval', (array) $request->get('year', [])));
        if ($years) {
            $query->whereIn('year', $years);
        }
        $progress = $request->get('progress');
        if (in_array($progress, ['done', 'todo'], true) && $request->user()) {
            $done = $this->donePaperIds($request->user());
            $progress === 'done' ? $query->whereIn('id', $done ?: [0]) : $query->whereNotIn('id', $done);
        }
        if ($q = trim((string) $request->get('q'))) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('title_en', 'like', $like));
        }
        $request->get('sort') === 'oldest'
            ? $query->orderByRaw('exam_date IS NULL')->orderBy('exam_date')
            : $query->orderByRaw('exam_date IS NULL')->orderByDesc('exam_date')->orderByDesc('year');
    }

    /** Papers this learner has practised or sat as an exam. */
    private function donePaperIds($user): array
    {
        if (! $user) {
            return [];
        }
        $practised = DB::table('paper_question')->join('qb_practice_answers', 'qb_practice_answers.question_id', '=', 'paper_question.question_id')
            ->where('qb_practice_answers.user_id', $user->id)->distinct()->pluck('paper_question.paper_id');
        $sat = DB::table('papers')->join('exam_attempts', 'exam_attempts.exam_id', '=', 'papers.exam_id')
            ->where('exam_attempts.user_id', $user->id)->distinct()->pluck('papers.id');

        return $practised->merge($sat)->unique()->values()->all();
    }

    /** Paper, MCQ and written question counts per institution or post, for the browse cards. */
    private function questionCountsBy(string $kind): Collection
    {
        $base = $kind === 'post'
            ? DB::table('paper_qb_post as o')->join('papers', 'papers.id', '=', 'o.paper_id')->select('o.qb_post_id as owner')
            : DB::table('papers')->whereNotNull('papers.qb_institution_id')->select('papers.qb_institution_id as owner');
        $base->where('papers.is_active', true);
        $papers = (clone $base)->addSelect(DB::raw('COUNT(DISTINCT papers.id) as n'))->groupBy('owner')->pluck('n', 'owner');
        $questions = (clone $base)->join('paper_question as pq', 'pq.paper_id', '=', 'papers.id')->join('questions as q', 'q.id', '=', 'pq.question_id')
            ->addSelect(DB::raw("SUM(q.type = 'mcq') as mcq"), DB::raw("SUM(q.type = 'written') as cq"))->groupBy('owner')->get()->keyBy('owner');

        return $papers->map(fn ($n, $owner) => ['papers' => (int) $n, 'mcq' => (int) ($questions[$owner]->mcq ?? 0), 'cq' => (int) ($questions[$owner]->cq ?? 0)]);
    }

    public function papers(Request $request)
    {
        $query = Paper::listed()->with(['institution', 'examiner', 'programme', 'year', 'subject', 'categories:id,name,name_bn,slug,group'])->withCount('questions');
        $tree = $this->categoryTree();

        $group = isset(QbCategory::GROUPS[$request->get('group')]) ? (string) $request->get('group') : null;
        if ($group) {
            $query->whereHas('categories', fn ($q) => $q->where('qb_categories.group', $group));
        }
        $category = $request->filled('category') ? $tree->firstWhere('slug', (string) $request->get('category')) : null;
        if ($category) {
            $query->whereHas('categories', fn ($q) => $q->whereIn('qb_categories.id', $category->familyIds()));
        }
        $institution = $request->filled('institution') ? QbInstitution::where('slug', $request->get('institution'))->first() : null;
        if ($institution) {
            // A college paper is found under the college and under the awarding university.
            $query->where(fn ($w) => $w->where('qb_institution_id', $institution->id)->orWhere('examining_institution_id', $institution->id));
        }
        $post = $request->filled('post') ? QbPost::where('slug', $request->get('post'))->first() : null;
        if ($post) {
            $query->whereHas('posts', fn ($q) => $q->where('qb_posts.id', $post->id));
        }
        $programmeId = (int) $request->get('programme') ?: null;
        $query->when($programmeId, fn ($q) => $q->where('programme_id', $programmeId))
            ->when((int) $request->get('ayear'), fn ($q, $id) => $q->where('academic_year_id', $id))
            ->when($request->filled('session'), fn ($q) => $q->where('session', (string) $request->get('session')))
            ->when((int) $request->get('subject'), fn ($q, $id) => $q->where('subject_id', $id))
            ->when((int) $request->get('year'), fn ($q, $year) => $q->where('year', $year));
        if (($stage = $request->get('stage')) && isset(Paper::STAGES[$stage])) {
            $query->where('stage', $stage);
        }
        if (($type = $request->get('type')) && isset(Paper::TYPES[$type])) {
            $query->where('paper_type', $type);
        }
        $within = ['1m' => 1, '6m' => 6, '1y' => 12, '3y' => 36][(string) $request->get('within')] ?? null;
        if ($within) {
            $query->whereDate('exam_date', '>=', now()->subMonths($within)->toDateString());
        }
        if ($from = $this->dateParam($request, 'date_from')) {
            $query->whereDate('exam_date', '>=', $from);
        }
        if ($to = $this->dateParam($request, 'date_to')) {
            $query->whereDate('exam_date', '<=', $to);
        }
        if ($q = trim((string) $request->get('q'))) {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $instMatch = fn ($i) => $i->where('name', 'like', $like)->orWhere('name_bn', 'like', $like)->orWhere('short_name', 'like', $like);
            $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('title_en', 'like', $like)->orWhere('source_note', 'like', $like)
                ->orWhereHas('institution', $instMatch)->orWhereHas('examiner', $instMatch));
        }
        match ($request->get('sort')) {
            'oldest' => $query->orderBy('exam_date'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('is_featured')->orderByRaw('exam_date IS NULL')->orderByDesc('exam_date')->orderByDesc('year'),
        };
        $papers = $query->paginate(15)->withQueryString();

        $years = Paper::listed()->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year');
        $institutions = QbInstitution::active()->whereIn('id', $this->institutionPaperCounts()->keys())->orderBy('sort_order')->get();
        $posts = QbPost::active()->whereHas('papers', fn ($q) => $q->listed())->orderBy('sort_order')->get();
        $subjects = Subject::whereIn('id', Paper::listed()->whereNotNull('subject_id')->distinct()->pluck('subject_id'))->orderBy('name')->get();
        $stages = Paper::listed()->whereNotNull('stage')->distinct()->pluck('stage')->filter(fn ($s) => isset(Paper::STAGES[$s]));
        $programmes = Programme::whereIn('id', Paper::listed()->whereNotNull('programme_id')->distinct()->pluck('programme_id'))->orderBy('sort_order')->get();
        // Year/semester and session only make sense inside one programme, so they appear once it is chosen.
        $academicYears = $programmeId
            ? AcademicYear::where('programme_id', $programmeId)->whereIn('id', Paper::listed()->where('programme_id', $programmeId)->whereNotNull('academic_year_id')->distinct()->pluck('academic_year_id'))->orderBy('sort_order')->get()
            : collect();
        $sessions = $programmeId ? Paper::listed()->where('programme_id', $programmeId)->whereNotNull('session')->distinct()->orderByDesc('session')->pluck('session') : collect();
        $groups = $this->categoryOptions($tree);

        $children = $category ? $category->children->filter(fn ($c) => $c->papers_total > 0)->values() : collect();
        $parentCategory = $category?->parent_id ? $tree->get($category->parent_id) : null;
        $stageCounts = $category
            ? Paper::listed()->whereHas('categories', fn ($q) => $q->whereIn('qb_categories.id', $category->familyIds()))->whereNotNull('stage')
                ->select('stage', DB::raw('COUNT(*) as n'))->groupBy('stage')->pluck('n', 'stage')->filter(fn ($n, $s) => isset(Paper::STAGES[$s]))
            : collect();
        $postSummary = $post ? $this->postSummary($post) : null;
        $groupCounts = DB::table('paper_qb_category')->join('papers', 'papers.id', '=', 'paper_qb_category.paper_id')
            ->join('qb_categories', 'qb_categories.id', '=', 'paper_qb_category.qb_category_id')->where('papers.is_active', true)
            ->select('qb_categories.group', DB::raw('COUNT(DISTINCT papers.id) as n'))->groupBy('qb_categories.group')->pluck('n', 'group');
        $sideGroup = $group ?? $category?->group;
        $activeFilters = collect(['institution', 'post', 'programme', 'ayear', 'session', 'stage', 'year', 'type', 'date_from', 'date_to'])
            ->filter(fn ($k) => $request->filled($k))->count();
        $drill = $this->drillRows($request, $programmeId, $category, $institution?->id, $post?->id);

        return view('site.qb.papers', compact('papers', 'years', 'institutions', 'posts', 'subjects', 'stages', 'programmes', 'academicYears', 'sessions',
            'groups', 'category', 'parentCategory', 'institution', 'post', 'children', 'stageCounts', 'postSummary', 'activeFilters', 'group', 'groupCounts', 'sideGroup', 'drill'));
    }

    /** Next steps offered on a filtered papers list, per exam group, as in the client's category table. */
    private const DRILL_LEVELS = [
        'admission' => ['institution', 'year', 'session'],
        'jobs' => ['institution', 'post', 'year', 'type'],
        'academic' => ['ayear', 'subject', 'institution', 'session'],
        'licensing' => ['subject', 'type'],
    ];

    /**
     * Drill-down rows for a category (its group's chain) or a programme (the academic chain),
     * each value with paper counts under the levels already picked. A level without data is
     * left out, so an annual course never shows a semester row and nothing is invented.
     */
    private function drillRows(Request $request, ?int $programmeId, ?QbCategory $category, ?int $institutionId, ?int $postId): array
    {
        if (! $category && ! $programmeId) {
            return [];
        }
        $group = $category?->group ?? 'academic';
        $type = $request->get('type');
        $picked = [
            'ayear' => (int) $request->get('ayear') ?: null,
            'subject' => (int) $request->get('subject') ?: null,
            'institution' => $institutionId,
            'session' => $request->filled('session') ? (string) $request->get('session') : null,
            'year' => (int) $request->get('year') ?: null,
            'post' => $postId,
            'type' => is_string($type) && isset(Paper::TYPES[$type]) ? $type : null,
        ];
        $scope = $category?->paper_ids;
        $base = fn (string $skip) => DB::table('papers')->where('papers.is_active', true)
            ->when($programmeId, fn ($q) => $q->where('papers.programme_id', $programmeId))
            ->when($scope !== null, fn ($q) => $q->whereIn('papers.id', $scope ?: [0]))
            ->when($skip !== 'ayear' && $picked['ayear'], fn ($q) => $q->where('papers.academic_year_id', $picked['ayear']))
            ->when($skip !== 'subject' && $picked['subject'], fn ($q) => $q->where('papers.subject_id', $picked['subject']))
            ->when($skip !== 'institution' && $picked['institution'], fn ($q) => $q->where(fn ($w) => $w->where('papers.qb_institution_id', $picked['institution'])->orWhere('papers.examining_institution_id', $picked['institution'])))
            ->when($skip !== 'session' && $picked['session'], fn ($q) => $q->where('papers.session', $picked['session']))
            ->when($skip !== 'year' && $picked['year'], fn ($q) => $q->where('papers.year', $picked['year']))
            ->when($skip !== 'type' && $picked['type'], fn ($q) => $q->where('papers.paper_type', $picked['type']))
            ->when($skip !== 'post' && $picked['post'], fn ($q) => $q->whereExists(fn ($e) => $e->from('paper_qb_post')
                ->whereColumn('paper_qb_post.paper_id', 'papers.id')->where('paper_qb_post.qb_post_id', $picked['post'])));
        $count = fn (string $skip, string $column) => $base($skip)->whereNotNull(DB::raw($column))
            ->select(DB::raw("$column as v"), DB::raw('COUNT(DISTINCT papers.id) as n'))->groupBy(DB::raw($column))->pluck('n', 'v');

        $rows = [];
        foreach (self::DRILL_LEVELS[$group] ?? [] as $level) {
            [$title, $items] = $this->drillLevel($level, $group, $count, $base);
            if ($items->isNotEmpty()) {
                $rows[] = ['key' => $level, 'title' => $title, 'items' => $items->map(fn ($i) => ['value' => (string) $i[0], 'label' => $i[1], 'n' => (int) $i[2]])->values()];
            }
        }

        return $rows;
    }

    /** One drill level: its heading and [value, label, paper count] items. */
    private function drillLevel(string $level, string $group, \Closure $count, \Closure $base): array
    {
        switch ($level) {
            case 'ayear':
                $n = $count('ayear', 'papers.academic_year_id');
                $list = AcademicYear::whereIn('id', $n->keys())->orderBy('sort_order')->get(['id', 'name']);
                $semester = $list->contains(fn ($y) => Str::contains(Str::lower($y->name), ['semester', 'সেমিস্টার']));

                return [$semester ? __('Semester') : __('Year of study'), $list->map(fn ($y) => [$y->id, __($y->name), $n[$y->id]])];
            case 'subject':
                $n = $count('subject', 'papers.subject_id');

                return [__('Subject'), Subject::whereIn('id', $n->keys())->orderBy('name')->get(['id', 'name', 'name_bn'])->map(fn ($s) => [$s->id, $s->label(), $n[$s->id]])];
            case 'institution':
                // Academic papers name the college that held the exam; admission and recruitment name the setting body.
                $college = $group === 'academic';
                $n = $count('institution', $college ? 'COALESCE(papers.examining_institution_id, papers.qb_institution_id)' : 'COALESCE(papers.qb_institution_id, papers.examining_institution_id)');

                return [$college ? __('College / institution') : __('Institution'), QbInstitution::whereIn('id', $n->keys())->orderBy('sort_order')
                    ->get(['id', 'slug', 'name', 'name_bn', 'short_name'])->map(fn ($i) => [$i->slug, $i->short_name ?: $i->label(), $n[$i->id]])];
            case 'post':
                $n = $base('post')->join('paper_qb_post', 'paper_qb_post.paper_id', '=', 'papers.id')
                    ->select('paper_qb_post.qb_post_id as v', DB::raw('COUNT(DISTINCT papers.id) as n'))->groupBy('paper_qb_post.qb_post_id')->pluck('n', 'v');

                return [__('Job post'), QbPost::whereIn('id', $n->keys())->orderBy('sort_order')->get(['id', 'slug', 'name', 'name_bn'])->map(fn ($p) => [$p->slug, $p->label(), $n[$p->id]])];
            case 'year':
                return [__('Exam year'), $count('year', 'papers.year')->sortKeysDesc()->map(fn ($c, $y) => [$y, num($y), $c])->values()];
            case 'session':
                return [__('Session'), $count('session', 'papers.session')->sortKeysDesc()->map(fn ($c, $s) => [$s, (string) $s, $c])->values()];
            case 'type':
                $n = $count('type', 'papers.paper_type');

                return [__('Question type'), collect(Paper::TYPES)->filter(fn ($l, $k) => isset($n[$k]))->map(fn ($l, $k) => [$k, __($l), $n[$k]])->values()];
        }

        return ['', collect()];
    }

    public function paper(Request $request, string $slug)
    {
        $paper = Paper::listed()->where('slug', $slug)
            ->with(['institution', 'examiner', 'programme', 'year', 'subject', 'categories', 'posts',
                'questions' => fn ($q) => $q->with('subject')])->firstOrFail();

        $user = $request->user();
        if ($error = $paper->accessError($user)) {
            if ($error === 'login') {
                return redirect()->guest(route('login'))->with('status', __('Please sign in to open this paper.'));
            }

            return view('site.qb.locked', compact('paper', 'error'));
        }
        $paper->increment('view_count');

        $qIds = $paper->questions->pluck('id');
        $bookmarks = $user ? DB::table('qb_bookmarks')->where('user_id', $user->id)->whereIn('question_id', $qIds)->pluck('question_id')->all() : [];
        $reads = $user ? DB::table('qb_reads')->where('user_id', $user->id)->whereIn('question_id', $qIds)->pluck('question_id')->all() : [];

        // Other papers each question appeared in (source exams), excluding this paper.
        $sources = Paper::listed()->join('paper_question', 'paper_question.paper_id', '=', 'papers.id')
            ->whereIn('paper_question.question_id', $qIds)->where('papers.id', '!=', $paper->id)
            ->with('institution:id,name,name_bn,short_name')
            ->orderByDesc('papers.year')->orderByDesc('papers.exam_date')
            ->get(['paper_question.question_id', 'papers.id', 'papers.slug', 'papers.title_en', 'papers.title', 'papers.year', 'papers.stage', 'papers.qb_institution_id'])
            ->groupBy('question_id');

        $related = Paper::listed()->where('id', '!=', $paper->id)
            ->where(function ($w) use ($paper) {
                $w->whereHas('categories', fn ($c) => $c->whereIn('qb_categories.id', $paper->categories->pluck('id')))
                    ->orWhere('qb_institution_id', $paper->qb_institution_id)
                    ->orWhere('subject_id', $paper->subject_id);
            })->withCount('questions')->orderByDesc('exam_date')->limit(6)->get();

        // View options only: the paper keeps its original order unless the learner picks a sort.
        $sort = in_array($request->get('sort'), ['oldest', 'newest', 'repeated'], true) ? $request->get('sort') : null;
        $dupes = $request->boolean('dupes');
        $special = $user && $request->get('only') === 'bookmarked' ? 'bookmarked' : null;
        $list = $paper->questions;
        if ($dupes) {
            $list = $list->unique(fn ($q) => Question::normaliseText($q->question).'|'.json_encode($q->options));
        }
        if ($special) {
            $list = $list->whereIn('id', $bookmarks);
        }
        if ($sort) {
            $years = fn ($q) => ($sources[$q->id] ?? collect())->pluck('year')->push($paper->year)->filter();
            $list = match ($sort) {
                'repeated' => $list->sortByDesc(fn ($q) => ($sources[$q->id] ?? collect())->count()),
                'oldest' => $list->sortBy(fn ($q) => $years($q)->min() ?? PHP_INT_MAX),
                'newest' => $list->sortByDesc(fn ($q) => $years($q)->max() ?? 0),
            };
        }
        $sections = $list->groupBy(fn ($q) => $q->pivot->section ?: __('General'));
        $qStats = $this->questionStats($qIds);
        $canRun = $paper->paper_type !== 'written' && $paper->questions->where('type', 'mcq')->isNotEmpty();
        $answersHidden = ! $paper->answersVisibleTo($user);
        $sectionCounts = $paper->sectionCounts();

        $comments = $paper->comments()->approved()->with('user:id,name,avatar')->latest()->limit(50)->get();
        $likedByMe = $paper->isLikedBy($user);

        $recent = Paper::listed()->where('id', '!=', $paper->id)->whereNotIn('id', $related->pluck('id'))->latest()->limit(6)->get(['id', 'slug', 'title', 'title_en']);
        $typeCounts = ['mcq' => $paper->questions->where('type', 'mcq')->count(), 'written' => $paper->questions->where('type', 'written')->count()];

        return view('site.qb.paper', compact('paper', 'sections', 'bookmarks', 'reads', 'sources', 'related', 'recent', 'typeCounts', 'canRun', 'answersHidden', 'sectionCounts', 'comments', 'likedByMe',
            'sort', 'dupes', 'special', 'qStats'));
    }

    /** Per question: how many learners read it, answered it in practice and got it right (two grouped queries). */
    private function questionStats(Collection $ids): array
    {
        if ($ids->isEmpty()) {
            return [];
        }
        $reads = DB::table('qb_reads')->whereIn('question_id', $ids)->select('question_id', DB::raw('COUNT(*) as n'))->groupBy('question_id')->pluck('n', 'question_id');
        $answers = DB::table('qb_practice_answers')->whereIn('question_id', $ids)
            ->select('question_id', DB::raw('COUNT(*) as n'), DB::raw('SUM(is_correct) as c'))->groupBy('question_id')->get()->keyBy('question_id');

        return $ids->mapWithKeys(fn ($id) => [$id => [
            'reads' => (int) ($reads[$id] ?? 0),
            'answered' => (int) ($answers[$id]->n ?? 0),
            'correct' => (int) ($answers[$id]->c ?? 0),
        ]])->all();
    }

    public function like(Request $request, string $slug)
    {
        $paper = Paper::listed()->where('slug', $slug)->firstOrFail();
        abort_if($paper->accessError($request->user()) !== null, 403);

        $paper->likes()->toggle($request->user()->id);
        $paper->forceFill(['like_count' => $paper->likes()->count()])->saveQuietly();

        return back()->withFragment('qb-engage');
    }

    public function comment(Request $request, string $slug)
    {
        $paper = Paper::listed()->where('slug', $slug)->firstOrFail();
        abort_if($paper->accessError($request->user()) !== null, 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $paper->comments()->create([
            'user_id' => $request->user()->id,
            'body' => trim(strip_tags($data['body'])),
        ]);
        $paper->forceFill(['comment_count' => $paper->comments()->approved()->count()])->saveQuietly();

        return back()->withFragment('qb-comments')->with('status', __('Your comment has been posted.'));
    }

    public function deleteComment(Request $request, string $slug, PaperComment $comment)
    {
        $paper = Paper::listed()->where('slug', $slug)->firstOrFail();
        abort_unless($comment->paper_id === $paper->id, 404);
        abort_unless($request->user()->id === $comment->user_id || $request->user()->isStaff(), 403);

        $comment->delete();
        $paper->forceFill(['comment_count' => $paper->comments()->approved()->count()])->saveQuietly();

        return back()->withFragment('qb-comments');
    }

    /** Exam intro: the paper's original exam rules, shown before the timer starts. */
    public function paperIntro(Request $request, string $slug)
    {
        $paper = Paper::listed()->where('slug', $slug)
            ->with(['institution', 'questions' => fn ($q) => $q->where('questions.type', 'mcq')->where('questions.is_active', true)])->firstOrFail();
        $user = $request->user();
        if (($error = $paper->accessError($user)) === 'login') {
            return redirect()->guest(route('login'))->with('status', __('Please sign in to start this exam.'));
        }
        if ($error) {
            return view('site.qb.locked', compact('paper', 'error'));
        }
        $count = $paper->questions->count();
        if (! $count || $paper->paper_type === 'written') {
            return redirect($paper->url())->with('error', __('This paper has no MCQ questions to run.'));
        }
        $rules = $paper->examRules($count);
        $totalMarks = $paper->questions->sum(fn ($q) => (float) ($q->pivot->marks ?? $q->marks));
        $mine = $user && $paper->exam_id ? ExamAttempt::where('exam_id', $paper->exam_id)->where('user_id', $user->id) : null;
        $used = $mine ? (clone $mine)->where('status', '!=', 'in_progress')->count() : 0;
        $open = $mine ? (clone $mine)->where('status', 'in_progress')->where('deadline_at', '>', now())->first() : null;
        $attemptsLeft = max(0, $rules['max_attempts'] - $used);

        // Merit list for this paper's exam: marks first, then fewer wrong answers, then less time.
        $leaders = $paper->exam_id
            ? ExamAttempt::with('user:id,name,avatar')->where('exam_id', $paper->exam_id)->whereIn('status', ['submitted', 'marked'])
                ->orderByDesc('final_marks')->orderBy('wrong')->orderBy('duration_seconds')->limit(10)->get(['id', 'user_id', 'guest_name', 'final_marks', 'wrong', 'duration_seconds'])
            : collect();
        $sections = $paper->questions->groupBy(fn ($q) => $q->pivot->section ?: __('General'))->map->count();

        $proLocked = ! QbAccess::paperOpen($user, $paper);

        return view('site.qb.exam-intro', compact('paper', 'count', 'rules', 'totalMarks', 'attemptsLeft', 'open', 'leaders', 'sections', 'proLocked'));
    }

    /** Run the paper as a timed MCQ exam with its original time and ranking. */
    public function startPaper(Request $request, string $slug)
    {
        $paper = Paper::listed()->where('slug', $slug)->firstOrFail();
        $user = $request->user();
        if (($error = $paper->accessError($user)) === 'login') {
            return redirect()->guest(route('login'))->with('status', __('Please sign in to start this exam.'));
        }
        if ($error === 'course') {
            return redirect($paper->url())->with('error', __('This paper is for enrolled course students.'));
        }
        if (! QbAccess::paperOpen($user, $paper)) {
            return redirect()->route('qb.paper.intro', $paper->slug)->with('error', __('Timed past-paper exams are part of Smart Vision Pro.'));
        }
        $exam = $paper->examForRun();
        if (! $exam) {
            return redirect($paper->url())->with('error', __('This paper has no MCQ questions to run.'));
        }
        $guest = [];
        if (! $user) {
            $data = $request->validate(['guest_name' => 'nullable|string|max:120', 'guest_phone' => 'nullable|string|max:20']);
            $guest = ['guest_name' => $data['guest_name'] ?? 'Guest', 'guest_phone' => ! empty($data['guest_phone']) ? bd_phone($data['guest_phone']) : null];
        }
        try {
            $attempt = ExamRunner::start($exam, $user, $guest, $request->ip());
        } catch (ValidationException $e) {
            return redirect()->route('qb.paper.intro', $paper->slug)->with('error', collect($e->errors())->flatten()->first());
        }
        if (! $user) {
            session()->push('attempt_codes', $attempt->attempt_code);
        }

        return redirect()->route('exams.take', $attempt->token);
    }

    public function institutions()
    {
        $paperCounts = $this->institutionPaperCounts();
        $counts = $this->questionCountsBy('institution');
        $institutions = QbInstitution::active()->whereIn('id', $paperCounts->keys())->orderBy('sort_order')->get()
            ->each(function ($i) use ($paperCounts, $counts) {
                $i->papers_count = (int) $paperCounts[$i->id];
                $i->mcq_count = $counts[$i->id]['mcq'] ?? 0;
                $i->cq_count = $counts[$i->id]['cq'] ?? 0;
            });

        return view('site.qb.institutions', compact('institutions'));
    }

    public function posts()
    {
        $counts = $this->questionCountsBy('post');
        // The years each post's papers span, from the papers themselves.
        $spans = DB::table('paper_qb_post as o')->join('papers', 'papers.id', '=', 'o.paper_id')->where('papers.is_active', true)->whereNotNull('papers.year')
            ->select('o.qb_post_id', DB::raw('MIN(papers.year) as first'), DB::raw('MAX(papers.year) as last'))->groupBy('o.qb_post_id')->get()->keyBy('qb_post_id');
        $posts = QbPost::active()->whereIn('id', $counts->keys())->orderBy('sort_order')->get()
            ->each(function ($p) use ($counts, $spans) {
                $p->papers_count = $counts[$p->id]['papers'];
                $p->mcq_count = $counts[$p->id]['mcq'];
                $p->cq_count = $counts[$p->id]['cq'];
                $p->first_year = $spans[$p->id]->first ?? null;
                $p->last_year = $spans[$p->id]->last ?? null;
            });

        return view('site.qb.posts', compact('posts'));
    }

    /** Subject cards grouped by programme; subjects shared by every exam come first. */
    public function subjects()
    {
        $rows = DB::table('questions')->where('is_active', true)->whereNotNull('subject_id')
            ->select('subject_id', DB::raw('COUNT(*) as n'), DB::raw("SUM(type='mcq') as mcq"), DB::raw("SUM(type='written') as written"))->groupBy('subject_id')->get();
        $subjects = Subject::with('programme:id,name,short_name,sort_order')->whereIn('id', $rows->pluck('subject_id'))->orderBy('name')->get()->keyBy('id');
        $list = $rows->map(fn ($r) => ['subject' => $subjects->get($r->subject_id), 'total' => (int) $r->n, 'mcq' => (int) $r->mcq, 'written' => (int) $r->written])
            ->filter(fn ($r) => $r['subject'])->sortBy(fn ($r) => $r['subject']->label())->values();
        $grouped = $list->groupBy(fn ($r) => $r['subject']->programme_id ?: 0)
            ->sortBy(fn ($items, $programmeId) => $programmeId ? 1 + ($items->first()['subject']->programme->sort_order ?? 0) : 0)
            ->map(fn ($items, $programmeId) => ['title' => $programmeId ? $items->first()['subject']->programme->name : __('Common subjects'), 'items' => $items]);

        return view('site.qb.subjects', compact('list', 'grouped'));
    }

    /** One subject: topics with counts, MCQ or written, date-stamped GK filter; a repeated question is grouped once with all source exams. */
    public function subject(Request $request, int $id)
    {
        $subject = Subject::findOrFail($id);
        $base = Question::where('subject_id', $id)->where('is_active', true);
        $typeCounts = (clone $base)->select('type', DB::raw('COUNT(*) as n'))->groupBy('type')->pluck('n', 'type');
        $type = in_array($request->get('type'), ['mcq', 'written'], true) ? $request->get('type') : (($typeCounts['mcq'] ?? 0) ? 'mcq' : 'written');
        $topic = trim((string) $request->get('topic')) ?: null;
        $recent = in_array((int) $request->get('recent'), [6, 12], true) ? (int) $request->get('recent') : null;
        $from = $recent ? now()->subMonths($recent)->toDateString() : $this->dateParam($request, 'from');
        $to = $recent ? null : $this->dateParam($request, 'to');
        $dated = (clone $base)->whereNotNull('fact_date')->exists();
        $dupes = $request->boolean('dupes');
        $sort = in_array($request->get('sort'), ['oldest', 'newest', 'repeated'], true) ? $request->get('sort') : null;
        $onlyRepeated = $request->get('only') === 'repeated';

        $query = (clone $base)->where('type', $type)
            ->when($topic, fn ($q) => $q->where('topic', $topic))
            ->when($from, fn ($q) => $q->whereDate('fact_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('fact_date', '<=', $to))
            ->when($onlyRepeated, fn ($q) => $q->whereHas('papers', fn ($p) => $p->where('papers.is_active', true), '>=', 2))
            ->withCount(['papers as source_count' => fn ($q) => $q->where('papers.is_active', true)])
            ->with($this->sourcePapers());
        if ($dupes) {
            // Same wording and options under another record (imported before merging): keep the first one.
            $query->whereIn('id', (clone $base)->where('type', $type)->selectRaw('MIN(id)')->groupBy('question', DB::raw('CAST(options AS CHAR)')));
        }
        $this->sortQuestions($query, $sort);
        if (! $sort) {
            $query->when($from || $to, fn ($q) => $q->orderByDesc('fact_date'))->orderBy('topic');
        }
        $questions = $query->orderBy('id')->paginate(25)->withQueryString();

        $user = $request->user();
        $qIds = $questions->pluck('id');
        $bookmarks = $user ? DB::table('qb_bookmarks')->where('user_id', $user->id)->whereIn('question_id', $qIds)->pluck('question_id')->all() : [];
        $reads = $user ? DB::table('qb_reads')->where('user_id', $user->id)->whereIn('question_id', $qIds)->pluck('question_id')->all() : [];
        $topics = (clone $base)->where('type', $type)->whereNotNull('topic')->select('topic', DB::raw('COUNT(*) as n'))->groupBy('topic')->orderBy('topic')->pluck('n', 'topic');
        $qStats = $this->questionStats($qIds);
        $chapters = $this->chapterTree($subject->id, $topics);
        $topicOrder = $chapters->pluck('topics')->map->keys()->flatten()->values();
        $at = $topic !== null ? $topicOrder->search($topic) : false;
        $prevTopic = $at !== false && $at > 0 ? $topicOrder[$at - 1] : null;
        $nextTopic = $at !== false ? $topicOrder->get($at + 1) : $topicOrder->first();

        // Every subject that has questions, for the strip of subject tabs across the top.
        $strip = Subject::whereIn('id', Question::where('is_active', true)->whereNotNull('subject_id')->distinct()->pluck('subject_id'))
            ->where(fn ($q) => $q->whereNull('programme_id')->orWhere('programme_id', $subject->programme_id))->orderBy('name')->get(['id', 'name', 'name_bn', 'programme_id']);

        return view('site.qb.subject', compact('subject', 'questions', 'bookmarks', 'reads', 'topics', 'type', 'typeCounts', 'topic', 'recent', 'from', 'to', 'dated', 'strip',
            'dupes', 'sort', 'onlyRepeated', 'chapters', 'prevTopic', 'nextTopic', 'qStats'));
    }

    /** Source papers for question cards: active ones only, newest first, with the setting body for the chip label. */
    private function sourcePapers(): array
    {
        return ['papers' => fn ($q) => $q->where('papers.is_active', true)
            ->select('papers.id', 'papers.slug', 'papers.title', 'papers.title_en', 'papers.year', 'papers.stage', 'papers.qb_institution_id')
            ->orderByDesc('papers.year')->with('institution:id,name,name_bn,short_name')];
    }

    /** Oldest or newest by the year a question was first or last set, or most repeated by source paper count. */
    private function sortQuestions($query, ?string $sort): void
    {
        $seen = fn (string $agg) => DB::table('paper_question as sp')->join('papers as s', 's.id', '=', 'sp.paper_id')
            ->whereColumn('sp.question_id', 'questions.id')->where('s.is_active', true)
            ->selectRaw("$agg(COALESCE(s.year, YEAR(s.exam_date)))");
        match ($sort) {
            'oldest' => $query->addSelect(['first_seen' => $seen('MIN')])->orderByRaw('first_seen IS NULL')->orderBy('first_seen'),
            'newest' => $query->addSelect(['last_seen' => $seen('MAX')])->orderByRaw('last_seen IS NULL')->orderByDesc('last_seen'),
            'repeated' => $query->orderByDesc('source_count'),
            default => null,
        };
    }

    /**
     * A subject's topics under its syllabus chapters, in chapter order. Topics no chapter lists
     * fall under "Other topics" (or stand alone when the subject has no chapters yet); chapters
     * without questions are left out.
     */
    private function chapterTree(int $subjectId, Collection $topics): Collection
    {
        $chapters = SyllabusChapter::active()->where('subject_id', $subjectId)->ordered()->get(['id', 'title', 'title_bn', 'topics']);
        $out = collect();
        $used = [];
        foreach ($chapters as $chapter) {
            $list = collect($chapter->topics ?? [])->map(fn ($t) => trim((string) $t))->filter()->unique()
                ->filter(fn ($t) => isset($topics[$t]))->mapWithKeys(fn ($t) => [$t => (int) $topics[$t]]);
            $used = array_merge($used, $list->keys()->all());
            if ($list->isNotEmpty()) {
                $out->push(['title' => $chapter->label(), 'topics' => $list, 'total' => $list->sum()]);
            }
        }
        $rest = $topics->except($used)->map(fn ($n) => (int) $n);
        if ($rest->isNotEmpty()) {
            $out->push(['title' => $out->isEmpty() ? null : __('Other topics'), 'topics' => $rest, 'total' => $rest->sum()]);
        }

        return $out;
    }

    /** GK and current affairs: the general knowledge subjects' questions, newest facts first, with search and date filters. */
    public function gk(Request $request)
    {
        $subjectIds = Subject::where('name', 'like', '%General Knowledge%')->orWhere('name_bn', 'like', '%সাধারণ জ্ঞান%')->pluck('id');
        $base = Question::whereIn('subject_id', $subjectIds ?: [0])->where('is_active', true);
        $type = in_array($request->get('type'), ['mcq', 'written'], true) ? $request->get('type') : null;
        $recent = in_array((int) $request->get('recent'), [1, 6, 12], true) ? (int) $request->get('recent') : null;
        $topic = trim((string) $request->get('topic')) ?: null;
        $q = trim((string) $request->get('q'));

        $questions = (clone $base)
            ->when($type, fn ($w) => $w->where('type', $type))
            ->when($topic, fn ($w) => $w->where('topic', $topic))
            ->when($recent, fn ($w) => $w->whereDate('fact_date', '>=', now()->subMonths($recent)->toDateString()))
            ->when($q !== '', fn ($w) => $w->where('question', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->with($this->sourcePapers())
            ->orderByRaw('fact_date IS NULL')->orderByDesc('fact_date')->orderByDesc('id')->paginate(25)->withQueryString();
        $topics = (clone $base)->whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic');
        $user = $request->user();
        $qIds = $questions->pluck('id');
        $bookmarks = $user ? DB::table('qb_bookmarks')->where('user_id', $user->id)->whereIn('question_id', $qIds)->pluck('question_id')->all() : [];
        $reads = $user ? DB::table('qb_reads')->where('user_id', $user->id)->whereIn('question_id', $qIds)->pluck('question_id')->all() : [];
        $practiceSubject = (clone $base)->where('type', 'mcq')->value('subject_id');

        return view('site.qb.gk', compact('questions', 'topics', 'type', 'recent', 'topic', 'q', 'bookmarks', 'reads', 'practiceSubject'));
    }

    /** Fast Practice picker: subjects and topics, no timer. */
    public function fast(Request $request)
    {
        $rows = DB::table('questions')->where('is_active', true)->where('type', 'mcq')->whereNotNull('subject_id')
            ->select('subject_id', 'topic', DB::raw('COUNT(*) as n'))->groupBy('subject_id', 'topic')->get();
        $subjects = Subject::with('programme:id,name,short_name,sort_order')->whereIn('id', $rows->pluck('subject_id')->unique())->orderBy('name')->get()->keyBy('id');
        $tree = [];
        foreach ($rows as $r) {
            if (! $subjects->get($r->subject_id)) {
                continue;
            }
            $tree[$r->subject_id]['subject'] = $subjects->get($r->subject_id);
            $tree[$r->subject_id]['total'] = ($tree[$r->subject_id]['total'] ?? 0) + $r->n;
            $tree[$r->subject_id]['topics'][$r->topic ?: __('General')] = $r->n;
        }
        usort($tree, fn ($a, $b) => strcmp($a['subject']->label(), $b['subject']->label()));

        // How many of each subject's and topic's MCQs this learner has already answered in practice.
        $done = [];
        if ($user = $request->user()) {
            $rows = DB::table('qb_practice_answers as a')->join('questions as q', 'q.id', '=', 'a.question_id')
                ->where('a.user_id', $user->id)->where('q.type', 'mcq')->where('q.is_active', true)->whereNotNull('q.subject_id')
                ->select('q.subject_id', 'q.topic', DB::raw('COUNT(DISTINCT q.id) as n'))->groupBy('q.subject_id', 'q.topic')->get();
            foreach ($rows as $r) {
                $done[$r->subject_id]['total'] = ($done[$r->subject_id]['total'] ?? 0) + $r->n;
                $done[$r->subject_id]['topics'][$r->topic ?: __('General')] = $r->n;
            }
        }
        $current = collect($tree)->first(fn ($r) => $r['subject']->id === (int) $request->get('subject'));
        // Same-named subjects in different programmes sit under their own programme heading; common subjects first.
        $groups = collect($tree)->groupBy(fn ($r) => $r['subject']->programme_id ?: 0)
            ->sortBy(fn ($items, $programmeId) => $programmeId ? 1 + ($items->first()['subject']->programme->sort_order ?? 0) : 0)
            ->map(fn ($items, $programmeId) => ['title' => $programmeId ? $items->first()['subject']->programme->name : __('Common subjects'), 'items' => $items->values()]);

        return view('site.qb.fast', compact('tree', 'done', 'current', 'groups'));
    }

    /** Fast Practice run: questions for a subject/topic (or one paper in order), immediate feedback, resume from unanswered. */
    public function fastRun(Request $request)
    {
        if ($request->filled('paper')) {
            return $this->paperPractice($request, (string) $request->get('paper'));
        }
        if ($request->get('mode') === 'mistakes') {
            return $this->mistakesPractice($request);
        }
        $subjectId = (int) $request->get('subject');
        $topic = $request->get('topic');
        $subject = Subject::findOrFail($subjectId);
        $user = $request->user();

        $base = Question::where('is_active', true)->where('type', 'mcq')->where('subject_id', $subjectId)
            ->when($topic !== null && $topic !== '', fn ($q) => $q->where('topic', $topic))
            ->when(! $user?->isStaff(), fn ($q) => $q->answerable());
        $answered = $user ? DB::table('qb_practice_answers')->where('user_id', $user->id)
            ->whereIn('question_id', (clone $base)->pluck('id'))->pluck('question_id')->all() : [];
        // Resume: unanswered first, then the rest.
        $questions = (clone $base)->orderByRaw('FIELD(id, '.(($answered ?: [0]) ? implode(',', $answered ?: [0]) : '0').') asc')->orderBy('id')->limit(40)->get();
        $total = (clone $base)->count();
        $done = count($answered);

        return view('site.qb.fast-run', compact('subject', 'topic', 'questions', 'total', 'done'));
    }

    /** Untimed practice over one paper's MCQs in their original order. */
    private function paperPractice(Request $request, string $slug)
    {
        $paper = Paper::listed()->where('slug', $slug)->firstOrFail();
        $user = $request->user();
        if (($error = $paper->accessError($user)) === 'login') {
            return redirect()->guest(route('login'))->with('status', __('Please sign in to open this paper.'));
        }
        if ($error) {
            return view('site.qb.locked', compact('paper', 'error'));
        }
        if (! $paper->answersVisibleTo($user)) {
            return redirect($paper->url())->with('error', __('Answers for this paper are not released yet, so practice with feedback is not available.'));
        }
        $questions = $paper->questions()->where('questions.type', 'mcq')->where('questions.is_active', true)->get();
        $total = $questions->count();
        $done = $user ? DB::table('qb_practice_answers')->where('user_id', $user->id)->whereIn('question_id', $questions->pluck('id'))->count() : 0;
        $subject = null;
        $topic = null;

        return view('site.qb.fast-run', compact('paper', 'subject', 'topic', 'questions', 'total', 'done'));
    }

    /** Untimed run over the learner's wrong questions, newest mistake first. */
    private function mistakesPractice(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('login'));
        }
        $ids = $this->mistakeIds($user->id);
        $position = $ids->flip();
        $pool = Question::whereIn('id', $ids)->where('is_active', true)->where('type', 'mcq')
            ->when(! $user->isStaff(), fn ($q) => $q->answerable())->get()
            ->sortBy(fn ($q) => $position[$q->id])->values();
        $questions = $pool->take(40)->values();
        $total = $pool->count();
        $done = 0;
        $subject = null;
        $topic = null;
        $mistakes = true;

        return view('site.qb.fast-run', compact('mistakes', 'subject', 'topic', 'questions', 'total', 'done'));
    }

    /**
     * Questions whose latest answer was wrong, across fast practice and finished exams or mock tests,
     * newest mistake first. A question answered correctly after the mistake drops out.
     */
    private function mistakeIds(int $userId, int $limit = 300): Collection
    {
        $latest = [];
        $practice = DB::table('qb_practice_answers')->where('user_id', $userId)->get(['question_id', 'is_correct', 'updated_at']);
        foreach ($practice as $row) {
            $latest[$row->question_id][$row->is_correct ? 'right' : 'wrong'] = (string) $row->updated_at;
        }
        $answeredAt = 'COALESCE(exam_attempts.submitted_at, attempt_answers.updated_at)';
        $exam = DB::table('attempt_answers')
            ->join('exam_attempts', 'exam_attempts.id', '=', 'attempt_answers.exam_attempt_id')
            ->join('questions', 'questions.id', '=', 'attempt_answers.question_id')
            ->where('exam_attempts.user_id', $userId)->where('exam_attempts.status', '!=', 'in_progress')
            ->where('questions.type', 'mcq')->whereNotNull('attempt_answers.selected_option')->whereNotNull('attempt_answers.is_correct')
            ->groupBy('attempt_answers.question_id')
            ->select('attempt_answers.question_id',
                DB::raw("MAX(CASE WHEN attempt_answers.is_correct = 0 THEN $answeredAt END) as last_wrong"),
                DB::raw("MAX(CASE WHEN attempt_answers.is_correct = 1 THEN $answeredAt END) as last_right"))
            ->get();
        foreach ($exam as $row) {
            foreach (['wrong' => $row->last_wrong, 'right' => $row->last_right] as $kind => $at) {
                if ($at && (string) $at > ($latest[$row->question_id][$kind] ?? '')) {
                    $latest[$row->question_id][$kind] = (string) $at;
                }
            }
        }

        return collect($latest)
            ->filter(fn ($t) => isset($t['wrong']) && $t['wrong'] > ($t['right'] ?? ''))
            ->map(fn ($t) => $t['wrong'])->sortDesc()->keys()->take($limit)->values();
    }

    /** Answers and explanations for one question or a batch, after access and release checks. */
    public function answers(Request $request, ?Question $question = null)
    {
        $data = $request->validate([
            'ids' => 'nullable|string|max:2000',
            'paper' => 'nullable|string|max:255',
        ]);
        $ids = $question ? [$question->id] : collect(explode(',', (string) ($data['ids'] ?? '')))
            ->map(fn ($id) => (int) $id)->filter()->unique()->take(200)->values()->all();
        $paper = ! empty($data['paper']) ? Paper::listed()->where('slug', $data['paper'])->firstOrFail() : null;
        $user = $request->user();

        if ($paper && ! $paper->answersVisibleTo($user)) {
            return response()->json(['message' => __('Answers for this paper are not released yet.')], 403);
        }
        $allowed = Question::answerableIds($ids, $user, $paper);
        if ($question && ! $allowed) {
            return response()->json(['message' => __('The answer to this question is not available yet.')], 403);
        }
        // Without Pro: a paper's first answers are free, the rest come from today's allowance.
        $locked = [];
        if (! QbAccess::isPro($user) && ! ($paper && $paper->is_free)) {
            // Grant in the order the page shows them, so the free answers are the first ones on screen.
            $allowed = array_values(array_intersect($ids, $allowed));
            $taste = $paper ? array_values(array_intersect($allowed, QbAccess::freeInPaper($paper))) : [];
            $rest = array_values(array_diff($allowed, $taste));
            $granted = $user && $rest ? QbAccess::consume($user, $rest) : [];
            $locked = array_values(array_diff($rest, $granted));
            $allowed = array_merge($taste, $granted);
            if ($question && $locked) {
                return response()->json(QbAccess::lockPayload($user), 402);
            }
        }
        $letters = is_bn() ? Question::LETTERS_BN : Question::LETTERS;
        $answers = Question::whereIn('id', $allowed)->get()->map(fn (Question $q) => $this->answerPayload($q, $letters))->values();

        return response()->json(['answers' => $answers] + ($locked ? ['locked_ids' => $locked] + QbAccess::lockPayload($user) : []))
            ->header('Cache-Control', 'private, no-store');
    }

    /** Strings arrive translated so the browser can render them with textContent only. */
    private function answerPayload(Question $q, array $letters): array
    {
        $mcq = $q->isMcq();
        $correct = (int) $q->correct_option;

        return [
            'id' => $q->id,
            'correct' => $mcq ? $correct : null,
            'correct_label' => __('Correct answer'),
            'correct_text' => $mcq ? trim(($letters[$correct] ?? '').'. '.($q->options[$correct] ?? '')) : null,
            'model_label' => __('Model answer'),
            'model_answer' => $mcq ? null : $q->model_answer,
            'guidance_label' => __('How to write the answer'),
            'guidance' => $mcq ? null : $q->answer_guidance,
            'explanation_label' => __('Explanation'),
            'explanation' => $q->explanation,
            'no_explanation' => __('No explanation yet.'),
            'fact_note' => $q->fact_date ? __('Information as of :d', ['d' => local_date($q->fact_date, 'd M Y')]) : null,
            'origin_note' => match ($q->origin) {
                'previous' => null,
                'reconstructed' => __('Reconstructed from memory; wording may differ from the original.'),
                default => __('Model question prepared for practice, not a verified past question.'),
            },
        ];
    }

    /** Record one Fast Practice answer; returns correctness, explanation and the correct option. */
    public function fastAnswer(Request $request, Question $question)
    {
        $data = $request->validate(['selected' => 'required|integer|min:0|max:5']);
        $user = $request->user();
        // Only a paper that really contains this question can lend it its release and free-taste rules.
        $paper = $request->filled('paper') ? Paper::listed()->where('slug', (string) $request->get('paper'))
            ->whereHas('questions', fn ($q) => $q->where('questions.id', $question->id))->first() : null;
        if (! $question->is_active || ! $question->isMcq() || ! Question::answerableIds([$question->id], $user, $paper)) {
            return response()->json(['message' => __('The answer to this question is not available yet.')], 403);
        }
        $free = $paper && ($paper->is_free || in_array($question->id, QbAccess::freeInPaper($paper), true));
        if (! $free && ! QbAccess::isPro($user) && (! $user || ! QbAccess::consume($user, [$question->id]))) {
            return response()->json(QbAccess::lockPayload($user), 402);
        }
        $correct = (int) $data['selected'] === (int) $question->correct_option;
        if ($user) {
            $row = QbPracticeAnswer::firstOrNew(['user_id' => $user->id, 'question_id' => $question->id]);
            $row->selected_option = (int) $data['selected'];
            $row->is_correct = $correct;
            $row->attempts = ($row->attempts ?? 0) + 1;
            $row->correct_count = ($row->correct_count ?? 0) + ($correct ? 1 : 0);
            $row->save();
            DB::table('qb_reads')->updateOrInsert(['user_id' => $user->id, 'question_id' => $question->id], ['created_at' => now()]);
            // Time comes from the page heartbeat (studyPing); counting it here as well would double it.
            QbStudyLog::track($user->id, 0, 1, $correct ? 1 : 0);
            \App\Services\Engagement::questionAnswered($user, $question->id, $correct);
        }

        return response()->json([
            'correct' => $correct,
            'verdict' => $correct ? __('Correct.') : __('Not correct.'),
            'answer' => (int) $question->correct_option,
            'explanation' => $question->explanation,
        ]);
    }

    /**
     * Heartbeat from QB pages while the tab is visible and the learner is active.
     * Credit never exceeds the wall-clock time since the previous ping, so parallel tabs
     * or replayed requests cannot inflate the total.
     */
    public function studyPing(Request $request)
    {
        $data = $request->validate(['seconds' => 'required|integer|min:1|max:120']);
        $user = $request->user();
        $key = 'qb-ping:'.$user->id;
        $now = now()->getTimestamp();
        $last = Cache::get($key);
        $credit = min((int) $data['seconds'], 90, $last ? max(0, $now - (int) $last) : 60);
        Cache::put($key, $now, now()->addHours(2));
        if ($credit > 0) {
            QbStudyLog::track($user->id, $credit);
        }

        return response()->noContent();
    }

    /** Personal QB progress: reading completion and answer accuracy kept as separate measures. */
    public function myProgress(Request $request)
    {
        $user = $request->user();
        $totalQ = Question::where('is_active', true)->where('type', 'mcq')->count();
        $read = DB::table('qb_reads')->where('user_id', $user->id)->count();
        $pa = DB::table('qb_practice_answers')->where('user_id', $user->id);
        $answered = (clone $pa)->count();
        $correct = (clone $pa)->where('is_correct', true)->count();
        $bookmarks = DB::table('qb_bookmarks')->where('user_id', $user->id)->count();
        $mistakes = Question::whereIn('id', $this->mistakeIds($user->id))->where('is_active', true)->count();

        // Per-subject reading vs accuracy.
        $subjects = DB::table('questions')->where('is_active', true)->where('type', 'mcq')->whereNotNull('subject_id')
            ->select('subject_id', DB::raw('COUNT(*) as total'))->groupBy('subject_id')->get()->keyBy('subject_id');
        $readBy = DB::table('qb_reads')->join('questions', 'questions.id', '=', 'qb_reads.question_id')
            ->where('qb_reads.user_id', $user->id)->select('questions.subject_id', DB::raw('COUNT(*) as n'))->groupBy('questions.subject_id')->pluck('n', 'subject_id');
        $accBy = DB::table('qb_practice_answers')->join('questions', 'questions.id', '=', 'qb_practice_answers.question_id')
            ->where('qb_practice_answers.user_id', $user->id)
            ->select('questions.subject_id', DB::raw('COUNT(*) as a'), DB::raw('SUM(qb_practice_answers.is_correct) as c'))->groupBy('questions.subject_id')->get()->keyBy('subject_id');
        $subjNames = Subject::whereIn('id', $subjects->keys())->pluck('name', 'id');
        $rows = $subjects->map(function ($s, $id) use ($subjNames, $readBy, $accBy) {
            $acc = $accBy->get($id);

            return [
                'name' => $subjNames[$id] ?? '', 'total' => $s->total,
                'read_pct' => $s->total ? round(($readBy[$id] ?? 0) / $s->total * 100) : 0,
                'answered' => $acc->a ?? 0, 'accuracy' => ($acc && $acc->a) ? round($acc->c / $acc->a * 100) : null,
            ];
        })->filter(fn ($r) => $r['name'])->sortByDesc('read_pct')->values();

        $recent = DB::table('qb_practice_answers')->join('questions', 'questions.id', '=', 'qb_practice_answers.question_id')
            ->where('qb_practice_answers.user_id', $user->id)->whereNotNull('questions.subject_id')
            ->select('questions.subject_id', DB::raw('MAX(qb_practice_answers.updated_at) as last'))
            ->groupBy('questions.subject_id')->orderByDesc('last')->limit(4)->get()
            ->map(fn ($r) => ['subject' => $subjNames[$r->subject_id] ?? '', 'id' => $r->subject_id, 'last' => Carbon::parse($r->last)])->filter(fn ($r) => $r['subject']);

        // Week starts on Saturday, as in Bangladeshi schools and offices.
        $today = now('Asia/Dhaka');
        $study = DB::table('qb_study_logs')->where('user_id', $user->id)
            ->selectRaw('COALESCE(SUM(seconds), 0) as total, COALESCE(SUM(CASE WHEN day = ? THEN seconds END), 0) as today, COALESCE(SUM(CASE WHEN day >= ? THEN seconds END), 0) as week',
                [$today->toDateString(), $today->copy()->startOfWeek(Carbon::SATURDAY)->toDateString()])
            ->first();
        $practiceDays = QbStudyLog::where('user_id', $user->id)->where('answered', '>', 0)->orderByDesc('day')->limit(5)->get();

        $finished = ExamAttempt::where('user_id', $user->id)->where('status', '!=', 'in_progress');
        $tests = (clone $finished)->selectRaw('COUNT(*) as n, COALESCE(SUM(correct), 0) as c, COALESCE(SUM(attempted), 0) as a')->first();
        $recentAttempts = (clone $finished)->with('exam:id,title,is_practice,result_mode,result_published_at')
            ->latest('submitted_at')->latest('id')->limit(5)->get();
        $openAttempts = ExamAttempt::where('user_id', $user->id)->where('status', 'in_progress')->where('deadline_at', '>', now())
            ->with('exam:id,title,is_practice')->latest('started_at')->limit(5)->get();

        $stats = [
            'reading' => $totalQ ? round($read / $totalQ * 100) : 0, 'read' => $read, 'total' => $totalQ,
            'accuracy' => $answered ? round($correct / $answered * 100) : null, 'answered' => $answered,
            'bookmarks' => $bookmarks, 'mistakes' => $mistakes,
            'tests' => (int) $tests->n, 'test_accuracy' => $tests->a ? round($tests->c / $tests->a * 100) : null,
            'today' => (int) $study->today, 'week' => (int) $study->week, 'study_total' => (int) $study->total,
        ];

        return view('site.qb.progress', compact('stats', 'rows', 'recent', 'recentAttempts', 'openAttempts', 'practiceDays'));
    }

    public function myBookmarks(Request $request)
    {
        $user = $request->user();
        $ids = DB::table('qb_bookmarks')->where('user_id', $user->id)->orderByDesc('created_at')->pluck('question_id');
        $questions = Question::whereIn('id', $ids)->where('is_active', true)->with($this->sourcePapers())->get()->sortBy(fn ($q) => $ids->search($q->id))->values();
        $bookmarks = $ids->all();
        $reads = DB::table('qb_reads')->where('user_id', $user->id)->whereIn('question_id', $ids)->pluck('question_id')->all();

        return view('site.qb.bookmarks', compact('questions', 'bookmarks', 'reads'));
    }

    public function myMistakes(Request $request)
    {
        $user = $request->user();
        $ids = $this->mistakeIds($user->id);
        $position = $ids->flip();
        $questions = Question::whereIn('id', $ids)->where('is_active', true)->with($this->sourcePapers())->get()->sortBy(fn ($q) => $position[$q->id])->values();
        $bookmarks = DB::table('qb_bookmarks')->where('user_id', $user->id)->whereIn('question_id', $ids)->pluck('question_id')->all();
        $reads = DB::table('qb_reads')->where('user_id', $user->id)->whereIn('question_id', $ids)->pluck('question_id')->all();

        return view('site.qb.mistakes', compact('questions', 'bookmarks', 'reads'));
    }

    public function source(Request $request, string $slug)
    {
        $paper = Paper::listed()->where('slug', $slug)->firstOrFail();
        abort_if($paper->accessError($request->user()), 403);
        abort_unless($paper->hasSource(), 404);
        $abs = Uploader::absolute($paper->source_file);
        abort_unless($abs, 404);
        if ($request->boolean('download')) {
            abort_unless($paper->canDownload(), 403);
            if (! QbAccess::paperOpen($request->user(), $paper)) {
                return redirect()->route('exampro.subscribe')->with('error', __('Downloading original papers is part of Smart Vision Pro.'));
            }
            $paper->increment('download_count');

            return response()->download($abs, Str::slug($paper->title_en ?: $paper->slug).'.pdf');
        }

        return response()->file($abs, ['Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function bookmark(Request $request, Question $question)
    {
        $user = $request->user();
        $exists = DB::table('qb_bookmarks')->where('user_id', $user->id)->where('question_id', $question->id)->exists();
        if ($exists) {
            DB::table('qb_bookmarks')->where('user_id', $user->id)->where('question_id', $question->id)->delete();
        } else {
            DB::table('qb_bookmarks')->insert(['user_id' => $user->id, 'question_id' => $question->id, 'created_at' => now()]);
        }

        return $request->expectsJson() ? response()->json(['bookmarked' => ! $exists]) : back();
    }

    public function read(Request $request, Question $question)
    {
        $user = $request->user();
        $read = $request->boolean('read', true);
        if ($read) {
            DB::table('qb_reads')->updateOrInsert(['user_id' => $user->id, 'question_id' => $question->id], ['created_at' => now()]);
        } else {
            DB::table('qb_reads')->where('user_id', $user->id)->where('question_id', $question->id)->delete();
        }

        return $request->expectsJson() ? response()->json(['read' => $read]) : back();
    }

    public function report(Request $request, Question $question)
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(QuestionReport::REASONS))],
            'note' => 'nullable|string|max:1000',
            'paper_id' => 'nullable|exists:papers,id',
        ]);
        QuestionReport::create([
            'question_id' => $question->id, 'paper_id' => $data['paper_id'] ?? null, 'user_id' => $request->user()?->id,
            'reason' => $data['reason'], 'note' => isset($data['note']) ? clean_dashes($data['note']) : null, 'status' => 'open',
        ]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', __('Thank you. Our team will review this question.'));
    }

    /**
     * Every active category with papers_total and paper_ids (listed papers in
     * it and its descendants, each paper counted once) and its children preloaded, from
     * two queries instead of one per category.
     */
    private function categoryTree(): Collection
    {
        $cats = QbCategory::active()->orderBy('sort_order')->orderBy('name')->get();
        $direct = DB::table('paper_qb_category')->join('papers', 'papers.id', '=', 'paper_qb_category.paper_id')
            ->where('papers.is_active', true)->get(['paper_qb_category.qb_category_id as cat', 'paper_qb_category.paper_id as paper'])
            ->groupBy('cat')->map(fn ($rows) => $rows->pluck('paper')->all());
        $childrenOf = $cats->groupBy('parent_id');
        $memo = [];
        $paperIds = function (QbCategory $cat) use (&$paperIds, &$memo, $direct, $childrenOf): array {
            if (! isset($memo[$cat->id])) {
                $ids = $direct->get($cat->id, []);
                foreach ($childrenOf->get($cat->id, collect()) as $child) {
                    $ids = array_merge($ids, $paperIds($child));
                }
                $memo[$cat->id] = array_values(array_unique($ids));
            }

            return $memo[$cat->id];
        };
        foreach ($cats as $cat) {
            $cat->paper_ids = $paperIds($cat);
            $cat->papers_total = count($cat->paper_ids);
            $cat->setRelation('children', $childrenOf->get($cat->id, collect())->values());
        }

        return $cats->keyBy('id');
    }

    /** Category select options per group: top-level categories with papers, each followed by its children with papers. */
    private function categoryOptions(Collection $tree): array
    {
        $out = [];
        foreach (array_keys(QbCategory::GROUPS) as $group) {
            $rows = [];
            foreach ($tree->filter(fn ($c) => $c->group === $group && ! $c->parent_id && $c->papers_total > 0) as $cat) {
                $rows[] = [$cat, 0];
                foreach ($cat->children->filter(fn ($c) => $c->papers_total > 0) as $child) {
                    $rows[] = [$child, 1];
                }
            }
            if ($rows) {
                $out[$group] = $rows;
            }
        }

        return $out;
    }

    /** institution id => listed papers it awarded or examined (a paper counted once per institution). */
    private function institutionPaperCounts(): Collection
    {
        $awarded = DB::table('papers')->where('is_active', true)->whereNotNull('qb_institution_id')->select('qb_institution_id as inst', 'id');
        $examined = DB::table('papers')->where('is_active', true)->whereNotNull('examining_institution_id')->select('examining_institution_id as inst', 'id');

        return DB::query()->fromSub($awarded->union($examined), 'p')->select('inst', DB::raw('COUNT(DISTINCT id) as n'))->groupBy('inst')->pluck('n', 'inst');
    }

    /** Institution x year paper counts for one post, so every institution and year under it is visible at once. */
    private function postSummary(QbPost $post): array
    {
        $papers = Paper::listed()->whereHas('posts', fn ($q) => $q->where('qb_posts.id', $post->id))
            ->with('institution:id,name,name_bn,short_name,slug')->get(['id', 'qb_institution_id', 'year']);
        $years = $papers->pluck('year')->filter()->unique()->sortDesc()->values();
        $rows = $papers->groupBy(fn ($p) => $p->qb_institution_id ?: 0)->map(fn ($items) => [
            'institution' => $items->first()->institution,
            'total' => $items->count(),
            'years' => $items->groupBy('year')->map->count(),
        ])->sortByDesc('total')->values();

        return ['years' => $years, 'rows' => $rows, 'total' => $papers->count()];
    }

    /** A Y-m-d query value, or null when missing or not a real date. */
    private function dateParam(Request $request, string $key): ?string
    {
        $value = (string) $request->get($key);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }
}
