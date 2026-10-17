<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Backup;
use App\Models\Book;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Order;
use App\Models\User;
use App\Support\BackupManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/** Activity log, backups and global admin search. */
class SystemController extends Controller
{
    public function activity(Request $request)
    {
        $query = ActivityLog::with('user');
        if ($a = $request->get('action')) {
            $query->where('action', 'like', $a.'%');
        }
        if ($u = $request->get('user')) {
            $query->where('user_id', $u);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where('description', 'like', "%$q%");
        }
        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->date('from')->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->date('to')->endOfDay());
        }
        $logs = $query->latest()->paginate(50)->withQueryString();
        $staff = User::staff()->orderBy('name')->pluck('name', 'id');
        $groups = ['login' => 'Sign in', 'enrollment' => 'Enrollments', 'order' => 'Orders', 'exam' => 'Exams', 'attempt' => 'Marking', 'user' => 'Users', 'roles' => 'Roles', 'settings' => 'Settings', 'qr' => 'QR', 'stock' => 'Stock', 'backup' => 'Backups', 'create' => 'Created', 'update' => 'Updated', 'delete' => 'Deleted', 'export' => 'Exports'];
        return view('admin.activity', compact('logs', 'staff', 'groups'));
    }

    public function backups()
    {
        $backups = Backup::with('user')->latest()->get();
        $free = @disk_free_space(storage_path()) ?: null;
        return view('admin.backups', compact('backups', 'free'));
    }

    public function createBackup(Request $request)
    {
        $type = in_array($request->input('type'), ['database', 'files', 'full'], true) ? $request->input('type') : 'database';
        try {
            $backup = BackupManager::create($type, 'manual');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Backup failed: '.$e->getMessage());
        }
        ActivityLog::record('backup.create', $backup, "Created {$type} backup {$backup->filename}");
        return back()->with('success', 'Backup created: '.$backup->filename.' ('.format_bytes($backup->size).').');
    }

    public function downloadBackup(Backup $backup)
    {
        abort_unless(is_file($backup->path()), 404);
        ActivityLog::record('backup.download', $backup, "Downloaded backup {$backup->filename}");
        return response()->download($backup->path());
    }

    public function restoreBackup(Request $request, Backup $backup)
    {
        $request->validate(['confirm' => 'required|in:RESTORE', 'current_password' => 'required|current_password']);
        // Safety copy of the current state first.
        $safety = BackupManager::create('database', 'pre-restore');
        BackupManager::restore($backup, $request->boolean('with_files'));
        Backup::where('filename', $backup->filename)->update(['restored_at' => now()]);
        Artisan::call('cache:clear');
        ActivityLog::record('backup.restore', $backup, "Restored backup {$backup->filename} (safety copy {$safety->filename})");
        return back()->with('success', 'Restore complete. A safety copy of the previous data was saved as '.$safety->filename.'.');
    }

    public function deleteBackup(Backup $backup)
    {
        File::delete($backup->path());
        ActivityLog::record('backup.delete', $backup, "Deleted backup {$backup->filename}");
        $backup->delete();
        return back()->with('success', 'Backup deleted.');
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->get('q'));
        $u = $request->user();
        $results = [];
        if (mb_strlen($q) >= 2) {
            if ($u->hasPermission('enrollments')) {
                $results['Enrollments'] = Enrollment::forStaff($u)->with(['user', 'course'])->where(fn ($w) => $w->where('enrollment_no', 'like', "%$q%")->orWhere('transaction_id', 'like', "%$q%")->orWhereHas('user', fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))->limit(10)->get()
                    ->map(fn ($e) => [$e->enrollment_no.' · '.$e->user?->name, $e->course?->title.' · '.$e->statusLabel(), route('admin.enrollments.show', $e)]);
            }
            if ($u->hasPermission('students')) {
                $results['Students'] = User::students()->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")->orWhere('email', 'like', "%$q%"))->limit(10)->get()
                    ->map(fn ($s) => [$s->name, $s->phone.' · '.$s->email, route('admin.students.show', $s)]);
            }
            if ($u->hasPermission('orders')) {
                $results['Orders'] = Order::where(fn ($w) => $w->where('order_no', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")->orWhere('name', 'like', "%$q%")->orWhere('transaction_id', 'like', "%$q%"))->limit(10)->get()
                    ->map(fn ($o) => [$o->order_no.' · '.$o->name, money($o->total).' · '.$o->statusLabel(), route('admin.orders.show', $o)]);
            }
            if ($u->hasPermission('exams')) {
                $results['Exam attempts'] = ExamAttempt::forStaff($u)->with('exam')->where(fn ($w) => $w->where('attempt_code', 'like', "%$q%")->orWhere('guest_phone', 'like', "%$q%")->orWhere('guest_name', 'like', "%$q%"))->limit(10)->get()
                    ->map(fn ($a) => [$a->attempt_code.' · '.$a->candidateName(), $a->exam?->title, route('admin.attempts.show', $a)]);
            }
            if ($u->hasPermission('courses')) {
                $results['Courses'] = Course::forStaff($u)->where('title', 'like', "%$q%")->limit(8)->get()->map(fn ($c) => [$c->title, money($c->price()), route('admin.resource.edit', ['courses', $c->id])]);
            }
            if ($u->hasPermission('books')) {
                $results['Books'] = Book::where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('sku', 'like', "%$q%")->orWhere('isbn', 'like', "%$q%"))->limit(8)->get()->map(fn ($b) => [$b->title, 'Stock '.$b->stock, route('admin.resource.edit', ['books', $b->id])]);
            }
        }
        $results = array_filter($results, fn ($r) => count($r));
        return view('admin.search', compact('q', 'results'));
    }
}
