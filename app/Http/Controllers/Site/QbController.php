<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Paper;
use App\Models\QbCategory;
use App\Models\QbInstitution;
use App\Models\QbPost;
use App\Models\QbPracticeAnswer;
use App\Models\QbStudyLog;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\Subject;
use App\Services\ExamRunner;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Question Bank & Practice: paper catalogue, read and solve, navigation and learner actions. */
class QbController extends Controller
{
    public function hub()
    {
        $withPapers = DB::table('paper_qb_category')->join('papers', 'papers.id', '=', 'paper_qb_category.paper_id')
            ->where('papers.is_active', true)->distinct()->pluck('qb_category_id');
        $groups = [];
        foreach (array_keys(QbCategory::GROUPS) as $group) {
            $cats = QbCategory::active()->where('group', $group)->whereNull('parent_id')
                ->with(['children' => fn ($q) => $q->active()])->orderBy('sort_order')->get()
                ->filter(fn ($c) => collect($c->familyIds())->intersect($withPapers)->isNotEmpty())->values();
            if ($cats->isNotEmpty()) {
                $groups[$group] = $cats;
            }
        }
        $stats = [
            'papers' => Paper::listed()->count(),
            'questions' => Question::where('is_active', true)->count(),
            'institutions' => QbInstitution::active()->whereHas('papers', fn ($q) => $q->listed())->count(),
            'tests' => Exam::listed()->where('category', 'model_test')->whereHas('questions')->count(),
        ];
        $featured = Paper::listed()->where('is_featured', true)->with(['institution', 'categories'])->withCount('questions')->latest('exam_date')->limit(6)->get();

        return view('site.qb.hub', compact('groups', 'stats', 'featured'));
    }

    public function papers(Request $request)
    {
        $query = Paper::listed()->with(['institution', 'subject'])->withCount('questions');

        $category = $request->filled('category') ? QbCategory::where('slug', $request->get('category'))->first() : null;
        if ($category) {
            $ids = $category->familyIds();
            $query->whereHas('categories', fn ($q) => $q->whereIn('qb_categories.id', $ids));
        }
        $institution = $request->filled('institution') ? QbInstitution::where('slug', $request->get('institution'))->first() : null;
        if ($institution) {
            $query->where('qb_institution_id', $institution->id);
        }
        $post = $request->filled('post') ? QbPost::where('slug', $request->get('post'))->first() : null;
        if ($post) {
            $query->whereHas('posts', fn ($q) => $q->where('qb_posts.id', $post->id));
        }
        if ($request->filled('subject')) {
            $query->where('subject_id', (int) $request->get('subject'));
        }
        if ($request->filled('year')) {
            $query->where('year', (int) $request->get('year'));
        }
        if (($type = $request->get('type')) && isset(Paper::TYPES[$type])) {
            $query->where('paper_type', $type);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('title_en', 'like', "%$q%")->orWhere('source_note', 'like', "%$q%"));
        }
        match ($request->get('sort')) {
            'oldest' => $query->orderBy('exam_date'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('is_featured')->orderByRaw('exam_date IS NULL')->orderByDesc('exam_date')->orderByDesc('year'),
        };
        $papers = $query->paginate(15)->withQueryString();

        $years = Paper::listed()->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year');
        $institutions = QbInstitution::active()->whereHas('papers', fn ($q) => $q->listed())->orderBy('sort_order')->get();
        $posts = QbPost::active()->whereHas('papers', fn ($q) => $q->listed())->orderBy('sort_order')->get();
        $subjects = Subject::whereIn('id', Paper::listed()->whereNotNull('subject_id')->distinct()->pluck('subject_id'))->orderBy('name')->get();
        $groups = $this->catChips();

        return view('site.qb.papers', compact('papers', 'years', 'institutions', 'posts', 'subjects', 'groups', 'category', 'institution', 'post'));
    }

