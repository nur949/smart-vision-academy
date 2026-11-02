<?php

namespace App\Services\Grow;

use App\Models\Enrollment;
use App\Models\Order;
use App\Models\SavedCart;
use App\Notifications\StudentNotice;
use App\Services\Sms;
use App\Support\Notifier;
use Illuminate\Support\Facades\URL;

/**
 * One reminder per left-behind book cart and per unpaid online enrollment.
 * reminded_at / payment_reminded_at are set right after sending, and rows are
 * never picked again, so a student gets at most one message for each.
 */
class Reminders
{
    public static function carts(): int
    {
        $hours = max(1, (int) setting('grow_cart_reminder_hours', 2));
        $sent = 0;
        SavedCart::whereNull('reminded_at')->where('updated_at', '<=', now()->subHours($hours))->where('updated_at', '>=', now()->subDays(7))
            ->with('user')->chunkById(100, function ($carts) use (&$sent) {
                foreach ($carts as $cart) {
                    if ($cart->user_id && Order::where('user_id', $cart->user_id)->where('created_at', '>=', $cart->updated_at)->exists()) {
                        $cart->delete();

                        continue;
                    }
                    $count = array_sum(array_map('intval', $cart->items ?: []));
                    if ($count < 1) {
                        $cart->delete();

                        continue;
                    }
                    $url = URL::temporarySignedRoute('grow.cart.restore', now()->addDays(7), ['cart' => $cart->id]);
                    $msg = __('You left :n books in your cart at :site. Your cart is saved: :url', ['n' => $count, 'site' => setting('site_name', 'Smart Vision Academy'), 'url' => $url]);
                    $phone = $cart->user?->phone ?: $cart->phone;
                    if ($cart->user) {
                        $cart->user->notify(new StudentNotice('Your cart is waiting', $msg, $url, 'info'));
                    } else {
                        Notifier::person($cart->email, 'Your cart is waiting', $msg);
                    }
                    if ($phone && Sms::enabled()) {
                        Sms::send($phone, $msg);
                    }
                    SavedCart::whereKey($cart->id)->toBase()->update(['reminded_at' => now()]);
                    $sent++;
                }
            });

        return $sent;
    }

    public static function enrollments(): int
    {
        $hours = max(1, (int) setting('grow_unpaid_reminder_hours', 24));
        $sent = 0;
        Enrollment::where('status', 'unpaid')->whereNull('payment_reminded_at')
            ->where('created_at', '<=', now()->subHours($hours))->where('created_at', '>=', now()->subDays(14))
            ->with('user', 'course')->chunkById(100, function ($rows) use (&$sent) {
                foreach ($rows as $e) {
                    $url = route('payment.enrollment', $e);
                    $msg = __('Your admission :no for :course is waiting for payment. Pay here to confirm your seat: :url', ['no' => $e->enrollment_no, 'course' => $e->course?->title, 'url' => $url]);
                    $e->user?->notify(new StudentNotice('Complete your admission payment', $msg, $url, 'warning'));
                    if ($e->user?->phone && Sms::enabled()) {
                        Sms::send($e->user->phone, $msg);
                    }
                    Enrollment::whereKey($e->id)->toBase()->update(['payment_reminded_at' => now()]);
                    $sent++;
                }
            });

        return $sent;
    }
}
