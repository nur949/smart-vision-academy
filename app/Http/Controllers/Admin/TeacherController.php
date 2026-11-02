<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\User;
use App\Services\TeacherStats;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Instructor accounts: invite with a set-password link, list with course counts, monthly analytics. */
class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $teachers = User::where('role', 'instructor')
            ->when(trim((string) $request->get('q')), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->select('users.*')->addSelect(['courses_count' => Course::selectRaw('COUNT(*)')->whereColumn('instructor_id', 'users.id')])
            ->orderBy('name')->paginate(30)->withQueryString();
        $students = DB::table('enrollments')->join('courses', 'courses.id', '=', 'enrollments.course_id')
            ->whereIn('courses.instructor_id', $teachers->pluck('id'))->where('enrollments.status', 'approved')
            ->groupBy('courses.instructor_id')->selectRaw('courses.instructor_id AS tid, COUNT(*) AS n')->pluck('n', 'tid');

        return view('admin.teach.teachers', compact('teachers', 'students'));
    }

    public function create()
    {
        return view('admin.teach.invite', ['courses' => Course::orderBy('title')->get(['id', 'title', 'instructor_id'])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+?88)?01[3-9]\d{8}$/', Rule::unique('users', 'phone')],
            'designation' => 'nullable|string|max:120',
            'bio' => 'nullable|string|max:2000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'course_ids' => 'nullable|array',
            'course_ids.*' => 'integer|exists:courses,id',
        ], ['phone.regex' => 'Enter a Bangladeshi mobile number, for example 01712345678.']);

        $teacher = DB::transaction(function () use ($request, $data) {
            $teacher = new User([
                'name' => clean_dashes(trim($data['name'])), 'email' => strtolower($data['email']), 'phone' => $data['phone'],
                'designation' => filled($data['designation'] ?? null) ? clean_dashes(trim($data['designation'])) : null,
                'bio' => filled($data['bio'] ?? null) ? clean_dashes(trim($data['bio'])) : null,
            ]);
            $teacher->role = 'instructor';
            $teacher->status = 'active';
            // Unknown random password: the teacher sets their own through the emailed link.
            $teacher->password = Hash::make(Str::random(48));
            if ($request->hasFile('photo')) {
                $teacher->avatar = Uploader::store($request->file('photo'), 'avatars');
            }
            $teacher->save();
            if (! empty($data['course_ids'])) {
                Course::whereIn('id', $data['course_ids'])->update(['instructor_id' => $teacher->id]);
            }

            return $teacher;
        });
        ActivityLog::record('user.create', $teacher, "Invited instructor {$teacher->name}");
        $sent = Password::sendResetLink(['email' => $teacher->email]) === Password::RESET_LINK_SENT;

        return redirect()->route('admin.teachers.index')->with($sent ? 'success' : 'error', $sent
            ? "Instructor account created. A link to set the password was sent to {$teacher->email}."
            : 'Instructor account created, but the email could not be sent. Check mail settings, then use "Send link again".');
    }

    public function resend(User $user)
    {
        abort_unless($user->role === 'instructor' && $user->email, 404);
        $status = Password::sendResetLink(['email' => $user->email]);
        ActivityLog::record('user.invite', $user, "Sent a set-password link to {$user->name}");

        return back()->with($status === Password::RESET_LINK_SENT ? 'success' : 'error', $status === Password::RESET_LINK_SENT
            ? "Link sent to {$user->email}." : 'Could not send the link yet. Wait a minute and try again.');
    }

    public function analytics(Request $request)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->get('month')) ? Carbon::createFromFormat('Y-m-d', $request->get('month').'-01') : now();
        $rows = TeacherStats::monthly($month);
        $months = collect(range(0, 11))->mapWithKeys(fn ($i) => [now()->startOfMonth()->subMonths($i)->format('Y-m') => now()->startOfMonth()->subMonths($i)->format('F Y')]);

        return view('admin.teach.analytics', compact('rows', 'month', 'months'));
    }
}
