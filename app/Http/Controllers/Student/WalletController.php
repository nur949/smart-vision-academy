<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\RechargeRequest;
use App\Http\Requests\Wallet\WithdrawRequest;
use App\Models\PaymentMethod;
use App\Models\UserCredit;
use App\Models\WalletRecharge;
use App\Models\WalletWithdrawal;
use App\Services\SslCommerz;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Student wallet: add money and cash out referral earnings. */
class WalletController extends Controller
{
    public function recharge(Request $request)
    {
        $user = $request->user();
        $methods = $this->rechargeMethods();
        $recharges = WalletRecharge::where('user_id', $user->id)->latest('id')->limit(30)->get();

        return view('student.wallet.recharge', $this->summary($user->id) + [
            'methods' => $methods, 'recharges' => $recharges, 'enabled' => Wallet::rechargeEnabled() && ! $user->isStaff(),
            'min' => Wallet::rechargeMin(), 'max' => Wallet::rechargeMax(),
        ]);
    }

    public function storeRecharge(RechargeRequest $request)
    {
        $data = $request->validated();
        try {
            $recharge = Wallet::createRecharge($request->user(), (int) $data['amount'], $data, $request->file('payment_proof'));
        } catch (ValidationException $e) {
            return redirect()->route('student.wallet.recharge')->withErrors($e->errors())->withInput();
        }

        if (! $recharge->isOnline()) {
            return redirect()->route('student.wallet.recharge')->with('success', __('Payment details received. The money is added to your wallet after we verify the transaction, usually within a few hours.'));
        }

        $user = $request->user();
        try {
            return redirect()->away(SslCommerz::initiate($recharge, (float) $recharge->amount, [
                'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'address' => $user->address, 'city' => $user->district,
            ], 'Wallet recharge '.$recharge->recharge_no, 'Education'));
        } catch (\RuntimeException $e) {
            Wallet::closeOnline($recharge, 'failed');

            return redirect()->route('student.wallet.recharge')->with('error', __($e->getMessage()));
        }
    }

    public function withdraw(Request $request)
    {
        $user = $request->user();
        $withdrawals = WalletWithdrawal::where('user_id', $user->id)->latest('id')->limit(30)->get();

        return view('student.wallet.withdraw', $this->summary($user->id) + [
            'withdrawals' => $withdrawals, 'enabled' => Wallet::withdrawEnabled() && ! $user->isStaff(),
            'min' => Wallet::withdrawMin(), 'methods' => WalletWithdrawal::METHODS,
            'pending' => $withdrawals->firstWhere('status', 'pending'),
        ]);
    }

    public function storeWithdraw(WithdrawRequest $request)
    {
        $data = $request->validated();
        try {
            $w = Wallet::requestWithdrawal($request->user(), (int) $data['amount'], $data['method'], $data['account_number']);
        } catch (ValidationException $e) {
            return redirect()->route('student.wallet.withdraw')->withErrors($e->errors())->withInput();
        }

        return redirect()->route('student.wallet.withdraw')->with('success', __('Withdrawal :no requested. We will send the money and let you know.', ['no' => $w->withdrawal_no]));
    }

    protected function summary(int $userId): array
    {
        return ['balance' => UserCredit::balance($userId), 'withdrawable' => Wallet::withdrawable($userId)];
    }

    protected function rechargeMethods()
    {
        return PaymentMethod::for('courses')->filter(fn ($m) => $m->code === 'sslcommerz' || $m->needs_transaction)->values();
    }
}
