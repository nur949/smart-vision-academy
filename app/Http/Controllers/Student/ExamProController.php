<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\ExamPurchase;
use App\Models\ExamSubscription;
use App\Models\ScholarshipAward;
use App\Services\AttemptAnalytics;
use App\Services\Scholarship;
use Illuminate\Http\Request;

class ExamProController extends Controller
{
    public function packs(Request $request)
    {
        $user = $request->user();
        Scholarship::sync($user);
        $subscriptions = ExamSubscription::where('user_id', $user->id)->latest('ends_at')->limit(6)->get();
        $packs = ExamPurchase::where('user_id', $user->id)->where('kind', 'pack')->where('status', 'paid')
            ->with(['pack' => fn ($q) => $q->withCount('exams')])->latest('expires_at')->get();
        $pending = ExamPurchase::where('user_id', $user->id)->whereIn('status', ['pending', 'failed'])->where('created_at', '>', now()->subDays(30))
            ->with('pack:id,title,title_bn,slug')->latest()->limit(10)->get();
        $awards = ScholarshipAward::where('user_id', $user->id)->with(['exam:id,title', 'course:id,title,slug'])->latest()->get();

        return view('student.exampro.packs', compact('subscriptions', 'packs', 'pending', 'awards'));
    }

    public function analytics(Request $request, ExamAttempt $attempt)
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
        $attempt->load('exam');
        if ($attempt->status === 'in_progress') {
            return redirect()->route('exams.take', $attempt->token);
        }
        if (! $attempt->resultVisible()) {
            return redirect()->route('exams.result', $attempt->attempt_code)->with('status', __('Analytics open once the result is published.'));
        }

        return view('student.exampro.analytics', ['attempt' => $attempt, 'exam' => $attempt->exam, 'a' => AttemptAnalytics::build($attempt)]);
    }
}
