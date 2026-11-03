<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ExamPack;
use App\Models\ExamPurchase;
use App\Models\ExamSubscription;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Notifications\StudentNotice;
use App\Support\Notifier;
use App\Support\Numbering;
use App\Support\TrxGuard;
use App\Support\Uploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Buying a test pack or a month of subscription through the existing payment
 * options. The price always comes from the server; granting is idempotent so a
 * gateway return, its IPN and an admin click can never grant twice.
 */
class ExamCheckout
{
    public static function subscriptionPrice(): float
    {
        return round((float) setting('exampro_sub_price', 99), 2);
    }

    public static function subscriptionDays(): int
    {
        return max(1, (int) setting('exampro_sub_days', 30));
    }

    /** Pro plan lengths in months and days; a plan without a price is not offered (the monthly one always is). */
    public const PLAN_DAYS = [1 => null, 3 => 90, 6 => 180, 12 => 365];

    /** Starting prices until the office sets its own in Settings, Exam system. */
    private const PLAN_PRICES = [3 => 249, 6 => 449, 12 => 799];

    public static function plans(): array
    {
        $plans = [];
        foreach (self::PLAN_DAYS as $months => $days) {
            $price = $months === 1 ? self::subscriptionPrice() : round((float) setting("exampro_plan_{$months}_price", self::PLAN_PRICES[$months]), 2);
            if ($months === 1 || $price > 0) {
                $plans[$months] = ['months' => $months, 'days' => $days ?? self::subscriptionDays(), 'price' => $price];
            }
        }

        return $plans;
    }

    public static function plan(int $months): ?array
    {
        return self::plans()[$months] ?? null;
    }

    public static function create(User $user, ?ExamPack $pack, array $input, ?UploadedFile $proof = null): ExamPurchase
    {
        $kind = $pack ? 'pack' : 'subscription';
        $plan = $pack ? null : self::plan((int) ($input['plan'] ?? 1));
        if (! $pack && ! $plan) {
            throw ValidationException::withMessages(['plan' => __('Choose a plan.')]);
        }
        $amount = $pack ? $pack->price() : $plan['price'];
        $methods = PaymentMethod::for('courses');
        $method = $methods->firstWhere('code', $input['payment_method'] ?? null);
        $free = $amount <= 0;
        $online = ! $free && $method?->code === 'sslcommerz';

        $data = Validator::make($input + ['payment_proof' => $proof], [
            'payment_method' => [$free ? 'nullable' : 'required', Rule::in($methods->pluck('code'))],
            'sender_number' => [($method?->needs_transaction && ! $free) ? 'required' : 'nullable', 'string', 'max:30'],
            'transaction_id' => [($method?->needs_transaction && ! $free) ? 'required' : 'nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9\-]+$/'],
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], ['transaction_id.regex' => __('Transaction ID can contain only letters, numbers and dashes.')])->validate();

        $waiting = ExamPurchase::where('user_id', $user->id)->where('kind', $kind)->where('exam_pack_id', $pack?->id)
            ->awaitingVerification()->exists();
        if ($waiting) {
            throw ValidationException::withMessages(['payment_method' => __('Your earlier payment for this is still being verified.')]);
        }
        $trx = ! $online && ! empty($data['transaction_id']) ? strtoupper($data['transaction_id']) : null;
        if ($trx && TrxGuard::inUse($trx)) {
            throw ValidationException::withMessages(['transaction_id' => __('This transaction ID has already been used. Check the ID or contact us.')]);
        }

        $purchase = ExamPurchase::create([
            'purchase_no' => Numbering::next('exam_purchases', 'purchase_no', 'SVA-EP'),
            'user_id' => $user->id, 'kind' => $kind, 'exam_pack_id' => $pack?->id,
            'amount' => $amount, 'days' => $pack ? max(1, (int) $pack->validity_days) : $plan['days'],
            'status' => 'pending',
            'payment_method' => $free ? 'free' : $data['payment_method'],
            'sender_number' => $online ? null : ($data['sender_number'] ?? null),
            'transaction_id' => $trx,
            'payment_proof' => ! $online && $proof ? Uploader::store($proof, 'payment-proofs', true) : null,
        ]);
        ActivityLog::record('exam.purchase', $purchase, "Exam purchase {$purchase->purchase_no}: {$purchase->itemLabel()} for ".money($amount));

        if ($free) {
            self::markPaid($purchase, 'free');
        } elseif (! $online) {
            Notifier::staff('coaching', 'Exam purchase to verify: '.$purchase->purchase_no, [
                'Purchase' => $purchase->purchase_no, 'Student' => $user->name, 'Item' => $purchase->itemLabel(), 'Amount' => money($amount),
                'Method' => $purchase->payment_method, 'Sender' => $purchase->sender_number, 'Transaction ID' => $trx,
                'Verify' => route('admin.exampro.purchases'),
            ]);
        }

        return $purchase;
    }

    /** Mark paid and grant access once. Returns false when it was already paid. */
    public static function markPaid(ExamPurchase $purchase, string $reference, ?int $verifiedBy = null): bool
    {
        $granted = DB::transaction(function () use ($purchase, $reference, $verifiedBy) {
            $p = ExamPurchase::whereKey($purchase->id)->lockForUpdate()->first();
            if (! $p || $p->isPaid()) {
                return false;
            }
            $start = now();
            if ($p->kind === 'subscription') {
                // A renewal bought before the current month ends starts where it ends.
                $current = ExamSubscription::where('user_id', $p->user_id)->where('status', 'active')->where('ends_at', '>', now())->lockForUpdate()->max('ends_at');
                $start = $current ? Carbon::parse($current) : now();
                ExamSubscription::create([
                    'user_id' => $p->user_id, 'exam_purchase_id' => $p->id, 'starts_at' => $start,
                    'ends_at' => $start->copy()->addDays($p->days), 'status' => 'active', 'payment_reference' => $reference,
                ]);
            }
            $p->forceFill([
                'status' => 'paid', 'paid_at' => now(), 'verified_by' => $verifiedBy,
                'expires_at' => $start->copy()->addDays($p->days),
            ])->save();
            ActivityLog::record('exam.purchase.paid', $p, "Exam purchase {$p->purchase_no} paid ({$reference})");

            return true;
        });

        if ($granted) {
            $purchase->refresh();
            ExamAccess::forget($purchase->user_id);
            $purchase->user?->notify(new StudentNotice(
                'Payment received',
                __(':item is open until :date.', ['item' => $purchase->itemLabel(), 'date' => local_date($purchase->expires_at, 'd M Y')]),
                route('student.exampro.packs'), 'success'
            ));
        }

        return $granted;
    }

    public static function reject(ExamPurchase $purchase, string $reason): void
    {
        if ($purchase->status !== 'pending') {
            return;
        }
        $purchase->forceFill(['status' => 'failed', 'admin_note' => $reason])->save();
        ActivityLog::record('exam.purchase.failed', $purchase, "Exam purchase {$purchase->purchase_no} rejected: {$reason}");
        $purchase->user?->notify(new StudentNotice('Payment could not be verified', $purchase->itemLabel().': '.$reason, route('student.exampro.packs'), 'warning'));
    }
}
