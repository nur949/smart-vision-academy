<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\DailyMcqResult;
use App\Models\Exam;
use App\Models\ExamPack;
use App\Models\ExamPurchase;
use App\Models\Paper;
use App\Models\PaymentMethod;
use App\Models\ScholarshipAward;
use App\Services\DailyMcq;
use App\Services\ExamAccess;
use App\Services\ExamCheckout;
use App\Services\Scholarship;
use App\Services\SslCommerz;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Exam system: free tier (weekly, daily 10, free sets, scholarship) and paid tier (packs, subscription). */
class ExamProController extends Controller
{
    public function hub(Request $request)
    {
        $user = $request->user();
        $weekly = $this->currentWeekly();
        $packs = ExamPack::active()->ordered()->withCount('exams')->get();
        $subjectSets = collect(cache()->remember('exampro.hub.subjects.'.app()->getLocale(), now()->addMinutes(10), fn () => Exam::listed()->where('category', 'subject_test')
            ->whereNotNull('subject_id')->where('kind', 'standard')->withCardTotals()->having('questions_count', '>', 0)
            ->with('subject:id,name,name_bn')->orderBy('id')->get(['id', 'title', 'slug', 'tier', 'subject_id', 'duration_minutes'])
            ->groupBy('subject_id')->map(fn ($g) => [
                'subject' => $g->first()->subject ? (is_bn() && $g->first()->subject->name_bn ? $g->first()->subject->name_bn : $g->first()->subject->name) : null,
                'free' => $g->where('tier', 'free')->take(3)->map(fn ($x) => ['title' => $x->title, 'slug' => $x->slug, 'questions' => (int) $x->questions_count])->values()->all(),
                'paid' => $g->where('tier', 'paid')->count(),
            ])->sortBy('subject')->values()->all()));
        $paperCount = cache()->remember('exampro.hub.papers', now()->addMinutes(30), fn () => Paper::listed()->count());
        $scholarship = Exam::where('kind', 'scholarship')->where('is_active', true)->where('is_practice', false)
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()))->orderByRaw('starts_at IS NULL, starts_at')->first();

        $mine = null;
        if ($user) {
            $mine = [
                'subscription' => ExamAccess::subscription($user),
                'packs' => ExamPurchase::where('user_id', $user->id)->activePacks()->with('pack:id,title,title_bn')->orderBy('expires_at')->get(),
                'today' => DailyMcqResult::where('user_id', $user->id)->whereDate('date', DailyMcq::today())->first(),
            ];
        }

        return view('site.exampro.hub', [
            'weekly' => $weekly, 'nextSlot' => $this->nextWeeklySlot(), 'packs' => $packs, 'subjectSets' => $subjectSets,
            'paperCount' => $paperCount, 'scholarship' => $scholarship, 'mine' => $mine, 'dailySize' => DailyMcq::size(),
            'subPrice' => ExamCheckout::subscriptionPrice(), 'subDays' => ExamCheckout::subscriptionDays(),
        ]);
    }

    public function free(Request $request)
    {
        $weekly = $this->currentWeekly();
        $past = Exam::where('kind', 'weekly')->where('is_active', true)->whereNotNull('ends_at')->where('ends_at', '<=', now())
            ->withCount(['attempts as ranked_count' => fn ($q) => $q->whereNotNull('merit_position')])
            ->with(['attempts' => fn ($q) => $q->where('status', 'marked')->whereNotNull('merit_position')->where('merit_position', '<=', 3)
                ->orderBy('merit_position')->with('user:id,name')->select('id', 'exam_id', 'user_id', 'guest_name', 'final_marks', 'total_marks', 'merit_position')])
            ->latest('ends_at')->paginate(8);
        $freeTests = Exam::listed()->where('tier', 'free')->where('kind', 'standard')->where('category', 'model_test')->where('access', 'public')
            ->withCardTotals()->having('questions_count', '>', 0)->orderByDesc('is_featured')->latest()->limit(6)->get();

        return view('site.exampro.free', ['weekly' => $weekly, 'nextSlot' => $this->nextWeeklySlot(), 'past' => $past, 'freeTests' => $freeTests]);
    }

    public function daily(Request $request)
    {
        $user = $request->user();
        $questions = DailyMcq::questions();
        $result = $user ? DailyMcqResult::where('user_id', $user->id)->whereDate('date', DailyMcq::today())->first() : null;
        $recent = $user ? DailyMcqResult::where('user_id', $user->id)->whereDate('date', '<', DailyMcq::today())->latest('date')->limit(7)->get(['date', 'score', 'total']) : collect();

        return view('site.exampro.daily', compact('questions', 'result', 'recent'));
    }

    public function dailyCheck(Request $request)
    {
        $data = $request->validate(['question_id' => 'required|integer', 'option' => 'required|integer|min:0|max:9']);

        return response()->json(DailyMcq::check((int) $data['question_id'], (int) $data['option'], $request->user()));
    }

    public function dailyAlerts(Request $request)
    {
        $on = $request->boolean('on');
        $request->user()->forceFill(['daily_mcq_alerts' => $on])->save();

        return back()->with('success', $on ? __('You will get a notice when the daily MCQ are ready.') : __('Daily MCQ notices are off.'));
    }

    public function pack(Request $request, string $slug)
    {
        $pack = ExamPack::active()->where('slug', $slug)->firstOrFail();
        $exams = $pack->exams()->where('exams.is_active', true)->where('is_practice', false)->withCardTotals()->orderBy('exams.starts_at')->orderBy('exams.id')->get();
        $owned = $request->user() ? ExamPurchase::where('user_id', $request->user()->id)->where('exam_pack_id', $pack->id)->activePacks()->latest('expires_at')->first() : null;

        return view('site.exampro.checkout', $this->checkoutData($request, $pack) + compact('pack', 'exams', 'owned'));
    }

    public function subscribe(Request $request)
    {
        $current = $request->user() ? ExamAccess::subscription($request->user()) : null;
        $paidCount = Exam::where('tier', 'paid')->where('is_active', true)->where('is_practice', false)->count();
        $plans = ExamCheckout::plans();
        $plan = $plans[(int) $request->get('plan')] ?? reset($plans);

        return view('site.exampro.checkout', ['amount' => $plan['price'], 'days' => $plan['days']] + $this->checkoutData($request, null)
            + ['pack' => null, 'exams' => collect(), 'owned' => null, 'current' => $current, 'paidCount' => $paidCount, 'plans' => $plans, 'plan' => $plan]);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate(['kind' => 'required|in:pack,subscription', 'pack' => 'required_if:kind,pack|nullable|string|max:200']);
        $pack = $data['kind'] === 'pack' ? ExamPack::active()->where('slug', $data['pack'])->firstOrFail() : null;
        $back = $pack ? route('exampro.pack', $pack->slug) : route('exampro.subscribe', ['plan' => (int) $request->input('plan', 1)]);
        if ($request->user()->isStaff()) {
            return redirect()->to($back)->with('error', __('Staff accounts cannot buy tests. Use a student account.'));
        }

        try {
            $purchase = ExamCheckout::create($request->user(), $pack, $request->only('payment_method', 'sender_number', 'transaction_id', 'plan'), $request->file('payment_proof'));
        } catch (ValidationException $e) {
            return redirect()->to($back)->withErrors($e->errors())->withInput();
        }

        if ($purchase->isPaid()) {
            return redirect()->route('student.exampro.packs')->with('success', __('Your tests are open now.'));
        }
        if ($purchase->isOnline()) {
            return $this->gateway($purchase);
        }

        return redirect()->route('student.exampro.packs')->with('success', __('Payment details received. We will verify the transaction and open your tests, usually within a few hours.'));
    }

    /** Retry an online payment that did not finish. */
    public function pay(Request $request, ExamPurchase $purchase)
    {
        abort_unless($purchase->user_id === $request->user()->id, 404);
        if ($purchase->status !== 'pending' || ! $purchase->isOnline()) {
            return redirect()->route('student.exampro.packs');
        }

        return $this->gateway($purchase);
    }

    public function scholarship(Request $request)
    {
        $exams = Exam::where('kind', 'scholarship')->where('is_active', true)->where('is_practice', false)
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->withCardTotals()->orderByRaw('starts_at IS NULL, starts_at')->get();
        $awards = collect();
        if ($user = $request->user()) {
            Scholarship::sync($user);
            $awards = ScholarshipAward::where('user_id', $user->id)->with('exam:id,title', 'course:id,title')->latest()->get();
        }

        return view('site.exampro.scholarship', ['exams' => $exams, 'awards' => $awards, 'bands' => Scholarship::bands(), 'cap' => Scholarship::cap(), 'days' => (int) setting('exampro_scholarship_days', 60)]);
    }

    /* ---------------- helpers ---------------- */

    protected function gateway(ExamPurchase $purchase)
    {
        $user = $purchase->user;
        try {
            return redirect()->away(SslCommerz::initiate($purchase, (float) $purchase->amount, [
                'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'address' => $user->address, 'city' => $user->district,
            ], $purchase->itemLabel(), 'Education'));
        } catch (\RuntimeException $e) {
            return redirect()->route('student.exampro.packs')->with('error', __($e->getMessage()));
        }
    }

    protected function checkoutData(Request $request, ?ExamPack $pack): array
    {
        return [
            'methods' => PaymentMethod::for('courses'),
            'amount' => $pack ? $pack->price() : ExamCheckout::subscriptionPrice(),
            'days' => $pack ? (int) $pack->validity_days : ExamCheckout::subscriptionDays(),
            'waiting' => $request->user() ? ExamPurchase::where('user_id', $request->user()->id)->where('kind', $pack ? 'pack' : 'subscription')
                ->where('exam_pack_id', $pack?->id)->awaitingVerification()->first() : null,
        ];
    }

    /** The weekly test that is running now, or the next one scheduled. */
    protected function currentWeekly(): ?Exam
    {
        return Exam::where('kind', 'weekly')->where('is_active', true)->where('is_practice', false)
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->withCardTotals()->orderByRaw('starts_at IS NULL, starts_at')->first();
    }

    /** Next default weekly slot from settings, shown when no test is scheduled yet. */
    protected function nextWeeklySlot(): Carbon
    {
        $day = min(6, max(0, (int) setting('exampro_weekly_day', 5)));
        [$h, $m] = array_pad(array_map('intval', explode(':', (string) setting('exampro_weekly_time', '21:00'))), 2, 0);
        $slot = now('Asia/Dhaka')->startOfDay()->setTime($h, $m);
        while ($slot->dayOfWeek !== $day || $slot->isPast()) {
            $slot->addDay();
        }

        return $slot;
    }
}
