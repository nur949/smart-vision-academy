@extends('layouts.admin')
@section('title', 'Order '.$order->order_no)
@section('pretitle', 'Book orders')
@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Orders</a>
    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{!! icon('printer') !!} Invoice</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Items</h3>
                <div class="card-actions"><span class="badge {{ status_badge($order->status) }} fs-5">{{ $order->statusLabel() }}</span></div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Book</th><th class="text-end">Price</th><th class="text-end">Qty</th><th class="text-end">Total</th><th class="text-end">Stock now</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $it)
                        <tr>
                            <td class="d-flex align-items-center gap-2">
                                @if ($it->book?->cover)<img src="{{ media($it->book->cover) }}" class="order-item-thumb" alt="">@endif
                                <div>{{ $it->title }}<div class="small text-secondary">{{ $it->book?->sku }}</div></div>
                            </td>
                            <td class="text-end">{{ money($it->price) }}</td>
                            <td class="text-end">{{ $it->quantity }}</td>
                            <td class="text-end">{{ money($it->total) }}</td>
                            <td class="text-end"><span class="badge {{ ($it->book?->stock ?? 0) <= 0 ? 'bg-red-lt' : 'bg-secondary-lt' }}">{{ $it->book?->stock ?? '-' }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="text-end text-secondary">Subtotal</td><td class="text-end">{{ money($order->subtotal) }}</td><td></td></tr>
                        <tr><td colspan="3" class="text-end text-secondary">Delivery ({{ \App\Models\Order::ZONES[$order->delivery_zone] ?? '' }})</td><td class="text-end">{{ money($order->delivery_charge) }}</td><td></td></tr>
                        @if ((float) $order->discount > 0)<tr><td colspan="3" class="text-end text-secondary">Discount {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</td><td class="text-end">-{{ money($order->discount) }}</td><td></td></tr>@endif
                        <tr><td colspan="3" class="text-end fw-bold">Grand total</td><td class="text-end fw-bold">{{ money($order->total) }}</td><td></td></tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-body border-top small text-secondary">Stock {{ $order->stock_deducted ? 'has been deducted for this order.' : 'is deducted when the order is confirmed.' }}</div>
        </div>

        <div class="row row-cards">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Customer and delivery</h3></div>
                    <div class="card-body">
                        <div class="fw-semibold">{{ $order->name }} @if ($order->user)<a href="{{ route('admin.students.show', $order->user) }}" class="small">(account)</a>@else<span class="badge bg-secondary-lt">Guest</span>@endif</div>
                        <div>{{ $order->phone }}</div>
                        <div class="text-secondary">{{ $order->email }}</div>
                        <div class="mt-2">{{ $order->address }}</div>
                        <div class="text-secondary">{{ $order->district }}</div>
                        @if ($order->note)<div class="alert alert-info mt-3 mb-0 small">Customer note: {{ $order->note }}</div>@endif
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title">Payment</h3></div>
                    <div class="card-body">
                        <dl class="dl-grid" style="grid-template-columns:120px 1fr">
                            <dt>Method</dt><dd>{{ $order->paymentMethodName() }}</dd>
                            <dt>Status</dt><dd><span class="badge {{ status_badge($order->payment_status) }}">{{ $order->paymentLabel() }}</span></dd>
                            @if ($order->sender_number)<dt>Sender</dt><dd class="font-monospace">{{ $order->sender_number }}</dd>@endif
                            @if ($order->transaction_id)<dt>Transaction</dt><dd class="font-monospace">{{ $order->transaction_id }}</dd>@endif
                        </dl>
                        @if ($order->payment_proof)
                            <a href="{{ route('admin.file', ['path' => $order->payment_proof]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary mt-2">{!! icon('eye') !!} Payment proof</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="card mb-3">
            @csrf @method('PUT')
            <div class="card-header"><h3 class="card-title">Process order</h3>
                @php $waText = rawurlencode('Assalamu alaikum '.$order->name.', your order '.$order->order_no.' ('.money($order->total).') from '.setting('site_name').' is now: '.$order->statusLabel().'.'.($order->tracking_no ? ' Courier: '.$order->courier.', tracking '.$order->tracking_no.'.' : '').' Track: '.route('orders.track')); $waNo = '88'.ltrim($order->phone, '+88'); @endphp
                <div class="card-actions btn-list"><a href="tel:{{ $order->phone }}" class="btn btn-sm btn-outline-secondary" title="Call to confirm">{!! icon('phone') !!} Call</a><a href="https://wa.me/{{ $waNo }}?text={{ $waText }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success">{!! icon('whatsapp') !!} WhatsApp</a></div>
            </div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Order status</label>
                    <select name="status" class="form-select">@foreach (\App\Models\Order::STATUSES as $k => $l)<option value="{{ $k }}" @selected($order->status === $k)>{{ $l }}</option>@endforeach</select>
                </div>
                <div class="mb-3"><label class="form-label">Payment status</label>
                    <select name="payment_status" class="form-select">@foreach (\App\Models\Order::PAYMENT_STATUSES as $k => $l)<option value="{{ $k }}" @selected($order->payment_status === $k)>{{ $l }}</option>@endforeach</select>
                </div>
                <div class="mb-3"><label class="form-label">Courier</label><input class="form-control" name="courier" value="{{ $order->courier }}" list="courier-list" placeholder="Choose or type a courier"><datalist id="courier-list">@foreach (array_keys(\App\Support\Couriers::LIST) as $c)<option value="{{ $c }}">@endforeach</datalist>@if ($t = \App\Support\Couriers::trackingUrl($order->courier, $order->tracking_no))<div class="form-hint"><a href="{{ $t }}" target="_blank" rel="noopener">Open courier tracking page</a></div>@endif</div>
                <div class="mb-3"><label class="form-label">Tracking number</label><input class="form-control" name="tracking_no" value="{{ $order->tracking_no }}"></div>
                <div class="mb-3"><label class="form-label">Private note</label><textarea class="form-control" name="admin_note" rows="3">{{ $order->admin_note }}</textarea></div>
                <label class="form-check"><input type="checkbox" class="form-check-input" name="notify" value="1" checked><span class="form-check-label">Tell the customer about the status change</span></label>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100 justify-content-center">{!! icon('check') !!} Update order</button></div>
        </form>
        <div class="card">
            <div class="card-header"><h3 class="card-title">History</h3></div>
            <div class="card-body">
                <ul class="timeline-simple">
                    @foreach ($history as $h)
                        <li><div class="small fw-medium">{{ $h->description }}</div><div class="small text-secondary">{{ $h->user?->name ?? 'System' }}, {{ dhaka_time($h->created_at) }}</div></li>
                    @endforeach
                    <li><div class="small fw-medium">Order placed</div><div class="small text-secondary">{{ dhaka_time($order->created_at) }}</div></li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
