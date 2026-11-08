<?php

namespace App\Services;

use App\Events\DailyMcqReady;
use App\Models\DailyMcqResult;
use App\Models\Question;
use App\Models\User;
use App\Notifications\DailyMcqNotice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Ten questions a day for everyone. The set is picked with a seed made from the
 * date, so it is the same on every server and after a cache clear, and it mixes
 * subjects round-robin so one big subject cannot fill the whole set.
 */
class DailyMcq
{
    public static function today(): string
    {
        return now('Asia/Dhaka')->toDateString();
    }

    public static function size(): int
    {
        return min(30, max(3, (int) setting('exampro_daily_size', 10)));
    }

    /** @return int[] */
    public static function questionIds(?string $date = null): array
    {
        $date ??= self::today();

        return cache()->remember('exampro.daily.'.$date, now()->addDays(2), function () use ($date) {
            $pool = Question::where('type', 'mcq')->where('is_active', true)->whereNotNull('options')->whereNotNull('correct_option')
                ->answerable()->orderBy('id')->get(['id', 'subject_id']);
            if ($pool->isEmpty()) {
                return [];
            }
            $random = new Randomizer(new Mt19937(crc32('sva-daily-'.$date)));
            $groups = $pool->groupBy(fn ($q) => (int) $q->subject_id)->map(fn ($g) => $random->shuffleArray($g->pluck('id')->all()))->all();
            $order = $random->shuffleArray(array_keys($groups));

            $picked = [];
            while (count($picked) < self::size() && $groups) {
                foreach ($order as $key) {
                    if (! empty($groups[$key])) {
                        $picked[] = array_shift($groups[$key]);
                    }
                    if (count($picked) >= self::size()) {
                        break;
                    }
                }
                $groups = array_filter($groups);
            }

            return $picked;
        });
    }

    public static function questions(?string $date = null): Collection
    {
        $ids = self::questionIds($date);
        $byId = Question::whereIn('id', $ids)->with('subject:id,name,name_bn')->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $byId->get($id))->filter()->values();
    }

    /**
     * Check one answer. For a logged-in student the first answer to a question is
     * kept and the day's score recalculated on the server.
     */
    public static function check(int $questionId, int $option, ?User $user): array
    {
        $date = self::today();
        $ids = self::questionIds($date);
        abort_unless(in_array($questionId, $ids, true), 404);
        $q = Question::findOrFail($questionId);
        abort_unless(array_key_exists($option, $q->options ?? []), 422);

        $out = ['correct' => (int) $q->correct_option, 'is_correct' => $option === (int) $q->correct_option, 'explanation' => (string) $q->explanation];
        if (! $user) {
            return $out;
        }

        $fresh = false;
        $result = DB::transaction(function () use ($user, $date, $ids, $questionId, $option, &$fresh) {
            $row = DailyMcqResult::where('user_id', $user->id)->whereDate('date', $date)->lockForUpdate()->first()
                ?? DailyMcqResult::create(['user_id' => $user->id, 'date' => $date, 'total' => count($ids), 'answers' => []]);
            $answers = $row->answers ?? [];
            if (! array_key_exists((string) $questionId, $answers)) {
                $answers[(string) $questionId] = $option;
                $correct = Question::whereIn('id', array_map('intval', array_keys($answers)))->pluck('correct_option', 'id');
                $score = collect($answers)->filter(fn ($picked, $id) => (int) $picked === (int) ($correct[(int) $id] ?? -1))->count();
                $row->forceFill(['answers' => $answers, 'score' => $score, 'total' => count($ids)])->save();
                $fresh = true;
            }

            return $row;
        });
        $kept = (int) $result->answers[(string) $questionId];
        if ($fresh) {
            \App\Services\Engagement::questionAnswered($user, $questionId, $kept === (int) $q->correct_option, 'd');
        }

        return ['picked' => $kept, 'is_correct' => $kept === (int) $q->correct_option, 'score' => $result->score, 'answered' => count($result->answers)] + $out;
    }

    /**
     * Prepare the day's set and tell opted-in students. Safe to run more than once a day:
     * the notification goes out only on the first run.
     */
    public static function prepareAndNotify(?string $date = null): int
    {
        $date ??= self::today();
        $count = count(self::questionIds($date));
        if (! $count || (string) setting('exampro_daily_notify', '1') !== '1' || ! cache()->add('exampro.daily.notified.'.$date, true, now()->addDays(2))) {
            return 0;
        }
        $label = local_date(Carbon::parse($date), 'd M Y');
        $sent = 0;
        User::where('role', 'student')->where('daily_mcq_alerts', true)->where('status', 'active')->select('id', 'name', 'email', 'phone')
            ->chunkById(200, function ($users) use (&$sent, $label, $count) {
                Notification::send($users, new DailyMcqNotice(
                    'Today\'s '.$count.' MCQ are ready',
                    'Daily practice for '.$label.'. Answer all '.$count.' questions and see your score instantly.',
                    route('exampro.daily'),
                ));
                $sent += $users->count();
            });
        // Push and SMS channels hook in here: listen for DailyMcqReady.
        event(new DailyMcqReady($date, $count));

        return $sent;
    }
}
