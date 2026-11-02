<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Notifications\StudentNotice;
use Illuminate\Support\Carbon;

/**
 * Enrollment lifecycle. Payment submission never grants access by itself:
 * access starts only when staff approve the enrollment here.
 */
class EnrollmentService
{
    public static function approve(Enrollment $e, ?int $batchId, ?string $startsAt, ?string $endsAt, ?string $note = null): void
    {
        $start = $startsAt ? Carbon::parse($startsAt) : now();
        $end = $endsAt ? Carbon::parse($endsAt)->endOfDay() : null;
        if (! $end && $e->course->access_days) {
            $end = $start->copy()->addDays($e->course->access_days)->endOfDay();
        }
        if (! $end && ($batch = $e->course->batches()->find($batchId)) && $batch->end_date) {
            $end = $batch->end_date->copy()->endOfDay();
        }

        $e->fill([
            'status' => 'approved', 'batch_id' => $batchId ?: $e->batch_id,
            'access_starts_at' => $start, 'access_ends_at' => $end,
            'verified_by' => auth()->id(), 'verified_at' => now(),
            'remarks' => $note ?: $e->remarks,
        ])->save();

        ActivityLog::record('enrollment.approve', $e, "Approved {$e->enrollment_no}, access ".dhaka_date($start).' to '.($end ? dhaka_date($end) : 'no expiry'), ['batch_id' => $e->batch_id]);
        $e->user->notify(new StudentNotice(
            'Enrollment approved',
            "Your enrollment {$e->enrollment_no} for {$e->course->title} is approved. Your classes are now open in My Learning.",
            route('student.courses.show', $e), 'success'
        ));
        self::orderBundledBook($e);
        \App\Services\Grow\Offers::approved($e);
        if ((string) setting('sms_enrollment', '1') === '1' && $e->user->phone && \App\Services\Sms::enabled()) {
            \App\Services\Sms::send($e->user->phone, __('Your enrollment for :course is approved. Your classes are open at :url', ['course' => $e->course->title, 'url' => route('student.courses.show', $e)]));
        }
    }

    /**
     * Course with a printed book included: create a free order for it once,
     * using the address from the admission form.
     */
    public static function orderBundledBook(Enrollment $e): ?\App\Models\Order
    {
        $book = $e->course->bundledBook;
        if (! $book || \App\Models\Order::where('enrollment_id', $e->id)->exists()) {
            return null;
        }
        $u = $e->user;
        $adm = $e->admission ?? [];
        $district = $adm['district'] ?? $u->district;
        $order = \App\Models\Order::create([
            'order_no' => \App\Support\Numbering::order(), 'user_id' => $u->id, 'enrollment_id' => $e->id,
            'name' => $u->name, 'phone' => $u->phone ?: ($adm['guardian_phone'] ?? ''), 'email' => $u->email,
            'address' => $adm['address'] ?? $u->address ?? 'Address to be confirmed by phone',
            'district' => $district, 'delivery_zone' => $district === 'Dhaka' ? 'inside' : 'outside',
            'subtotal' => 0, 'delivery_charge' => 0, 'discount' => 0, 'total' => 0,
            'payment_method' => 'included', 'payment_status' => 'verified', 'status' => 'confirmed',
            'note' => 'Included with course enrollment '.$e->enrollment_no,
        ]);
        $order->items()->create(['book_id' => $book->id, 'title' => $book->title, 'price' => 0, 'quantity' => 1, 'total' => 0]);
        ActivityLog::record('order.bundle', $order, "Book {$book->title} ordered with enrollment {$e->enrollment_no}");
        return $order;
    }

    public static function requestCorrection(Enrollment $e, string $note): void
    {
        $e->fill(['status' => 'correction', 'remarks' => $note, 'verified_by' => auth()->id(), 'verified_at' => now()])->save();
        ActivityLog::record('enrollment.correction', $e, "Asked for correction on {$e->enrollment_no}: {$note}");
        $e->user->notify(new StudentNotice(
            'Please correct your payment details',
            "We could not verify the payment for {$e->enrollment_no}. Note from the admission team: {$note}",
            route('student.enrollments.edit', $e), 'warning'
        ));
    }

    public static function reject(Enrollment $e, string $note): void
    {
        $e->fill(['status' => 'rejected', 'remarks' => $note, 'verified_by' => auth()->id(), 'verified_at' => now()])->save();
        ActivityLog::record('enrollment.reject', $e, "Rejected {$e->enrollment_no}: {$note}");
        \App\Services\Grow\Offers::voided($e);
        $e->user->notify(new StudentNotice('Enrollment not approved', "Your enrollment {$e->enrollment_no} was not approved. Reason: {$note}", route('student.dashboard'), 'danger'));
    }

    public static function setStatus(Enrollment $e, string $status, ?string $note = null): void
    {
        $old = $e->status;
        $e->status = $status;
        if ($status === 'completed') {
            $e->completed_at = now();
        }
        if ($status === 'expired') {
            $e->access_ends_at = now();
        }
        if ($note) {
            $e->remarks = $note;
        }
        $e->save();
        ActivityLog::record('enrollment.status', $e, "Status of {$e->enrollment_no} changed from {$old} to {$status}".($note ? ": {$note}" : ''));
        if ($status === 'cancelled') {
            \App\Services\Grow\Offers::voided($e);
        }
    }

    public static function changeAccess(Enrollment $e, ?int $batchId, ?string $endsAt): void
    {
        $old = ['batch_id' => $e->batch_id, 'access_ends_at' => optional($e->access_ends_at)->toDateString()];
        $e->batch_id = $batchId ?: null;
        $e->access_ends_at = $endsAt ? Carbon::parse($endsAt)->endOfDay() : null;
        $e->save();
        ActivityLog::record('enrollment.access', $e, "Changed batch or access dates of {$e->enrollment_no}", ['before' => $old, 'after' => ['batch_id' => $e->batch_id, 'access_ends_at' => $endsAt]]);
    }
}