    public function paper(Request $request, string $slug)
    {
        $paper = Paper::listed()->where('slug', $slug)
            ->with(['institution', 'programme', 'year', 'subject', 'categories', 'posts',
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
        $sources = DB::table('paper_question')->join('papers', 'papers.id', '=', 'paper_question.paper_id')
            ->whereIn('paper_question.question_id', $qIds)->where('papers.is_active', true)->where('papers.id', '!=', $paper->id)
            ->select('paper_question.question_id', 'papers.slug', 'papers.title_en', 'papers.title', 'papers.year')->get()
            ->groupBy('question_id');

        $related = Paper::listed()->where('id', '!=', $paper->id)
            ->where(function ($w) use ($paper) {
                $w->whereHas('categories', fn ($c) => $c->whereIn('qb_categories.id', $paper->categories->pluck('id')))
                    ->orWhere('qb_institution_id', $paper->qb_institution_id)
                    ->orWhere('subject_id', $paper->subject_id);
            })->withCount('questions')->orderByDesc('exam_date')->limit(6)->get();

        $sections = $paper->questions->groupBy(fn ($q) => $q->pivot->section ?: __('General'));
        $canRun = $paper->paper_type !== 'written' && $paper->questions->where('type', 'mcq')->isNotEmpty();

        return view('site.qb.paper', compact('paper', 'sections', 'bookmarks', 'reads', 'sources', 'related', 'canRun'));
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
            return back()->with('error', __('This paper is for enrolled course students.'));
        }
        $exam = $paper->examForRun();
        if (! $exam) {
            return back()->with('error', __('This paper has no MCQ questions to run.'));
        }
        $guest = [];
        if (! $user) {
            $data = $request->validate(['guest_name' => 'nullable|string|max:120', 'guest_phone' => 'nullable|string|max:20']);
            $guest = ['guest_name' => $data['guest_name'] ?? 'Guest', 'guest_phone' => ! empty($data['guest_phone']) ? bd_phone($data['guest_phone']) : null];
        }
        $attempt = ExamRunner::start($exam, $user, $guest, $request->ip());
        if (! $user) {
            session()->push('attempt_codes', $attempt->attempt_code);
        }

        return redirect()->route('exams.take', $attempt->token);
    }

    public function institutions()
    {
        $institutions = QbInstitution::active()->withCount(['papers' => fn ($q) => $q->listed()])
            ->having('papers_count', '>', 0)->orderBy('sort_order')->get()->groupBy('kind');

        return view('site.qb.institutions', compact('institutions'));
    }

    public function posts()
    {
        $posts = QbPost::active()->withCount(['papers' => fn ($q) => $q->listed()])
            ->having('papers_count', '>', 0)->orderBy('sort_order')->get()->groupBy('group');

        return view('site.qb.posts', compact('posts'));
    }

    public function subjects()
    {
        $rows = DB::table('questions')->where('is_active', true)->whereNotNull('subject_id')
            ->select('subject_id', DB::raw('COUNT(*) as n'), DB::raw("SUM(type='mcq') as mcq"))->groupBy('subject_id')->get();
        $subjects = Subject::whereIn('id', $rows->pluck('subject_id'))->orderBy('name')->get()->keyBy('id');
        $list = $rows->map(fn ($r) => ['subject' => $subjects->get($r->subject_id), 'total' => $r->n, 'mcq' => $r->mcq])
            ->filter(fn ($r) => $r['subject'])->sortBy(fn ($r) => $r['subject']->label())->values();

        return view('site.qb.subjects', compact('list'));
    }

    /** One subject: topics, repeated questions grouped once with all source exams. */
    public function subject(Request $request, int $id)
    {
        $subject = Subject::findOrFail($id);
        $questions = Question::where('subject_id', $id)->where('is_active', true)->where('type', 'mcq')
            ->with(['papers' => fn ($q) => $q->where('papers.is_active', true)])->orderBy('topic')->orderBy('id')->paginate(25);
        $user = $request->user();
        $qIds = $questions->pluck('id');
        $bookmarks = $user ? DB::table('qb_bookmarks')->where('user_id', $user->id)->whereIn('question_id', $qIds)->pluck('question_id')->all() : [];
        $reads = $user ? DB::table('qb_reads')->where('user_id', $user->id)->whereIn('question_id', $qIds)->pluck('question_id')->all() : [];
        $topics = Question::where('subject_id', $id)->where('is_active', true)->whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic');

        return view('site.qb.subject', compact('subject', 'questions', 'bookmarks', 'reads', 'topics'));
    }

    /** Fast Practice picker: subjects and topics, no timer. */
    public function fast(Request $request)
    {
        $rows = DB::table('questions')->where('is_active', true)->where('type', 'mcq')->whereNotNull('subject_id')
            ->select('subject_id', 'topic', DB::raw('COUNT(*) as n'))->groupBy('subject_id', 'topic')->get();
        $subjects = Subject::whereIn('id', $rows->pluck('subject_id')->unique())->orderBy('name')->get()->keyBy('id');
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

        return view('site.qb.fast', compact('tree'));
    }

    /** Fast Practice run: questions for a subject/topic, immediate feedback, resume from unanswered. */
    public function fastRun(Request $request)
    {
        $subjectId = (int) $request->get('subject');
        $topic = $request->get('topic');
        $subject = Subject::findOrFail($subjectId);
        $user = $request->user();

        $base = Question::where('is_active', true)->where('type', 'mcq')->where('subject_id', $subjectId)
            ->when($topic !== null && $topic !== '', fn ($q) => $q->where('topic', $topic));
        $answered = $user ? DB::table('qb_practice_answers')->where('user_id', $user->id)
            ->whereIn('question_id', (clone $base)->pluck('id'))->pluck('question_id')->all() : [];
        // Resume: unanswered first, then the rest.
        $questions = (clone $base)->orderByRaw('FIELD(id, '.(($answered ?: [0]) ? implode(',', $answered ?: [0]) : '0').') asc')->orderBy('id')->limit(40)->get();
        $total = (clone $base)->count();
        $done = count($answered);

        return view('site.qb.fast-run', compact('subject', 'topic', 'questions', 'total', 'done'));
    }

    /** Record one Fast Practice answer; returns correctness, explanation and the correct option. */
    public function fastAnswer(Request $request, Question $question)
    {
        $data = $request->validate(['selected' => 'required|integer|min:0|max:5']);
        $correct = (int) $data['selected'] === (int) $question->correct_option;
        $user = $request->user();
        if ($user) {
            $row = QbPracticeAnswer::firstOrNew(['user_id' => $user->id, 'question_id' => $question->id]);
            $row->selected_option = (int) $data['selected'];
            $row->is_correct = $correct;
            $row->attempts = ($row->attempts ?? 0) + 1;
            $row->correct_count = ($row->correct_count ?? 0) + ($correct ? 1 : 0);
            $row->save();
            DB::table('qb_reads')->updateOrInsert(['user_id' => $user->id, 'question_id' => $question->id], ['created_at' => now()]);
            QbStudyLog::track($user->id, 20, 1, $correct ? 1 : 0);
        }

        return response()->json([
            'correct' => $correct,
            'answer' => (int) $question->correct_option,
            'explanation' => $question->explanation,
        ]);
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
        $mistakes = (clone $pa)->where('is_correct', false)->count();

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
            ->map(fn ($r) => ['subject' => $subjNames[$r->subject_id] ?? '', 'id' => $r->subject_id])->filter(fn ($r) => $r['subject']);

        $stats = [
            'reading' => $totalQ ? round($read / $totalQ * 100) : 0, 'read' => $read, 'total' => $totalQ,
            'accuracy' => $answered ? round($correct / $answered * 100) : null, 'answered' => $answered,
            'bookmarks' => $bookmarks, 'mistakes' => $mistakes,
        ];

        return view('site.qb.progress', compact('stats', 'rows', 'recent'));
    }

    public function myBookmarks(Request $request)
    {
        $user = $request->user();
        $ids = DB::table('qb_bookmarks')->where('user_id', $user->id)->orderByDesc('created_at')->pluck('question_id');
        $questions = Question::whereIn('id', $ids)->where('is_active', true)->with(['papers' => fn ($q) => $q->where('papers.is_active', true)])->get()->sortBy(fn ($q) => $ids->search($q->id))->values();
        $bookmarks = $ids->all();
        $reads = DB::table('qb_reads')->where('user_id', $user->id)->whereIn('question_id', $ids)->pluck('question_id')->all();

        return view('site.qb.bookmarks', compact('questions', 'bookmarks', 'reads'));
    }

    public function myMistakes(Request $request)
    {
        $user = $request->user();
        $ids = DB::table('qb_practice_answers')->where('user_id', $user->id)->where('is_correct', false)->orderByDesc('updated_at')->pluck('question_id');
        $questions = Question::whereIn('id', $ids)->where('is_active', true)->with(['papers' => fn ($q) => $q->where('papers.is_active', true)])->get()->sortBy(fn ($q) => $ids->search($q->id))->values();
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

    private function catChips()
    {
        $withPapers = DB::table('paper_qb_category')->join('papers', 'papers.id', '=', 'paper_qb_category.paper_id')
            ->where('papers.is_active', true)->distinct()->pluck('qb_category_id');
        $out = [];
        foreach (array_keys(QbCategory::GROUPS) as $group) {
            $cats = QbCategory::active()->where('group', $group)->whereNull('parent_id')->orderBy('sort_order')->get()
                ->filter(fn ($c) => collect($c->familyIds())->intersect($withPapers)->isNotEmpty())->values();
            if ($cats->isNotEmpty()) {
                $out[$group] = $cats;
            }
        }

        return $out;
    }
}
