<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\StudyBuddyProfile;
use App\Models\StudyBuddyRequest;
use App\Models\Subject;
use App\Notifications\StudentNotice;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Study buddy matching inside a course or batch. Contact details stay hidden
 * until both students agree (the request is accepted).
 */
class StudyBuddyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $profile = StudyBuddyProfile::with(['course:id,title', 'batch:id,name'])->where('user_id', $user->id)->first();
        $enrollments = $user->activeEnrollments()->with(['course:id,title', 'batch:id,name'])->get();
        $subjects = Subject::active()->orderBy('name')->get(['id', 'name', 'name_bn']);

        $requests = StudyBuddyRequest::where(fn ($q) => $q->where('from_user_id', $user->id)->orWhere('to_user_id', $user->id))
            ->with(['from:id,name,avatar,phone', 'to:id,name,avatar,phone'])->latest()->get();
        $incoming = $requests->where('to_user_id', $user->id)->where('status', 'pending');
        $connected = $requests->where('status', 'accepted');
        $buddyProfiles = StudyBuddyProfile::whereIn('user_id', $connected->flatMap(fn ($r) => [$r->from_user_id, $r->to_user_id])->unique())
            ->pluck('whatsapp', 'user_id');
        $requestWith = $requests->mapWithKeys(fn ($r) => [($r->from_user_id === $user->id ? $r->to_user_id : $r->from_user_id) => $r]);

        $matches = $profile && $profile->is_active ? $this->matches($profile) : collect();

        return view('student.community.buddy', compact(
            'profile', 'enrollments', 'subjects', 'incoming', 'connected', 'buddyProfiles', 'requestWith', 'matches',
        ));
    }

    public function save(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'enrollment_id' => ['required', 'integer'],
            'subjects' => 'nullable|array|max:10',
            'subjects.*' => 'integer|exists:subjects,id',
            'preferred_time' => ['nullable', Rule::in(array_keys(StudyBuddyProfile::TIMES))],
            'mode' => ['required', Rule::in(array_keys(StudyBuddyProfile::MODES))],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'about' => 'nullable|string|max:500',
        ]);
        // The course and batch come from the student's own approved enrollment, never from the form.
        $enrollment = $user->activeEnrollments()->findOrFail($data['enrollment_id']);

        StudyBuddyProfile::updateOrCreate(['user_id' => $user->id], [
            'course_id' => $enrollment->course_id,
            'batch_id' => $enrollment->batch_id,
            'branch_id' => $enrollment->branch_id ?? $user->branch_id,
            'subjects' => array_values(array_unique(array_map('intval', $data['subjects'] ?? []))),
            'preferred_time' => $data['preferred_time'] ?? null,
            'mode' => $data['mode'],
            'whatsapp' => isset($data['whatsapp']) ? bd_phone($data['whatsapp']) : null,
            'about' => isset($data['about']) ? trim(clean_dashes(strip_tags($data['about']))) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);
        return redirect()->route('student.buddy')->with('success', __('Your study buddy profile is saved.'));
    }

    public function send(Request $request, StudyBuddyProfile $buddy)
    {
        $user = $request->user();
        $mine = StudyBuddyProfile::where('user_id', $user->id)->where('is_active', true)->first();
        abort_unless($mine, 403, __('Turn on your study buddy profile first.'));
        abort_unless($buddy->is_active && $buddy->user_id !== $user->id && $this->matches($mine)->contains('id', $buddy->id), 404);
        $data = $request->validate(['message' => 'nullable|string|max:300']);

        $exists = StudyBuddyRequest::where(fn ($q) => $q->where('from_user_id', $user->id)->where('to_user_id', $buddy->user_id))
            ->orWhere(fn ($q) => $q->where('from_user_id', $buddy->user_id)->where('to_user_id', $user->id))->exists();
        if ($exists) {
            return back()->with('error', __('You already have a request with this student.'));
        }
        try {
            StudyBuddyRequest::create([
                'from_user_id' => $user->id, 'to_user_id' => $buddy->user_id, 'status' => 'pending',
                'message' => isset($data['message']) ? trim(clean_dashes(strip_tags($data['message']))) : null,
            ]);
        } catch (QueryException) {
            return back()->with('error', __('You already have a request with this student.'));
        }
        $buddy->user?->notify(new StudentNotice(
            __('New study buddy request'),
            __(':name wants to study with you.', ['name' => $user->name]),
            route('student.buddy'),
            'info',
        ));
        return back()->with('success', __('Request sent. Contact details are shared only if they accept.'));
    }

    public function respond(Request $request, StudyBuddyRequest $buddyRequest)
    {
        abort_unless($buddyRequest->to_user_id === $request->user()->id, 404);
        abort_unless($buddyRequest->status === 'pending', 422);
        $data = $request->validate(['action' => 'required|in:accept,decline']);
        $accepted = $data['action'] === 'accept';
        $buddyRequest->forceFill(['status' => $accepted ? 'accepted' : 'declined', 'responded_at' => now()])->save();

        if ($accepted) {
            $buddyRequest->from?->notify(new StudentNotice(
                __('Study buddy request accepted'),
                __(':name accepted your request. You can now see each other\'s contact details.', ['name' => $request->user()->name]),
                route('student.buddy'),
                'success',
            ));
        }
        return back()->with('success', $accepted ? __('Accepted. You can now contact each other.') : __('Request declined.'));
    }

    public function cancel(Request $request, StudyBuddyRequest $buddyRequest)
    {
        abort_unless($buddyRequest->from_user_id === $request->user()->id && $buddyRequest->status === 'pending', 404);
        $buddyRequest->delete();
        return back()->with('success', __('Request withdrawn.'));
    }

    /** Active students of the same batch first, then the same course, ranked by overlap. */
    protected function matches(StudyBuddyProfile $mine): Collection
    {
        if (! $mine->course_id) {
            return collect();
        }
        return StudyBuddyProfile::where('is_active', true)
            ->where('user_id', '!=', $mine->user_id)
            ->where('course_id', $mine->course_id)
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->whereIn('user_id', fn ($q) => $q->select('user_id')->from('enrollments')->where('course_id', $mine->course_id)
                ->where('status', 'approved')->where(fn ($w) => $w->whereNull('access_ends_at')->orWhere('access_ends_at', '>', now())))
            ->with(['user:id,name,avatar', 'batch:id,name', 'branch:id,name'])
            ->limit(200)->get()
            ->map(function ($p) use ($mine) {
                $p->score = $mine->scoreAgainst($p);
                $p->shared = $mine->sharedSubjects($p);
                return $p;
            })
            ->sortByDesc('score')->take(30)->values();
    }
}
