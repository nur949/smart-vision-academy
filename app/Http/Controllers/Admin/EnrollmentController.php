<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Support\Numbering;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $query = Enrollment::forStaff($u)->with(['user', 'course', 'batch']);

        if ($s = $request->get('status')) {
            $s === 'expired'
                ? $query->where(fn ($q) => $q->where('status', 'expired')->orWhere(fn ($w) => $w->where('status', 'approved')->where('access_ends_at', '<=', now())))
                : $query->where('status', $s);
        }
        if ($c = $request->get('course')) {
            $query->where('course_id', $c);
        }
        if ($b = $request->get('batch')) {
            $query->where('batch_id', $b);
        }
        if ($m = $request->get('method')) {
            $query->where('payment_method', $m);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('enrollment_no', 'like', "%$q%")->orWhere('transaction_id', 'like', "%$q%")->orWhere('sender_number', 'like', "%$q%")
                ->orWhereHas('user', fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")->orWhere('email', 'like', "%$q%")));
        }
        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->date('from')->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->date('to')->endOfDay());
        }

        if ($format = $request->get('export')) {
            ActivityLog::record('export', null, 'Exported enrollments');
            $rows = (function () use ($query) {
                foreach ($query->orderByDesc('id')->cursor() as $e) {
                    yield [$e->enrollment_no, $e->user?->name, $e->user?->phone, $e->user?->email, $e->course?->title, $e->batch?->name, $e->statusLabel(), $e->amount, $e->payment_method, $e->sender_number, $e->transaction_id, $e->admission['institution'] ?? '', $e->admission['bnmc_reg_no'] ?? '', dhaka_time($e->created_at), dhaka_time($e->verified_at), dhaka_date($e->access_ends_at)];
                }
            })();
            return Spreadsheet::download('enrollments-'.now()->format('Y-m-d'), ['Enrollment ID', 'Student', 'Phone', 'Email', 'Course', 'Batch', 'Status', 'Amount', 'Method', 'Sender', 'Transaction ID', 'Institution', 'BNMC reg.', 'Applied', 'Verified', 'Access until'], $rows, $format === 'xlsx' ? 'xlsx' : 'csv');
        }

        $items = $query->orderByRaw("FIELD(status, 'pending', 'correction') DESC")->latest('id')->paginate(25)->withQueryString();
        $courses = Course::forStaff($u)->orderBy('title')->pluck('title', 'id');
        $counts = Enrollment::forStaff($u)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $methods = PaymentMethod::orderBy('sort_order')->pluck('name', 'code');

        return view('admin.enrollments.index', compact('items', 'courses', 'counts', 'methods'));
    }

    public function create(Request $request)
    {
        $courses = Course::forStaff($request->user())->active()->with('batches')->orderBy('title')->get();
        $branches = \App\Models\Branch::active()->ordered()->get();
        return view('admin.enrollments.create', compact('courses', 'branches'));
    }

    /** Manual (offline / walk-in) enrollment by staff. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'student' => 'required|string|max:120',
            'student_name' => 'nullable|string|max:120',
            'course_id' => 'required|exists:courses,id',
            'batch_id' => 'nullable|exists:batches,id',
            'branch_id' => 'nullable|exists:branches,id',
            'mode' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\Taxonomy::COURSE_MODES))],
            'amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:30',
            'transaction_id' => 'nullable|string|max:80',
            'approve' => 'nullable|boolean',
        ]);
        $phone = bd_phone($data['student']);
        $isEmail = (bool) filter_var($data['student'], FILTER_VALIDATE_EMAIL);
        $student = User::students()->where(fn ($q) => $q->where('email', $data['student'])->when($phone, fn ($w) => $w->orWhere('phone', $phone)))->first();
        if (! $student) {
            if (! $phone && ! $isEmail) {
                return back()->withInput()->withErrors(['student' => 'Enter a valid mobile number or email.']);
            }
            if (empty($data['student_name'])) {
                return back()->withInput()->withErrors(['student_name' => 'No account found. Enter the learner\'s name to create a new student account.']);
            }
            if ($phone && User::where('phone', $phone)->exists()) {
                return back()->withInput()->withErrors(['student' => 'That mobile number already belongs to another account.']);
            }
            $student = User::create([
                'name' => clean_dashes($data['student_name']),
                'phone' => $phone ?: null,
                'email' => $isEmail ? \Illuminate\Support\Str::lower($data['student']) : null,
                'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(32)),
                'role' => 'student', 'status' => 'active', 'branch_id' => $data['branch_id'] ?? null,
            ]);
            ActivityLog::record('student.create', $student, "Offline student {$student->name} created during manual enrollment");
        } elseif (! $student->branch_id && ! empty($data['branch_id'])) {
            $student->update(['branch_id' => $data['branch_id']]);
        }
        $course = Course::findOrFail($data['course_id']);
        $e = Enrollment::create([
            'enrollment_no' => Numbering::enrollment(), 'user_id' => $student->id, 'course_id' => $course->id,
            'batch_id' => $data['batch_id'] ?? null, 'branch_id' => $data['branch_id'] ?? null,
            'status' => 'pending', 'amount' => $data['amount'] ?? $course->price(),
            'payment_method' => $data['payment_method'] ?? 'cash', 'transaction_id' => $data['transaction_id'] ?? null, 'paid_at' => now(),
            'admission' => ['source' => 'Added by staff', 'mode' => $data['mode'] ?? 'offline'],
        ]);
        ActivityLog::record('enrollment.create', $e, "Manual enrollment {$e->enrollment_no} added for {$student->name}");
        if ($request->boolean('approve')) {
            EnrollmentService::approve($e, $e->batch_id, null, null, 'Added and approved by staff');
        }
        return redirect()->route('admin.enrollments.show', $e)->with('success', 'Enrollment '.$e->enrollment_no.' created.');
    }

    public function show(Request $request, Enrollment $enrollment)
    {
        $this->authorizeScope($request, $enrollment);
        $enrollment->load(['user', 'course.batches', 'batch', 'verifier']);
        $history = $enrollment->history();
        $others = Enrollment::where('user_id', $enrollment->user_id)->where('id', '!=', $enrollment->id)->with('course')->latest()->get();
        $duplicateTrx = $enrollment->transaction_id
            ? Enrollment::where('transaction_id', $enrollment->transaction_id)->where('id', '!=', $enrollment->id)->pluck('enrollment_no')
            : collect();
        return view('admin.enrollments.show', compact('enrollment', 'history', 'others', 'duplicateTrx'));
    }

    public function action(Request $request, Enrollment $enrollment)
    {
        abort_unless($request->user()->hasPermission('payments') || $request->user()->hasPermission('enrollments'), 403);
        $this->authorizeScope($request, $enrollment);
        $data = $request->validate([
            'action' => 'required|in:approve,correction,reject,complete,expire,cancel,access,note',
            'batch_id' => 'nullable|exists:batches,id',
            'access_starts_at' => 'nullable|date',
            'access_ends_at' => 'nullable|date',
            'note' => 'nullable|string|max:1000',
        ]);

        switch ($data['action']) {
            case 'approve':
                EnrollmentService::approve($enrollment, $data['batch_id'] ?? null, $data['access_starts_at'] ?? null, $data['access_ends_at'] ?? null, $data['note'] ?? null);
                $msg = 'Enrollment approved. LMS access is now open.';
                break;
            case 'correction':
                $request->validate(['note' => 'required']);
                EnrollmentService::requestCorrection($enrollment, $data['note']);
                $msg = 'Correction requested. The student has been notified.';
                break;
            case 'reject':
                $request->validate(['note' => 'required']);
                EnrollmentService::reject($enrollment, $data['note']);
                $msg = 'Enrollment rejected.';
                break;
            case 'complete':
                EnrollmentService::setStatus($enrollment, 'completed', $data['note'] ?? null);
                $msg = 'Marked as completed.';
                break;
            case 'expire':
                EnrollmentService::setStatus($enrollment, 'expired', $data['note'] ?? null);
                $msg = 'Access closed.';
                break;
            case 'cancel':
                EnrollmentService::setStatus($enrollment, 'cancelled', $data['note'] ?? null);
                $msg = 'Enrollment cancelled.';
                break;
            case 'access':
                EnrollmentService::changeAccess($enrollment, $data['batch_id'] ?? null, $data['access_ends_at'] ?? null);
                $msg = 'Batch and access dates updated.';
                break;
            default:
                $enrollment->admin_note = $data['note'];
                $enrollment->save();
                ActivityLog::record('enrollment.note', $enrollment, 'Updated private note on '.$enrollment->enrollment_no);
                $msg = 'Note saved.';
        }
        return back()->with('success', $msg);
    }

    protected function authorizeScope(Request $request, Enrollment $e): void
    {
        abort_unless(Enrollment::forStaff($request->user())->whereKey($e->id)->exists(), 403);
    }
}
