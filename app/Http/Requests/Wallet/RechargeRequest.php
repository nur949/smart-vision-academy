<?php

namespace App\Http\Requests\Wallet;

use App\Models\PaymentMethod;
use App\Services\Wallet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RechargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Wallet::rechargeEnabled() && ! $this->user()->isStaff();
    }

    public function rules(): array
    {
        $methods = PaymentMethod::for('courses');
        $method = $methods->firstWhere('code', $this->input('payment_method'));
        $manual = (bool) $method?->needs_transaction && $method->code !== 'sslcommerz';

        return [
            'amount' => ['required', 'integer', 'min:'.Wallet::rechargeMin(), 'max:'.Wallet::rechargeMax()],
            'payment_method' => ['required', Rule::in($methods->filter(fn ($m) => $m->code === 'sslcommerz' || $m->needs_transaction)->pluck('code'))],
            'sender_number' => [$manual ? 'required' : 'nullable', 'string', 'max:30'],
            'transaction_id' => [$manual ? 'required' : 'nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9\-]+$/'],
            'payment_proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return ['transaction_id.regex' => __('Transaction ID can contain only letters, numbers and dashes.')];
    }

    public function attributes(): array
    {
        return ['amount' => __('amount'), 'payment_method' => __('payment method'), 'sender_number' => __('sender number'), 'transaction_id' => __('transaction ID')];
    }
}
