<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Challenge\StoreChallengeRequest;
use App\Models\Challenge;
use App\Models\ChallengeQuestion;
use App\Models\Paper;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\Challenges;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Student side of 1 vs 1 challenges: lists, create, accept or decline, play one question
 * at a time against the server clock, and the result with answers once it is closed.
 */
class ChallengeController extends Controller implements HasMiddleware
{
    public const TABS = ['all' => 'All', 'mine' => 'My challenges', 'invites' => 'Invitations', 'public' => 'Public'];

    public static function middleware(): array
    {
        return [new Middleware(function (Request $request, \Closure $next) {
            abort_unless(Challenges::enabled(), 404);
            abort_unless($request->user()?->isStudent(), 403, __('Challenges are for student accounts.'));

            return $next($request);
        })];
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $tab = array_key_exists((string) $request->get('tab'), self::TABS) ? (string) $request->get('tab') : 'all';
        $won = $request->boolean('won');
        Challenges::settleFor($user);

        $query = Challenge::query()->with(['creator', 'opponent', 'paper', 'subject', 'players']);
        match ($tab) {
            'mine' => $query->where('creator_id', $user->id),
            'invites' => $query->where('mode', 'invite')->where('opponent_id', $user->id)->where('status', 'waiting')->where('expires_at', '>', now()),
            'public' => $query->where('mode', 'public')->where('status', 'waiting')->whereNull('opponent_id')
                ->where('creator_id', '!=', $user->id)->where('expires_at', '>', now()),
            default => $query->involving($user->id),
        };
        if ($won) {
            $query->where('winner_id', $user->id);
        }
        $challenges = $query->orderByRaw("status IN ('waiting', 'active') desc")->latest('id')->paginate(15)->withQueryString();

        $invites = Challenge::where('mode', 'invite')->where('opponent_id', $user->id)->where('status', 'waiting')->where('expires_at', '>', now())->count();
        $record = Challenge::involving($user->id)->where('status', 'finished')
            ->selectRaw('COUNT(*) as played, SUM(winner_id = ?) as won, SUM(is_draw = 1) as drawn', [$user->id])->first();

        return view('site.challenge.index', [
            'challenges' => $challenges, 'tab' => $tab, 'won' => $won, 'invites' => $invites,
            'record' => ['played' => (int) $record->played, 'won' => (int) $record->won, 'drawn' => (int) $record->drawn],
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $paper = null;
        $pool = null;
        if ($request->filled('paper')) {
            $paper = Paper::listed()->where('slug', (string) $request->get('paper'))->first();
            $pool = $paper ? count(Challenges::paperPool($paper, $user)) : 0;
        }
        $subjectId = $paper ? null : ((int) $request->get('subject') ?: null);
        $topic = $paper ? null : (trim((string) $request->get('topic')) ?: null);
        $subject = $subjectId ? Subject::find($subjectId) : null;
        if ($subject) {
            $pool = count(Challenges::subjectPool($subject->id, $topic, $user));
        }

        $counts = Cache::remember('challenge:subjects', 600, fn () => Question::where('is_active', true)->where('type', 'mcq')
            ->whereNotNull('subject_id')->whereNotNull('correct_option')->answerable()
            ->select('subject_id', DB::raw('COUNT(*) as n'))->groupBy('subject_id')->having('n', '>=', Challenges::MIN_QUESTIONS)->pluck('n', 'subject_id')->all());
        $subjects = Subject::whereIn('id', array_keys($counts))->orderBy('name')->get();

        return view('site.challenge.create', [
            'paper' => $paper, 'subject' => $subject, 'topic' => $topic, 'pool' => $pool,
            'subjects' => $subjects, 'counts' => $counts,
            'topics' => $subject ? Challenges::topics($subject->id) : collect(),
            'max' => min(Challenges::maxQuestions(), max(Challenges::MIN_QUESTIONS, (int) $pool)),
            'missingPaper' => $request->filled('paper') && ! $paper,
        ]);
    }

    public function store(StoreChallengeRequest $request)
    {
        $data = $request->validated();
        $challenge = Challenges::create($request->user(), [
            'source' => $data['source'],
            'paper' => $data['source'] === 'paper' ? Paper::listed()->where('slug', $data['paper'])->firstOrFail() : null,
            'subject_id' => $data['source'] === 'subject' ? (int) $data['subject_id'] : null,
            'topic' => $data['source'] === 'subject' ? ($data['topic'] ?? null) : null,
            'question_count' => (int) $data['question_count'],
            'seconds' => (int) $data['seconds'],
            'mode' => $data['mode'],
            'opponent' => $data['mode'] === 'invite' ? User::findOrFail((int) $data['opponent_id']) : null,
        ]);

        return redirect()->route('challenge.show', $challenge->code)->with('success', match ($challenge->mode) {
            'invite' => __('Challenge sent. You can play your turn now.'),
            'link' => __('Challenge ready. Share the link, then play your turn.'),
            default => __('Challenge posted. Anyone can accept it from the Public tab.'),
        });
    }

    /** Invite picker: name (3+ letters) or an exact mobile number; only a masked hint goes back. */
    public function students(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|max:60']);

        return response()->json(['results' => Challenges::searchStudents($request->user(), $data['q'])])->header('Cache-Control', 'private, no-store');
    }

    /** Invite link: remember the token for this session, then show the challenge. */
    public function join(Request $request, string $token)
    {
        $challenge = Challenge::where('mode', 'link')->where('invite_token', $token)->firstOrFail();
        $request->session()->put('challenge_link.'.$challenge->code, $token);

        return redirect()->route('challenge.show', $challenge->code);
    }

    public function show(Request $request, Challenge $challenge)
    {
        $user = $request->user();
        abort_unless($this->canView($request, $challenge), 404);
        Challenges::settle($challenge);
        $challenge->load(['creator', 'opponent', 'paper', 'subject', 'players', 'winner']);
        $me = $challenge->playerFor($user);
        $other = $challenge->players->first(fn ($p) => $p->user_id !== $user->id);
        $closed = ! $challenge->isOpen();
        // Correct answers leave the server only after the challenge is closed, and only to its players.
        $reveal = $closed && $me !== null;

        $review = collect();
        if ($reveal) {
            $items = ChallengeQuestion::where('challenge_id', $challenge->id)->orderBy('position')->with('question')->get();
            $mine = $me->answers()->get()->keyBy('position');
            $theirs = $other ? $other->answers()->get()->keyBy('position') : collect();
            $review = $items->map(fn ($item) => ['item' => $item, 'q' => $item->question, 'mine' => $mine->get($item->position), 'theirs' => $theirs->get($item->position)]);
        }

        return view('site.challenge.show', [
            'challenge' => $challenge, 'me' => $me, 'other' => $other, 'closed' => $closed, 'reveal' => $reveal, 'review' => $review,
            'canAccept' => $this->canAccept($request, $challenge),
            'shareUrl' => $challenge->mode === 'link' && $challenge->creator_id === $user->id && $challenge->status === 'waiting' && $challenge->invite_token
                ? route('challenge.join', $challenge->invite_token) : null,
        ]);
    }

    public function accept(Request $request, Challenge $challenge)
    {
        abort_unless($this->canView($request, $challenge), 404);
        Challenges::accept($challenge, $request->user(), $request->session()->get('challenge_link.'.$challenge->code));
        $request->session()->forget('challenge_link.'.$challenge->code);

        return redirect()->route('challenge.show', $challenge->code)->with('success', __('Accepted. Start when you are ready: the clock runs from the first question.'));
    }

    public function decline(Request $request, Challenge $challenge)
    {
        abort_unless($challenge->opponent_id === $request->user()->id, 404);
        Challenges::decline($challenge, $request->user());

        return redirect()->route('challenge.index', ['tab' => 'invites'])->with('success', __('Challenge declined.'));
    }

    public function cancel(Request $request, Challenge $challenge)
    {
        abort_unless($challenge->creator_id === $request->user()->id, 404);

        return Challenges::cancel($challenge, $request->user())
            ? redirect()->route('challenge.index', ['tab' => 'mine'])->with('success', __('Challenge cancelled.'))
            : back()->with('error', __('This challenge can no longer be cancelled.'));
    }

    public function start(Request $request, Challenge $challenge)
    {
        abort_unless($challenge->involves($request->user()), 404);
        if (! Challenges::start($challenge, $request->user())) {
            return redirect()->route('challenge.show', $challenge->code)->with('error', __('This challenge cannot be played now.'));
        }

        return redirect()->route('challenge.play', $challenge->code);
    }

    public function play(Request $request, Challenge $challenge)
    {
        abort_unless($challenge->involves($request->user()), 404);
        Challenges::settle($challenge);
        $player = $challenge->players()->where('user_id', $request->user()->id)->first();
        if (! $player || ! $player->isPlaying()) {
            return redirect()->route('challenge.show', $challenge->code);
        }
        if ($player->secondsLeft() <= 0) {
            Challenges::submit($challenge, $request->user());

            return redirect()->route('challenge.show', $challenge->code)->with('status', __('Time is up. Your answers are saved.'));
        }
        $item = ChallengeQuestion::where('challenge_id', $challenge->id)->where('position', $player->position)->with('question')->first();
        if (! $item || ! $item->question) {
            Challenges::submit($challenge, $request->user());

            return redirect()->route('challenge.show', $challenge->code);
        }
        $challenge->load(['creator', 'opponent', 'paper', 'subject']);

        return response()->view('site.challenge.play', ['challenge' => $challenge, 'player' => $player, 'item' => $item, 'q' => $item->question])
            ->header('Cache-Control', 'no-store, private');
    }

    public function answer(Request $request, Challenge $challenge)
    {
        abort_unless($challenge->involves($request->user()), 404);
        $data = $request->validate([
            'position' => 'required|integer|min:1|max:'.Challenges::HARD_MAX,
            'option' => 'nullable|integer|min:0|max:9',
            'skip' => 'nullable|in:1',
        ]);
        $skip = ($data['skip'] ?? null) === '1';
        $option = ! $skip && isset($data['option']) ? (int) $data['option'] : null;
        if ($option === null && ! $skip) {
            return redirect()->route('challenge.play', $challenge->code)->with('error', __('Pick an answer, or skip the question.'));
        }
        $result = Challenges::answer($challenge, $request->user(), (int) $data['position'], $option);

        return $result === 'finished'
            ? redirect()->route('challenge.show', $challenge->code)->with('success', __('Your answers are in.'))
            : redirect()->route('challenge.play', $challenge->code);
    }

    public function finish(Request $request, Challenge $challenge)
    {
        abort_unless($challenge->involves($request->user()), 404);
        Challenges::submit($challenge, $request->user());

        return redirect()->route('challenge.show', $challenge->code)->with('success', __('Your answers are in.'));
    }

    private function canView(Request $request, Challenge $challenge): bool
    {
        $user = $request->user();
        if ($challenge->involves($user)) {
            return true;
        }
        if ($challenge->mode === 'public') {
            return $challenge->status === 'waiting' && $challenge->opponent_id === null;
        }
        $token = $request->session()->get('challenge_link.'.$challenge->code);

        return $challenge->mode === 'link' && is_string($token) && $challenge->invite_token && hash_equals($challenge->invite_token, $token);
    }

    private function canAccept(Request $request, Challenge $challenge): bool
    {
        $user = $request->user();
        if ($challenge->status !== 'waiting' || $challenge->expires_at->isPast() || $challenge->creator_id === $user->id) {
            return false;
        }

        return $challenge->mode === 'invite' ? $challenge->opponent_id === $user->id : ($challenge->opponent_id === null && $this->canView($request, $challenge));
    }
}
