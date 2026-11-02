<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\ForumAnswer;
use App\Models\ForumQuestion;
use App\Models\ForumReport;
use App\Models\ForumVote;
use App\Models\Subject;
use App\Notifications\StudentNotice;
use App\Support\Uploader;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Doubt forum: public questions and answers, one vote per user per post,
 * the asker accepts one answer. Users write plain text only.
 */
class ForumController extends Controller
{
    public const SORTS = ['new' => 'Newest', 'votes' => 'Most votes', 'unanswered' => 'Unanswered'];

    public function index(Request $request)
    {
        abort_unless($this->enabled(), 404);
        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'new';
        $subjectId = $request->integer('subject') ?: null;
        $term = Str::limit(trim((string) $request->get('q')), 100, '');

        $questions = ForumQuestion::visible()
            ->with(['user:id,name,avatar', 'subject:id,name,name_bn'])
            ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.$term.'%')->orWhere('body', 'like', '%'.$term.'%')))
            ->when($sort === 'unanswered', fn ($q) => $q->where('answers_count', 0))
            ->when($sort === 'votes', fn ($q) => $q->orderByDesc('votes_count'))
            ->orderByDesc('last_activity_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('site.community.forum.index', [
            'questions' => $questions, 'subjects' => $this->subjects(), 'sort' => $sort, 'subjectId' => $subjectId,
            'term' => $term, 'seniors' => ForumAnswer::seniors(),
        ]);
    }

    public function create()
    {
        abort_unless($this->enabled(), 404);
        return view('site.community.forum.ask', ['subjects' => $this->subjects()]);
    }

    public function store(Request $request)
    {
        abort_unless($this->enabled(), 404);
        $data = $request->validate([
            'title' => 'required|string|min:10|max:200',
            'body' => 'required|string|min:20|max:5000',
            'subject_id' => 'nullable|integer|exists:subjects,id',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=6000,max_height=6000',
        ]);
        $question = ForumQuestion::create([
            'user_id' => $request->user()->id,
            'subject_id' => $data['subject_id'] ?? null,
            'title' => $this->clean($data['title'], true),
            'slug' => ForumQuestion::makeSlug($data['title']),
            'body' => $this->clean($data['body']),
            'image' => $request->hasFile('image') ? Uploader::store($request->file('image'), 'forum') : null,
            'last_activity_at' => now(),
        ]);
        return redirect($question->url())->with('success', __('Your question is posted.'));
    }

    public function show(Request $request, string $slug)
    {
        abort_unless($this->enabled(), 404);
        $question = ForumQuestion::where('slug', $slug)->with(['user:id,name,avatar', 'subject:id,name,name_bn'])->firstOrFail();
        abort_if($question->is_hidden && ! $request->user()?->hasPermission('discussions'), 404);

        $seen = (array) $request->session()->get('forum_seen', []);
        if (! in_array($question->id, $seen, true)) {
            $question->increment('views');
            $request->session()->put('forum_seen', array_slice([...$seen, $question->id], -200));
        }

        $answers = $question->answers()->where('is_hidden', false)->with('user:id,name,avatar')
            ->orderByRaw('id = ? desc', [(int) $question->accepted_answer_id])
            ->orderByDesc('votes_count')->oldest()->get();

        $myVotes = [];
        if ($user = $request->user()) {
            $myVotes = ForumVote::where('user_id', $user->id)
                ->where(fn ($q) => $q->where(fn ($w) => $w->where('votable_type', 'question')->where('votable_id', $question->id))
                    ->orWhere(fn ($w) => $w->where('votable_type', 'answer')->whereIn('votable_id', $answers->pluck('id'))))
                ->get(['votable_type', 'votable_id'])->map(fn ($v) => $v->votable_type.':'.$v->votable_id)->all();
        }

        $related = ForumQuestion::visible()->where('id', '!=', $question->id)
            ->when($question->subject_id, fn ($q) => $q->where('subject_id', $question->subject_id))
            ->orderByDesc('last_activity_at')->limit(6)->get(['id', 'title', 'slug', 'answers_count']);

        return view('site.community.forum.show', [
            'question' => $question, 'answers' => $answers, 'myVotes' => $myVotes, 'related' => $related,
            'seniors' => ForumAnswer::seniors(), 'reasons' => ForumReport::REASONS,
        ]);
    }

    public function answer(Request $request, string $slug)
    {
        abort_unless($this->enabled(), 404);
        $question = ForumQuestion::visible()->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['body' => 'required|string|min:10|max:5000']);

        $answer = DB::transaction(function () use ($question, $request, $data) {
            $answer = $question->answers()->create(['user_id' => $request->user()->id, 'body' => $this->clean($data['body'])]);
            $question->refreshCounts();
            return $answer;
        });

        if ($question->user_id !== $request->user()->id) {
            $question->user?->notify(new StudentNotice(
                __('New answer to your question'),
                __(':name answered ":title".', ['name' => $request->user()->name, 'title' => Str::limit($question->title, 80)]),
                $question->url().'#answer-'.$answer->id,
                'info',
            ));
        }
        return redirect($question->url().'#answer-'.$answer->id)->with('success', __('Your answer is posted.'));
    }

    public function vote(Request $request, string $type, int $id)
    {
        abort_unless($this->enabled(), 404);
        $model = $type === 'question' ? ForumQuestion::visible()->findOrFail($id) : ForumAnswer::where('is_hidden', false)->findOrFail($id);
        $userId = $request->user()->id;
        abort_if($model->user_id === $userId, 422, __('You cannot vote on your own post.'));

        $voted = DB::transaction(function () use ($model, $type, $userId) {
            $existing = ForumVote::where(['user_id' => $userId, 'votable_type' => $type, 'votable_id' => $model->id])->lockForUpdate()->first();
            if ($existing) {
                $existing->delete();
                $model->newQuery()->whereKey($model->id)->where('votes_count', '>', 0)->decrement('votes_count');
                return false;
            }
            try {
                ForumVote::create(['user_id' => $userId, 'votable_type' => $type, 'votable_id' => $model->id]);
            } catch (QueryException) {
                return true;
            }
            $model->newQuery()->whereKey($model->id)->increment('votes_count');
            return true;
        });

        $count = (int) $model->newQuery()->whereKey($model->id)->value('votes_count');
        if ($request->expectsJson()) {
            return response()->json(['voted' => $voted, 'count' => $count, 'label' => num($count)]);
        }
        return back();
    }

    public function accept(Request $request, string $slug, int $answer)
    {
        abort_unless($this->enabled(), 404);
        $question = ForumQuestion::visible()->where('slug', $slug)->firstOrFail();
        abort_unless($question->user_id === $request->user()->id, 403);
        $picked = $question->answers()->where('is_hidden', false)->findOrFail($answer);

        $accepting = $question->accepted_answer_id !== $picked->id;
        $question->forceFill(['accepted_answer_id' => $accepting ? $picked->id : null])->save();
        ForumAnswer::forgetSeniors();

        if ($accepting && $picked->user_id !== $request->user()->id) {
            $picked->user?->notify(new StudentNotice(
                __('Your answer was accepted'),
                __('Your answer to ":title" was marked as the accepted answer.', ['title' => Str::limit($question->title, 80)]),
                $question->url().'#answer-'.$picked->id,
                'success',
            ));
        }
        return redirect($question->url().'#answer-'.$picked->id)->with('success', $accepting ? __('Answer accepted.') : __('Accepted mark removed.'));
    }

    public function report(Request $request, string $slug)
    {
        $question = ForumQuestion::where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'reason' => 'required|in:'.implode(',', array_keys(ForumReport::REASONS)),
            'note' => 'nullable|string|max:500',
            'answer_id' => 'nullable|integer',
        ]);
        $answerId = ! empty($data['answer_id']) ? $question->answers()->whereKey($data['answer_id'])->value('id') : null;
        abort_if(! empty($data['answer_id']) && ! $answerId, 404);

        ForumReport::firstOrCreate(
            ['user_id' => $request->user()->id, 'question_id' => $question->id, 'answer_id' => $answerId],
            ['reason' => $data['reason'], 'note' => isset($data['note']) ? $this->clean($data['note'], true) : null, 'status' => 'open'],
        );
        return redirect($question->url().($answerId ? '#answer-'.$answerId : ''))->with('success', __('Thank you. A moderator will review this.'));
    }

    protected function enabled(): bool
    {
        return (string) setting('forum_enabled', '1') === '1';
    }

    protected function subjects()
    {
        return Subject::active()->orderBy('name')->get(['id', 'name', 'name_bn']);
    }

    /** Plain text only: tags stripped, line breaks kept (max two in a row), em dashes replaced. */
    protected function clean(string $text, bool $singleLine = false): string
    {
        $text = clean_dashes(strip_tags($text));
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = $singleLine ? preg_replace('/\s+/u', ' ', $text) : preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+\n/', "\n", $text));
        return trim($text);
    }
}
