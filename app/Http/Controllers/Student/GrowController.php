<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\EnrollmentGroup;
use App\Models\EnrollmentGroupMember;
use App\Models\EnrollmentInstallment;
use App\Models\PaymentMethod;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\UserCredit;
use App\Services\Grow\Installments;
use App\Services\Grow\Offers;
use App\Services\SslCommerz;
use App\Support\TrxGuard;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Student side of referrals, credit, groups and installments. */
class GrowController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $code = Offers::on('referral') ? ReferralCode::for($user) : null;
        $balance = UserCredit::balance($user->id);
        $ledger = UserCredit::where('user_id', $user->id)->latest('id')->limit(30)->get();
        $referrals = Referral::where('referrer_id', $user->id)->with('referee:id,name', 'enrollment.course:id,title')->latest('id')->limit(30)->get();
        $groupIds = EnrollmentGroupMember::where('user_id', $user->id)->pluck('enrollment_group_id');
        $groups = EnrollmentGroup::where(fn ($q) => $q->where('owner_id', $user->id)->orWhereIn('id', $groupIds))
            ->with('course:id,title,slug')->withCount(['members as active_count' => fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->whereNotIn('status', ['rejected', 'cancelled']))])
            ->latest('id')->get();
        $installments = EnrollmentInstallment::whereHas('enrollment', fn ($q) => $q->where('user_id', $user->id))
            ->where('status', '!=', 'cancelled')->with('enrollment.course:id,title')->orderBy('enrollment_id')->orderBy('sequence')->get()
            ->groupBy('enrollment_id');
        $methods = PaymentMethod::for('courses');

        return view('student.grow.index', compact('user', 'code', 'balance', 'ledger', 'referrals', 'groups', 'installments', 'methods'));
    }

    public function payOnline(Request $request, EnrollmentInstallment $installment)
    {
        $this->own($request, $installment);
        if (! $installment->canPay()) {
            return redirect()->route('student.grow.index');
        }
        $e = $installment->enrollment;
        $adm = $e->admission ?? [];
        try {
            return redirect()->away(SslCommerz::initiate($installment, (float) $installment->amount, [
                'name' => $e->user->name, 'email' => $e->user->email, 'phone' => $adm['phone'] ?? $e->user->phone,
                'address' => $adm['address'] ?? $e->user->address, 'city' => $adm['district'] ?? $e->user->district,
            ], $e->course->title.' installment '.$installment->sequence, 'Education'));
        } catch (\RuntimeException $ex) {
            return redirect()->route('student.grow.index')->with('error', __($ex->getMessage()));
        }
    }

    public function submit(Request $request, EnrollmentInstallment $installment)
    {
        $this->own($request, $installment);
        if (! $installment->canPay()) {
            return redirect()->route('student.grow.index')->with('error', __('This installment cannot be paid right now.'));
        }
        $codes = PaymentMethod::for('courses')->where('needs_transaction', true)->pluck('code');
        $data = $request->validate([
            'payment_method' => ['required', Rule::in($codes)],
            'sender_number' => 'required|string|max:30',
            'transaction_id' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9\-]+$/'],
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], ['transaction_id.regex' => __('Transaction ID can contain only letters, numbers and dashes.')]);
        if (TrxGuard::inUse($data['transaction_id'])) {
            throw ValidationException::withMessages(['transaction_id' => __('This transaction ID has already been used. Check the ID or contact us.')]);
        }
        $proof = $request->hasFile('payment_proof') ? Uploader::store($request->file('payment_proof'), 'payment-proofs', true) : null;
        Installments::submitManual($installment, $data, $proof);

        return redirect()->route('student.grow.index')->with('success', __('Payment details sent. We will verify and update the installment soon.'));
    }

    protected function own(Request $request, EnrollmentInstallment $installment): void
    {
        $installment->loadMissing('enrollment.user', 'enrollment.course');
        abort_unless($installment->enrollment?->user_id === $request->user()->id, 404);
    }
}
