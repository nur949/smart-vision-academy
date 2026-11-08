<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\DailyQuestionAnswer;
use App\Models\User;
use App\Services\DailyQuestion;
use App\Services\Engagement;
use App\Services\Leaderboard;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class EngageController extends Controller
{
    public function leaderboard(Request $request)
    {
        $weeks = Leaderboard::weeks(8);
        $data = $request->validate([
            'week' => ['nullable', 'date_format:Y-m-d', Rule::in(collect($weeks)->map->toDateString()->all())],
            'type' => ['nullable', Rule::in(array_keys(Leaderboard::categories()))],
            'course' => 'nullable|integer|min:1',
        ]);
        $week = isset($data['week']) ? Carbon::parse($data['week'], 'Asia/Dhaka') : $weeks[0];
        $type = $data['type'] ?? null;
        $courses = Cache::remember('engage:lb-courses', now()->addHour(), fn () => Course::whereHas('exams', fn ($q) => $q->where('is_practice', false))
            ->orderBy('title')->get(['id', 'title'])->toArray());
        $courses = collect($courses)->map(fn ($c) => (object) $c);
        $courseId = isset($data['course']) && $courses->contains('id', (int) $data['course']) ? (int) $data['course'] : null;

        $rows = Leaderboard::rows($week, $type, $courseId);
        $top = array_slice($rows, 0, 50);
        $users = User::whereIn('id', array_column($top, 'user_id'))->get(['id', 'name', 'avatar'])->keyBy('id');
        $mine = $request->user() ? Leaderboard::rankOf($request->user(), $week, $type, $courseId) : null;
        $isCurrent = $week->equalTo($weeks[0]);

        return view('site.engage.leaderboard', compact('weeks', 'week', 'type', 'courses', 'courseId', 'top', 'users', 'mine', 'isCurrent') + ['participants' => count($rows)]);
    }

    /** Answer today's question. Guests keep their answer in the session; students' answers count toward the streak. */
    public function answer(Request $request)
    {
        abort_unless(DailyQuestion::enabled(), 404);
        $today = DailyQuestion::today();
        abort_unless($today, 404);
        $data = $request->validate([
            'question' => 'required|integer',
            'chosen' => 'required|integer|min:0|max:'.(count($today['options']) - 1),
        ]);
        if ((int) $data['question'] !== $today['id']) {
            return response()->json(['message' => __('A new question is up. Refresh the page to see it.')], 409);
        }
        $date = DailyQuestion::date();
        $chosen = (int) $data['chosen'];
        $user = $request->user();

        if ($user && ! $user->isStaff()) {
            $row = DailyQuestionAnswer::firstOrCreate(['user_id' => $user->id, 'date' => $date], [
                'question_id' => $today['id'], 'chosen' => $chosen, 'correct' => $chosen === $today['correct'],
            ]);
            $chosen = (int) $row->chosen;
            if ($row->wasRecentlyCreated) {
                DailyQuestion::forgetStats();
                Engagement::dailyQuestionAnswered($user, $date, (bool) $row->correct);
            }
        } else {
            $key = 'engage_dq.'.$date;
            $chosen = (int) $request->session()->get($key, $chosen);
            $request->session()->put($key, $chosen);
        }
        $stats = DailyQuestion::stats();

        return response()->json([
            'chosen' => $chosen,
            'correct' => $today['correct'],
            'is_correct' => $chosen === $today['correct'],
            'verdict' => $chosen === $today['correct'] ? __('Correct. Well done.') : __('Not correct. The right answer is marked.'),
            'explanation' => $today['explanation'],
            'stats' => $stats['total'] ? __(':n students answered today, :p% correct', ['n' => num($stats['total']), 'p' => num($stats['pct'])]) : '',
        ]);
    }
}
