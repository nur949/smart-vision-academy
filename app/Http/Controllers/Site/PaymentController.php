<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Services\SslCommerz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * SSLCommerz checkout. The gateway posts back from its own domain, so those
 * callbacks are CSRF exempt and run without the student's session. They only
 * validate and record; the student then lands on a signed GET page where the
 * normal session cookie is present again.
 */
class PaymentController extends Controller
{
    /** Pay (or retry) a course enrollment waiting for online payment. */
    public function enrollment(Request $request, Enrollment $enrollment)
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);
        if ($enrollment->status !== 'unpaid') {
            return redirect()->route('student.dashboard');
        }
        $enrollment->load('course', 'user');
        $adm = $enrollment->admission ?? [];
        return $this->go(fn () => SslCommerz::initiate($enrollment, (float) $enrollment->amount, [
            'name' => $enrollment->user->name, 'email' => $enrollment->user->email, 'phone' => $adm['phone'] ?? $enrollment->user->phone,
            'address' => $adm['address'] ?? $enrollment->user->address, 'city' => $adm['district'] ?? $enrollment->user->district,
        ], $enrollment->course->title, 'Education'), route('student.dashboard'));
    }

    /** Pay (or retry) a book order. */
    public function order(Request $request, string $order)
    {
        $o = Order::where('order_no', $order)->with('items')->firstOrFail();
        $ok = in_array($o->order_no, session('orders_seen', []), true) || ($o->user_id && $o->user_id === $request->user()?->id);
        abort_unless($ok, 404);
        if ($o->payment_method !== 'sslcommerz' || $o->payment_status === 'verified' || in_array($o->status, ['cancelled', 'returned'], true)) {
            return redirect()->route('orders.thanks', $o->order_no);
        }
        return $this->go(fn () => SslCommerz::initiate($o, (float) $o->total, [
            'name' => $o->name, 'email' => $o->email, 'phone' => $o->phone, 'address' => $o->address, 'city' => $o->district,
        ], 'Books: '.$o->items->pluck('title')->implode(', '), 'Books', true), route('orders.thanks', $o->order_no));
    }

    public function success(Request $request)
    {
        $payment = SslCommerz::handle($request->all());
        return $this->land($payment);
    }

    public function fail(Request $request)
    {
        return $this->land(SslCommerz::markClosed($request->all(), 'failed'));
    }

    public function cancel(Request $request)
    {
        return $this->land(SslCommerz::markClosed($request->all(), 'cancelled'));
    }

    /** Server-to-server notification from SSLCommerz. */
    public function ipn(Request $request)
    {
        $p = SslCommerz::handle($request->all());
        return response()->json(['received' => (bool) $p, 'status' => $p?->status]);
    }

    /** Signed landing page after the gateway (session cookie is back here). */
    public function done(Request $request, OnlinePayment $payment)
    {
        $p = $payment->payable;
        if ($p instanceof \App\Models\ExamPurchase) {
            return $payment->isPaid()
                ? redirect()->route('student.exampro.packs')->with('success', __('Payment received. Your tests are open now.'))
                : redirect()->route('student.exampro.packs')->with('error', $payment->status === 'cancelled' ? __('You cancelled the payment. You can try again any time.') : __('The payment did not go through. No money was taken. Please try again.'));
        }
        if ($p instanceof \App\Models\EnrollmentInstallment) {
            return $payment->isPaid()
                ? redirect()->route('student.grow.index')->with('success', __('Payment received. Thank you.'))
                : redirect()->route('student.grow.index')->with('error', $payment->status === 'cancelled' ? __('You cancelled the payment. You can try again any time.') : __('The payment did not go through. No money was taken. Please try again.'));
        }
        if ($p instanceof \App\Models\WalletRecharge) {
            if ($payment->isPaid()) {
                return redirect()->route('student.wallet.recharge')->with('success', __('Payment received. :amount was added to your wallet.', ['amount' => money($p->amount)]));
            }
            \App\Services\Wallet::closeOnline($p, $payment->status);

            return redirect()->route('student.wallet.recharge')->with('error', $payment->status === 'cancelled' ? __('You cancelled the payment. You can try again any time.') : __('The payment did not go through. No money was taken. Please try again.'));
        }
        if ($payment->isPaid()) {
            return $p instanceof Order
                ? redirect()->route('orders.thanks', $p->order_no)->with('success', __('Payment received. Thank you.'))
                : redirect()->route('student.dashboard')->with('success', $p?->status === 'approved' ? __('Payment received. Your classes are open now.') : __('Payment received. We will open your classes shortly.'));
        }
        $retry = $p instanceof Order ? route('payment.order', $p->order_no) : ($p ? route('payment.enrollment', $p) : route('home'));
        $msg = $payment->status === 'cancelled' ? __('You cancelled the payment. You can try again any time.') : __('The payment did not go through. No money was taken. Please try again.');
        return view('site.payment-result', compact('payment', 'retry', 'msg'));
    }

    protected function go(callable $start, string $back)
    {
        try {
            return redirect()->away($start());
        } catch (\RuntimeException $e) {
            return redirect()->to($back)->with('error', __($e->getMessage()));
        }
    }

    protected function land(?OnlinePayment $payment)
    {
        if (! $payment) {
            return redirect()->route('home')->with('error', __('We could not find this payment.'));
        }
        return redirect()->to(URL::temporarySignedRoute('payment.done', now()->addHour(), ['payment' => $payment->id]));
    }
}
