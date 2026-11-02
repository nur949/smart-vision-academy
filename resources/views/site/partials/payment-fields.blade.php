{{-- Manual payment: method choice, account details, sender, transaction ID, optional proof. --}}
@php $selected = old('payment_method', $default ?? null); @endphp
<div class="pay-options" data-pay-group>
    @foreach ($methods as $m)
        <div class="pay-opt">
            <input type="radio" name="payment_method" id="pm_{{ $m->code }}" value="{{ $m->code }}" data-needs-trx="{{ $m->needs_transaction ? 1 : 0 }}" @checked($selected === $m->code || (! $selected && $loop->first && empty($allowCod)))>
            <label for="pm_{{ $m->code }}">
                @if ($m->logo)<img src="{{ media($m->logo) }}" alt="">@endif
                <strong>{{ __($m->name) }}</strong>
                <span>{{ $m->account_type }}</span>
            </label>
        </div>
    @endforeach
    @if (! empty($allowCod))
        <div class="pay-opt">
            <input type="radio" name="payment_method" id="pm_cod" value="cod" data-needs-trx="0" @checked($selected === 'cod' || ! $selected)>
            <label for="pm_cod"><strong>{{ __('Cash on delivery') }}</strong><span>{{ __('Pay the courier') }}</span></label>
        </div>
    @endif
</div>
@foreach ($methods as $m)
    <div class="pay-detail" data-pay-detail="{{ $m->code }}" hidden>
        @if ($m->account_number)
            <div>{!! __('Send :amount to this :method :type:', ['amount' => '<strong data-pay-amount>'.e(isset($amount) ? money($amount) : __('the amount')).'</strong>', 'method' => e($m->name), 'type' => e(strtolower($m->account_type ?: __('account')))]) !!}</div>
            <div class="mt-1 d-flex" style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
                <strong class="acc">{{ $m->account_number }}</strong>
                <button type="button" class="btn btn-sm btn-outline" data-copy="{{ $m->account_number }}">{{ __('Copy') }}</button>
            </div>
            @if ($m->account_name)<div class="small muted">{{ __('Account name: :name', ['name' => $m->account_name]) }}</div>@endif
        @endif
        @if ($m->instructions)<div class="small mt-1">{!! nl2br(e($m->instructions)) !!}</div>@endif
    </div>
@endforeach
@if (! empty($allowCod))
    <div class="pay-detail" data-pay-detail="cod" hidden>{{ __('Pay the courier in cash when your books arrive. Please keep the exact amount ready.') }}</div>
    <p class="small muted mt-1">{{ __('Cash on delivery is for printed books only. Course fees are paid by bKash, Nagad, bank or card.') }}</p>
@endif

<div data-pay-needs class="mt-2">
    <div class="form-row">
        <div class="field">
            <label for="sender_number">{{ __('Sender number') }} <span class="req">*</span></label>
            <input class="input @error('sender_number') is-invalid @enderror" id="sender_number" name="sender_number" value="{{ old('sender_number') }}" data-required="1" placeholder="01XXXXXXXXX" inputmode="tel">
            @error('sender_number')<div class="error-text">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="transaction_id">{{ __('Transaction ID') }} <span class="req">*</span></label>
            <input class="input @error('transaction_id') is-invalid @enderror" id="transaction_id" name="transaction_id" value="{{ old('transaction_id') }}" data-required="1" placeholder="{{ __('For example 9H7K2L4M1N') }}" style="text-transform:uppercase">
            @error('transaction_id')<div class="error-text">{{ $message }}</div>@enderror
        </div>
    </div>
    @if ($withAmount ?? false)
        <div class="field">
            <label for="amount">{{ __('Amount sent (Tk)') }} <span class="req">*</span></label>
            <input type="number" step="0.01" min="0" class="input @error('amount') is-invalid @enderror" id="amount" name="amount" value="{{ old('amount', $amount ?? '') }}">
            @error('amount')<div class="error-text">{{ $message }}</div>@enderror
        </div>
    @endif
    <div class="field">
        <label for="payment_proof">{{ __('Screenshot of payment (optional)') }}</label>
        <input type="file" class="input" id="payment_proof" name="payment_proof" accept="image/*">
        <div class="hint">{{ __('JPG or PNG, up to 5 MB. Helps us verify faster. Stored privately.') }}</div>
        @error('payment_proof')<div class="error-text">{{ $message }}</div>@enderror
    </div>
</div>
