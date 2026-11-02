<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Lesson;
use App\Models\LessonMaterial;
use App\Models\Question;
use App\Services\TeachNotifier;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admins review lessons, materials and questions that instructors uploaded. */
class ContentApprovalController extends Controller
{
    protected const MODELS = ['lesson' => Lesson::class, 'material' => LessonMaterial::class, 'question' => Question::class];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->get('tab'), self::MODELS) ? $request->get('tab') : 'lesson';
        $status = in_array($request->get('status'), ['pending', 'rejected', 'approved'], true) ? $request->get('status') : 'pending';
        $with = match ($tab) {
            'lesson' => ['module.course:id,title', 'author:id,name', 'reviewer:id,name'],
            'material' => ['lesson.module.course:id,title', 'author:id,name', 'reviewer:id,name'],
            'question' => ['subject:id,name', 'author:id,name', 'reviewer:id,name'],
        };
        $items = (self::MODELS[$tab])::query()->with($with)->where('approval_status', $status)
            ->when($status === 'approved', fn ($q) => $q->whereNotNull('reviewed_at'))
            ->when($status === 'pending', fn ($q) => $q->oldest('updated_at'), fn ($q) => $q->latest('reviewed_at'))
            ->paginate(20)->withQueryString();
        $counts = collect(self::MODELS)->map(fn ($m) => $m::pendingReview()->count());

        return view('admin.teach.approvals', compact('items', 'tab', 'status', 'counts'));
    }

    /** Reviewer preview of a private file before it is approved. */
    public function file(string $type, int $id)
    {
        $item = (self::MODELS[$type])::findOrFail($id);
        if ($type === 'material' && ! $item->file && $item->url) {
            return redirect()->away($item->url);
        }
        $abs = Uploader::absolute($item->file);
        abort_unless($abs, 404);

        return response()->file($abs, ['Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function review(Request $request, string $type, int $id)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => 'nullable|required_if:decision,rejected|string|max:500',
        ], ['review_note.required_if' => 'Write a short reason so the teacher knows what to fix.']);
        $item = (self::MODELS[$type])::findOrFail($id);
        $item->forceFill([
            'approval_status' => $data['decision'], 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
            'review_note' => filled($data['review_note'] ?? null) ? clean_dashes(trim($data['review_note'])) : null,
        ]);
        if ($type === 'question') {
            $item->is_active = $data['decision'] === 'approved';
        }
        $item->saveQuietly();
        ActivityLog::record('content.'.$data['decision'], $item, ucfirst($type).' '.$data['decision'].' for students');

        $sent = $item instanceof Lesson && $item->type === 'live' && $data['decision'] === 'approved' ? TeachNotifier::liveClass($item) : 0;
        if ($item instanceof Lesson) {
            cache()->forget('teach.progress.'.$item->module?->course_id);
        }

        return back()->with('success', $data['decision'] === 'approved'
            ? 'Approved. Students can see it now.'.($sent ? " {$sent} students were told about the live class." : '')
            : 'Sent back to the teacher with your note.');
    }
}
