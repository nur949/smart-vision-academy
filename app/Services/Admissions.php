<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\PaymentMethod;
use App\Models\Taxonomy;
use App\Models\User;
use App\Support\Notifier;
use App\Support\Numbering;
use App\Support\TrxGuard;
use App\Support\Uploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Course admission with manual payment, shared by the website and the API.
 * Submitting never grants access: an admin approves in EnrollmentService.
 */
class Admissions
{
    /** The student's current open application or active enrollment for a course. */
    public static function open(int $userId, int $courseId): ?Enrollment
    {
        return Enrollment::where('user_id', $userId)->where('course_id', $courseId)
            ->where(fn ($q) => $q->whereIn('status', ['unpaid', 'pending', 'correction'])->orWhere(fn ($w) => $w->where('status', 'approved')->where(fn ($x) => $x->whereNull('access_ends_at')->orWhere('access_ends_at', '>', now()))))
            ->latest()->first();
    }

    public static function apply(User $user, Course $course, array $input, ?UploadedFile $proof = null): Enrollment
    {
        if ($user->isStaff()) {
            throw ValidationException::withMessages(['course' => __('Staff accounts cannot enroll. Use a student account.')]);
        }
        if (self::open($user->id, $course->id)) {
            throw ValidationException::withMessages(['course' => __('You already have an application for this course.')]);
        }
        if (! $course->isOpen()) {
            throw ValidationException::withMessages(['course' => __('Admission for this course is closed right now.')]);
        }

        $free = $course->isFree();
        $methods = PaymentMethod::for('courses');
        $method = $methods->firstWhere('code', $input['payment_method'] ?? null);
        $online = ! $free && $method?->code === 'sslcommerz';
        // Referral, group, credit and installment offers; the fee math lives in Grow\Offers.
        $quote = \App\Services\Grow\Offers::quote($course, $user, $input, false);
        $quote = self::withScholarship($quote, $user, $course);
        if ($online) {
            $input['amount'] = $quote['due_now'];
        }
        $data = Validator::make($input + ['payment_proof' => $proof], [
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'father_name' => 'nullable|string|max:120',
            'institution' => 'required|string|max:190',
            'programme' => 'nullable|string|max:190',
            'session' => 'nullable|string|max:60',
            'bnmc_reg_no' => [$course->needs_bnmc ? 'required' : 'nullable', 'string', 'max:60'],
            'bnmc_reg_date' => 'nullable|date',
            'district' => ['nullable', Rule::in(Taxonomy::DISTRICTS)],
            'address' => 'nullable|string|max:500',
            'guardian_phone' => 'nullable|string|max:20',
            'batch_id' => ['nullable', Rule::exists('batches', 'id')->where('course_id', $course->id)->where('is_active', true)],
            'mode' => ['nullable', Rule::in(array_keys(Taxonomy::COURSE_MODES))],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('is_active', true)],
            'note' => 'nullable|string|max:1000',
            'payment_method' => [$free ? 'nullable' : 'required', Rule::in($methods->pluck('code'))],
            'sender_number' => [($method?->needs_transaction && ! $free) ? 'required' : 'nullable', 'string', 'max:30'],
            'transaction_id' => [($method?->needs_transaction && ! $free) ? 'required' : 'nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9\-]+$/'],
            'amount' => [$free ? 'nullable' : 'required', 'numeric', 'min:0'],
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'agree' => 'accepted',
        ], [
            'transaction_id.regex' => 'Transaction ID can contain only letters, numbers and dashes.',
            'agree.accepted' => __('Please confirm the information is correct.'),
        ])->validate();
        if ($quote['errors']) {
            throw ValidationException::withMessages($quote['errors']);
        }

        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('Enter a valid Bangladeshi mobile number, for example 01712345678.')]);
        }
        $mode = $data['mode'] ?? $course->mode;
        if ($mode === 'offline' && empty($data['branch_id'])) {
            throw ValidationException::withMessages(['branch_id' => __('Please choose a branch for offline (campus) classes.')]);
        }
        $trx = isset($data['transaction_id']) ? strtoupper($data['transaction_id']) : null;
        if ($trx && TrxGuard::inUse($trx)) {
            throw ValidationException::withMessages(['transaction_id' => __('This transaction ID has already been used. Check the ID or contact us.')]);
        }

        $user->fill(['name' => clean_dashes($data['name']), 'institution' => $data['institution'], 'district' => $data['district'] ?? $user->district, 'address' => $data['address'] ?? $user->address]);
        if (! empty($data['bnmc_reg_no'])) {
            $user->bnmc_reg_no = $data['bnmc_reg_no'];
        }
        if (! $user->phone && ! User::where('phone', $phone)->where('id', '!=', $user->id)->exists()) {
            $user->phone = $phone;
        }
        $user->save();

        $enrollment = \Illuminate\Support\Facades\DB::transaction(fn () => tap(Enrollment::create([
            'enrollment_no' => Numbering::enrollment(),
            'user_id' => $user->id, 'course_id' => $course->id, 'batch_id' => $data['batch_id'] ?? null,
            'branch_id' => $data['branch_id'] ?? null,
            'status' => $online ? 'unpaid' : 'pending',
            'admission' => collect($data)->only(['father_name', 'institution', 'programme', 'session', 'bnmc_reg_no', 'bnmc_reg_date', 'district', 'address', 'guardian_phone', 'note'])
                ->map(fn ($v) => is_string($v) ? clean_dashes($v) : $v)->filter()->all() + ['phone' => $phone, 'mode' => $mode],
            'amount' => $free ? 0 : round((float) $data['amount'], 2),
            'payment_method' => $free ? 'free' : $data['payment_method'],
            'sender_number' => $data['sender_number'] ?? null,
            'transaction_id' => $trx,
            'payment_proof' => $proof ? Uploader::store($proof, 'payment-proofs', true) : null,
            'paid_at' => $online ? null : now(),
        ]), fn (Enrollment $e) => [\App\Services\Grow\Offers::attach($e, $quote), self::claimScholarship($quote, $e)]));
        if ($online) {
            ActivityLog::record('enrollment.submit', $enrollment, "Student applied (online payment): {$enrollment->enrollment_no} for {$course->title}");

            return $enrollment;
        }
        ActivityLog::record('enrollment.submit', $enrollment, "Student applied: {$enrollment->enrollment_no} for {$course->title}");

        Notifier::staff('coaching', 'New enrollment '.$enrollment->enrollment_no.': '.$course->title, [
            'Enrollment ID' => $enrollment->enrollment_no, 'Student' => $user->name, 'Mobile' => $phone, 'Course' => $course->title,
            'Amount' => money($enrollment->amount), 'Method' => $enrollment->payment_method, 'Sender' => $enrollment->sender_number,
            'Transaction ID' => $enrollment->transaction_id, 'Verify' => route('admin.enrollments.show', $enrollment),
        ], $user->email);
        Notifier::person($user->email, 'Application received: '.$enrollment->enrollment_no, "Thank you for applying to {$course->title}.\n\nEnrollment ID: {$enrollment->enrollment_no}\n\nOur admission team will verify your payment and open your classes. You will get a notification when it is done.");

        return $enrollment;
    }
    /**
     * Scholarship test waiver on top of the Grow offers, held within the scholarship cap.
     * Only priced here; the award is claimed right before the enrollment is created.
     */
    protected static function withScholarship(array $quote, User $user, Course $course): array
    {
        $offer = $quote['net'] > 0 ? \App\Services\Scholarship::quote($user, $course, (float) $quote['net']) : null;
        if (! $offer) {
            return $quote;
        }
        $quote['scholarship'] = $offer['award'];
        $quote['scholarship_saving'] = $offer['saving'];
        $quote['net'] = round($offer['price']);
        if ($quote['plan'] === 'installments' && $quote['installments']) {
            $quote['installments'] = \App\Services\Grow\Installments::split($quote['net'], count($quote['installments']));
        }
        $quote['due_now'] = $quote['plan'] === 'installments' && $quote['installments'] ? $quote['installments'][0]['amount'] : $quote['net'];

        return $quote;
    }

    /** Runs inside the enrollment transaction, so a failed admission releases the award. */
    protected static function claimScholarship(array $quote, Enrollment $enrollment): void
    {
        if (empty($quote['scholarship'])) {
            return;
        }
        if (! \App\Services\Scholarship::claim($quote['scholarship'])) {
            throw ValidationException::withMessages(['course' => __('Your scholarship was already used on another admission. Please submit again.')]);
        }
        \App\Services\Scholarship::attach($quote['scholarship'], $enrollment->id);
    }
}
