<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\OsceAttempt;
use App\Services\OsceRunner;
use Illuminate\Http\Request;

/** A student's OSCE results: practice runs and circuits marked by an examiner. */
class OsceController extends Controller
{
    public function results(Request $request)
    {
        $attempts = OsceAttempt::where('user_id', $request->user()->id)
            ->where(fn ($q) => $q->where('status', 'completed')->orWhere('mode', 'practice'))
            ->with(['exam:id,title,slug', 'examiner:id,name'])->latest('id')
            ->paginate(20, ['id', 'code', 'osce_exam_id', 'examiner_id', 'mode', 'status', 'score', 'total', 'percentage', 'passed', 'stations_passed', 'started_at', 'completed_at']);

        return view('student.osce.results', compact('attempts'));
    }

    public function result(Request $request, OsceAttempt $attempt)
    {
        abort_unless($attempt->isVisibleTo($request->user()) && $attempt->user_id === $request->user()->id, 404);
        if ($attempt->isOpen()) {
            return redirect()->route('osce.run', $attempt->code);
        }
        $attempt->load(['exam:id,title,slug,pass_percent', 'examiner:id,name', 'stations']);
        $types = OsceRunner::byType($attempt);
        $history = OsceAttempt::where('user_id', $attempt->user_id)->where('osce_exam_id', $attempt->osce_exam_id)->where('status', 'completed')
            ->latest('id')->limit(10)->get(['id', 'code', 'mode', 'percentage', 'passed', 'completed_at'])->reverse()->values();

        return view('student.osce.result', compact('attempt', 'types', 'history'));
    }
}
