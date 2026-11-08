<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OsceAttempt;
use App\Models\OsceExam;
use App\Models\User;
use App\Services\OsceRunner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Examiner desk: pick a candidate and a circuit, then mark station by station. */
class OsceController extends Controller
{
    public function examine(Request $request)
    {
        $exams = OsceExam::active()->ordered()->withCount('stations')->get(['id', 'title', 'mode', 'access', 'course_id', 'sort_order']);
        $q = trim((string) $request->get('q'));
        $candidates = $q === '' ? collect() : User::students()->where('status', 'active')
            ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'phone', 'email']);
        $open = OsceAttempt::where('examiner_id', $request->user()->id)->where('status', 'in_progress')
            ->with(['exam:id,title', 'user:id,name,phone'])->latest('id')->limit(20)->get();
        $recent = OsceAttempt::where('examiner_id', $request->user()->id)->where('status', 'completed')
            ->with(['exam:id,title', 'user:id,name,phone'])->latest('completed_at')->limit(10)->get();

        return view('admin.osce.examine', compact('exams', 'candidates', 'open', 'recent', 'q'));
    }

    public function start(Request $request)
    {
        $data = $request->validate([
            'osce_exam_id' => ['required', 'integer', Rule::exists('osce_exams', 'id')->where('is_active', true)],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'student')->where('status', 'active')],
        ]);
        $exam = OsceExam::active()->findOrFail($data['osce_exam_id']);
        $candidate = User::findOrFail($data['user_id']);
        $attempt = OsceRunner::start($exam, $candidate, $request->user());
        if ($attempt->wasRecentlyCreated) {
            ActivityLog::record('create', $attempt, 'Started OSCE '.$exam->title.' for '.$candidate->name);
        }

        return redirect()->route('admin.osce.run', $attempt->code);
    }

    public function attempt(Request $request, OsceAttempt $attempt)
    {
        abort_unless($attempt->isVisibleTo($request->user()), 403);
        $attempt->load(['exam:id,title,slug,pass_percent', 'user:id,name,phone,email', 'examiner:id,name', 'stations']);
        $types = OsceRunner::byType($attempt);

        return view('admin.osce.attempt', compact('attempt', 'types'));
    }
}
