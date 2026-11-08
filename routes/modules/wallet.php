<?php

use App\Http\Controllers\Admin\WalletController as AdminWallet;
use App\Http\Controllers\Student\WalletController;
use Illuminate\Support\Facades\Route;

/*
| Wallet: recharge the credit balance and withdraw referral earnings.
| Money lives in user_credits; see App\Services\Wallet for the rules.
*/
Route::prefix('my/wallet')->name('student.wallet.')->middleware(['auth', 'student'])->group(function () {
    Route::get('recharge', [WalletController::class, 'recharge'])->name('recharge');
    Route::post('recharge', [WalletController::class, 'storeRecharge'])->name('recharge.store')->middleware('throttle:6,1,wallet-recharge');
    Route::get('withdraw', [WalletController::class, 'withdraw'])->name('withdraw');
    Route::post('withdraw', [WalletController::class, 'storeWithdraw'])->name('withdraw.store')->middleware('throttle:4,1,wallet-withdraw');
});

Route::prefix(config('app.admin_path'))->name('admin.')->middleware(['auth', 'staff', 'perm:payments'])->group(function () {
    Route::get('wallet/recharges', [AdminWallet::class, 'recharges'])->name('wallet.recharges');
    Route::post('wallet/recharges/{recharge}', [AdminWallet::class, 'verifyRecharge'])->name('wallet.recharges.verify')->whereNumber('recharge')->middleware('throttle:60,1');
    Route::get('wallet/withdrawals', [AdminWallet::class, 'withdrawals'])->name('wallet.withdrawals');
    Route::post('wallet/withdrawals/{withdrawal}', [AdminWallet::class, 'decideWithdrawal'])->name('wallet.withdrawals.decide')->whereNumber('withdrawal')->middleware('throttle:60,1');
});
