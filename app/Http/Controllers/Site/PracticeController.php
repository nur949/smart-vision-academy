<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Subject;
use App\Services\ExamRunner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Free MCQ practice builder. The student picks a track, subjects and topics,
 * question count, time, negative marking, order and mode. The set runs on a
 * private exam so it shares the timer, review and analytics of real exams.
 */
class PracticeController extends Controller
{
    public function index(Request $request)
    {
        $counts = Question::query()->where('type', 'mcq')->where('is_active', true)->whereNotNull('subject_id')
            ->select('track', 'subject_id', 'topic', DB::raw('COUNT(*) as n'))
            ->groupBy('track', 'subject_id', 'topic')->get();
        $subjects = Subject::whereIn('id', $counts->pluck('subject_id')->unique())->get()->keyBy('id');

        // track => [subject_id => ['name', 'total', 'topics' => [topic => n]]]
        $tree = [];
        foreach ($counts as $r) {
            $s = $subjects->get($r->subject_id);
            if (! $s) {
                continue;
            }
            $track = $r->track ?: 'nursing_exam';
            $node = &$tree[$track][$s->id];
            $node['id'] = $s->id;
            $node['name'] = $s->label();
            $node['total'] = ($node['total'] ?? 0) + $r->n;
            $node['topics'][$r->topic ?: ''] = ($node['topics'][$r->topic ?: ''] ?? 0) + $r->n;
            unset($node);
        }
        foreach ($tree as &$list) {
            uasort($list, fn ($a, $b) => strcmp($a['name'], $b['name']));
        }
        unset($list);

        $tracks = collect(Question::TRACKS)->filter(fn ($l, $k) => isset($tree[$k]))->map(fn ($l, $k) => ['label' => __($l), 'total' => array_sum(array_column($tree[$k], 'total'))]);

        $recent = $request->user()
            ? PracticeSession::where('user_id', $request->user()->id)->with(['exam.attempts' => fn ($q) => $q->where('user_id', $request->user()->id)])->latest()->limit(6)->get()
            : collect();

        return view('site.practice.index', compact('tree', 'tracks', 'recent'));
    }

    /** Year-wise Question Bank: a separate linked entry grouping the MCQ bank by subject and academic year. */
    public function bank(Request $request)
    {
        $counts = Question::query()->where('type', 'mcq')->where('is_active', true)->whereNotNull('subject_id')
            ->select('subject_id', 'academic_year_id', DB::raw('COUNT(*) as n'))
            ->groupBy('subject_id', 'academic_year_id')->get();
        $subjects = Subject::whereIn('id', $counts->pluck('subject_id')->unique())->get()->keyBy('id');
        $years = AcademicYear::whereIn('id', $counts->pluck('academic_year_id')->filter()->unique())->get()->keyBy('id');

        $tree = [];
        foreach ($counts as $r) {
            $s = $subjects->get($r->subject_id);
            if (! $s) {
                continue;
            }
            $tree[$s->id]['id'] = $s->id;
            $tree[$s->id]['name'] = $s->label();
            $tree[$s->id]['total'] = ($tree[$s->id]['total'] ?? 0) + $r->n;
            $yearName = $r->academic_year_id ? ($years->get($r->academic_year_id)?->name ?? '') : '';
            if ($yearName !== '') {
                $tree[$s->id]['years'][$yearName] = ($tree[$s->id]['years'][$yearName] ?? 0) + $r->n;
            }
        }
        usort($tree, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return view('site.practice.bank', compact('tree'));
    }

    public function start(Request $request)
    {
        $data = $request->validate([
            'track' => ['required', Rule::in(array_keys(Question::TRACKS))],
            'sel' => 'array|max:300',
            'sel.*' => 'string|max:300',
            'count' => 'required|integer|min:5|max:100',
            'minutes' => 'required|integer|min:2|max:180',
            'negative' => ['required', Rule::in(['0', '0.25', '0.5'])],
            'order' => ['required', Rule::in(['sequential', 'random'])],
            'mode' => ['required', Rule::in(array_keys(PracticeSession::MODES))],
        ]);

        $q = Question::query()->where('type', 'mcq')->where('is_active', true)->where('track', $data['track']);
        $picks = collect($data['sel'] ?? [])->map(function ($v) {
            [$sid, $topic] = array_pad(explode('|', $v, 2), 2, '');

            return [(int) $sid, $topic];
        })->filter(fn ($p) => $p[0] > 0);
        if ($picks->isNotEmpty()) {
            $q->where(function ($w) use ($picks) {
                foreach ($picks as [$sid, $topic]) {
                    $w->orWhere(fn ($x) => $x->where('subject_id', $sid)->when($topic === '', fn ($t) => $t->where(fn ($n) => $n->whereNull('topic')->orWhere('topic', '')), fn ($t) => $t->where('topic', $topic)));
                }
            });
        }
        $data['order'] === 'random' ? $q->inRandomOrder() : $q->orderBy('subject_id')->orderBy('topic')->orderBy('id');
        $ids = $q->limit($data['count'])->pluck('id');
        if ($ids->isEmpty()) {
            return back()->withInput()->with('error', __('No questions match your selection. Pick other subjects or topics.'));
        }

        $user = $request->user();
        $exam = DB::transaction(function () use ($data, $ids, $user, $picks) {
            $exam = Exam::create([
                'title' => __('MCQ practice: :track', ['track' => __(Question::TRACKS[$data['track']])]),
                'slug' => 'practice-'.Str::lower(Str::random(12)),
                'type' => 'mcq', 'access' => 'practice', 'created_by' => $user->id,
                'duration_minutes' => (int) $data['minutes'], 'negative_mark' => (float) $data['negative'],
                'max_attempts' => 1, 'shuffle_questions' => false, 'shuffle_options' => $data['order'] === 'random',
                'show_explanation' => 'after_submit', 'result_mode' => 'instant', 'collect_guest_info' => false,
                'is_practice' => true, 'is_active' => true, 'tab_switch_limit' => $data['mode'] === 'exam' ? 3 : 0,
            ]);
            $attach = [];
            foreach ($ids->values() as $i => $id) {
                $attach[$id] = ['sort_order' => $i];
            }
            $exam->questions()->attach($attach);
            PracticeSession::create([
                'token' => Str::random(40), 'user_id' => $user->id, 'mode' => $data['mode'], 'exam_id' => $exam->id,
                'settings' => collect($data)->except('sel')->all() + ['selected' => $picks->count()],
                'question_ids' => $ids->values()->all(),
            ]);

            return $exam;
        });

        $attempt = ExamRunner::start($exam->fresh(), $user, [], $request->ip());

        return redirect()->route('exams.take', $attempt->token);
    }
}
