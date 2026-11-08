<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserCredit;
use App\Models\WalletRecharge;
use App\Models\WalletWithdrawal;
use App\Notifications\StudentNotice;
use App\Support\Notifier;
use App\Support\Numbering;
use App\Support\TrxGuard;
use App\Support\Uploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Recharge and withdraw on top of the user_credits ledger.
 *
 * Recharge: the row starts pending and the ledger is only credited (type
 * "recharge") once the payment is verified, by the SSLCommerz validation API
 * or by staff for a manual bKash/Nagad/Rocket transfer. markRechargePaid() is
 * idempotent, so the browser return, the IPN and a staff click cannot credit twice.
 *
 * Withdraw rule: only referral earnings can be cashed out, never recharged
 * money, group discounts or staff adjustments.
 *
 *   withdrawable = max(0, min(balance, referral_reward total - net withdrawn))
 *   net withdrawn = withdraw holds minus withdraw_return rows
 *
 * Spending on fees is taken from the other credit first; referral money only
 * counts as spent once the balance drops below the unwithdrawn referral total.
 * A request writes a negative "withdraw" hold at once, so the same money cannot
 * be spent or requested again; a rejection writes it back as "withdraw_return".
 * Every balance check runs under a lock on the user row, the same lock the
 * admission form takes before it redeems credit.
 */
class Wallet
{
    public static function rechargeEnabled(): bool
    {
        return (string) setting('wallet_recharge_enabled', '1') === '1';
    }

    public static function withdrawEnabled(): bool
    {
        return (string) setting('wallet_withdraw_enabled', '1') === '1';
    }

    public static function rechargeMin(): int
    {
        return max(10, (int) setting('wallet_recharge_min', 50));
    }

    public static function rechargeMax(): int
    {
        return max(self::rechargeMin(), (int) setting('wallet_recharge_max', 10000));
    }

    public static function withdrawMin(): int
    {
        return max(1, (int) setting('wallet_withdraw_min', 100));
    }

