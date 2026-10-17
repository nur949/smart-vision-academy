<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Notifications\StudentNotice;
use App\Support\Notifier;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::withCount('items');
        if ($s = $request->get('status')) {
            $query->where('status', $s);
        }
        if ($p = $request->get('payment')) {
            $query->where('payment_status', $p);
        }
        if ($m = $request->get('method')) {
            $query->where('payment_method', $m);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('order_no', 'like', "%$q%")->orWhere('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")->orWhere('transaction_id', 'like', "%$q%")->orWhere('tracking_no', 'like', "%$q%"));
        }
        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->date('from')->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->date('to')->endOfDay());
        }

        if ($format = $request->get('export')) {
            ActivityLog::record('export', null, 'Exported orders');
            $rows = (function () use ($query) {
                foreach ($query->with('items')->orderByDesc('id')->cursor() as $o) {
                    yield [$o->order_no, dhaka_time($o->created_at), $o->name, $o->phone, $o->email, $o->address, $o->district, Order::ZONES[$o->delivery_zone] ?? '', $o->items->map(fn ($i) => $i->title.' x'.$i->quantity)->implode('; '), $o->subtotal, $o->delivery_charge, $o->discount, $o->total, $o->paymentMethodName(), $o->paymentLabel(), $o->transaction_id, $o->statusLabel(), $o->courier, $o->tracking_no];
                }
            })();
            return Spreadsheet::download('orders-'.now()->format('Y-m-d'), ['Order ID', 'Date', 'Name', 'Mobile', 'Email', 'Address', 'District', 'Zone', 'Items', 'Subtotal', 'Delivery', 'Discount', 'Total', 'Payment method', 'Payment status', 'Trx ID', 'Status', 'Courier', 'Tracking'], $rows, $format === 'xlsx' ? 'xlsx' : 'csv');
        }

        $orders = $query->latest()->paginate(25)->withQueryString();
        $counts = Order::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        return view('admin.orders.index', compact('orders', 'counts'));
    }

    public function show(Order $order)
    {
        $order->load(['items.book', 'user']);
        $history = $order->history();
        return view('admin.orders.show', compact('order', 'history'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'payment_status' => ['required', Rule::in(array_keys(Order::PAYMENT_STATUSES))],
            'courier' => 'nullable|string|max:100',
            'tracking_no' => 'nullable|string|max:100',
            'admin_note' => 'nullable|string|max:3000',
            'notify' => 'nullable|boolean',
        ]);
        $before = $order->only(['status', 'payment_status', 'courier', 'tracking_no']);

        $order->fill(collect($data)->except('notify')->all());
        if ($order->status === 'shipped' && ! $order->shipped_at) {
            $order->shipped_at = now();
        }
        if ($order->status === 'delivered') {
            $order->delivered_at = $order->delivered_at ?? now();
            if ($order->payment_method === 'cod' && $order->payment_status === 'unpaid') {
                $order->payment_status = 'verified';
            }
        }
        $order->save();

        // Stock moves out on confirmation and comes back on cancel or return.
        if (in_array($order->status, ['confirmed', 'processing', 'shipped', 'delivered'], true)) {
            $order->load('items.book');
            $order->deductStock();
        } elseif (in_array($order->status, ['cancelled', 'returned'], true)) {
            $order->load('items.book');
            $order->restoreStock();
        }

        $changes = collect($order->only(array_keys($before)))->diffAssoc($before);
        if ($changes->isNotEmpty()) {
            ActivityLog::record('order.update', $order, "Order {$order->order_no}: ".$changes->map(fn ($v, $k) => str_replace('_', ' ', $k).' '.($before[$k] ?? '-').' to '.$v)->implode(', '));
        }

        if ($request->boolean('notify') && isset($changes['status'])) {
            $msg = "Your order {$order->order_no} is now {$order->statusLabel()}.".($order->tracking_no ? " Courier: {$order->courier}, tracking: {$order->tracking_no}." : '');
            Notifier::person($order->email, 'Order '.$order->order_no.' '.$order->statusLabel(), $msg."\n\nTrack: ".route('orders.track', ['order' => $order->order_no, 'phone' => $order->phone]));
            $order->user?->notify(new StudentNotice('Order '.$order->statusLabel(), $msg, route('student.orders'), 'info'));
        }
        return back()->with('success', 'Order updated.');
    }

    public function invoice(Order $order)
    {
        $order->load('items');
        return view('shop.invoice', ['order' => $order, 'admin' => true]);
    }
}
