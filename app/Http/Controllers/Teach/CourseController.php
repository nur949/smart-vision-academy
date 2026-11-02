<?php

namespace App\Http\Controllers\Teach;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonMaterial;
use App\Models\Module;
use App\Models\Subject;
use App\Models\Taxonomy;
use App\Services\TeachNotifier;
use App\Services\TeacherStats;
use App\Support\Sanitizer;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Teacher's own courses: chapters, lessons, live classes, recordings and lecture materials. */
class CourseController extends Controller
{
    use ScopesToTeacher;

    /** Lesson types a teacher creates here; exam links are built from the exam screens. */
    public const TYPES = ['video', 'live', 'pdf', 'note', 'assignment'];

    /** Live class links must point at a known meeting service over HTTPS. */
    public const LIVE_HOSTS = '~^https://([a-z0-9-]+\.)*(zoom\.us|meet\.google\.com|youtube\.com|youtu\.be|teams\.microsoft\.com|teams\.live\.com|facebook\.com|fb\.me)(/|$)~i';

    public function index(Request $request)
    {
        $courses = TeacherStats::courses($request->user());
        $pending = Lesson::forStaff($request->user())->pendingReview()->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->groupBy('modules.course_id')->selectRaw('modules.course_id, COUNT(*) AS n')->pluck('n', 'course_id');

        return view('teach.courses.index', compact('courses', 'pending'));
    }

    public function show(Request $request, Course $course)
    {
        $this->ownCourse($request, $course);
        $modules = $course->modules()->with(['batch:id,name', 'subject:id,name', 'lessons' => fn ($q) => $q->withCount('allMaterials')])->get();
        $batches = $course->batches()->pluck('name', 'id');
        $subjects = Subject::orderBy('name')->pluck('name', 'id');

        return view('teach.courses.show', compact('course', 'modules', 'batches', 'subjects'));
    }

