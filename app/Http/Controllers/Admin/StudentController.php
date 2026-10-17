<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Taxonomy;
use App\Models\User;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = User::students()->withCount(['enrollments', 'orders', 'attempts']);
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")->orWhere('bnmc_reg_no', 'like', "%$q%")->orWhere('institution', 'like', "%$q%"));
        }
        if ($s = $request->get('status')) {
            $query->where('status', $s);
        }
        if ($request->get('enrolled') === '1') {
            $query->whereHas('enrollments', fn ($e) => $e->where('status', 'approved'));
        }
        if ($request->get('export')) {
            ActivityLog::record('export', null, 'Exported students');
            $rows = (function () use ($query) {
                foreach ($query->orderBy('id')->cursor() as $s) {
                    yield [$s->id, $s->name, $s->phone, $s->email, $s->institution, $s->bnmc_reg_no, $s->district, $s->enrollments_count, $s->orders_count, $s->status, dhaka_time($s->created_at)];
                }
            })();
            return Spreadsheet::download('students-'.now()->format('Y-m-d'), ['ID', 'Name', 'Mobile', 'Email', 'Institution', 'BNMC reg.', 'District', 'Enrollments', 'Orders', 'Status', 'Registered'], $rows, $request->get('export') === 'xlsx' ? 'xlsx' : 'csv');
        }
        $students = $query->latest()->paginate(25)->withQueryString();
        return view('admin.students.index', compact('students'));
    }

    public function show(User $student)
    {
        abort_unless($student->isStudent(), 404);
        $student->load(['enrollments.course', 'enrollments.batch', 'orders', 'attempts.exam']);
        return view('admin.students.show', compact('student'));
    }

    public function create()
    {
        return view('admin.students.form', ['student' => new User(['status' => 'active'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $password = $data['password'] ?: Str::password(10, symbols: false);
        $student = new User($data);
        $student->role = 'student';
        $student->password = Hash::make($password);
        $student->save();
        ActivityLog::record('student.create', $student, 'Created student account '.$student->name);
        return redirect()->route('admin.students.show', $student)->with('success', 'Student account created.'.(empty($data['password']) ? ' Temporary password: '.$password : ''));
    }

    public function edit(User $student)
    {
        abort_unless($student->isStudent(), 404);
        return view('admin.students.form', compact('student'));
    }

    public function update(Request $request, User $student)
    {
        abort_unless($student->isStudent(), 404);
        $data = $this->validated($request, $student);
        $before = $student->status;
        $student->fill(collect($data)->except('password')->all());
        if (! empty($data['password'])) {
            $student->password = Hash::make($data['password']);
        }
        $student->save();
        ActivityLog::record('student.update', $student, 'Updated student '.$student->name.($before !== $student->status ? " (status {$before} to {$student->status})" : '').(! empty($data['password']) ? ' and reset password' : ''));
        return back()->with('success', 'Student saved.');
    }

    protected function validated(Request $request, ?User $student = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:190|unique:users,email'.($student ? ','.$student->id : ''),
            'institution' => 'nullable|string|max:190',
            'bnmc_reg_no' => 'nullable|string|max:60',
            'district' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:500',
            'status' => 'required|in:active,suspended',
            'password' => 'nullable|string|min:8|max:100',
        ]);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone' => 'Enter a valid Bangladeshi mobile number.']);
        }
        if (User::where('phone', $phone)->when($student, fn ($q) => $q->where('id', '!=', $student->id))->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone' => 'This mobile number is already registered.']);
        }
        $data['phone'] = $phone;
        return $data;
    }
}
