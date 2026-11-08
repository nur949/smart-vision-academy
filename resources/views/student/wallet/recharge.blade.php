@extends('layouts.student')
@section('title', __('Recharge wallet'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-wallet.css') }}?v={{ filemtime(public_path('assets/site/mod-wallet.css')) }}">@endpush

@section('dash')
<div class="dash-head"><h1>{{ __('Recharge wallet') }}</h1><a href="{{ route('student.wallet.withdraw') }}" class="btn btn-outline">{{ __('Withdraw') }}</a></div>
@include('site.partials.errors')
@include('student.wallet._summary')

<div class="panel wallet-form">
    <h2>{{ __('Add money') }}</h2>
    @if (! $enabled)
        <p class="muted">{{ __('Wallet recharge is closed right now. Please try again later.') }}</p>
    @elseif ($methods->isEmpty())
        <p class="muted">{{ __('Payment details are not set up yet. Please call :phone.', ['phone' => setting('phone')]) }}</p>
    @else
        <p class="wallet-note">{{ __('Use your wallet balance on course fees. Recharged money cannot be withdrawn.') }}</p>
        <form method="POST" action="{{ route('student.wallet.recharge.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field wallet-amount">
                <label for="amount">{{ __('Amount (Tk)') }} <span class="req">*</span></label>
                <input type="number" class="input @error('amount') is-invalid @enderror" id="amount" name="amount" value="{{ old('amount') }}" min="{{ $min }}" max="{{ $max }}" step="1" inputmode="numeric" required>
                <div class="hint">{{ __('From :min to :max.', ['min' => money($min), 'max' => money($max)]) }}</div>
                @error('amount')<div class="error-text">{{ $message }}</div>@enderror
            </div>
            <div class="field"><label>{{ __('Pay with') }} <span class="req">*</span></label></div>
            @include('site.partials.payment-fields', ['methods' => $methods, 'amount' => null])
            <button class="btn btn-primary mt-2">{{ __('Recharge') }}</button>
            <p class="muted small mt-1">{{ __('Online payments are added at once. bKash, Nagad or Rocket transfers are added after we verify the transaction ID, usually within a few hours.') }}</p>
        </form>
    @endif
</div>

<div class="panel">
    <h2>{{ __('Recharge history') }}</h2>
    @if ($recharges->isEmpty())
        <p class="muted">{{ __('No recharges yet.') }}</p>
    @else
        <div class="wallet-scroll">
            <table class="wallet-table">
                <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Date') }}</th><th>{{ __('Method') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @foreach ($recharges as $r)
                    <tr>
                        <td><code>{{ $r->recharge_no }}</code></td>
                        <td>{{ local_date($r->created_at, 'd M Y, h:i A') }}</td>
                        <td>{{ $r->isOnline() ? __('Online') : __($methods->firstWhere('code', $r->payment_method)?->name ?? $r->payment_method) }}@if ($r->transaction_id)<div class="small muted">{{ $r->transaction_id }}</div>@endif</td>
                        <td class="num">{{ money($r->amount) }}</td>
                        <td>
                            <span class="tag {{ $r->status === 'paid' ? 'tag-green' : ($r->status === 'pending' ? 'tag-blue' : 'tag-red') }}">{{ __($r->statusLabel()) }}</span>
                            @if ($r->admin_note && $r->status === 'failed')<div class="small muted">{{ $r->admin_note }}</div>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
