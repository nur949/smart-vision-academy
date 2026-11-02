<?php

namespace App\Http\Controllers\Teach;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Module;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** MCQ writing for the teacher's own subjects and course exams built from approved questions. */
class ExamController extends Controller
{
    use ScopesToTeacher;

    /* ---------------- Question bank ---------------- */

    public function questions(Request $request)
    {
        $me = $request->user();
        $questions = Question::with('subject:id,name')->where('created_by', $me->id)
            ->when(in_array($request->get('status'), ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('approval_status', $request->get('status')))
            ->when(trim((string) $request->get('q')), fn ($q, $s) => $q->where('question', 'like', '%'.$s.'%'))
            ->latest()->paginate(25)->withQueryString();
        $counts = Question::where('created_by', $me->id)->groupBy('approval_status')->selectRaw('approval_status, COUNT(*) AS n')->pluck('n', 'approval_status');

        return view('teach.questions.index', compact('questions', 'counts'));
    }

    public function createQuestion(Request $request)
    {
        $question = new Question(['type' => 'mcq', 'marks' => 1, 'difficulty' => 'medium', 'track' => 'nursing_exam', 'options' => ['', '', '', '']]);

        return view('teach.questions.form', ['question' => $question, 'subjects' => $this->ownSubjects($request)]);
    }

    public function storeQuestion(Request $request)
    {
        $question = new Question(['type' => 'mcq', 'origin' => 'model', 'created_by' => $request->user()->id]);
        $this->saveQuestion($request, $question);
        ActivityLog::record('teach.question', $question, 'Wrote a question');

        if ($request->boolean('another')) {
            return redirect()->route('teach.questions.create')->with('success', $this->questionMessage($question));
        }

        return redirect()->route('teach.questions.index')->with('success', $this->questionMessage($question));
    }

    public function editQuestion(Request $request, Question $question)
    {
        $this->ownQuestion($request, $question);
        $options = array_pad((array) $question->options, 4, '');

        return view('teach.questions.form', ['question' => $question->setAttribute('options', $options), 'subjects' => $this->ownSubjects($request)]);
    }

    public function updateQuestion(Request $request, Question $question)
    {
        $this->ownQuestion($request, $question);
        $this->saveQuestion($request, $question);
        ActivityLog::record('teach.question', $question, 'Edited a question');

        return redirect()->route('teach.questions.index')->with('success', $this->questionMessage($question));
    }

    protected function saveQuestion(Request $request, Question $question): void
    {
        $request->merge(['type' => 'mcq']);
        $rules = [
            'subject_id' => ['required', 'integer', Rule::in($this->ownSubjects($request)->keys()->all())],
            'topic' => 'nullable|string|max:200',
            'question' => 'required|string|max:5000',
            'options' => ['required', 'array', 'max:6'],
            'options.*' => 'nullable|string|max:1000',
            'explanation' => 'nullable|string|max:5000',
            'marks' => 'nullable|numeric|min:0.25|max:10',
            'difficulty' => ['required', Rule::in(array_keys(Question::DIFFICULTY))],
            'track' => ['required', Rule::in(array_keys(Question::TRACKS))],
        ];
        foreach (Question::adminRules($request) as $field => $extra) {
            $rules[$field] = array_merge($rules[$field] ?? [], $extra);
        }
        $data = $request->validate($rules);

        $question->fill([
            'subject_id' => $data['subject_id'], 'topic' => filled($data['topic'] ?? null) ? clean_dashes(trim($data['topic'])) : null,
            'question' => clean_dashes(trim($data['question'])), 'explanation' => filled($data['explanation'] ?? null) ? clean_dashes(trim($data['explanation'])) : null,
            'marks' => $data['marks'] ?? 1, 'difficulty' => $data['difficulty'], 'track' => $data['track'], 'is_active' => true,
        ])->save();
        $question->afterAdminSave($request);
    }

    protected function questionMessage(Question $question): string
    {
        return $question->isApproved() ? __('Question saved.') : __('Question saved. It joins the bank after the academy approves it.');
    }

    protected function ownQuestion(Request $request, Question $question): void
    {
        abort_unless($question->created_by === $request->user()->id || $request->user()->isSuperAdmin(), 404);
    }

    /** Subjects of the teacher's courses and chapters; all subjects when none are set. */
    protected function ownSubjects(Request $request)
    {
        $me = $request->user();
        $ids = Course::forStaff($me)->whereNotNull('subject_id')->pluck('subject_id')
            ->merge(Module::forStaff($me)->whereNotNull('subject_id')->pluck('subject_id'))->unique();

        return Subject::when($ids->isNotEmpty() && $me->isScopedInstructor(), fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->pluck('name', 'id');
    }

    /* ---------------- Exams ---------------- */

    public function index(Request $request)
    {
        $exams = Exam::forStaff($request->user())->where('is_practice', false)->with('course:id,title')
            ->withCount(['questions', 'attempts'])->latest()->paginate(20);

        return view('teach.exams.index', compact('exams'));
    }

    public function create(Request $request)
    {
        $exam = new Exam(['type' => 'mcq', 'category' => 'lecture_quiz', 'access' => 'course', 'duration_minutes' => 20, 'max_attempts' => 1,
            'negative_mark' => 0.25, 'show_explanation' => 'after_submit', 'result_mode' => 'instant', 'is_active' => true, 'course_id' => (int) $request->get('course')]);

        return view('teach.exams.form', $this->examForm($request, $exam));
    }

    public function store(Request $request)
    {
        $exam = new Exam;
        $this->saveExam($request, $exam);
        ActivityLog::record('exam.create', $exam, 'Created exam '.$exam->title.' from the teacher panel');

        return redirect()->route('teach.exams.questions', $exam)->with('success', __('Exam created. Now add questions.'));
    }

    public function edit(Request $request, Exam $exam)
    {
        $this->ownExam($request, $exam);

        return view('teach.exams.form', $this->examForm($request, $exam));
    }

    public function update(Request $request, Exam $exam)
    {
        $this->ownExam($request, $exam);
        $this->saveExam($request, $exam);
        ActivityLog::record('exam.update', $exam, 'Updated exam '.$exam->title.' from the teacher panel');

        return back()->with('success', __('Exam saved.'));
    }

    protected function examForm(Request $request, Exam $exam): array
    {
        return [
            'exam' => $exam,
            'courses' => $this->ownCourseOptions($request),
            'batches' => Batch::forStaff($request->user())->with('course:id,title')->get()->mapWithKeys(fn ($b) => [$b->id => $b->label]),
        ];
    }

    protected function saveExam(Request $request, Exam $exam): void
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'category' => ['required', Rule::in(array_keys(Exam::CATEGORIES))],
            'course_id' => ['required', 'integer', Rule::in($this->ownCourseOptions($request)->keys()->all())],
            'batch_id' => ['nullable', 'integer', Rule::exists('batches', 'id')->where('course_id', (int) $request->input('course_id'))],
            'instructions' => 'nullable|string|max:5000',
            'duration_minutes' => 'required|integer|min:1|max:600',
            'pass_mark' => 'nullable|numeric|min:0',
            'negative_mark' => 'nullable|numeric|min:0|max:10',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'max_attempts' => 'required|integer|min:1|max:100',
            'show_explanation' => ['required', Rule::in(array_keys(Exam::EXPLANATION))],
            'result_mode' => ['required', Rule::in(array_keys(Exam::RESULT_MODES))],
        ]);
        $data['title'] = clean_dashes(trim($data['title']));
        $data['instructions'] = filled($data['instructions'] ?? null) ? clean_dashes($data['instructions']) : null;
        $data['negative_mark'] = $data['negative_mark'] ?? 0;
        $data += ['type' => 'mcq', 'access' => 'course', 'tab_switch_limit' => $exam->tab_switch_limit ?? 3];
        foreach (['shuffle_questions', 'shuffle_options', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }
        if (! $exam->exists) {
            $slug = Str::slug($data['title']) ?: Str::lower(Str::random(8));
            $base = $slug;
            $i = 2;
            while (Exam::where('slug', $slug)->exists()) {
                $slug = $base.'-'.$i++;
            }
            $data['slug'] = $slug;
            $data['created_by'] = $request->user()->id;
        }
        $exam->fill($data)->save();
    }

