<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ForumAnswer extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_hidden' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function question()
    {
        return $this->belongsTo(ForumQuestion::class, 'question_id');
    }

    /** user_id => accepted answer count, only for users who reached the senior badge threshold. */
    public static function seniors(): array
    {
        $min = self::seniorThreshold();
        return cache()->remember('forum.seniors.'.$min, 600, fn () => DB::table('forum_answers')
            ->join('forum_questions', 'forum_questions.accepted_answer_id', '=', 'forum_answers.id')
            ->where('forum_answers.is_hidden', false)
            ->groupBy('forum_answers.user_id')
            ->havingRaw('COUNT(*) >= ?', [$min])
            ->selectRaw('forum_answers.user_id, COUNT(*) as accepted')
            ->pluck('accepted', 'user_id')
            ->map(fn ($n) => (int) $n)->all());
    }

    public static function seniorThreshold(): int
    {
        return max(1, (int) setting('forum_senior_min_accepted', 5));
    }

    public static function forgetSeniors(): void
    {
        cache()->forget('forum.seniors.'.self::seniorThreshold());
    }

    /** Keep the question counters right when moderators hide or delete an answer from the admin. */
    protected static function booted(): void
    {
        $sync = function (ForumAnswer $answer, bool $deleted) {
            $question = ForumQuestion::find($answer->question_id);
            if (! $question) {
                return;
            }
            if (($deleted || $answer->is_hidden) && $question->accepted_answer_id === $answer->id) {
                $question->accepted_answer_id = null;
            }
            $question->answers_count = $question->answers()->where('is_hidden', false)->count();
            $question->save();
            self::forgetSeniors();
        };
        static::updated(function (ForumAnswer $a) use ($sync) {
            if ($a->wasChanged('is_hidden')) {
                $sync($a, false);
            }
        });
        static::deleted(fn (ForumAnswer $a) => $sync($a, true));
    }
}
