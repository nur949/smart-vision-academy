<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EnrollmentInstallment;
use App\Services\Grow\Installments;
use App\Support\TrxGuard;
use Illuminate\Http\Request;

class GrowController extends Controller
{
    public function installments(Request $request)
    {
        $status = $request->query('status', 'pending');
        $user = $request->user();
        $rows = EnrollmentInstallment::query()
            ->whereHas('enrollment', fn ($q) => $q->forStaff($user))
            ->with('enrollment.user:id,name,phone', 'enrollment.course:id,title', 'verifier:id,name')
            ->when($status === 'overdue', fn ($q) => $q->where('status', 'unpaid')->whereDate('due_date', '<', now()->toDateString()))
            ->when(in_array($status, ['pending', 'unpaid', 'paid'], true), fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->query('q'));
                $q->where(fn ($w) => $w->where('transaction_id', $term)->orWhereHas('enrollment', fn ($e) => $e->where('enrollment_no', $term)->orWhereHas('user', fn ($u) => $u->where('phone', $term)->orWhere('name', 'like', '%'.$term.'%'))));
            })
            ->orderBy($status === 'paid' ? 'paid_at' : 'due_date', $status === 'paid' ? 'desc' : 'asc')
            ->paginate(30)->withQueryString();
        $dupes = TrxGuard::duplicates($rows->pluck('transaction_id'));
        $counts = [
            'pending' => EnrollmentInstallment::where('status', 'pending')->count(),
            'overdue' => EnrollmentInstallment::where('status', 'unpaid')->whereDate('due_date', '<', now()->toDateString())->count(),
        ];

        return view('admin.grow.installments', compact('rows', 'status', 'dupes', 'counts'));
    }

    public function decide(Request $request, EnrollmentInstallment $installment)
    {
        abort_unless($installment->enrollment()->forStaff($request->user())->exists(), 404);
        $data = $request->validate([
            'result' => 'required|in:paid,reject',
            'note' => 'required_if:result,reject|nullable|string|max:500',
        ]);
        if ($data['result'] === 'paid') {
            abort_if($installment->status === 'paid' || $installment->status === 'cancelled', 422);
            Installments::markPaid($installment, $installment->payment_method ?: 'cash', $installment->transaction_id ?: 'Recorded by '.$request->user()->name);

            return back()->with('success', 'Installment '.$installment->sequence.' marked as paid.');
        }
        abort_unless($installment->status === 'pending', 422);
        Installments::reject($installment, $data['note']);

        return back()->with('success', 'Payment sent back to the student.');
    }
}
