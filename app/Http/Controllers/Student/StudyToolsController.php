<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\FlashcardCard;
use App\Models\FlashcardDeck;
use App\Models\FlashcardReview;
use App\Models\StudyPlan;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Student area: spaced-repetition flashcards and the personal study planner. */
class StudyToolsController extends Controller
{
    private const PLANS_PER_DAY = 30;

    public function flashcards(Request $request)
    {
        $decks = FlashcardDeck::active()
            ->withCount(['cards' => fn ($q) => $q->where('is_active', true)])
            ->ordered()
            ->get(['id', 'title', 'title_bn', 'slug', 'description']);
        $stats = FlashcardReview::deckStats($request->user()->id);

        return view('student.toolstudy.flashcards', [
            'decks' => $decks,
            'stats' => $stats,
            'dueToday' => $stats->sum('due'),
            'started' => $stats->sum('seen'),
        ]);
    }

    public function review(Request $request, FlashcardCard $card)
    {
        $data = $request->validate(['rating' => ['required', Rule::in(array_keys(FlashcardReview::RATINGS))]]);
        abort_unless($card->is_active && $card->deck()->where('is_active', true)->exists(), 404);
        $userId = $request->user()->id;

        $review = DB::transaction(function () use ($userId, $card, $data) {
            FlashcardReview::createOrFirst(['user_id' => $userId, 'card_id' => $card->id], ['ease' => 2.5]);
            $review = FlashcardReview::where('user_id', $userId)->where('card_id', $card->id)->lockForUpdate()->first();
            $review->schedule($data['rating']);
            $review->save();

            return $review;
        });
        \App\Services\Streak::touch($request->user());

        return response()->json([
            'again' => $data['rating'] === 'again',
            'interval_days' => $review->interval_days,
            'due' => local_date($review->due_at, 'd M Y'),
        ]);
    }

    public function planner(Request $request)
    {
        $request->validate(['week' => 'nullable|date_format:Y-m-d']);
        $start = Carbon::parse($request->query('week', today()->toDateString()))->startOfWeek(Carbon::SATURDAY);
        $end = $start->copy()->addDays(6);

        $plans = StudyPlan::where('user_id', $request->user()->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->with('subject:id,name,name_bn')
            ->orderBy('date')->orderBy('id')
            ->get();
        $byDay = $plans->groupBy(fn ($p) => $p->date->toDateString());

        $days = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));
        $subjects = Subject::hydrate(cache()->remember('toolstudy:planner-subjects', 600, fn () => Subject::active()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'name_bn'])->map->getAttributes()->all()));

        return view('student.toolstudy.planner', [
            'start' => $start,
            'end' => $end,
            'days' => $days,
            'byDay' => $byDay,
            'subjects' => $subjects,
            'planned' => $plans->sum('minutes'),
            'doneMinutes' => $plans->where('done', true)->sum('minutes'),
            'doneCount' => $plans->where('done', true)->count(),
            'total' => $plans->count(),
        ]);
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today()->subYear()->toDateString(), 'before_or_equal:'.today()->addYear()->toDateString()],
            'title' => ['required', 'string', 'max:160'],
            'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('is_active', true)],
            'minutes' => ['nullable', 'integer', 'min:5', 'max:720'],
        ]);
        $userId = $request->user()->id;

        if (StudyPlan::where('user_id', $userId)->whereDate('date', $data['date'])->count() >= self::PLANS_PER_DAY) {
            return back()->withInput()->with('error', __('That day already has :n topics. Finish or remove some first.', ['n' => num(self::PLANS_PER_DAY)]));
        }

        StudyPlan::create([
            'user_id' => $userId,
            'date' => $data['date'],
            'title' => clean_dashes(trim($data['title'])),
            'subject_id' => $data['subject_id'] ?? null,
            'minutes' => $data['minutes'] ?? null,
        ]);

        return redirect()->route('student.planner', ['week' => $data['date']])->with('success', __('Added to your plan.'));
    }

    public function togglePlan(Request $request, StudyPlan $plan)
    {
        $this->own($request, $plan);
        $plan->update(['done' => ! $plan->done]);

        if ($request->wantsJson()) {
            return response()->json(['done' => $plan->done]);
        }

        return redirect()->route('student.planner', ['week' => $plan->date->toDateString()]);
    }

    public function destroyPlan(Request $request, StudyPlan $plan)
    {
        $this->own($request, $plan);
        $week = $plan->date->toDateString();
        $plan->delete();

        return redirect()->route('student.planner', ['week' => $week])->with('success', __('Removed from your plan.'));
    }

    // 404 rather than 403 so other students' plan ids are not confirmed to exist.
    private function own(Request $request, StudyPlan $plan): void
    {
        abort_unless((int) $plan->user_id === (int) $request->user()->id, 404);
    }
}
