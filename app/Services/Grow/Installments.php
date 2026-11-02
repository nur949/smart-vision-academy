<?php

namespace App\Services\Grow;

use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\EnrollmentInstallment;
use App\Notifications\StudentNotice;
use App\Services\Sms;
use App\Support\Notifier;

/**
 * Course fee in 2 or 3 parts. The first part is paid with the admission form
 * through the normal payment flow and is marked paid when the enrollment is
 * approved. Later parts are paid from the student dashboard (SSLCommerz or a
 * manual bKash/Nagad payment verified by staff). If a part stays unpaid for
 * more than the grace days after its due date, LMS access is paused until it is paid.
 */
class Installments
{
    /** @return array<int, array{amount: float, due: string}> */
    public static function split(float $net, int $count): array
    {
        $count = in_array($count, [2, 3], true) ? $count : 2;
        $each = floor($net / $count);
        $gap = max(7, (int) setting('grow_installment_gap_days', 30));
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'amount' => (float) ($i === 0 ? $net - $each * ($count - 1) : $each),
                'due' => now()->addDays($gap * $i)->toDateString(),
            ];
        }

        return $rows;
    }

    public static function create(Enrollment $e, array $rows): void
    {
        foreach (array_values($rows) as $i => $row) {
            EnrollmentInstallment::create(['enrollment_id' => $e->id, 'sequence' => $i + 1, 'amount' => $row['amount'], 'due_date' => $row['due'], 'status' => 'unpaid']);
        }
    }

    public static function graceDays(): int
    {
        return max(0, (int) setting('grow_installment_grace_days', 7));
    }

    /** The admission payment covered the first installment. */
    public static function firstPaid(Enrollment $e): void
    {
        EnrollmentInstallment::where('enrollment_id', $e->id)->where('sequence', 1)->whereIn('status', ['unpaid', 'pending'])->update([
            'status' => 'paid', 'payment_method' => $e->payment_method, 'paid_at' => $e->paid_at ?: now(),
            'payment_reference' => 'Admission '.$e->enrollment_no.($e->transaction_id ? ' / '.$e->transaction_id : ''),
            'verified_by' => auth()->id(),
        ]);
    }

    public static function submitManual(EnrollmentInstallment $i, array $data, ?string $proof): void
    {
        $i->fill([
            'status' => 'pending', 'payment_method' => $data['payment_method'], 'sender_number' => $data['sender_number'],
            'transaction_id' => strtoupper($data['transaction_id']), 'payment_reference' => strtoupper($data['transaction_id']),
            'payment_proof' => $proof ?: $i->payment_proof, 'remarks' => null,
        ])->save();
        $e = $i->enrollment;
        ActivityLog::record('installment.submit', $e, "Installment {$i->sequence} of {$e->enrollment_no} submitted: {$i->amount} via {$i->payment_method}, {$i->transaction_id}");
        Notifier::staff('coaching', 'Installment payment '.$e->enrollment_no.' #'.$i->sequence, [
            'Enrollment' => $e->enrollment_no, 'Student' => $e->user?->name, 'Amount' => money($i->amount),
            'Method' => $i->payment_method, 'Sender' => $i->sender_number, 'Transaction ID' => $i->transaction_id,
            'Verify' => route('admin.grow.installments', ['status' => 'pending']),
        ]);
    }

    public static function markPaid(EnrollmentInstallment $i, string $method, string $reference): void
    {
        $i->fill(['status' => 'paid', 'payment_method' => $method, 'payment_reference' => $reference, 'paid_at' => now(), 'verified_by' => auth()->id(), 'remarks' => null])->save();
        $e = $i->enrollment;
        ActivityLog::record('installment.paid', $e, "Installment {$i->sequence} of {$e->enrollment_no} paid: {$i->amount}, {$reference}");
        self::restore($e);
        $e->user?->notify(new StudentNotice('Installment received', 'We received installment '.$i->sequence.' ('.money($i->amount).') for '.$e->enrollment_no.'. Thank you.', route('student.grow.index'), 'success'));
    }

    public static function reject(EnrollmentInstallment $i, string $note): void
    {
        $i->fill(['status' => 'unpaid', 'transaction_id' => null, 'remarks' => $note, 'verified_by' => auth()->id()])->save();
        $e = $i->enrollment;
        ActivityLog::record('installment.reject', $e, "Installment {$i->sequence} of {$e->enrollment_no} not verified: {$note}");
        $e->user?->notify(new StudentNotice('Installment payment not verified', 'We could not verify your payment for installment '.$i->sequence.' of '.$e->enrollment_no.'. Note: '.$note, route('student.grow.index'), 'warning'));
    }

    /** Lift the pause once nothing is overdue past the grace days. */
    public static function restore(Enrollment $e): void
    {
        if (! $e->suspended_at || self::overdue()->where('enrollment_id', $e->id)->exists()) {
            return;
        }
        $e->forceFill(['suspended_at' => null])->save();
        ActivityLog::record('enrollment.resume', $e, "Access restored for {$e->enrollment_no} after installment payment");
    }

    protected static function overdue()
    {
        return EnrollmentInstallment::where('status', 'unpaid')->whereDate('due_date', '<', now()->subDays(self::graceDays())->toDateString());
    }

    /** Daily: reminders 3 days before the due date, then pause overdue access. */
    public static function run(): array
    {
        $reminded = 0;
        EnrollmentInstallment::where('status', 'unpaid')->whereNull('reminded_at')->where('sequence', '>', 1)
            ->whereDate('due_date', '<=', now()->addDays(3)->toDateString())
            ->whereHas('enrollment', fn ($q) => $q->where('status', 'approved'))
            ->with('enrollment.user', 'enrollment.course')->chunkById(100, function ($rows) use (&$reminded) {
                foreach ($rows as $i) {
                    $e = $i->enrollment;
                    $msg = __('Installment :n of :course (:amount) is due on :date.', ['n' => $i->sequence, 'course' => $e->course?->title, 'amount' => money($i->amount), 'date' => local_date($i->due_date)]);
                    $e->user?->notify(new StudentNotice('Installment due soon', $msg, route('student.grow.index'), 'warning'));
                    if ($e->user?->phone && Sms::enabled()) {
                        Sms::send($e->user->phone, $msg.' '.route('student.grow.index'));
                    }
                    $i->forceFill(['reminded_at' => now()])->save();
                    $reminded++;
                }
            });

        $paused = 0;
        Enrollment::where('status', 'approved')->whereNull('suspended_at')
            ->whereIn('id', self::overdue()->select('enrollment_id'))
            ->with('user', 'course')->chunkById(100, function ($rows) use (&$paused) {
                foreach ($rows as $e) {
                    $e->forceFill(['suspended_at' => now()])->save();
                    ActivityLog::record('enrollment.suspend', $e, "Access paused for {$e->enrollment_no}: installment overdue");
                    $e->user?->notify(new StudentNotice('Course access paused', 'An installment for '.$e->course?->title.' is overdue, so class access is paused. Pay the installment to open it again right away.', route('student.grow.index'), 'danger'));
                    $paused++;
                }
            });

        return ['reminded' => $reminded, 'paused' => $paused];
    }
}
