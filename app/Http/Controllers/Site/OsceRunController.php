<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Osce\MarkStationRequest;
use App\Models\OsceAttempt;
use App\Services\OsceRunner;
use Illuminate\Http\Request;

/**
 * The station screen. Candidates reach it under /osce/run for practice
 * circuits; examiners under the admin prefix (staff gate, two-step check)
 * for examined circuits. Both share this controller and one view.
 */
class OsceRunController extends Controller
{
    public function show(Request $request, OsceAttempt $attempt)
    {
        $this->guard($request, $attempt);
        if (! $attempt->isOpen()) {
            return redirect($this->resultUrl($request, $attempt));
        }
        $station = OsceRunner::sync($attempt);
        if (! $station) {
            return redirect($this->resultUrl($request, OsceRunner::end($attempt)));
        }
        $attempt->load(['exam:id,title,slug,pass_percent,reading_seconds', 'user:id,name,phone', 'examiner:id,name']);
        $stations = $attempt->stations()->get(['id', 'position', 'station', 'phase', 'score', 'total', 'passed']);

        return view('site.osce.run', [
            'attempt' => $attempt,
            'station' => $station,
            'stations' => $stations,
            'examiner' => $attempt->isExamined(),
            'route' => $this->prefix($request),
        ]);
    }

    public function begin(Request $request, OsceAttempt $attempt)
    {
        $this->guard($request, $attempt);
        OsceRunner::skipReading($attempt, $this->position($request));

        return redirect()->route($this->prefix($request), $attempt->code);
    }

    public function finish(Request $request, OsceAttempt $attempt)
    {
        $this->guard($request, $attempt);
        OsceRunner::endStation($attempt, $this->position($request));

        return redirect()->route($this->prefix($request), $attempt->code);
    }

    public function draft(MarkStationRequest $request, OsceAttempt $attempt)
    {
        $this->guard($request, $attempt);
        OsceRunner::draft($attempt, (int) $request->validated('position'), $request->validated());

        return response()->json(['saved' => true]);
    }

    public function mark(MarkStationRequest $request, OsceAttempt $attempt)
    {
        $this->guard($request, $attempt);
        $attempt = OsceRunner::mark($attempt, (int) $request->validated('position'), $request->validated());

        return $attempt->isOpen()
            ? redirect()->route($this->prefix($request), $attempt->code)
            : redirect($this->resultUrl($request, $attempt))->with('success', __('OSCE finished. Here is the result.'));
    }

    public function end(Request $request, OsceAttempt $attempt)
    {
        $this->guard($request, $attempt);
        $attempt = OsceRunner::end($attempt);

        return redirect($this->resultUrl($request, $attempt))->with('success', __('OSCE ended. Stations not marked score zero.'));
    }

    protected function guard(Request $request, OsceAttempt $attempt): void
    {
        $viaAdmin = $request->routeIs('admin.*');
        abort_unless($attempt->isRunBy($request->user()) && $viaAdmin === $attempt->isExamined(), 403);
    }

    protected function position(Request $request): int
    {
        return (int) $request->validate(['position' => ['required', 'integer', 'min:1', 'max:8']])['position'];
    }

    protected function prefix(Request $request): string
    {
        return $request->routeIs('admin.*') ? 'admin.osce.run' : 'osce.run';
    }

    protected function resultUrl(Request $request, OsceAttempt $attempt): string
    {
        return $request->routeIs('admin.*') ? route('admin.osce.attempt', $attempt->id) : route('student.osce.result', $attempt->code);
    }
}
