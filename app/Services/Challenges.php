<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\ChallengeAnswer;
use App\Models\ChallengePlayer;
use App\Models\Paper;
use App\Models\Question;
use App\Models\User;
use App\Notifications\StudentNotice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 1 vs 1 MCQ challenges. The server owns everything that decides a result: the question
 * set and order (fixed at creation), each player's deadline, which question is on screen,
 * and the scoring. The browser only ever sees the current question's text and options;
 * correct answers and explanations go out once the challenge is closed.
 *
 * Winner: more correct answers, then a player who played beats one who did not, then the
 * shorter time. Equal on all three is a draw.
 */
class Challenges
{
    public const MIN_QUESTIONS = 5;

    public const DEFAULT_QUESTIONS = 10;

    public const HARD_MAX = 50;

    public const SECONDS_PER_QUESTION = [30, 45, 60, 90, 120];

    public const DEFAULT_SECONDS = 60;

    /** Answers arriving this long after the deadline still count: the request was sent in time. */
    public const GRACE_SECONDS = 3;

    public const MAX_OPEN_PER_USER = 10;

    /** XP: playing pays a base plus one per correct answer, winning adds a bonus. One award per challenge per player. */
    public const XP_PLAY = 5;

    public const XP_WIN = 10;

    /** Challenges a day that pay XP, so two friends cannot farm points. */
    public const XP_DAILY_LIMIT = 10;

    public static function enabled(): bool
    {
        return (bool) setting('challenge_enabled', true);
    }

    public static function maxQuestions(): int
    {
        return max(self::MIN_QUESTIONS, min(self::HARD_MAX, (int) setting('challenge_max_questions', self::HARD_MAX)));
    }

    public static function expiryHours(): int
    {
        return max(1, min(168, (int) setting('challenge_expiry_hours', 48)));
    }

    /* ------------------------------------------------------------------ question pools */

