@extends('layouts.student')
@section('title', __('Book orders'))

@section('dash')
<div class="dash-head"><h1>{{ __('Book orders') }}</h1><a href="{{ route('books.index') }}" class="btn btn-outline">{{ __('Bookshop') }}</a></div>
@forelse ($orders as $o)
    <div class="panel">
        <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
            <div><code style="font-weight:800;color:var(--navy)">{{ $o->order_no }}</code><div class="small muted">{{ local_date($o->created_at, 'd M Y, h:i A') }}</div></div>
            <div class="chips"><span class="tag {{ in_array($o->status, ['delivered']) ? 'tag-green' : (in_array($o->status, ['cancelled', 'returned']) ? 'tag-red' : 'tag-blue') }}">{{ __($o->statusLabel()) }}</span><span class="tag">{{ __($o->paymentLabel()) }}</span></div>
        </div>
        <div class="mt-2">@foreach ($o->items as $i)<div class="sum-row"><span>{{ $i->title }} × {{ num($i->quantity) }}</span><span>{{ money($i->total) }}</span></div>@endforeach</div>
        <div class="sum-row total"><span>{{ __('Total') }}</span><span>{{ money($o->total) }}</span></div>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap" class="mt-1">
            <a href="{{ route('orders.track', ['order' => $o->order_no, 'phone' => $o->phone]) }}" class="btn btn-sm btn-primary">{!! icon('truck') !!} {{ __('Track') }}</a>
            <a href="{{ route('orders.invoice', $o->order_no) }}" class="btn btn-sm btn-outline" target="_blank" rel="noopener">{!! icon('printer') !!} {{ __('Invoice') }}</a>
        </div>
    </div>
@empty
    <div class="empty">{!! icon('cart') !!}<h3>{{ __('No orders yet') }}</h3><a href="{{ route('books.index') }}" class="btn btn-primary">{{ __('Browse books') }}</a></div>
@endforelse
{{ $orders->links() }}
@endsection
