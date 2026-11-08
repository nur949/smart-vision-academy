<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\ExamPurchase;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Support\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * SSLCommerz hosted checkout (API v4).
 *
 * Flow: initiate() creates a session and returns the gateway URL; the student
 * pays there; SSLCommerz posts back to success/fail/cancel and to the IPN URL.
 * A payment is only accepted after the server-side validation API confirms
 * the val_id, the amount and the currency. complete() is idempotent, so the
 * browser return and the IPN can both arrive safely.
 */
class SslCommerz
{
    public static function enabled(): bool
    {
        return (string) setting('sslcommerz_enabled', '0') === '1'
            && (string) setting('sslcommerz_store_id') !== ''
            && (string) setting('sslcommerz_store_password') !== '';
    }

    public static function sandbox(): bool
    {
        return (string) setting('sslcommerz_sandbox', '1') === '1';
    }

    protected static function base(): string
    {
        return self::sandbox() ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }

    /**
     * Start a payment for an enrollment or order. Returns the gateway URL.
     *
     * @param  array  $customer  name, email, phone, address, city
     */
    public static function initiate(Enrollment|Order|ExamPurchase|\App\Models\EnrollmentInstallment|\App\Models\WalletRecharge $payable, float $amount, array $customer, string $product, string $category, bool $physical = false): string
    {
        if (! self::enabled()) {
            throw new RuntimeException('Online payment is not set up.');
        }
        if ($amount < 10) {
            throw new RuntimeException('Amount must be at least Tk 10 for online payment.');
        }

        $payment = OnlinePayment::create([
            'tran_id' => 'SVA'.now()->format('ymdHis').strtoupper(Str::random(6)),
            'payable_type' => $payable::class, 'payable_id' => $payable->id,
            'user_id' => $payable->user_id, 'amount' => round($amount, 2), 'status' => 'initiated',
        ]);

        $phone = bd_phone($customer['phone'] ?? '') ?: '01700000000';
        $payload = [
            'store_id' => setting('sslcommerz_store_id'),
            'store_passwd' => setting('sslcommerz_store_password'),
            'total_amount' => number_format($payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'tran_id' => $payment->tran_id,
            'success_url' => route('payment.ssl.success'),
            'fail_url' => route('payment.ssl.fail'),
            'cancel_url' => route('payment.ssl.cancel'),
            'ipn_url' => route('payment.ssl.ipn'),
            'cus_name' => Str::limit((string) ($customer['name'] ?? 'Student'), 50, ''),
            'cus_email' => filter_var($customer['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: 'noreply@'.parse_url(config('app.url'), PHP_URL_HOST),
            'cus_add1' => Str::limit((string) ($customer['address'] ?? 'Bangladesh'), 100, '') ?: 'Bangladesh',
            'cus_city' => (string) ($customer['city'] ?? 'Dhaka') ?: 'Dhaka',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $phone,
            'shipping_method' => 'NO',
            'num_of_item' => 1,
            'product_name' => Str::limit($product, 90, ''),
            'product_category' => $category,
            'product_profile' => $physical ? 'physical-goods' : 'non-physical-goods',
            'value_a' => (string) $payment->id,
        ];

        try {
            $res = Http::asForm()->timeout(30)->post(self::base().'/gwprocess/v4/api.php', $payload)->json();
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed', 'response' => ['error' => $e->getMessage()]]);
            Log::warning('SSLCommerz init failed: '.$e->getMessage());
            throw new RuntimeException('Could not reach the payment gateway. Please try again.');
        }

        if (($res['status'] ?? '') !== 'SUCCESS' || empty($res['GatewayPageURL'])) {
            $payment->update(['status' => 'failed', 'response' => ['init' => $res]]);
            throw new RuntimeException('The payment gateway refused the request: '.($res['failedreason'] ?? 'unknown reason'));
        }
        $payment->update(['session_key' => $res['sessionkey'] ?? null]);

        return $res['GatewayPageURL'];
    }

    /** Ask SSLCommerz whether a val_id is a real, valid payment. Returns the API data or null. */
    public static function validate(string $valId): ?array
    {
        try {
            $data = Http::timeout(30)->get(self::base().'/validator/api/validationserverAPI.php', [
                'val_id' => $valId, 'store_id' => setting('sslcommerz_store_id'),
                'store_passwd' => setting('sslcommerz_store_password'), 'v' => 1, 'format' => 'json',
            ])->json();
        } catch (\Throwable $e) {
            Log::warning('SSLCommerz validation failed: '.$e->getMessage());
            return null;
        }
        return in_array($data['status'] ?? '', ['VALID', 'VALIDATED'], true) ? $data : null;
    }

    /**
     * Handle a callback (success return or IPN). Validates with the gateway,
     * then marks the payment paid and applies it. Returns the payment.
     */
    public static function handle(array $post): ?OnlinePayment
    {
        $payment = OnlinePayment::where('tran_id', (string) ($post['tran_id'] ?? ''))->first();
        if (! $payment) {
            return null;
        }
        if ($payment->isPaid()) {
            return $payment;
        }
        $valId = (string) ($post['val_id'] ?? '');
        $data = $valId !== '' ? self::validate($valId) : null;
        $ok = $data
            && ($data['tran_id'] ?? null) === $payment->tran_id
            && strtoupper((string) ($data['currency_type'] ?? $data['currency'] ?? '')) === 'BDT'
            && abs((float) ($data['currency_amount'] ?? $data['amount'] ?? 0) - (float) $payment->amount) < 0.01;

        if (! $ok) {
            $payment->update(['status' => 'failed', 'response' => ['callback' => self::clean($post), 'validation' => $data]]);
            Log::warning('SSLCommerz payment not valid', ['tran_id' => $payment->tran_id]);
            return $payment;
        }
        return self::complete($payment, $data);
    }

    /** Mark paid and open the course or confirm the order, once. */
    public static function complete(OnlinePayment $payment, array $data): OnlinePayment
    {
        DB::transaction(function () use ($payment, $data) {
            $fresh = OnlinePayment::whereKey($payment->id)->lockForUpdate()->first();
            if ($fresh->isPaid()) {
                return;
            }
            $fresh->update([
                'status' => 'paid', 'paid_at' => now(), 'val_id' => $data['val_id'] ?? null,
                'bank_tran_id' => $data['bank_tran_id'] ?? null, 'card_type' => $data['card_type'] ?? null,
                'store_amount' => $data['store_amount'] ?? null, 'response' => ['validation' => $data],
            ]);
            $ref = $fresh->bank_tran_id ?: $fresh->tran_id;
            $p = $fresh->payable;

            if ($p instanceof Enrollment) {
                $p->fill(['payment_method' => 'sslcommerz', 'transaction_id' => $ref, 'sender_number' => $fresh->card_type, 'amount' => $fresh->amount, 'paid_at' => now(), 'status' => 'pending'])->save();
                ActivityLog::record('payment.online', $p, "Paid online {$fresh->amount} via SSLCommerz ({$fresh->card_type}), {$ref}");
                if ((string) setting('sslcommerz_auto_approve', '1') === '1') {
                    EnrollmentService::approve($p->fresh(), $p->batch_id, null, null, 'Paid online through SSLCommerz');
                } else {
                    Notifier::staff('coaching', 'Online payment received: '.$p->enrollment_no, ['Enrollment' => $p->enrollment_no, 'Amount' => money($fresh->amount), 'Reference' => $ref, 'Open' => route('admin.enrollments.show', $p)]);
                }
            } elseif ($p instanceof Order) {
                $p->fill(['payment_method' => 'sslcommerz', 'payment_status' => 'verified', 'transaction_id' => $ref, 'sender_number' => $fresh->card_type, 'status' => $p->status === 'pending' ? 'confirmed' : $p->status])->save();
                $p->deductStock();
                ActivityLog::record('payment.online', $p, "Paid online {$fresh->amount} via SSLCommerz ({$fresh->card_type}), {$ref}");
                Notifier::staff('publications', 'Online payment received: '.$p->order_no, ['Order' => $p->order_no, 'Amount' => money($fresh->amount), 'Reference' => $ref, 'Open' => route('admin.orders.show', $p)]);
            } elseif ($p instanceof ExamPurchase) {
                $p->forceFill(['payment_method' => 'sslcommerz', 'sender_number' => $fresh->card_type])->save();
                \App\Services\ExamCheckout::markPaid($p, $ref);
            } elseif ($p instanceof \App\Models\EnrollmentInstallment && $p->status !== 'paid') {
                \App\Services\Grow\Installments::markPaid($p, 'sslcommerz', $ref);
            } elseif ($p instanceof \App\Models\WalletRecharge) {
                Wallet::markRechargePaid($p, $ref);
            }
        });
        return $payment->fresh();
    }

    public static function markClosed(array $post, string $status): ?OnlinePayment
    {
        $payment = OnlinePayment::where('tran_id', (string) ($post['tran_id'] ?? ''))->first();
        if ($payment && $payment->status === 'initiated') {
            $payment->update(['status' => $status, 'response' => ['callback' => self::clean($post)]]);
        }
        return $payment;
    }

    /** Keep only plain gateway fields in our logs. */
    protected static function clean(array $post): array
    {
        return collect($post)->only(['tran_id', 'val_id', 'amount', 'card_type', 'status', 'error', 'bank_tran_id', 'currency', 'tran_date'])->all();
    }
}