    public static function withdrawable(int $userId): float
    {
        $sums = UserCredit::where('user_id', $userId)
            ->selectRaw('COALESCE(SUM(amount), 0) as balance')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'referral_reward' THEN amount ELSE 0 END), 0) as earned")
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ('withdraw', 'withdraw_return') THEN amount ELSE 0 END), 0) as moved")
            ->toBase()->first();
        $unwithdrawn = (float) $sums->earned + (float) $sums->moved;

        return round(max(0, min((float) $sums->balance, $unwithdrawn)), 2);
    }

    /* ---------------- recharge ---------------- */

    public static function createRecharge(User $user, int $amount, array $data, ?UploadedFile $proof): WalletRecharge
    {
        $online = $data['payment_method'] === 'sslcommerz';
        $trx = $online ? null : strtoupper(trim((string) $data['transaction_id']));

        $waiting = WalletRecharge::where('user_id', $user->id)->where('status', 'pending')->whereNotNull('transaction_id')->count();
        if (! $online && $waiting >= 3) {
            throw ValidationException::withMessages(['transaction_id' => __('You already have 3 recharges waiting for verification. Please wait until we check them.')]);
        }
        if ($trx && TrxGuard::inUse($trx)) {
            throw ValidationException::withMessages(['transaction_id' => __('This transaction ID has already been used. Check the ID or contact us.')]);
        }

        $recharge = WalletRecharge::create([
            'recharge_no' => Numbering::next('wallet_recharges', 'recharge_no', 'SVA-WR'),
            'user_id' => $user->id, 'amount' => $amount, 'status' => 'pending',
            'payment_method' => $data['payment_method'],
            'sender_number' => $online ? null : $data['sender_number'],
            'transaction_id' => $trx,
            'payment_proof' => ! $online && $proof ? Uploader::store($proof, 'payment-proofs', true) : null,
        ]);
        ActivityLog::record('wallet.recharge', $recharge, "Wallet recharge {$recharge->recharge_no}: ".money($amount)." via {$recharge->payment_method}".($trx ? ", {$trx}" : ''));

        if (! $online) {
            Notifier::staff('coaching', 'Wallet recharge to verify: '.$recharge->recharge_no, [
                'Recharge' => $recharge->recharge_no, 'Student' => $user->name, 'Amount' => money($amount),
                'Method' => $recharge->payment_method, 'Sender' => $recharge->sender_number, 'Transaction ID' => $trx,
                'Verify' => route('admin.wallet.recharges'),
            ]);
        }

        return $recharge;
    }

    /** Credit the wallet once. Returns false when it was already credited. */
    public static function markRechargePaid(WalletRecharge $recharge, string $reference, ?int $verifiedBy = null): bool
    {
        $credited = DB::transaction(function () use ($recharge, $reference, $verifiedBy) {
            $r = WalletRecharge::whereKey($recharge->id)->lockForUpdate()->first();
            if (! $r || $r->isPaid() || $r->user_credit_id) {
                return false;
            }
            $credit = UserCredit::create([
                'user_id' => $r->user_id, 'amount' => $r->amount, 'type' => 'recharge',
                'note' => 'Recharge '.$r->recharge_no, 'created_by' => $verifiedBy,
            ]);
            $r->forceFill([
                'status' => 'paid', 'paid_at' => now(), 'verified_by' => $verifiedBy,
                'payment_reference' => mb_substr($reference, 0, 120), 'user_credit_id' => $credit->id, 'admin_note' => null,
            ])->save();
            ActivityLog::record('wallet.recharge.paid', $r, "Wallet recharge {$r->recharge_no} credited ".money($r->amount)." ({$reference})");

            return true;
        });

        if ($credited) {
            $recharge->refresh();
            $recharge->user?->notify(new StudentNotice(
                __('Wallet recharged'),
                __(':amount was added to your wallet (:no).', ['amount' => money($recharge->amount), 'no' => $recharge->recharge_no]),
                route('student.wallet.recharge'), 'success'
            ));
        }

        return $credited;
    }

    public static function rejectRecharge(WalletRecharge $recharge, string $reason): bool
    {
        $done = DB::transaction(function () use ($recharge, $reason) {
            $r = WalletRecharge::whereKey($recharge->id)->lockForUpdate()->first();
            if (! $r || $r->status !== 'pending') {
                return false;
            }
            $r->forceFill(['status' => 'failed', 'admin_note' => $reason, 'verified_by' => auth()->id()])->save();
            ActivityLog::record('wallet.recharge.failed', $r, "Wallet recharge {$r->recharge_no} not verified: {$reason}");

            return true;
        });

        if ($done) {
            $recharge->refresh();
            $recharge->user?->notify(new StudentNotice(__('Recharge not verified'), $recharge->recharge_no.': '.$reason, route('student.wallet.recharge'), 'warning'));
        }

        return $done;
    }

    /** The student came back from the gateway without paying. A later valid IPN can still credit it. */
    public static function closeOnline(WalletRecharge $recharge, string $status): void
    {
        WalletRecharge::whereKey($recharge->id)->where('status', 'pending')->where('payment_method', 'sslcommerz')
            ->update(['status' => $status === 'cancelled' ? 'cancelled' : 'failed', 'updated_at' => now()]);
    }

    /* ---------------- withdraw ---------------- */

    public static function requestWithdrawal(User $user, int $amount, string $method, string $account): WalletWithdrawal
    {
        $withdrawal = DB::transaction(function () use ($user, $amount, $method, $account) {
            User::whereKey($user->id)->lockForUpdate()->first();
            if (WalletWithdrawal::where('user_id', $user->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['amount' => __('Your earlier withdrawal is still being processed. You can ask again once it is paid.')]);
            }
            $available = self::withdrawable($user->id);
            if ($amount > $available + 0.001) {
                throw ValidationException::withMessages(['amount' => __('You can withdraw at most :amount right now.', ['amount' => money($available)])]);
            }

            $w = WalletWithdrawal::create([
                'withdrawal_no' => Numbering::next('wallet_withdrawals', 'withdrawal_no', 'SVA-WD'),
                'user_id' => $user->id, 'amount' => $amount, 'method' => $method, 'account_number' => $account, 'status' => 'pending',
            ]);
            $hold = UserCredit::create([
                'user_id' => $user->id, 'amount' => -$amount, 'type' => 'withdraw',
                'note' => 'Withdrawal '.$w->withdrawal_no, 'created_by' => $user->id,
            ]);
            $w->forceFill(['hold_credit_id' => $hold->id])->save();
            ActivityLog::record('wallet.withdraw', $w, "Withdrawal {$w->withdrawal_no}: ".money($amount)." to {$w->methodLabel()} {$account}");

            return $w;
        });

        Notifier::staff('coaching', 'Withdrawal request: '.$withdrawal->withdrawal_no, [
            'Withdrawal' => $withdrawal->withdrawal_no, 'Student' => $user->name, 'Amount' => money($amount),
            'Send to' => $withdrawal->methodLabel().' '.$account, 'Open' => route('admin.wallet.withdrawals'),
        ]);

        return $withdrawal;
    }

    public static function payWithdrawal(WalletWithdrawal $withdrawal, ?string $reference): bool
    {
        $done = DB::transaction(function () use ($withdrawal, $reference) {
            $w = WalletWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->first();
            if (! $w || $w->status !== 'pending') {
                return false;
            }
            $w->forceFill(['status' => 'paid', 'transaction_ref' => $reference ?: null, 'decided_by' => auth()->id(), 'decided_at' => now()])->save();
            ActivityLog::record('wallet.withdraw.paid', $w, "Withdrawal {$w->withdrawal_no} paid ".money($w->amount).($reference ? " ({$reference})" : ''));

            return true;
        });

        if ($done) {
            $withdrawal->refresh();
            $withdrawal->user?->notify(new StudentNotice(
                __('Withdrawal paid'),
                __(':amount was sent to your :method number :account.', ['amount' => money($withdrawal->amount), 'method' => $withdrawal->methodLabel(), 'account' => $withdrawal->account_number])
                    .($withdrawal->transaction_ref ? ' '.__('Reference: :ref', ['ref' => $withdrawal->transaction_ref]) : ''),
                route('student.wallet.withdraw'), 'success'
            ));
        }

        return $done;
    }

    public static function rejectWithdrawal(WalletWithdrawal $withdrawal, string $reason): bool
    {
        $done = DB::transaction(function () use ($withdrawal, $reason) {
            $w = WalletWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->first();
            if (! $w || $w->status !== 'pending') {
                return false;
            }
            $back = UserCredit::create([
                'user_id' => $w->user_id, 'amount' => $w->amount, 'type' => 'withdraw_return',
                'note' => 'Withdrawal '.$w->withdrawal_no.' not paid', 'created_by' => auth()->id(),
            ]);
            $w->forceFill(['status' => 'rejected', 'admin_note' => $reason, 'return_credit_id' => $back->id, 'decided_by' => auth()->id(), 'decided_at' => now()])->save();
            ActivityLog::record('wallet.withdraw.rejected', $w, "Withdrawal {$w->withdrawal_no} rejected, ".money($w->amount)." returned: {$reason}");

            return true;
        });

        if ($done) {
            $withdrawal->refresh();
            $withdrawal->user?->notify(new StudentNotice(
                __('Withdrawal not paid'),
                __(':amount is back in your wallet. Note: :note', ['amount' => money($withdrawal->amount), 'note' => $reason]),
                route('student.wallet.withdraw'), 'warning'
            ));
        }

        return $done;
    }
}
