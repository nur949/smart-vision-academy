<?php

namespace App\Http\Requests\Wallet;

use App\Models\WalletWithdrawal;
use App\Services\Wallet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WithdrawRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Wallet::withdrawEnabled() && ! $this->user()->isStaff();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['account_number' => bd_phone((string) $this->input('account_number')) ?: $this->input('account_number')]);
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:'.Wallet::withdrawMin(), 'max:100000'],
            'method' => ['required', Rule::in(array_keys(WalletWithdrawal::METHODS))],
            'account_number' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
        ];
    }

    public function messages(): array
    {
        return ['account_number.regex' => __('Enter an 11 digit mobile number, for example 017XXXXXXXX.')];
    }

    public function attributes(): array
    {
        return ['amount' => __('amount'), 'method' => __('method'), 'account_number' => __('account number')];
    }
}
