<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Paper;
use App\Models\QbTag;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Questions on an original paper: attach existing bank questions, keep the
 * original numbering and sections, reorder and detach. A question attached
 * here is shared, not copied, so a repeated question is stored once.
 */
class PaperQuestionController extends Controller
{
    public function index(Request $request, Paper $paper)
    {
        $paper->load('questions.subject');
        $attached = $paper->questions->pluck('id');

        $bank = Question::with('subject:id,name')->select('id', 'subject_id', 'type', 'origin', 'topic', 'question', 'marks', 'year')
            ->whereNotIn('id', $attached)
            ->when($request->get('type'), fn ($q, $t) => $q->where('type', $t === 'written' ? 'written' : 'mcq'))
            ->when($request->get('subject'), fn ($q, $s) => $q->where('subject_id', (int) $s))
            ->when($request->get('tag'), fn ($q, $t) => $q->whereHas('tags', fn ($w) => $w->where('qb_tags.id', (int) $t)))
            ->when($request->get('topic'), fn ($q, $t) => $q->where('topic', 'like', '%'.$t.'%'))
            ->when($request->get('q'), function ($q, $s) {
                ctype_digit($s) ? $q->where('id', (int) $s) : $q->where('question', 'like', '%'.$s.'%');
            })
            ->latest('id')->paginate(30)->withQueryString();

        $subjects = Subject::orderBy('name')->pluck('name', 'id');
        $tags = QbTag::orderBy('name')->pluck('name', 'id');
        $sections = $paper->questions->pluck('pivot.section')->filter()->unique()->values();

        return view('admin.papers.questions', compact('paper', 'bank', 'subjects', 'tags', 'sections'));
    }

    public function attach(Request $request, Paper $paper)
    {
        $data = $request->validate([
            'question_ids' => 'required|array|max:200',
            'question_ids.*' => 'integer|exists:questions,id',
            'section' => 'nullable|string|max:80',
        ]);
        $section = isset($data['section']) ? clean_dashes(trim($data['section'])) : null;

        $count = DB::transaction(function () use ($paper, $data, $section) {
            $already = DB::table('paper_question')->where('paper_id', $paper->id)->lockForUpdate()->pluck('question_id')->all();
            $next = (int) DB::table('paper_question')->where('paper_id', $paper->id)->max('number');
            $attach = [];
            foreach (array_unique(array_map('intval', $data['question_ids'])) as $id) {
                if (! in_array($id, $already, true)) {
                    $attach[$id] = ['number' => ++$next, 'section' => $section ?: null];
                }
            }
            $paper->questions()->attach($attach);

            return count($attach);
        });
        ActivityLog::record('paper.questions', $paper, "Attached {$count} questions to {$paper->title}");

        return back()->with('success', "{$count} questions attached.");
    }

    public function update(Request $request, Paper $paper)
    {
        $request->validate([
            'rows' => 'array',
            'rows.*.number' => 'nullable|integer|min:0|max:65000',
            'rows.*.section' => 'nullable|string|max:80',
            'remove' => 'nullable|integer',
            'renumber' => 'nullable|boolean',
        ]);

        if ($remove = (int) $request->input('remove')) {
            $paper->questions()->detach($remove);
            ActivityLog::record('paper.questions', $paper, "Detached question #{$remove} from {$paper->title}");

            return back()->with('success', 'Question removed from this paper. It stays in the bank.');
        }

        $attached = DB::table('paper_question')->where('paper_id', $paper->id)->pluck('question_id')->flip();
        $rows = collect((array) $request->input('rows', []))->filter(fn ($row, $id) => $attached->has((int) $id));

        DB::transaction(function () use ($paper, $rows, $request) {
            foreach ($rows as $id => $row) {
                $paper->questions()->updateExistingPivot((int) $id, [
                    'number' => (int) ($row['number'] ?? 0),
                    'section' => ($s = clean_dashes(trim((string) ($row['section'] ?? '')))) !== '' ? $s : null,
                ]);
            }
            if ($request->boolean('renumber')) {
                $ordered = DB::table('paper_question')->where('paper_id', $paper->id)->orderBy('number')->orderBy('question_id')->pluck('question_id');
                foreach ($ordered as $i => $id) {
                    DB::table('paper_question')->where('paper_id', $paper->id)->where('question_id', $id)->update(['number' => $i + 1]);
                }
            }
        });
        ActivityLog::record('paper.questions', $paper, "Updated numbering of {$paper->title}");

        return back()->with('success', $request->boolean('renumber') ? 'Order saved and renumbered from 1.' : 'Numbers and sections saved.');
    }
}
