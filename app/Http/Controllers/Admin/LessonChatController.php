<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Lesson;
use App\Models\LessonChatMessage;
use App\Support\ChatTranscript;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Import a Zoom or YouTube chat export so students can read it under the class recording. */
class LessonChatController extends Controller
{
    public function index(Request $request)
    {
        $lessons = Lesson::forStaff($request->user())
            ->where(fn ($q) => $q->where('type', 'live')->orWhereNotNull('video_url'))
            ->when(trim((string) $request->get('q')), fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
            ->with('module.course:id,title')
            ->orderByDesc('live_at')->orderByDesc('id')
            ->paginate(25)->withQueryString();
        $counts = LessonChatMessage::whereIn('lesson_id', $lessons->pluck('id'))
            ->selectRaw('lesson_id, count(*) as n')->groupBy('lesson_id')->pluck('n', 'lesson_id');

        return view('admin.community.chat-index', compact('lessons', 'counts'));
    }

    public function form(Request $request, int $lesson)
    {
        $lesson = Lesson::forStaff($request->user())->with('module.course:id,title')->findOrFail($lesson);
        $messages = LessonChatMessage::where('lesson_id', $lesson->id)->orderByRaw('offset_seconds is null, offset_seconds')->orderBy('id')->paginate(50);
        $counts = LessonChatMessage::where('lesson_id', $lesson->id)->selectRaw('source, count(*) as n')->groupBy('source')->pluck('n', 'source');

        return view('admin.community.chat-form', compact('lesson', 'messages', 'counts'));
    }

    public function import(Request $request, int $lesson)
    {
        $lesson = Lesson::forStaff($request->user())->findOrFail($lesson);
        $request->validate([
            'transcript' => 'nullable|string|max:500000',
            'file' => 'nullable|file|mimes:txt|mimetypes:text/plain|max:1024',
        ]);
        $text = $request->hasFile('file') ? (string) file_get_contents($request->file('file')->getRealPath()) : (string) $request->input('transcript');
        $rows = ChatTranscript::parse($text);
        if (! $rows) {
            return back()->withInput()->with('error', 'No chat lines found. Each line should start with a time, for example: 00:12:40 From Rahima Akter : Good evening');
        }

        DB::transaction(function () use ($lesson, $rows, $request) {
            if ($request->boolean('replace')) {
                LessonChatMessage::where('lesson_id', $lesson->id)->where('source', 'import')->delete();
            }
            $now = now();
            foreach (array_chunk($rows, 500) as $chunk) {
                LessonChatMessage::insert(array_map(fn ($r) => [
                    'lesson_id' => $lesson->id, 'name' => $r[1], 'body' => $r[2], 'offset_seconds' => $r[0],
                    'source' => 'import', 'is_hidden' => false, 'created_at' => $now, 'updated_at' => $now,
                ], $chunk));
            }
        });
        ActivityLog::record('import', $lesson, 'Imported '.count($rows).' chat messages for lesson: '.$lesson->title);

        return redirect()->route('admin.community.chat.form', $lesson->id)->with('success', count($rows).' chat messages imported.');
    }

    public function hide(Request $request, int $lesson, int $message)
    {
        $lesson = Lesson::forStaff($request->user())->findOrFail($lesson);
        $row = LessonChatMessage::where('lesson_id', $lesson->id)->findOrFail($message);
        $row->forceFill(['is_hidden' => ! $row->is_hidden])->save();
        return back()->with('success', $row->is_hidden ? 'Message hidden.' : 'Message visible again.');
    }

    public function clear(Request $request, int $lesson)
    {
        $lesson = Lesson::forStaff($request->user())->findOrFail($lesson);
        $source = $request->input('source') === 'live' ? 'live' : 'import';
        $n = LessonChatMessage::where('lesson_id', $lesson->id)->where('source', $source)->delete();
        ActivityLog::record('delete', $lesson, "Deleted {$n} {$source} chat messages for lesson: ".$lesson->title);
        return back()->with('success', $n.' messages deleted.');
    }
}
