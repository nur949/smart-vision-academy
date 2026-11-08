@extends('layouts.student')
@section('title', __('Withdraw'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-wallet.css') }}?v={{ filemtime(public_path('assets/site/mod-wallet.css')) }}">@endpush

@section('dash')
<div class="dash-head"><h1>{{ __('Withdraw') }}</h1><a href="{{ route('student.wallet.recharge') }}" class="btn btn-outline">{{ __('Recharge wallet') }}</a></div>
@include('site.partials.errors')
@include('student.wallet._summary')

<div class="panel wallet-form">
    <h2>{{ __('Cash out referral earnings') }}</h2>
    <p class="wallet-note">{{ __('You can withdraw the money you earned by inviting friends, as long as it is not spent or withdrawn yet. Recharged money and discounts stay in the wallet for course fees.') }}</p>
    @if (! $enabled)
        <p class="muted">{{ __('Withdrawals are closed right now. Please try again later.') }}</p>
    @elseif ($pending)
        <div class="alert alert-info">{{ __('Your withdrawal :no for :amount is being processed. You can ask again once it is paid.', ['no' => $pending->withdrawal_no, 'amount' => money($pending->amount)]) }}</div>
    @elseif ($withdrawable < $min)
        <p class="muted">{{ __('The smallest withdrawal is :min. Invite friends with your referral code to earn more.', ['min' => money($min)]) }} <a href="{{ route('student.grow.index') }}">{{ __('Get my referral code') }}</a></p>
    @else
        <form method="POST" action="{{ route('student.wallet.withdraw.store') }}" data-confirm="{{ __('Send the withdrawal request?') }}">
            @csrf
            <div class="form-row">
                <div class="field">
                    <label for="amount">{{ __('Amount (Tk)') }} <span class="req">*</span></label>
                    <input type="number" class="input @error('amount') is-invalid @enderror" id="amount" name="amount" value="{{ old('amount', (int) floor($withdrawable)) }}" min="{{ $min }}" max="{{ (int) floor($withdrawable) }}" step="1" inputmode="numeric" required>
                    <div class="hint">{{ __('From :min to :max.', ['min' => money($min), 'max' => money(floor($withdrawable))]) }}</div>
                    @error('amount')<div class="error-text">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="method">{{ __('Send to') }} <span class="req">*</span></label>
                    <select class="select @error('method') is-invalid @enderror" id="method" name="method" required>
                        @foreach ($methods as $code => $label)<option value="{{ $code }}" @selected(old('method') === $code)>{{ __($label) }}</option>@endforeach
                    </select>
                    @error('method')<div class="error-text">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="field">
                <label for="account_number">{{ __('Account number') }} <span class="req">*</span></label>
                <input class="input @error('account_number') is-invalid @enderror" id="account_number" name="account_number" value="{{ old('account_number') }}" placeholder="01XXXXXXXXX" inputmode="tel" maxlength="14" autocomplete="tel" required>
                <div class="hint">{{ __('Personal bKash, Nagad or Rocket number. Check it carefully, money sent to a wrong number cannot be returned.') }}</div>
                @error('account_number')<div class="error-text">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary">{{ __('Request withdrawal') }}</button>
            <p class="muted small mt-1">{{ __('The amount is held from your wallet right away. If we cannot pay it, it comes back to your wallet.') }}</p>
        </form>
    @endif
</div>

<div class="panel">
    <h2>{{ __('Withdrawal history') }}</h2>
    @if ($withdrawals->isEmpty())
        <p class="muted">{{ __('No withdrawals yet.') }}</p>
    @else
        <div class="wallet-scroll">
            <table class="wallet-table">
                <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Date') }}</th><th>{{ __('Send to') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @foreach ($withdrawals as $w)
                    <tr>
                        <td><code>{{ $w->withdrawal_no }}</code></td>
                        <td>{{ local_date($w->created_at, 'd M Y, h:i A') }}</td>
                        <td>{{ __($w->methodLabel()) }}<div class="small muted">{{ $w->account_number }}</div></td>
                        <td class="num">{{ money($w->amount) }}</td>
                        <td>
                            <span class="tag {{ $w->status === 'paid' ? 'tag-green' : ($w->status === 'pending' ? 'tag-blue' : 'tag-red') }}">{{ __($w->statusLabel()) }}</span>
                            @if ($w->status === 'paid' && $w->transaction_ref)<div class="small muted">{{ __('Reference: :ref', ['ref' => $w->transaction_ref]) }}</div>@endif
                            @if ($w->status === 'rejected' && $w->admin_note)<div class="small muted">{{ $w->admin_note }}</div>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
