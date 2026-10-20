<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Taxonomy;
use App\Models\User;
use App\Support\Notifier;
use App\Support\Numbering;
use App\Support\Uploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Book order placement shared by the website checkout and the API. */
class Orders
{
    public static function codAllowed(string $zone): bool
    {
        return (string) setting('cod_enabled', '1') === '1' && ($zone !== 'outside' || (string) setting('cod_outside_dhaka', '1') === '1');
    }

    /** Districts billed at the inside-Dhaka rate; editable in settings (comma-separated). */
    public static function insideDhakaDistricts(): array
    {
        $raw = trim((string) setting('inside_dhaka_districts', 'Dhaka'));
        return array_values(array_filter(array_map('trim', explode(',', $raw)))) ?: ['Dhaka'];
    }

    /** The delivery zone is decided by the district, never by the client. */
    public static function zoneForDistrict(string $district): string
    {
        return in_array($district, self::insideDhakaDistricts(), true) ? 'inside' : 'outside';
    }

    /**
     * @param  array  $items  [book_id => qty]
     */
    public static function place(array $items, array $input, ?User $user = null, ?UploadedFile $proof = null): Order
    {
        $methods = PaymentMethod::for('books');
        $allowed = $methods->pluck('code')->when(self::codAllowed((string) ($input['delivery_zone'] ?? 'inside')), fn ($c) => $c->push('cod'));
        $method = $methods->firstWhere('code', $input['payment_method'] ?? null);

        $data = Validator::make($input + ['payment_proof' => $proof], [
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:190',
            'address' => 'required|string|max:500',
            'district' => ['required', Rule::in(Taxonomy::DISTRICTS)],
            'delivery_zone' => 'required|in:inside,outside',
            'payment_method' => ['required', Rule::in($allowed)],
            'sender_number' => [$method?->needs_transaction ? 'required' : 'nullable', 'string', 'max:30'],
            'transaction_id' => [$method?->needs_transaction ? 'required' : 'nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9\-]+$/'],
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'note' => 'nullable|string|max:1000',
        ], ['payment_method.in' => __('Choose a payment method.'), 'transaction_id.regex' => __('Transaction ID can contain only letters, numbers and dashes.')])->validate();

        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('Enter a valid Bangladeshi mobile number.')]);
        }
        // The zone follows the approved service area for the district, not the client's choice.
        $data['delivery_zone'] = self::zoneForDistrict($data['district']);
        if ($data['payment_method'] === 'cod' && ! self::codAllowed($data['delivery_zone'])) {
            throw ValidationException::withMessages(['payment_method' => __('Cash on delivery is not available for this district. Please choose another payment method.')]);
        }
        $summary = Cart::summary($data['delivery_zone'], $items, $input['coupon_code'] ?? null);
        if (! $summary['lines']) {
            throw ValidationException::withMessages(['items' => __('Your cart is empty.')]);
        }
        if ($summary['problems']) {
            throw ValidationException::withMessages(['items' => implode(' ', $summary['problems'])]);
        }

        $proofPath = $proof ? Uploader::store($proof, 'payment-proofs', true) : null;
        $trx = isset($data['transaction_id']) ? strtoupper($data['transaction_id']) : null;
        if ($trx && \App\Support\TrxGuard::inUse($trx)) {
            throw ValidationException::withMessages(['transaction_id' => __('This transaction ID has already been used. Check the ID or contact us.')]);
        }

        $order = DB::transaction(function () use ($data, $summary, $phone, $proofPath, $user, $trx) {
            $order = Order::create([
                'order_no' => Numbering::order(),
                'user_id' => $user?->isStudent() ? $user->id : null,
                'name' => clean_dashes($data['name']), 'phone' => $phone, 'email' => $data['email'] ?? null,
                'address' => clean_dashes($data['address']), 'district' => $data['district'], 'delivery_zone' => $data['delivery_zone'],
                'subtotal' => $summary['subtotal'], 'delivery_charge' => $summary['delivery'], 'discount' => $summary['discount'],
                'coupon_code' => $summary['coupon']?->code, 'total' => $summary['total'],
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['payment_method'] === 'cod' ? 'unpaid' : ($trx || $proofPath ? 'submitted' : 'unpaid'),
                'sender_number' => $data['sender_number'] ?? null, 'transaction_id' => $trx,
                'payment_proof' => $proofPath, 'status' => 'pending', 'note' => isset($data['note']) ? clean_dashes($data['note']) : null,
            ]);
            foreach ($summary['lines'] as $l) {
                $order->items()->create(['book_id' => $l['book']->id, 'title' => $l['book']->title, 'price' => $l['price'], 'quantity' => $l['qty'], 'total' => $l['total']]);
            }
            $summary['coupon']?->increment('used_count');
            return $order;
        });

        ActivityLog::record('order.place', $order, "Order {$order->order_no} placed ({$order->paymentMethodName()}, ".money($order->total).')');
        Notifier::staff('publications', 'New book order '.$order->order_no.' ('.money($order->total).')', [
            'Order' => $order->order_no, 'Customer' => $order->name, 'Mobile' => $order->phone, 'District' => $order->district,
            'Items' => $order->items->map(fn ($i) => $i->title.' x '.$i->quantity)->implode(', '),
            'Total' => money($order->total), 'Payment' => $order->paymentMethodName().($order->transaction_id ? ' / '.$order->transaction_id : ''),
            'Open' => route('admin.orders.show', $order),
        ], $order->email);
        Notifier::person($order->email, 'Order received: '.$order->order_no, "Thank you for your order.\n\nOrder ID: {$order->order_no}\nTotal: ".money($order->total)."\n\nTrack your order: ".route('orders.track', ['order' => $order->order_no, 'phone' => $order->phone]));

        return $order;
    }
}