    protected function ownExam(Request $request, Exam $exam): void
    {
        abort_unless(Exam::forStaff($request->user())->whereKey($exam->id)->exists(), 404);
    }

    public function examQuestions(Request $request, Exam $exam)
    {
        $this->ownExam($request, $exam);
        $exam->load('questions.subject:id,name');
        $subjects = $this->ownSubjects($request);
        $bank = $this->attachable($request, $exam)->with('subject:id,name')
            ->when($request->get('subject'), fn ($q, $s) => $q->where('subject_id', (int) $s))
            ->when(trim((string) $request->get('q')), fn ($q, $s) => $q->where('question', 'like', '%'.$s.'%'))
            ->latest()->paginate(30)->withQueryString();

        return view('teach.exams.questions', compact('exam', 'bank', 'subjects'));
    }

    /** Approved, active MCQs from the teacher's subjects (or written by the teacher) not yet in the exam. */
    protected function attachable(Request $request, Exam $exam)
    {
        $subjectIds = $this->ownSubjects($request)->keys();

        return Question::approved()->where('is_active', true)->where('type', 'mcq')
            ->whereNotIn('id', $exam->questions()->pluck('questions.id'))
            ->where(fn ($q) => $q->whereIn('subject_id', $subjectIds)->orWhere('created_by', $request->user()->id));
    }

    public function attach(Request $request, Exam $exam)
    {
        $this->ownExam($request, $exam);
        $request->validate(['question_ids' => 'required|array|max:200', 'question_ids.*' => 'integer']);
        $ids = $this->attachable($request, $exam)->whereIn('id', $request->input('question_ids'))->pluck('id');
        $next = (int) $exam->questions()->max('exam_question.sort_order');
        $exam->questions()->syncWithoutDetaching($ids->mapWithKeys(fn ($id) => [$id => ['sort_order' => ++$next]])->all());
        ActivityLog::record('exam.questions', $exam, 'Added '.$ids->count().' questions to '.$exam->title.' from the teacher panel');

        return back()->with('success', __(':n questions added.', ['n' => num($ids->count())]));
    }

    public function detach(Request $request, Exam $exam)
    {
        $this->ownExam($request, $exam);
        $data = $request->validate(['question_id' => 'required|integer']);
        $exam->questions()->detach($data['question_id']);
        ActivityLog::record('exam.questions', $exam, 'Removed a question from '.$exam->title);

        return back()->with('success', __('Question removed from the exam.'));
    }
}
