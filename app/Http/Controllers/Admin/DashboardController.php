<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\QrCode;
use App\Models\TrainingRegistration;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $u = $request->user();
        $kpi = [];
        $lists = [];

        if ($u->hasPermission('enrollments')) {
            $kpi[] = ['Pending enrollments', Enrollment::forStaff($u)->whereIn('status', ['pending', 'correction'])->count(), 'user-check', route('admin.enrollments.index', ['status' => 'pending']), 'orange'];
            $kpi[] = ['Active students', Enrollment::forStaff($u)->where('status', 'approved')->where(fn ($q) => $q->whereNull('access_ends_at')->orWhere('access_ends_at', '>', now()))->distinct('user_id')->count('user_id'), 'graduation', route('admin.enrollments.index', ['status' => 'approved']), ''];
            $lists['enrollments'] = Enrollment::forStaff($u)->with(['user', 'course'])->latest()->limit(6)->get();
        }
        if ($u->hasPermission('orders')) {
            $kpi[] = ['New book orders', Order::where('status', 'pending')->count(), 'cart', route('admin.orders.index', ['status' => 'pending']), 'blue'];
            $kpi[] = ['Book sales this month', money(Order::whereNotIn('status', ['cancelled', 'returned'])->where('created_at', '>=', now()->startOfMonth())->sum('total')), 'cash', route('admin.reports'), 'navy'];
            $lists['orders'] = Order::latest()->limit(6)->get();
        }
        if ($u->hasPermission('books')) {
            $lists['lowStock'] = Book::active()->get()->filter->isLowStock()->sortBy('stock')->take(6);
        }
        if ($u->hasPermission('exams')) {
            $kpi[] = ['Written answers to mark', ExamAttempt::forStaff($u)->where('status', 'submitted')->count(), 'pen', route('admin.attempts.index', ['status' => 'submitted']), 'orange'];
            $kpi[] = ['Test attempts (7 days)', ExamAttempt::forStaff($u)->where('created_at', '>=', now()->subDays(7))->count(), 'timer', route('admin.attempts.index'), ''];
        }
        if ($u->hasPermission('inquiries')) {
            $kpi[] = ['New inquiries', Inquiry::where('status', 'new')->count(), 'mail', route('admin.resource.index', ['inquiries', 'f_status' => 'new']), 'blue'];
            $lists['inquiries'] = Inquiry::latest()->limit(5)->get();
        }
        if ($u->hasPermission('resources')) {
            $kpi[] = ['QR scans (30 days)', \App\Models\QrScan::where('created_at', '>=', now()->subDays(30))->count(), 'qr', route('admin.qr.index'), 'navy'];
        }
        if ($u->hasPermission('career')) {
            $kpi[] = ['Pending training registrations', TrainingRegistration::where('status', 'pending')->count(), 'award', route('admin.resource.index', ['training-registrations', 'f_status' => 'pending']), ''];
        }
        if ($u->hasPermission('students')) {
            $kpi[] = ['Registered students', User::students()->count(), 'users', route('admin.students.index'), 'blue'];
        }

        // Teaching widgets for instructors and exam managers.
        if ($u->hasPermission('exams')) {
            $lists['attempts'] = ExamAttempt::forStaff($u)->with(['exam', 'user'])->where('status', '!=', 'in_progress')->latest('submitted_at')->limit(6)->get();
            $lists['exams'] = \App\Models\Exam::forStaff($u)->where('is_active', true)->where('is_practice', false)->withCount('attempts')->latest()->limit(5)->get();
        }
        if ($u->hasPermission('lms')) {
            $lists['live'] = \App\Models\Lesson::with('module.course')->where('type', 'live')->where('live_at', '>=', now()->subHours(2))
                ->whereHas('module.course', fn ($q) => $q->forStaff($u))->orderBy('live_at')->limit(5)->get();
        }

        // Last 14 days chart: series depend on what this person manages.
        $series = [];
        if ($u->hasPermission('enrollments')) {
            $series['Enrollments'] = ['#3b4fb8', fn ($d) => Enrollment::forStaff($u)->whereDate('created_at', $d)->count()];
        }
        if ($u->hasPermission('orders')) {
            $series['Book orders'] = ['#b51d21', fn ($d) => Order::whereDate('created_at', $d)->count()];
        }
        if (! $series && $u->hasPermission('exams')) {
            $series['Test attempts'] = ['#3b4fb8', fn ($d) => ExamAttempt::forStaff($u)->whereDate('created_at', $d)->count()];
            $series['Submitted'] = ['#b51d21', fn ($d) => ExamAttempt::forStaff($u)->whereDate('submitted_at', $d)->count()];
        }
        if (! $series && $u->hasPermission('inquiries')) {
            $series['Inquiries'] = ['#3b4fb8', fn ($d) => Inquiry::whereDate('created_at', $d)->count()];
        }
        $trend = collect(range(13, 0))->map(function ($n) use ($series) {
            $day = now()->subDays($n)->toDateString();
            return ['label' => now()->subDays($n)->format('d M'), 'values' => array_map(fn ($s) => $s[1]($day), $series)];
        });
        $seriesColors = array_map(fn ($s) => $s[0], $series);

        $topCourses = $u->hasPermission('courses') ? Course::forStaff($u)->withCount(['enrollments' => fn ($q) => $q->where('status', 'approved')])->orderByDesc('enrollments_count')->limit(5)->get() : collect();
        $topQr = $u->hasPermission('resources') ? QrCode::orderByDesc('scan_count')->limit(5)->get() : collect();

        return view('admin.dashboard', compact('kpi', 'lists', 'trend', 'seriesColors', 'topCourses', 'topQr'));
    }
}
