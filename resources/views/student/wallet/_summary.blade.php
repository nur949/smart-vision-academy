{{-- Wallet balance and the part of it that can be withdrawn. --}}
<div class="kpis wallet-kpis">
    <div class="kpi">
        <div class="k-icon">{!! icon('wallet') !!}</div>
        <div><strong>{{ money($balance) }}</strong><span>{{ __('Wallet balance') }}</span></div>
    </div>
    <div class="kpi">
        <div class="k-icon">{!! icon('cash') !!}</div>
        <div><strong>{{ money($withdrawable) }}</strong><span>{{ __('You can withdraw') }}</span></div>
    </div>
</div>