    /** Usable MCQs of a paper for this user: active, with a correct option, answers released, paper open to them. */
    public static function paperPool(Paper $paper, User $user): array
    {
        if (! $paper->is_active || ! $paper->answers_released || $paper->accessError($user)) {
            return [];
        }

        return $paper->questions()->where('questions.type', 'mcq')->where('questions.is_active', true)
            ->whereNotNull('questions.correct_option')->pluck('questions.id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** Usable MCQs of a subject (and topic) whose answers this user may see. */
    public static function subjectPool(int $subjectId, ?string $topic, User $user): array
    {
        $ids = Question::where('is_active', true)->where('type', 'mcq')->where('subject_id', $subjectId)->whereNotNull('correct_option')
            ->when(filled($topic), fn ($q) => $q->where('topic', $topic))
            ->answerable()->orderBy('id')->limit(3000)->pluck('id')->all();

        return array_map('intval', Question::answerableIds($ids, $user));
    }

    /** User-independent count for the button: hides it when a paper has too few usable MCQs. */
    public static function paperPoolSize(Paper $paper): int
    {
        if (! $paper->is_active || ! $paper->answers_released) {
            return 0;
        }

        return (int) Cache::remember('challenge:pool:p'.$paper->id, 600, fn () => DB::table('paper_question')
            ->join('questions', 'questions.id', '=', 'paper_question.question_id')
            ->where('paper_question.paper_id', $paper->id)->where('questions.type', 'mcq')
            ->where('questions.is_active', true)->whereNotNull('questions.correct_option')
            ->distinct()->count('questions.id'));
    }

    public static function subjectPoolSize(int $subjectId, ?string $topic = null): int
    {
        return (int) Cache::remember('challenge:pool:s'.$subjectId.':'.md5((string) $topic), 600, fn () => Question::where('is_active', true)
            ->where('type', 'mcq')->where('subject_id', $subjectId)->whereNotNull('correct_option')
            ->when(filled($topic), fn ($q) => $q->where('topic', $topic))->answerable()->count());
    }

    /** Topics of a subject that hold enough usable MCQs, with their counts. */
    public static function topics(int $subjectId): Collection
    {
        return Cache::remember('challenge:topics:'.$subjectId, 600, fn () => Question::where('is_active', true)->where('type', 'mcq')
            ->where('subject_id', $subjectId)->whereNotNull('correct_option')->whereNotNull('topic')->where('topic', '!=', '')
            ->answerable()->select('topic', DB::raw('COUNT(*) as n'))->groupBy('topic')->having('n', '>=', self::MIN_QUESTIONS)
            ->orderBy('topic')->pluck('n', 'topic'));
    }

    /**
     * Question ids that cost this user from the free daily allowance: everything outside a free
     * paper and the paper's free taste, unless they have Pro.
     */
    public static function chargeable(User $user, array $ids, ?Paper $paper): array
    {
        if (QbAccess::isPro($user) || ($paper && $paper->is_free)) {
            return [];
        }

        return $paper ? array_values(array_diff($ids, QbAccess::freeInPaper($paper))) : $ids;
    }

    /** Charge the allowance for the whole set or nothing. Throws when today's allowance cannot cover it. */
    private static function charge(User $user, array $ids, ?Paper $paper, string $field): void
    {
        $cost = self::chargeable($user, $ids, $paper);
        if (! $cost) {
            return;
        }
        if (QbAccess::remaining($user) < count($cost)) {
            throw ValidationException::withMessages([$field => __('This challenge needs :n answers from your free daily allowance and you have :left left today. Smart Vision Pro opens every question.', ['n' => num(count($cost)), 'left' => num(QbAccess::remaining($user))])]);
        }
        QbAccess::consume($user, $cost);
    }

    /* ------------------------------------------------------------------ lifecycle */

    /**
     * @param  array{source: string, paper: ?Paper, subject_id: ?int, topic: ?string, question_count: int, seconds: int, mode: string, opponent: ?User}  $data
     */
    public static function create(User $creator, array $data): Challenge
    {
        if (Challenge::where('creator_id', $creator->id)->whereIn('status', ['waiting', 'active'])->where('expires_at', '>', now())->count() >= self::MAX_OPEN_PER_USER) {
            throw ValidationException::withMessages(['mode' => __('You already have :n open challenges. Finish or cancel one first.', ['n' => num(self::MAX_OPEN_PER_USER)])]);
        }
        $paper = $data['source'] === 'paper' ? $data['paper'] : null;
        $pool = $paper ? self::paperPool($paper, $creator) : self::subjectPool((int) $data['subject_id'], $data['topic'], $creator);
        if (count($pool) < self::MIN_QUESTIONS) {
            throw ValidationException::withMessages(['question_count' => __('There are not enough questions with released answers here for a challenge. At least :n are needed.', ['n' => num(self::MIN_QUESTIONS)])]);
        }
        $count = min((int) $data['question_count'], count($pool), self::maxQuestions());
        $picked = collect($pool)->shuffle()->take($count)->values()->all();
        if ($paper) {
            // A paper keeps its own order, so the set reads like the real exam.
            $order = array_flip($pool);
            usort($picked, fn ($a, $b) => $order[$a] <=> $order[$b]);
        }
        $correct = Question::whereIn('id', $picked)->pluck('correct_option', 'id');

        $challenge = DB::transaction(function () use ($creator, $data, $paper, $picked, $correct, $count) {
            self::charge($creator, $picked, $paper, 'question_count');
            $challenge = Challenge::create([
                'code' => Challenge::newCode(),
                'creator_id' => $creator->id,
                'opponent_id' => $data['mode'] === 'invite' ? $data['opponent']->id : null,
                'mode' => $data['mode'],
                'invite_token' => $data['mode'] === 'link' ? Str::random(40) : null,
                'source' => $paper ? 'paper' : 'subject',
                'paper_id' => $paper?->id,
                'subject_id' => $paper ? $paper->subject_id : (int) $data['subject_id'],
                'topic' => $paper ? null : ($data['topic'] ?: null),
                'question_count' => $count,
                'time_limit_seconds' => $count * (int) $data['seconds'],
                'status' => 'waiting',
                'expires_at' => now()->addHours(self::expiryHours()),
            ]);
            $rows = [];
            foreach ($picked as $i => $id) {
                $rows[] = ['challenge_id' => $challenge->id, 'position' => $i + 1, 'question_id' => $id, 'correct_option' => (int) $correct[$id]];
            }
            DB::table('challenge_questions')->insert($rows);
            ChallengePlayer::create(['challenge_id' => $challenge->id, 'user_id' => $creator->id, 'role' => 'creator']);

            return $challenge;
        });

        if ($challenge->mode === 'invite') {
            self::notify($data['opponent'], __('New challenge'), __(':name challenged you to :n MCQs. Accept before :time.', [
                'name' => $creator->name, 'n' => num($count), 'time' => local_date($challenge->expires_at, 'd M Y, h:i A'),
            ]), $challenge, 'info');
        }

        return $challenge;
    }

    /** Take the opponent seat. Throws a validation error with the reason when it is not possible. */
    public static function accept(Challenge $challenge, User $user, ?string $token): Challenge
    {
        self::settle($challenge);
        $creator = DB::transaction(function () use ($challenge, $user, $token) {
            $c = Challenge::whereKey($challenge->id)->lockForUpdate()->firstOrFail();
            $fail = fn (string $msg) => throw ValidationException::withMessages(['challenge' => $msg]);
            if ($c->creator_id === $user->id) {
                $fail(__('You cannot accept your own challenge.'));
            }
            if ($c->status !== 'waiting' || $c->expires_at->isPast()) {
                $fail(__('This challenge is no longer open.'));
            }
            $allowed = match ($c->mode) {
                'invite' => $c->opponent_id === $user->id,
                'link' => $c->opponent_id === null && $token !== null && $c->invite_token !== null && hash_equals($c->invite_token, $token),
                'public' => $c->opponent_id === null,
                default => false,
            };
            if (! $allowed) {
                $fail(__('Someone else has already taken this challenge.'));
            }
            $ids = DB::table('challenge_questions')->where('challenge_id', $c->id)->orderBy('position')->pluck('question_id')->map(fn ($id) => (int) $id)->all();
            $paper = $c->paper_id ? Paper::find($c->paper_id) : null;
            if ($c->source === 'paper' ? (! $paper || $paper->accessError($user)) : count(Question::answerableIds($ids, $user)) !== count($ids)) {
                $fail(__('Some questions in this challenge are not open to your account.'));
            }
            self::charge($user, $ids, $paper, 'challenge');
            $c->forceFill(['opponent_id' => $user->id, 'status' => 'active', 'accepted_at' => now()])->save();
            ChallengePlayer::create(['challenge_id' => $c->id, 'user_id' => $user->id, 'role' => 'opponent']);

            return User::find($c->creator_id);
        });
        if ($creator) {
            self::notify($creator, __('Challenge accepted'), __(':name accepted your challenge. The result comes when you have both played.', ['name' => $user->name]), $challenge, 'success');
        }

        return $challenge->refresh();
    }

    public static function decline(Challenge $challenge, User $user): void
    {
        $done = DB::transaction(function () use ($challenge, $user) {
            $c = Challenge::whereKey($challenge->id)->lockForUpdate()->firstOrFail();
            if ($c->mode !== 'invite' || $c->opponent_id !== $user->id || $c->status !== 'waiting') {
                return false;
            }
            $c->forceFill(['status' => 'declined', 'finished_at' => now()])->save();

            return true;
        });
        if ($done && ($creator = User::find($challenge->creator_id))) {
            self::notify($creator, __('Challenge declined'), __(':name declined your challenge.', ['name' => $user->name]), $challenge, 'info');
        }
    }

    public static function cancel(Challenge $challenge, User $user): bool
    {
        return DB::transaction(function () use ($challenge, $user) {
            $c = Challenge::whereKey($challenge->id)->lockForUpdate()->firstOrFail();
            if ($c->creator_id !== $user->id || $c->status !== 'waiting') {
                return false;
            }
            $c->forceFill(['status' => 'cancelled', 'finished_at' => now()])->save();

            return true;
        });
    }

    /** Start the clock for this player, once. Returns the player row or null when they cannot play. */
    public static function start(Challenge $challenge, User $user): ?ChallengePlayer
    {
        self::settle($challenge);

        return DB::transaction(function () use ($challenge, $user) {
            $c = Challenge::whereKey($challenge->id)->lockForUpdate()->firstOrFail();
            $player = ChallengePlayer::where('challenge_id', $c->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $player || $player->isDone()) {
                return null;
            }
            if ($player->hasStarted()) {
                return $player;
            }
            $open = $player->role === 'creator' ? in_array($c->status, ['waiting', 'active'], true) : $c->status === 'active';
            if (! $open || $c->expires_at->isPast()) {
                return null;
            }
            $now = now();
            $player->forceFill(['started_at' => $now, 'deadline_at' => $now->copy()->addSeconds($c->time_limit_seconds), 'position' => 1])->save();

            return $player;
        });
    }

    /**
     * Record the answer for the question on screen. $option null skips it. Returns 'saved',
     * 'finished' (that was the last one, or time ran out) or 'stale' (not the current question).
     */
    public static function answer(Challenge $challenge, User $user, int $position, ?int $option): string
    {
        $result = DB::transaction(function () use ($challenge, $user, $position, $option) {
            $player = ChallengePlayer::where('challenge_id', $challenge->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $player || ! $player->isPlaying()) {
                return 'finished';
            }
            if (now()->greaterThan($player->deadline_at->copy()->addSeconds(self::GRACE_SECONDS))) {
                self::finishPlayer($player, $challenge);

                return 'finished';
            }
            if ($position !== $player->position) {
                return 'stale';
            }
            $item = DB::table('challenge_questions')->where('challenge_id', $challenge->id)->where('position', $position)->first();
            if (! $item) {
                return 'stale';
            }
            if ($option !== null) {
                $options = Question::whereKey($item->question_id)->value('options');
                if ($option < 0 || $option >= count(is_array($options) ? $options : [])) {
                    return 'stale';
                }
            }
            ChallengeAnswer::create([
                'challenge_player_id' => $player->id, 'position' => $position, 'selected_option' => $option,
                'is_correct' => $option !== null && $option === (int) $item->correct_option, 'answered_at' => now(),
            ]);
            $player->forceFill(['position' => $position + 1])->save();
            if ($position >= $challenge->question_count) {
                self::finishPlayer($player, $challenge);

                return 'finished';
            }

            return 'saved';
        });
        if ($result === 'finished') {
            self::settle($challenge);
        }

        return $result;
    }

    /** The player stops now: what is unanswered stays unanswered. */
    public static function submit(Challenge $challenge, User $user): void
    {
        DB::transaction(function () use ($challenge, $user) {
            $player = ChallengePlayer::where('challenge_id', $challenge->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($player && $player->isPlaying()) {
                self::finishPlayer($player, $challenge);
            }
        });
        self::settle($challenge);
    }

    /** Close a player's run and total it. Call inside a transaction with the player row locked. */
    private static function finishPlayer(ChallengePlayer $player, Challenge $challenge): void
    {
        $answers = DB::table('challenge_answers')->where('challenge_player_id', $player->id)
            ->selectRaw('SUM(is_correct = 1) as c, SUM(selected_option IS NOT NULL AND is_correct = 0) as w')->first();
        $end = now()->min($player->deadline_at);
        $player->forceFill([
            'finished_at' => now(),
            'correct' => (int) $answers->c,
            'wrong' => (int) $answers->w,
            'unanswered' => max(0, $challenge->question_count - (int) $answers->c - (int) $answers->w),
            'time_ms' => max(0, (int) $player->started_at->diffInMilliseconds($end)),
            'position' => $challenge->question_count + 1,
        ])->save();
        rescue(fn () => Engagement::questionAnswered($player->user_id ? User::find($player->user_id) : null));
    }

    /**
     * Move a challenge on from what the clock says: close players whose time is up, expire an
     * unanswered invite, and decide the result once both are done or the window has closed.
     */
    public static function settle(Challenge $challenge): void
    {
        if (! $challenge->isOpen()) {
            return;
        }
        $finished = DB::transaction(function () use ($challenge) {
            $c = Challenge::whereKey($challenge->id)->lockForUpdate()->first();
            if (! $c || ! $c->isOpen()) {
                return null;
            }
            $players = ChallengePlayer::where('challenge_id', $c->id)->lockForUpdate()->get();
            $cutoff = now()->subSeconds(self::GRACE_SECONDS);
            foreach ($players as $p) {
                if ($p->isPlaying() && $p->deadline_at->lessThan($cutoff)) {
                    self::finishPlayer($p, $c);
                }
            }
            $playing = $players->contains(fn ($p) => $p->isPlaying());
            $windowClosed = $c->expires_at->isPast();

            if ($c->status === 'waiting') {
                if ($windowClosed && ! $playing) {
                    $c->forceFill(['status' => 'expired', 'finished_at' => now()])->save();
                }

                return null;
            }
            $bothDone = $players->count() === 2 && $players->every(fn ($p) => $p->isDone());
            if (! $bothDone && ! ($windowClosed && ! $playing)) {
                return null;
            }
            if (! $players->contains(fn ($p) => $p->hasStarted())) {
                $c->forceFill(['status' => 'expired', 'finished_at' => now()])->save();

                return null;
            }
            [$winner, $draw] = self::decide($players);
            $c->forceFill(['status' => 'finished', 'finished_at' => now(), 'winner_id' => $winner?->user_id, 'is_draw' => $draw])->save();
            self::awardXp($c, $players);

            return [$c, $players];
        });
        $challenge->refresh();
        if ($finished) {
            [$c, $players] = $finished;
            foreach ($players as $p) {
                $user = User::find($p->user_id);
                if (! $user) {
                    continue;
                }
                $verdict = $c->is_draw ? __('It is a draw.') : ($c->winner_id === $user->id ? __('You won.') : __('You did not win this time.'));
                self::notify($user, __('Challenge result'), $verdict.' '.__('See both scores and the answers.'), $c, $c->winner_id === $user->id ? 'success' : 'info');
            }
        }
    }

    /** @return array{0: ?ChallengePlayer, 1: bool} */
    public static function decide(Collection $players): array
    {
        if ($players->count() < 2) {
            return [$players->first(), false];
        }
        $rank = fn (ChallengePlayer $p) => [$p->correct, $p->hasStarted() ? 1 : 0, $p->time_ms === null ? PHP_INT_MIN : -$p->time_ms];
        [$a, $b] = [$players->values()[0], $players->values()[1]];
        $cmp = $rank($a) <=> $rank($b);

        return $cmp === 0 ? [null, true] : [$cmp > 0 ? $a : $b, false];
    }

    private static function awardXp(Challenge $c, Collection $players): void
    {
        $since = now('Asia/Dhaka')->startOfDay()->tz(config('app.timezone'));
        foreach ($players as $p) {
            if (! $p->hasStarted() || ! ($user = User::find($p->user_id))) {
                continue;
            }
            $today = DB::table('xp_events')->where('user_id', $user->id)->where('source', 'challenge')->where('created_at', '>=', $since)->count();
            if ($today >= self::XP_DAILY_LIMIT) {
                continue;
            }
            $points = self::XP_PLAY + $p->correct + ($c->winner_id === $user->id ? self::XP_WIN : 0);
            Xp::award($user, 'challenge', 'c'.$c->id, $points);
        }
    }

    /** Close what the clock has already decided among this user's open challenges. */
    public static function settleFor(User $user): void
    {
        Challenge::involving($user->id)->whereIn('status', ['waiting', 'active'])
            ->where(fn ($w) => $w->where('expires_at', '<=', now())->orWhereHas('players', fn ($p) => $p->whereNull('finished_at')->whereNotNull('deadline_at')->where('deadline_at', '<', now()->subSeconds(self::GRACE_SECONDS))))
            ->limit(30)->get()->each(fn (Challenge $c) => self::settle($c));
    }

    private static function notify(User $user, string $title, string $message, Challenge $challenge, string $kind): void
    {
        rescue(fn () => $user->notify(new StudentNotice($title, $message, route('challenge.show', $challenge->code), $kind)));
    }

    /** Safe search result for the invite picker: no phone or email beyond a masked hint. */
    public static function searchStudents(User $me, string $term): array
    {
        $term = trim($term);
        $phone = bd_phone($term);
        if (! $phone && mb_strlen($term) < 3) {
            return [];
        }

        return User::where('role', 'student')->where('status', 'active')->whereKeyNot($me->id)
            ->when($phone, fn ($q) => $q->where('phone', $phone), fn ($q) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->orderBy('name')->limit(8)->get(['id', 'name', 'phone', 'institution'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'initials' => initials($u->name),
                'hint' => trim(($u->phone ? substr($u->phone, 0, 3).str_repeat('*', 6).substr($u->phone, -2) : '').($u->institution ? ' · '.Str::limit($u->institution, 40) : '')),
            ])->all();
    }

    public static function at(?Carbon $time): string
    {
        return $time ? local_date($time, 'd M Y, h:i A') : '-';
    }
}
