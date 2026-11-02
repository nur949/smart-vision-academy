<?php

namespace App\Services\Grow;

use App\Models\SavedCart;
use Illuminate\Support\Str;

/**
 * Mirrors the session book cart into saved_carts: always for logged-in
 * students, and for guests only after they typed a phone or email at checkout.
 * A row is deleted when the cart is emptied or the order is placed.
 */
class SavedCarts
{
    public static function sync(array $items): void
    {
        try {
            $user = auth()->user();
            if ($user && ! $user->isStaff()) {
                $cart = SavedCart::firstOrNew(['user_id' => $user->id]);
            } elseif (! $user && ($key = session('grow_cart_key'))) {
                $cart = SavedCart::where('session_key', $key)->first();
            } else {
                return;
            }
            if (! $items) {
                $cart?->exists && $cart->delete();

                return;
            }
            if ($cart) {
                $cart->items = $items;
                $cart->save();
            }
        } catch (\Throwable $e) {
            // The cart must keep working even if the reminder table is unavailable.
            report($e);
        }
    }

    public static function contact(?string $phone, ?string $email, array $items): void
    {
        if (! $items || (! $phone && ! $email)) {
            return;
        }
        $key = session('grow_cart_key');
        if (! $key) {
            $key = Str::random(40);
            session(['grow_cart_key' => $key]);
        }
        SavedCart::updateOrCreate(['session_key' => $key], array_filter(['phone' => $phone, 'email' => $email]) + ['items' => $items]);
    }
}
