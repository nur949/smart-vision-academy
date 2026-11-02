<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Class chat for enrolled students during a live lesson (polled every few
 * seconds, no websockets). The same messages are shown as a replay under
 * the recording afterwards.
 */
class LessonChatController extends Controller
{
    public function index(Request $request, Lesson $lesson)
    {
        $this->authorizeLesson($request, $lesson);
        $after = max(0, $request->integer('after'));
        $messages = LessonChatMessage::where('lesson_id', $lesson->id)->where('is_hidden', false)
            ->where('id', '>', $after)->orderBy('id')->limit(200)->get();

        return response()->json([
            'open' => self::isOpen($lesson),
            'messages' => $messages->map->toChat()->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Lesson $lesson)
    {
        $this->authorizeLesson($request, $lesson);
        abort_unless(self::isOpen($lesson), 422, __('The class chat is closed.'));
        $data = $request->validate(['body' => 'required|string|max:500']);
        $body = trim(preg_replace('/\s+/u', ' ', clean_dashes(strip_tags($data['body']))));
        abort_if($body === '', 422);

        $message = LessonChatMessage::create([
            'lesson_id' => $lesson->id, 'user_id' => $request->user()->id,
            'name' => Str::limit($request->user()->name, 120, ''), 'body' => $body,
            'sent_at' => now(), 'source' => 'live',
        ]);
        return response()->json(['message' => $message->toChat()]);
    }

    /** Open from 30 minutes before a live class until 30 minutes after its planned end. */
    public static function isOpen(Lesson $lesson): bool
    {
        if ((string) setting('live_chat_enabled', '1') !== '1' || $lesson->type !== 'live' || ! $lesson->live_at) {
            return false;
        }
        $minutes = $lesson->duration_minutes ?: 120;
        return now()->between($lesson->live_at->copy()->subMinutes(30), $lesson->live_at->copy()->addMinutes($minutes + 30));
    }

    /** Same rule as the lesson page: an approved, unexpired enrollment for the course (and batch). */
    protected function authorizeLesson(Request $request, Lesson $lesson): void
    {
        abort_unless($lesson->isAvailable(), 404);
        $module = $lesson->module;
        abort_unless($module && $module->is_active, 404);
        $ok = $request->user()->activeEnrollments()->where('course_id', $module->course_id)
            ->when($module->batch_id, fn ($q) => $q->where('batch_id', $module->batch_id))->exists();
        abort_unless($ok, 403);
    }
}
