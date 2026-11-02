<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Coupon;

/**
 * Session cart: [book_id => quantity]. Prices and stock are always read
 * fresh from the database, never trusted from the browser.
 */
class Cart
{
    public static function items(): array
    {
        return session('cart', []);
    }

    public static function add(Book $book, int $qty): int
    {
        $cart = self::items();
        $cart[$book->id] = min(max(1, ($cart[$book->id] ?? 0) + $qty), max(1, $book->stock), 20);
        session(['cart' => $cart]);
        Grow\SavedCarts::sync($cart);
        return array_sum($cart);
    }

    public static function set(int $bookId, int $qty): void
    {
        $cart = self::items();
        if ($qty <= 0) {
            unset($cart[$bookId]);
        } else {
            $cart[$bookId] = min($qty, 20);
        }
        session(['cart' => $cart]);
        Grow\SavedCarts::sync($cart);
    }

    public static function clear(): void
    {
        session()->forget(['cart', 'coupon']);
        Grow\SavedCarts::sync([]);
    }

    /** Lines, totals and any stock problems for a delivery zone. */
    public static function summary(string $zone = 'inside', ?array $items = null, ?string $couponCode = null): array
    {
        $fromSession = $items === null;
        $items ??= self::items();
        $books = Book::active()->whereIn('id', array_keys($items))->get()->keyBy('id');
        $lines = [];
        $problems = [];
        foreach ($items as $id => $qty) {
            $book = $books->get($id);
            if (! $book) {
                continue;
            }
            $qty = max(1, (int) $qty);
            if ($book->stock < $qty) {
                $problems[$book->id] = $book->stock <= 0 ? __(':title is out of stock.', ['title' => $book->title]) : __('Only :n copies of :title are available.', ['n' => num($book->stock), 'title' => $book->title]);
            }
            $lines[] = ['book' => $book, 'qty' => $qty, 'price' => $book->price(), 'total' => round($book->price() * $qty, 2)];
        }
        $subtotal = round(array_sum(array_column($lines, 'total')), 2);
        $delivery = $lines ? (float) ($zone === 'outside' ? setting('delivery_outside', 130) : setting('delivery_inside', 70)) : 0;
        if (($free = setting('free_delivery_over')) && $subtotal >= (float) $free) {
            $delivery = 0;
        }

        $discount = 0;
        $coupon = null;
        $couponError = null;
        $code = $couponCode ?? ($fromSession || request()->hasSession() ? session('coupon') : null);
        if ($code) {
            $coupon = Coupon::where('code', $code)->first();
            $result = $coupon?->discountFor($subtotal) ?? 'Coupon not found.';
            if (is_string($result)) {
                $couponError = $result;
                $coupon = null;
            } else {
                $discount = $result;
            }
        }

        return [
            'lines' => $lines, 'subtotal' => $subtotal, 'delivery' => $delivery, 'discount' => $discount,
            'total' => round(max(0, $subtotal + $delivery - $discount), 2), 'coupon' => $coupon,
            'coupon_error' => $couponError, 'problems' => $problems, 'count' => array_sum(array_column($lines, 'qty')),
        ];
    }
}
