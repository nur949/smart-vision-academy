<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\TrainingRegistration;
use App\Notifications\StudentNotice;
use App\Support\Notifier;
use App\Support\Uploader;
use Illuminate\Http\Request;

/**
 * One queue for every manual payment waiting for verification:
 * course enrollments, book orders and training registrations.
 */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $tab = $request->get('tab', 'courses');

        $enrollments = Enrollment::forStaff($u)->with(['user', 'course'])->whereIn('status', ['pending', 'correction'])->oldest()->get();
        $orders = Order::whereIn('payment_status', ['submitted'])->whereNotIn('status', ['cancelled'])->oldest()->get();
        $trainings = TrainingRegistration::with('training')->where('status', 'pending')->where('amount', '>', 0)->oldest()->get();

        $verified = collect()
            ->merge(Enrollment::forStaff($u)->with(['user', 'course'])->where('status', 'approved')->latest('verified_at')->limit(10)->get()->map(fn ($e) => ['type' => 'Course', 'ref' => $e->enrollment_no, 'who' => $e->user?->name, 'amount' => $e->amount, 'trx' => $e->transaction_id, 'at' => $e->verified_at, 'url' => route('admin.enrollments.show', $e)]))
            ->merge(Order::where('payment_status', 'verified')->latest('updated_at')->limit(10)->get()->map(fn ($o) => ['type' => 'Book order', 'ref' => $o->order_no, 'who' => $o->name, 'amount' => $o->total, 'trx' => $o->transaction_id, 'at' => $o->updated_at, 'url' => route('admin.orders.show', $o)]))
            ->sortByDesc('at')->take(12);

        return view('admin.payments', compact('tab', 'enrollments', 'orders', 'trainings', 'verified'));
    }

    public function verifyOrder(Request $request, Order $order)
    {
        abort_unless($request->user()->hasPermission('orders'), 403);
        $ok = $request->input('result') === 'verified';
        $order->payment_status = $ok ? 'verified' : 'failed';
        if ($ok && $order->status === 'pending') {
            $order->status = 'confirmed';
            $order->deductStock();
        }
        $order->save();
        ActivityLog::record('order.payment', $order, 'Payment for '.$order->order_no.' marked '.($ok ? 'verified' : 'failed'));
        $order->user?->notify(new StudentNotice($ok ? 'Payment received' : 'Payment could not be verified', $ok ? "Payment for order {$order->order_no} is verified. We are preparing your books." : "We could not verify the payment for order {$order->order_no}. Please contact us.", route('orders.track', ['order' => $order->order_no, 'phone' => $order->phone])));
        return back()->with('success', 'Order payment updated.');
    }

    public function verifyTraining(Request $request, TrainingRegistration $registration)
    {
        abort_unless($request->user()->hasPermission('career') || $request->user()->hasPermission('payments'), 403);
        $ok = $request->input('result') === 'approved';
        $registration->status = $ok ? 'approved' : 'rejected';
        $registration->save();
        ActivityLog::record('training.payment', $registration, 'Training registration '.$registration->registration_no.' '.($ok ? 'approved' : 'rejected'));
        Notifier::person($registration->email, 'Training registration '.($ok ? 'confirmed' : 'update'), $ok
            ? "Your registration {$registration->registration_no} for {$registration->training->title} is confirmed."
            : "Your registration {$registration->registration_no} for {$registration->training->title} could not be confirmed. Please contact us.");
        $registration->user?->notify(new StudentNotice('Training registration '.($ok ? 'confirmed' : 'not confirmed'), $registration->training->title, route('trainings.show', $registration->training->slug)));
        return back()->with('success', 'Registration updated.');
    }

    /** Stream a private upload (payment proof, written answer, LMS file) to staff. */
    public function file(Request $request)
    {
        $path = (string) $request->query('path');
        abort_unless(str_starts_with($path, 'private/'), 404);
        $abs = Uploader::absolute($path);
        abort_unless($abs, 404);
        return response()->file($abs, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
