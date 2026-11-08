<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WalletRecharge;
use App\Models\WalletWithdrawal;
use App\Services\Wallet;
use App\Support\TrxGuard;
use Illuminate\Http\Request;

/** Verify wallet recharges and pay out referral withdrawals. */
class WalletController extends Controller
{
    public function recharges(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'paid', 'failed', 'cancelled', 'all'], true) ? $request->query('status') : 'pending';
        $rows = WalletRecharge::with(['user:id,name,phone', 'verifier:id,name'])
            ->when($status === 'pending', fn ($q) => $q->where('status', 'pending')->whereNotNull('transaction_id'))
            ->when(! in_array($status, ['pending', 'all'], true), fn ($q) => $q->where('status', $status))
            ->when(trim((string) $request->query('q')) !== '', function ($q) use ($request) {
                $term = trim((string) $request->query('q'));
                $q->where(fn ($w) => $w->where('recharge_no', $term)->orWhere('transaction_id', strtoupper($term))
                    ->orWhereHas('user', fn ($u) => $u->where('phone', $term)->orWhere('name', 'like', '%'.$term.'%')));
            })
            ->orderBy('id', $status === 'pending' ? 'asc' : 'desc')
            ->paginate(30)->withQueryString();
        $dupes = TrxGuard::duplicates($rows->pluck('transaction_id'));
        $pendingCount = WalletRecharge::where('status', 'pending')->whereNotNull('transaction_id')->count();

        return view('admin.wallet.recharges', compact('rows', 'status', 'dupes', 'pendingCount'));
    }

    public function verifyRecharge(Request $request, WalletRecharge $recharge)
    {
        $data = $request->validate([
            'result' => 'required|in:paid,failed',
            'reason' => 'nullable|required_if:result,failed|string|max:500',
        ]);
        if ($recharge->status !== 'pending' || $recharge->isOnline()) {
            return back()->with('error', 'This recharge was already handled or is an online payment.');
        }
        if ($data['result'] === 'paid') {
            if (! Wallet::markRechargePaid($recharge, $recharge->transaction_id ?: $recharge->recharge_no, $request->user()->id)) {
                return back()->with('error', 'This recharge was already handled.');
            }

            return back()->with('success', money($recharge->amount).' added to '.$recharge->user?->name."'s wallet.");
        }
        if (! Wallet::rejectRecharge($recharge, clean_dashes($data['reason']))) {
            return back()->with('error', 'This recharge was already handled.');
        }

        return back()->with('success', 'Recharge marked as not verified. The student was notified.');
    }

    public function withdrawals(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'paid', 'rejected', 'all'], true) ? $request->query('status') : 'pending';
        $rows = WalletWithdrawal::with(['user:id,name,phone', 'decider:id,name'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when(trim((string) $request->query('q')) !== '', function ($q) use ($request) {
                $term = trim((string) $request->query('q'));
                $q->where(fn ($w) => $w->where('withdrawal_no', $term)->orWhere('account_number', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('phone', $term)->orWhere('name', 'like', '%'.$term.'%')));
            })
            ->orderBy('id', $status === 'pending' ? 'asc' : 'desc')
            ->paginate(30)->withQueryString();
        $pendingCount = WalletWithdrawal::where('status', 'pending')->count();

        return view('admin.wallet.withdrawals', compact('rows', 'status', 'pendingCount'));
    }

    public function decideWithdrawal(Request $request, WalletWithdrawal $withdrawal)
    {
        $data = $request->validate([
            'result' => 'required|in:paid,rejected',
            'reference' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9\-\/ ]+$/'],
            'reason' => 'nullable|required_if:result,rejected|string|max:500',
        ]);
        if ($withdrawal->status !== 'pending') {
            return back()->with('error', 'This withdrawal was already handled.');
        }
        if ($data['result'] === 'paid') {
            if (! Wallet::payWithdrawal($withdrawal, isset($data['reference']) ? strtoupper(trim($data['reference'])) : null)) {
                return back()->with('error', 'This withdrawal was already handled.');
            }

            return back()->with('success', 'Withdrawal '.$withdrawal->withdrawal_no.' marked as paid. The student was notified.');
        }
        if (! Wallet::rejectWithdrawal($withdrawal, clean_dashes($data['reason']))) {
            return back()->with('error', 'This withdrawal was already handled.');
        }

        return back()->with('success', 'Withdrawal rejected. '.money($withdrawal->amount).' went back to the student\'s wallet.');
    }
}
