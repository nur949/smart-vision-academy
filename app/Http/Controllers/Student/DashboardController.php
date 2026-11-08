<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\Notice;
use App\Models\PaymentMethod;
use App\Models\Taxonomy;
use App\Support\Analytics;
use App\Support\DeviceLimit;
use App\Support\Notifier;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        $enrollments = $user->enrollments()->with(['course.category', 'batch', 'branch'])->latest()->get();
        $active = $enrollments->filter->grantsAccess();

        $upcomingLive = Lesson::query()->available()->where('lessons.type', 'live')->where('lessons.live_at', '>=', now()->subHours(2))
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where(function ($w) use ($active) {
                foreach ($active as $e) {
                    $w->orWhere(fn ($x) => $x->where('modules.course_id', $e->course_id)->where(fn ($b) => $b->whereNull('modules.batch_id')->orWhere('modules.batch_id', $e->batch_id)));
                }
                $w->orWhereRaw('1 = 0');
            })->orderBy('lessons.live_at')->select('lessons.*', 'modules.course_id')->limit(5)->get();

        $exams = Exam::where('is_active', true)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(fn ($q) => $q->whereIn('course_id', $active->pluck('course_id'))->orWhere('access', 'login'))
            ->withCount('questions')->orderByRaw('starts_at IS NULL')->orderBy('starts_at')->limit(5)->get();

        $notices = Notice::forEnrollments($active)->orderByDesc('is_pinned')->latest()->limit(5)->get();
        $attempts = $user->attempts()->with('exam')->where('status', '!=', 'in_progress')->latest()->limit(5)->get();
        $stats = [
            'courses' => $active->count(),
            'pending' => $enrollments->whereIn('status', ['pending', 'correction'])->count(),
            'tests' => $user->attempts()->where('status', '!=', 'in_progress')->count(),
            'orders' => $user->orders()->count(),
        ];
        $todayLive = $upcomingLive->filter(fn ($l) => $l->live_at->copy()->tz('Asia/Dhaka')->isToday())->values();
        $analytics = Analytics::forUser($user);
        $range = in_array($request->integer('range'), \App\Services\StudentInsights::RANGES, true) ? $request->integer('range') : 7;
        $insights = \App\Services\StudentInsights::build($user, $range);
        // The league card is extra: a failure there must not take the dashboard down.
        $xp = rescue(fn () => \App\Services\Xp::summary($user), null, false);

        return view('student.dashboard', compact('user', 'enrollments', 'active', 'upcomingLive', 'todayLive', 'exams', 'notices', 'attempts', 'stats', 'analytics', 'insights', 'xp'));
    }

    public function editEnrollment(Request $request, Enrollment $enrollment)
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);
        $enrollment->load('course');
        $methods = PaymentMethod::for('courses');

        return view('student.enrollment', compact('enrollment', 'methods'));
    }

    /** Students fix payment details after a correction request. */
    public function updateEnrollment(Request $request, Enrollment $enrollment)
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);
        if (! $enrollment->isEditable()) {
            return back()->with('error', __('This application can no longer be changed.'));
        }
        $methods = PaymentMethod::for('courses');
        $data = $request->validate([
            'payment_method' => ['required', Rule::in($methods->pluck('code'))],
            'sender_number' => 'nullable|string|max:30',
            'transaction_id' => 'required|string|max:80|regex:/^[A-Za-z0-9\-]+$/',
            'amount' => 'required|numeric|min:0',
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'note' => 'nullable|string|max:1000',
        ]);
        $trx = strtoupper($data['transaction_id']);
        if (Enrollment::where('transaction_id', $trx)->where('id', '!=', $enrollment->id)->whereNotIn('status', ['rejected', 'cancelled'])->exists()) {
            return back()->withInput()->withErrors(['transaction_id' => __('This transaction ID has already been used.')]);
        }
        if ($request->hasFile('payment_proof')) {
            Uploader::delete($enrollment->payment_proof);
            $enrollment->payment_proof = Uploader::store($request->file('payment_proof'), 'payment-proofs', true);
        }
        $admission = $enrollment->admission ?? [];
        if (! empty($data['note'])) {
            $admission['note'] = clean_dashes($data['note']);
        }
        $enrollment->fill([
            'payment_method' => $data['payment_method'], 'sender_number' => $data['sender_number'] ?? null,
            'transaction_id' => $trx, 'amount' => round((float) $data['amount'], 2), 'status' => 'pending', 'paid_at' => now(), 'admission' => $admission,
        ])->save();
        ActivityLog::record('enrollment.resubmit', $enrollment, "Student updated payment details for {$enrollment->enrollment_no}");
        Notifier::staff('coaching', 'Payment details updated: '.$enrollment->enrollment_no, ['Enrollment' => $enrollment->enrollment_no, 'Student' => $request->user()->name, 'Transaction ID' => $trx, 'Verify' => route('admin.enrollments.show', $enrollment)]);

        return redirect()->route('student.dashboard')->with('success', __('Thank you. Your updated payment details were sent for verification.'));
    }

    public function exams(Request $request)
    {
        $attempts = $request->user()->attempts()->with('exam')->latest()->paginate(20);
        $courseIds = $request->user()->activeEnrollments()->pluck('course_id');
        $available = Exam::where('is_active', true)->whereIn('course_id', $courseIds)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->withCardTotals()->get();

        return view('student.exams', compact('attempts', 'available'));
    }

    /** All live classes (today/upcoming) and recordings across the student's active courses. */
    public function classes(Request $request)
    {
        $active = $request->user()->enrollments()->with('course')->get()->filter->grantsAccess();
        $base = fn () => Lesson::query()->available()
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where(function ($w) use ($active) {
                foreach ($active as $e) {
                    $w->orWhere(fn ($x) => $x->where('modules.course_id', $e->course_id)->where(fn ($b) => $b->whereNull('modules.batch_id')->orWhere('modules.batch_id', $e->batch_id)));
                }
                $w->orWhereRaw('1 = 0');
            })->select('lessons.*', 'modules.course_id')->with('module.course');
        $upcoming = $base()->where('lessons.type', 'live')->where('lessons.live_at', '>=', now()->subHours(2))->orderBy('lessons.live_at')->get();
        $recordings = $base()->where('lessons.type', 'video')->latest('lessons.created_at')->limit(40)->get();

        return view('student.classes', compact('active', 'upcoming', 'recordings'));
    }

    /** Downloadable lecture sheets and materials across the student's active courses. */
    public function materials(Request $request)
    {
        $active = $request->user()->enrollments()->with('course')->get()->filter->grantsAccess();
        $lessons = Lesson::query()->available()
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where(function ($w) use ($active) {
                foreach ($active as $e) {
                    $w->orWhere(fn ($x) => $x->where('modules.course_id', $e->course_id)->where(fn ($b) => $b->whereNull('modules.batch_id')->orWhere('modules.batch_id', $e->batch_id)));
                }
                $w->orWhereRaw('1 = 0');
            })
            ->where(fn ($q) => $q->whereNotNull('lessons.file')->orWhereHas('materials'))
            ->with(['module.course', 'materials'])->select('lessons.*', 'modules.course_id')->get();
        $byCourse = $lessons->groupBy(fn ($l) => $l->module->course->label());

        return view('student.materials', compact('byCourse'));
    }

    public function orders(Request $request)
    {
        $orders = $request->user()->orders()->with('items')->latest()->paginate(15);

        return view('student.orders', compact('orders'));
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $items = $user->notifications()->paginate(20);
        $user->unreadNotifications->markAsRead();

        return view('student.notifications', compact('items'));
    }

    public function profile(Request $request)
    {
        return view('student.profile', ['user' => $request->user(), 'devices' => DeviceLimit::sessions($request->user()), 'currentSession' => $request->session()->getId()]);
    }

    public function logoutDevices(Request $request)
    {
        $n = DeviceLimit::logoutOthers($request->user(), $request->session()->getId());

        return back()->with('success', $n ? "Signed out on $n other device(s)." : 'No other devices were signed in.');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'gender' => 'nullable|in:female,male,other',
            'date_of_birth' => 'nullable|date|before:today',
            'institution' => 'nullable|string|max:190',
            'bnmc_reg_no' => 'nullable|string|max:60',
            'district' => ['nullable', Rule::in(Taxonomy::DISTRICTS)],
            'address' => 'nullable|string|max:500',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'current_password' => 'nullable|required_with:password|current_password',
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $user->fill(collect($data)->only(['name', 'email', 'gender', 'date_of_birth', 'institution', 'bnmc_reg_no', 'district', 'address'])->all());
        if ($request->hasFile('avatar')) {
            Uploader::delete($user->avatar);
            $user->avatar = Uploader::store($request->file('avatar'), 'avatars');
        }
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return back()->with('success', __('Profile saved.'));
    }
}
