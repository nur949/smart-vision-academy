<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EqbBasketItem;
use App\Models\EqbPaper;
use App\Models\QbCategory;
use App\Models\QbInstitution;
use App\Models\QbPost;
use App\Models\Question;
use App\Models\Subject;
use App\Services\Eqb;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * E-Question Builder: pick questions from the bank into a basket, build a question paper from it,
 * print it or save it as PDF through the browser, and keep the papers under My papers.
 */
class EqbController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware(function (Request $request, \Closure $next) {
            abort_unless(Eqb::enabled(), 404);

            return $next($request);
        })];
    }

    /** Builder: filter the bank and add questions to the basket. */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'subject' => 'nullable|integer',
            'category' => 'nullable|integer',
            'institution' => 'nullable|integer',
            'post' => 'nullable|integer',
            'type' => 'nullable|in:mcq,written',
            'q' => 'nullable|string|max:120',
        ]);
        $user = $request->user();

        $query = Question::where('is_active', true)->with('subject:id,name,name_bn');
        $query->when($filters['subject'] ?? null, fn ($w, $id) => $w->where('subject_id', $id))
            ->when($filters['type'] ?? null, fn ($w, $type) => $w->where('type', $type));
        if ($id = $filters['category'] ?? null) {
            $category = QbCategory::active()->find($id);
            $family = $category ? $category->familyIds() : [0];
            $query->whereHas('papers', fn ($p) => $p->where('papers.is_active', true)
                ->whereHas('categories', fn ($c) => $c->whereIn('qb_categories.id', $family)));
        }
        if ($id = $filters['institution'] ?? null) {
            $query->whereHas('papers', fn ($p) => $p->where('papers.is_active', true)
                ->where(fn ($w) => $w->where('qb_institution_id', $id)->orWhere('examining_institution_id', $id)));
        }
        if ($id = $filters['post'] ?? null) {
            $query->whereHas('papers', fn ($p) => $p->where('papers.is_active', true)
                ->whereHas('posts', fn ($o) => $o->where('qb_posts.id', $id)));
        }
        if ($q = trim((string) ($filters['q'] ?? ''))) {
            $query->where('question', 'like', '%'.addcslashes($q, '%_\\').'%');
        }
        $questions = $query->orderByDesc('id')->paginate(20)->withQueryString();

        return view('student.eqb.index', [
            'questions' => $questions,
            'filters' => $filters,
            'subjects' => Subject::whereIn('id', Question::where('is_active', true)->whereNotNull('subject_id')->distinct()->pluck('subject_id'))->orderBy('name')->get(['id', 'name', 'name_bn']),
            'categories' => $this->categoryOptions(),
            'institutions' => QbInstitution::active()->whereIn('id', $this->institutionIds())->orderBy('sort_order')->get(['id', 'name', 'name_bn']),
            'posts' => QbPost::active()->whereHas('papers', fn ($p) => $p->where('papers.is_active', true))->orderBy('sort_order')->get(['id', 'name', 'name_bn']),
            'basket' => Eqb::basketIds($user),
            'limit' => Eqb::limitFor($user),
            'isPro' => Eqb::isPro($user),
        ]);
    }

    /** Add or remove one question; JSON for the in-page buttons, a redirect without JS. */
    public function toggle(Request $request, Question $question)
    {
        abort_unless($question->is_active, 404);
        $user = $request->user();
        $added = false;
        $error = null;

        DB::transaction(function () use ($user, $question, &$added, &$error) {
            // Lock the learner's rows so two quick taps cannot push the basket past the limit.
            $ids = DB::table('eqb_basket_items')->where('user_id', $user->id)->lockForUpdate()->pluck('question_id')->map(fn ($id) => (int) $id)->all();
            if (in_array($question->id, $ids, true)) {
                EqbBasketItem::where('user_id', $user->id)->where('question_id', $question->id)->delete();

                return;
            }
            if (count($ids) >= Eqb::limitFor($user)) {
                $error = $this->limitMessage($user);

                return;
            }
            EqbBasketItem::create(['user_id' => $user->id, 'question_id' => $question->id]);
            $added = true;
        });
        Eqb::forgetBasket($user->id);

        return $this->basketResponse($request, $added, $error);
    }

    /** Add every question shown on the current builder page, up to the limit. */
    public function addMany(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|max:50', 'ids.*' => 'integer']);
        $user = $request->user();
        $error = null;

        DB::transaction(function () use ($user, $data, &$error) {
            $have = DB::table('eqb_basket_items')->where('user_id', $user->id)->lockForUpdate()->pluck('question_id')->map(fn ($id) => (int) $id)->all();
            $wanted = Question::whereIn('id', $data['ids'])->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $wanted = array_values(array_diff(array_values(array_intersect(array_map('intval', $data['ids']), $wanted)), $have));
            $room = max(0, Eqb::limitFor($user) - count($have));
            if (count($wanted) > $room) {
                $error = $this->limitMessage($user);
            }
            $now = now();
            $rows = array_map(fn ($id) => ['user_id' => $user->id, 'question_id' => $id, 'created_at' => $now], array_slice($wanted, 0, $room));
            if ($rows) {
                DB::table('eqb_basket_items')->insertOrIgnore($rows);
            }
        });
        Eqb::forgetBasket($user->id);

        return $this->basketResponse($request, true, $error, true);
    }

    public function clear(Request $request)
    {
        EqbBasketItem::where('user_id', $request->user()->id)->delete();

        return redirect()->route('student.eqb.index')->with('success', __('Your question basket is empty now.'));
    }

    /** The basket as a draft paper: the picked questions and the paper details form. */
    public function basket(Request $request)
    {
        $user = $request->user();
        $questions = Eqb::questionsInOrder(Eqb::basketIds($user));

        return view('student.eqb.compose', [
            'paper' => new EqbPaper(['marks_per_question' => 1, 'question_order' => 'added']),
            'questions' => $questions,
            'limit' => Eqb::limitFor($user),
            'isPro' => Eqb::isPro($user),
            'answersAllowed' => Eqb::answersAllowed($user),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validatePaper($request);
        $ids = Eqb::questionsInOrder(Eqb::basketIds($user))->pluck('id')->all();
        if (! $ids) {
            return back()->withInput()->with('error', __('Add questions to your basket first.'));
        }
        if (count($ids) > Eqb::limitFor($user)) {
            return back()->withInput()->with('error', $this->limitMessage($user));
        }
        if (EqbPaper::where('user_id', $user->id)->count() >= Eqb::MAX_PAPERS) {
            return back()->withInput()->with('error', __('You have :n saved papers. Delete an old one to save a new paper.', ['n' => num(Eqb::MAX_PAPERS)]));
        }

        $paper = new EqbPaper($this->paperFields($data, $user) + ['question_ids' => $ids, 'shuffle_seed' => $this->newSeed()]);
        $paper->user_id = $user->id;
        $paper->save();
        if ($request->boolean('clear_basket')) {
            EqbBasketItem::where('user_id', $user->id)->delete();
        }

        return redirect()->route('student.eqb.print', $paper)->with('success', __('Paper saved under My papers.'));
    }

    /** My papers. */
    public function papers(Request $request)
    {
        $papers = EqbPaper::where('user_id', $request->user()->id)->latest('updated_at')->paginate(20);

        return view('student.eqb.papers', ['papers' => $papers, 'basketCount' => count(Eqb::basketIds($request->user()))]);
    }

    public function edit(Request $request, int $paper)
    {
        $paper = $this->own($request, $paper);
        $user = $request->user();

        return view('student.eqb.compose', [
            'paper' => $paper,
            'questions' => Eqb::questionsInOrder($paper->questionIds()),
            'limit' => Eqb::limitFor($user),
            'isPro' => Eqb::isPro($user),
            'answersAllowed' => Eqb::answersAllowed($user),
        ]);
    }

    public function update(Request $request, int $paper)
    {
        $paper = $this->own($request, $paper);
        $user = $request->user();
        $data = $this->validatePaper($request, true);
        $remove = array_map('intval', $data['remove'] ?? []);
        $ids = array_values(array_diff(Eqb::questionsInOrder($paper->questionIds())->pluck('id')->all(), $remove));
        if (! $ids) {
            return back()->withInput()->with('error', __('A paper needs at least one question.'));
        }
        if (count($ids) > Eqb::limitFor($user)) {
            return back()->withInput()->with('error', $this->limitMessage($user));
        }
        // A new shuffle only when asked; a saved order stays put on simple edits.
        $seed = $request->boolean('reshuffle') || ! $paper->shuffle_seed ? $this->newSeed() : $paper->shuffle_seed;
        $paper->fill($this->paperFields($data, $user) + ['question_ids' => $ids, 'shuffle_seed' => $seed])->save();

        return redirect()->route('student.eqb.print', $paper)->with('success', __('Paper updated.'));
    }

    public function duplicate(Request $request, int $paper)
    {
        $paper = $this->own($request, $paper);
        if (EqbPaper::where('user_id', $request->user()->id)->count() >= Eqb::MAX_PAPERS) {
            return back()->with('error', __('You have :n saved papers. Delete an old one to save a new paper.', ['n' => num(Eqb::MAX_PAPERS)]));
        }
        $copy = $paper->replicate();
        $copy->title = mb_substr(__('Copy of :title', ['title' => $paper->title]), 0, 200);
        $copy->save();

        return redirect()->route('student.eqb.papers')->with('success', __('Paper copied.'));
    }

    /** Put a saved paper's questions back in the basket to build a new paper from them. */
    public function toBasket(Request $request, int $paper)
    {
        $paper = $this->own($request, $paper);
        $user = $request->user();
        $ids = Eqb::questionsInOrder($paper->questionIds())->pluck('id')->all();
        $full = false;
        DB::transaction(function () use ($user, $ids, &$full) {
            $have = DB::table('eqb_basket_items')->where('user_id', $user->id)->lockForUpdate()->pluck('question_id')->map(fn ($id) => (int) $id)->all();
            $new = array_values(array_diff($ids, $have));
            $room = max(0, Eqb::limitFor($user) - count($have));
            $full = count($new) > $room;
            $now = now();
            DB::table('eqb_basket_items')->insertOrIgnore(array_map(fn ($id) => ['user_id' => $user->id, 'question_id' => $id, 'created_at' => $now], array_slice($new, 0, $room)));
        });

        return redirect()->route('student.eqb.basket')->with($full ? 'error' : 'success', $full ? $this->limitMessage($user) : __('The paper\'s questions are in your basket.'));
    }

    public function destroy(Request $request, int $paper)
    {
        $this->own($request, $paper)->delete();

        return redirect()->route('student.eqb.papers')->with('success', __('Paper deleted.'));
    }

    /** Clean A4 page without site chrome; Save as PDF goes through the browser print dialog. */
    public function print(Request $request, int $paper)
    {
        $paper = $this->own($request, $paper);
        $user = $request->user();
        $questions = Eqb::questionsInOrder($paper->printOrder($paper->questionIds()));
        // Answers are decided again on every view: Pro may have lapsed or a paper may be unreleased now.
        $answerable = ($paper->include_answers || $paper->include_explanations)
            ? Eqb::answerableIds($user, $questions->pluck('id')->all()) : [];
        $per = (float) $paper->marks_per_question;

        return response()->view('student.eqb.print', [
            'paper' => $paper,
            'questions' => $questions,
            'answerable' => array_flip($answerable),
            'showKey' => $paper->include_answers && Eqb::answersAllowed($user),
            'showExplanations' => $paper->include_explanations && Eqb::answersAllowed($user),
            'per' => $per,
            'total' => Eqb::totalMarks($questions, $per),
            'letters' => is_bn() ? Question::LETTERS_BN : Question::LETTERS,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function own(Request $request, int $id): EqbPaper
    {
        return EqbPaper::where('user_id', $request->user()->id)->findOrFail($id);
    }

    private function validatePaper(Request $request, bool $editing = false): array
    {
        return $request->validate([
            'title' => 'required|string|max:200',
            'exam_line' => 'nullable|string|max:200',
            'duration_minutes' => 'nullable|integer|min:1|max:600',
            'marks_per_question' => 'required|numeric|min:0.25|max:100',
            'instructions' => 'nullable|string|max:2000',
            'question_order' => ['required', Rule::in(array_keys(EqbPaper::ORDERS))],
            'two_columns' => 'nullable|boolean',
            'include_answers' => 'nullable|boolean',
            'include_explanations' => 'nullable|boolean',
        ] + ($editing ? ['remove' => 'nullable|array|max:'.Eqb::HARD_CAP, 'remove.*' => 'integer'] : []));
    }

    /** Answer key and explanation options are kept only for learners allowed to see answers. */
    private function paperFields(array $data, $user): array
    {
        $answers = Eqb::answersAllowed($user);

        return [
            'title' => clean_dashes(trim($data['title'])),
            'exam_line' => isset($data['exam_line']) ? clean_dashes(trim($data['exam_line'])) : null,
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'marks_per_question' => $data['marks_per_question'],
            'instructions' => isset($data['instructions']) ? clean_dashes(trim($data['instructions'])) : null,
            'question_order' => $data['question_order'],
            'two_columns' => (bool) ($data['two_columns'] ?? false),
            'include_answers' => $answers && (bool) ($data['include_answers'] ?? false),
            'include_explanations' => $answers && (bool) ($data['include_explanations'] ?? false),
        ];
    }

    private function newSeed(): int
    {
        return random_int(1, 2_000_000_000);
    }

    private function limitMessage($user): string
    {
        return Eqb::isPro($user)
            ? __('A paper can have at most :n questions.', ['n' => num(Eqb::HARD_CAP)])
            : __('Free papers can have up to :n questions. Smart Vision Pro removes the limit.', ['n' => num(Eqb::freeLimit())]);
    }

    private function basketResponse(Request $request, bool $added, ?string $error, bool $withIds = false)
    {
        $user = $request->user();
        $count = count(Eqb::basketIds($user));
        if ($request->expectsJson()) {
            return response()->json(array_filter([
                'in_basket' => $added,
                'count' => $count,
                'count_label' => num($count),
                'message' => $error,
                'upgrade_url' => $error && ! Eqb::isPro($user) ? route('exampro.subscribe') : null,
                'upgrade_label' => $error && ! Eqb::isPro($user) ? __('Get Pro') : null,
                'basket' => $withIds ? Eqb::basketIds($user) : null,
            ], fn ($v) => $v !== null), $error && ! $added ? 422 : 200);
        }

        return back()->with($error ? 'error' : 'success', $error ?: ($added ? __('Added to your question basket.') : __('Removed from your question basket.')));
    }

    /** Institutions that awarded or examined an active paper. */
    private function institutionIds(): array
    {
        $papers = DB::table('papers')->where('is_active', true);

        return (clone $papers)->whereNotNull('qb_institution_id')->distinct()->pluck('qb_institution_id')
            ->merge((clone $papers)->whereNotNull('examining_institution_id')->distinct()->pluck('examining_institution_id'))
            ->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** Active categories that hold active papers, each parent followed by its children. */
    private function categoryOptions(): array
    {
        $withPapers = DB::table('paper_qb_category')->join('papers', 'papers.id', '=', 'paper_qb_category.paper_id')
            ->where('papers.is_active', true)->distinct()->pluck('paper_qb_category.qb_category_id')->map(fn ($id) => (int) $id)->all();
        $cats = QbCategory::active()->orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'group', 'name', 'name_bn']);
        $byParent = $cats->groupBy(fn ($c) => (int) $c->parent_id);
        $has = function ($cat) use (&$has, $byParent, $withPapers): bool {
            return in_array($cat->id, $withPapers, true) || $byParent->get($cat->id, collect())->contains(fn ($c) => $has($c));
        };
        $out = [];
        foreach ($byParent->get(0, collect()) as $top) {
            if (! $has($top)) {
                continue;
            }
            $out[] = [$top, 0];
            foreach ($byParent->get($top->id, collect()) as $child) {
                if ($has($child)) {
                    $out[] = [$child, 1];
                }
            }
        }

        return $out;
    }
}
