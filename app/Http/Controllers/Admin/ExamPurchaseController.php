<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamPurchase;
use App\Services\ExamCheckout;
use App\Support\TrxGuard;
use Illuminate\Http\Request;

/** Manual bKash / Nagad / Rocket payments for test packs and subscriptions. */
class ExamPurchaseController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->get('status'), array_keys(ExamPurchase::STATUSES), true) ? $request->get('status') : 'pending';
        $query = ExamPurchase::with(['user:id,name,phone,email', 'pack:id,title', 'verifier:id,name'])->where('status', $status);
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('purchase_no', 'like', "%$q%")->orWhere('transaction_id', 'like', "%$q%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")));
        }
        $purchases = $query->orderBy($status === 'pending' ? 'created_at' : 'updated_at', $status === 'pending' ? 'asc' : 'desc')->paginate(30)->withQueryString();
        $duplicates = TrxGuard::duplicates($purchases->pluck('transaction_id'));
        $counts = ExamPurchase::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.exampro.purchases', compact('purchases', 'status', 'duplicates', 'counts'));
    }

    public function verify(Request $request, ExamPurchase $purchase)
    {
        $data = $request->validate(['result' => 'required|in:paid,failed', 'reason' => 'nullable|required_if:result,failed|string|max:500']);
        if ($purchase->status !== 'pending') {
            return back()->with('error', 'This purchase was already handled.');
        }
        if ($data['result'] === 'paid') {
            ExamCheckout::markPaid($purchase, $purchase->transaction_id ?: $purchase->purchase_no, $request->user()->id);

            return back()->with('success', 'Payment verified. Access is open for the student.');
        }
        ExamCheckout::reject($purchase, clean_dashes($data['reason']));

        return back()->with('success', 'Payment marked as not verified. The student was notified.');
    }
}
