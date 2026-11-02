<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\SyllabusChapter;
use App\Support\CourseFinder;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Help for visitors deciding what to join: the course finder and the public live class schedule. */
class GuideController extends Controller
{
    public function finder(Request $request)
    {
        $data = $request->validate([
            'stage' => 'nullable|in:'.implode(',', array_keys(CourseFinder::STAGES)),
            'goal' => 'nullable|in:'.implode(',', array_keys(CourseFinder::GOALS)),
            'mode' => 'nullable|in:'.implode(',', array_keys(CourseFinder::MODES)),
        ]);
        $answered = isset($data['stage'], $data['goal']);
        $results = $answered ? CourseFinder::recommend($data['stage'], $data['goal'], $data['mode'] ?? 'any') : collect();

        return view('site.guide.finder', ['answers' => $data, 'answered' => $answered, 'results' => $results]);
    }

    /** Syllabus explorer: Subject > Chapter > Topic > MCQs, built from the live question bank. */
    public function syllabus(Request $request)
    {
        $programmes = \App\Models\Programme::active()->ordered()->get(['id', 'name', 'short_name']);
        $programmeId = $request->integer('programme') ?: null;

        $counts = DB::table('questions')->where('is_active', true)->where('type', 'mcq')->whereNotNull('subject_id')
            ->select('subject_id', 'topic', DB::raw('COUNT(*) as n'))->groupBy('subject_id', 'topic')->get()->groupBy('subject_id');
        $subjects = Subject::whereIn('id', $counts->keys())->where('is_active', true)
            ->when($programmeId, fn ($q) => $q->where('programme_id', $programmeId))
            ->orderBy('sort_order')->orderBy('name')->get();
        $chapters = SyllabusChapter::active()->whereIn('subject_id', $subjects->pluck('id'))->ordered()->get()->groupBy('subject_id');

        $tree = $subjects->map(function (Subject $subject) use ($counts, $chapters) {
            $topics = $counts[$subject->id]->mapWithKeys(fn ($r) => [($r->topic ?: '') => (int) $r->n]);
            $grouped = collect();
            $used = [];
            foreach ($chapters[$subject->id] ?? [] as $chapter) {
                $list = collect($chapter->topics ?? [])->map(fn ($t) => trim((string) $t))->filter()
                    ->mapWithKeys(fn ($t) => [$t => $topics[$t] ?? 0]);
                $used = array_merge($used, $list->keys()->all());
                $grouped->push(['title' => $chapter->label(), 'marks' => $chapter->marks, 'topics' => $list]);
            }
            $rest = $topics->except($used);
            if ($rest->isNotEmpty()) {
                $grouped->push(['title' => $grouped->isEmpty() ? null : __('Other topics'), 'marks' => null, 'topics' => $rest]);
            }

            return ['subject' => $subject, 'total' => $topics->sum(), 'chapters' => $grouped];
        })->filter(fn ($row) => $row['total'] > 0)->values();

        $syllabusPdf = \App\Models\Resource::listed()->where('type', 'syllabus')->first(['slug', 'title']);

        return view('site.guide.syllabus', compact('tree', 'programmes', 'programmeId', 'syllabusPdf'));
    }

    public function schedule(Request $request)
    {
        $tz = 'Asia/Dhaka';
        $offset = max(-4, min(8, (int) $request->integer('week')));
        $start = CarbonImmutable::now($tz)->startOfWeek(CarbonImmutable::SATURDAY)->addWeeks($offset);
        $end = $start->addDays(7);
        $courseId = $request->integer('course') ?: null;

        $classes = Lesson::active()->whereNotNull('live_at')
            ->whereBetween('live_at', [$start->utc(), $end->utc()])
            ->whereHas('module', fn ($m) => $m->where('is_active', true)->whereHas('course', fn ($c) => $c->active()))
            ->when($courseId, fn ($q) => $q->whereHas('module', fn ($m) => $m->where('course_id', $courseId)))
            ->with('module:id,course_id,title', 'module.course:id,title,title_bn,slug,mode')
            ->orderBy('live_at')
            ->get(['id', 'module_id', 'title', 'type', 'live_at', 'duration_minutes']);

        $days = collect(range(0, 6))->map(fn ($i) => $start->addDays($i))
            ->map(fn ($day) => ['date' => $day, 'classes' => $classes->filter(fn ($l) => $l->live_at->setTimezone($tz)->isSameDay($day))->values()]);

        $courses = Course::active()->whereHas('modules.lessons', fn ($l) => $l->whereNotNull('live_at')->where('live_at', '>=', now()->subMonth()))
            ->ordered()->get(['id', 'title', 'title_bn']);

        return view('site.guide.schedule', compact('days', 'start', 'end', 'offset', 'courses', 'courseId', 'classes'));
    }
}
