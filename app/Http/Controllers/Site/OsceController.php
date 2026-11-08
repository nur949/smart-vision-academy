<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\OsceAttempt;
use App\Models\OsceExam;
use App\Services\OsceRunner;
use Illuminate\Http\Request;

/** Public OSCE list and circuit pages; students start practice circuits from here. */
class OsceController extends Controller
{
    public function index(Request $request)
    {
        $exams = OsceExam::active()->ordered()->with('course:id,title,slug')
            ->withCount(['stations' => fn ($q) => $q->where('osce_checklists.is_active', true)])
            ->get(['id', 'title', 'slug', 'description', 'mode', 'access', 'course_id', 'pass_percent', 'sort_order']);
        $minutes = $this->minutesByExam($exams->pluck('id')->all());

        $recent = $request->user()
            ? OsceAttempt::where('user_id', $request->user()->id)->where(fn ($q) => $q->where('status', 'completed')->orWhere('mode', 'practice'))->with('exam:id,title,slug')->latest('id')->limit(5)
                ->get(['id', 'code', 'osce_exam_id', 'mode', 'status', 'percentage', 'passed', 'started_at', 'completed_at'])
            : collect();

        return view('site.osce.index', compact('exams', 'minutes', 'recent'));
    }

    public function show(Request $request, string $slug)
    {
        $exam = OsceExam::active()->where('slug', $slug)->with('course:id,title,slug')->firstOrFail();
        $stations = $exam->stations()->where('osce_checklists.is_active', true)
            ->get(['osce_checklists.id', 'title', 'slug', 'station_type', 'duration_minutes', 'description']);
        $user = $request->user();
        $access = $exam->accessError($user);

        $attempts = $user
            ? OsceAttempt::where('osce_exam_id', $exam->id)->where('user_id', $user->id)->where(fn ($q) => $q->where('status', 'completed')->orWhere('mode', 'practice'))->latest('id')->limit(10)
                ->get(['id', 'code', 'mode', 'status', 'examiner_id', 'percentage', 'passed', 'stations_passed', 'started_at', 'completed_at'])
            : collect();
        $open = $attempts->first(fn ($a) => $a->status === 'in_progress' && $a->mode === 'practice');

        return view('site.osce.show', compact('exam', 'stations', 'access', 'attempts', 'open'));
    }

    public function start(Request $request, string $slug)
    {
        $exam = OsceExam::active()->where('slug', $slug)->firstOrFail();
        $attempt = OsceRunner::start($exam, $request->user());

        return redirect()->route('osce.run', $attempt->code);
    }

    /** Station time plus reading time per circuit, for the cards. */
    protected function minutesByExam(array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $rows = \Illuminate\Support\Facades\DB::table('osce_exam_station')
            ->join('osce_checklists', 'osce_checklists.id', '=', 'osce_exam_station.osce_checklist_id')
            ->where('osce_checklists.is_active', true)->whereIn('osce_exam_id', $ids)
            ->groupBy('osce_exam_id')->selectRaw('osce_exam_id, SUM(duration_minutes) as m')->pluck('m', 'osce_exam_id');

        return $rows->map(fn ($m) => (int) $m)->all();
    }
}