    public function storeModule(Request $request, Course $course)
    {
        $this->ownCourse($request, $course);
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'batch_id' => ['nullable', 'integer', Rule::exists('batches', 'id')->where('course_id', $course->id)],
            'subject_id' => 'nullable|integer|exists:subjects,id',
        ]);
        $module = $course->modules()->create([
            'title' => clean_dashes(trim($data['title'])), 'batch_id' => $data['batch_id'] ?? null, 'subject_id' => $data['subject_id'] ?? null,
            'sort_order' => (int) $course->modules()->max('sort_order') + 1, 'is_active' => true,
        ]);
        ActivityLog::record('teach.module', $module, 'Added chapter '.$module->title.' to '.$course->title);

        return redirect()->route('teach.courses.show', $course)->with('success', __('Chapter added. Now add its lessons.'));
    }

    public function create(Request $request, Course $course)
    {
        $this->ownCourse($request, $course);
        $lesson = new Lesson(['type' => $request->get('type') === 'live' ? 'live' : 'video', 'is_active' => true, 'module_id' => (int) $request->get('module')]);

        return view('teach.lessons.form', ['course' => $course, 'lesson' => $lesson, 'modules' => $course->modules()->pluck('title', 'id')]);
    }

    public function store(Request $request, Course $course)
    {
        $this->ownCourse($request, $course);
        $lesson = new Lesson;
        $this->save($request, $course, $lesson);
        ActivityLog::record('teach.lesson', $lesson, 'Added lesson '.$lesson->title);
        if ($lesson->type === 'live' && $request->boolean('notify')) {
            TeachNotifier::liveClass($lesson);
        }

        return redirect()->route('teach.courses.show', $course)->with('success', $this->savedMessage($lesson));
    }

    public function edit(Request $request, Lesson $lesson)
    {
        $this->ownLesson($request, $lesson);
        $course = $lesson->module->course;

        return view('teach.lessons.form', ['course' => $course, 'lesson' => $lesson, 'modules' => $course->modules()->pluck('title', 'id')]);
    }

    public function update(Request $request, Lesson $lesson)
    {
        $this->ownLesson($request, $lesson);
        $course = $lesson->module->course;
        $this->save($request, $course, $lesson);
        ActivityLog::record('teach.lesson', $lesson, 'Updated lesson '.$lesson->title);

        return redirect()->route('teach.courses.show', $course)->with('success', $this->savedMessage($lesson));
    }

    protected function save(Request $request, Course $course, Lesson $lesson): void
    {
        $data = $request->validate([
            'module_id' => ['required', 'integer', Rule::exists('modules', 'id')->where('course_id', $course->id)],
            'type' => ['required', Rule::in(self::TYPES)],
            'title' => 'required|string|max:200',
            'video_url' => 'nullable|url|max:255',
            'live_url' => ['nullable', 'required_if:type,live', 'url', 'max:255', 'regex:'.self::LIVE_HOSTS],
            'live_at' => 'nullable|required_if:type,live|date',
            'duration_minutes' => 'nullable|integer|min:1|max:600',
            'body' => 'nullable|string|max:20000',
            'file' => 'nullable|file|mimes:'.implode(',', array_merge(Uploader::DOC_EXT, Uploader::IMAGE_EXT)).'|max:51200',
            'publish_at' => 'nullable|date',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ], ['live_url.regex' => __('Use a Zoom, Google Meet, Teams or YouTube Live link that starts with https.')]);
        $this->checkVideoUrl($data['video_url'] ?? null);

        $lesson->fill([
            'module_id' => $data['module_id'], 'type' => $data['type'], 'title' => clean_dashes(trim($data['title'])),
            'video_url' => $data['video_url'] ?? null, 'live_url' => $data['live_url'] ?? null, 'live_at' => $data['live_at'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? null, 'publish_at' => $data['publish_at'] ?? null,
            'body' => filled($data['body'] ?? null) ? Sanitizer::html(clean_dashes($data['body'])) : null,
            'allow_download' => $request->boolean('allow_download'), 'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? ($lesson->exists ? $lesson->sort_order : (int) Lesson::where('module_id', $data['module_id'])->max('sort_order') + 1),
        ]);
        if ($lesson->isDirty('live_at')) {
            $lesson->students_notified_at = null;
        }
        if ($request->hasFile('file')) {
            Uploader::delete($lesson->file);
            $lesson->file = Uploader::store($request->file('file'), 'lessons', true);
        } elseif ($request->boolean('remove_file')) {
            Uploader::delete($lesson->file);
            $lesson->file = null;
        }
        $lesson->save();
    }

    protected function checkVideoUrl(?string $url): void
    {
        if ($url && ! video_embed($url)) {
            throw ValidationException::withMessages(['video_url' => __('Use a YouTube, Vimeo or Google Drive video link.')]);
        }
    }

    protected function savedMessage(Lesson $lesson): string
    {
        return $lesson->isApproved() ? __('Lesson saved.') : __('Lesson saved. Students will see it after the academy approves it.');
    }

    /** Teacher preview of a private lesson file, approved or not. */
    public function file(Request $request, Lesson $lesson)
    {
        $this->ownLesson($request, $lesson);

        return $this->stream($lesson->file);
    }

    public function material(Request $request, LessonMaterial $material)
    {
        $this->ownLesson($request, $material->lesson);
        if (! $material->file && $material->url) {
            return redirect()->away($material->url);
        }

        return $this->stream($material->file);
    }

    protected function stream(?string $path)
    {
        $abs = Uploader::absolute($path);
        abort_unless($abs, 404);

        return response()->file($abs, ['Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    /* ---------------- Recording and PDF materials ---------------- */

    public function recording(Request $request, Lesson $lesson)
    {
        $this->ownLesson($request, $lesson);
        $lesson->load('allMaterials');

        return view('teach.lessons.recording', compact('lesson'));
    }

    public function saveRecording(Request $request, Lesson $lesson)
    {
        $this->ownLesson($request, $lesson);
        $data = $request->validate([
            'video_url' => 'nullable|required_without:video|url|max:255',
            'video' => 'nullable|required_without:video_url|file|mimes:'.implode(',', Uploader::VIDEO_EXT).'|max:102400',
        ]);

        if (! empty($data['video_url'])) {
            $this->checkVideoUrl($data['video_url']);
            $lesson->video_url = $data['video_url'];
            // After the class the lesson becomes a recorded lecture, so it shows under Recordings.
            if ($lesson->type === 'live' && $lesson->live_at?->isPast()) {
                $lesson->type = 'video';
            }
            $lesson->save();
        }
        if ($request->hasFile('video')) {
            $lesson->allMaterials()->create([
                'title' => __('Class recording'), 'file' => Uploader::store($request->file('video'), 'lesson-materials', true),
                'allow_download' => false, 'sort_order' => (int) $lesson->allMaterials()->max('sort_order') + 1,
            ]);
        }
        ActivityLog::record('teach.recording', $lesson, 'Attached a recording to '.$lesson->title);

        return back()->with('success', LessonMaterial::approvalRequired() ? __('Recording added. Students will see it after the academy approves it.') : __('Recording added.'));
    }

    public function storeMaterial(Request $request, Lesson $lesson)
    {
        $this->ownLesson($request, $lesson);
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'file' => 'nullable|required_without:url|file|mimes:pdf|max:51200',
            'url' => 'nullable|required_without:file|url|max:255',
            'allow_download' => 'nullable|boolean',
        ]);
        $material = $lesson->allMaterials()->create([
            'title' => clean_dashes(trim($data['title'])),
            'file' => $request->hasFile('file') ? Uploader::store($request->file('file'), 'lesson-materials', true) : null,
            'url' => $request->hasFile('file') ? null : $data['url'],
            'allow_download' => $request->boolean('allow_download'),
            'sort_order' => (int) $lesson->allMaterials()->max('sort_order') + 1,
        ]);
        ActivityLog::record('teach.material', $material, 'Added material '.$material->title.' to '.$lesson->title);

        return back()->with('success', $material->isApproved() ? __('Material added.') : __('Material added. Students will see it after the academy approves it.'));
    }

    public function destroyMaterial(Request $request, LessonMaterial $material)
    {
        $this->ownLesson($request, $material->lesson);
        Uploader::delete($material->file);
        ActivityLog::record('teach.material.delete', $material, 'Removed material '.$material->title);
        $material->delete();

        return back()->with('success', __('Material removed.'));
    }

    /* ---------------- Live classes ---------------- */

    public function live(Request $request)
    {
        $me = $request->user();
        $base = fn () => Lesson::forStaff($me)->with('module.course:id,title', 'module.batch:id,name')->where('type', 'live');

        $soon = $base()->where('is_active', true)->whereBetween('live_at', [now()->subHours(2), now()->addHours(3)])->orderBy('live_at')->get();
        $upcoming = $base()->where('live_at', '>', now()->addHours(3))->orderBy('live_at')->limit(30)->get();
        $needsRecording = $base()->whereNull('video_url')->whereBetween('live_at', [now()->subDays(30), now()->subHours(2)])->latest('live_at')->limit(20)->get();
        $modules = $this->ownModules($request);

        return view('teach.live', compact('soon', 'upcoming', 'needsRecording', 'modules'));
    }

    public function schedule(Request $request)
    {
        $ownModuleIds = Module::forStaff($request->user())->pluck('id')->all();
        $data = $request->validate([
            'module_id' => ['required', 'integer', Rule::in($ownModuleIds)],
            'title' => 'required|string|max:200',
            'live_at' => 'required|date|after:now',
            'live_url' => ['required', 'url', 'max:255', 'regex:'.self::LIVE_HOSTS],
            'duration_minutes' => 'nullable|integer|min:10|max:600',
        ], ['live_url.regex' => __('Use a Zoom, Google Meet, Teams or YouTube Live link that starts with https.')]);

        $lesson = Lesson::create([
            'module_id' => $data['module_id'], 'type' => 'live', 'title' => clean_dashes(trim($data['title'])),
            'live_at' => $data['live_at'], 'live_url' => $data['live_url'], 'duration_minutes' => $data['duration_minutes'] ?? 60,
            'is_active' => true, 'sort_order' => (int) Lesson::where('module_id', $data['module_id'])->max('sort_order') + 1,
        ]);
        ActivityLog::record('teach.live', $lesson, 'Scheduled live class '.$lesson->title);

        if (! $lesson->isApproved()) {
            return back()->with('success', __('Class scheduled. Students get the notice as soon as the academy approves it.'));
        }
        $sent = $request->boolean('notify') ? TeachNotifier::liveClass($lesson) : 0;

        return back()->with('success', __('Class scheduled. :n students notified.', ['n' => num($sent)]));
    }

    public function notify(Request $request, Lesson $lesson)
    {
        $this->ownLesson($request, $lesson);
        if (! $lesson->isApproved()) {
            return back()->with('error', __('This class is waiting for approval. Students are notified once it is approved.'));
        }
        if ($lesson->students_notified_at) {
            return back()->with('error', __('Students were already notified about this class.'));
        }
        $sent = TeachNotifier::liveClass($lesson);

        return back()->with('success', __(':n students notified.', ['n' => num($sent)]));
    }
}
