<?php

namespace App\Models;

use App\Notifications\StudentNotice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** A job-posting package bought by an employer, paid by bKash/Nagad/Rocket and verified by the admin. */
class EmployerOrder extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['pending' => 'Waiting for verification', 'paid' => 'Paid', 'rejected' => 'Rejected'];

    protected $casts = ['amount' => 'decimal:2', 'credited_at' => 'datetime'];

    protected static function booted(): void
    {
        // Credits are added exactly once, when the admin marks the payment as received.
        static::updated(function (self $order) {
            if (! $order->wasChanged('status') || $order->status !== 'paid' || $order->credited_at) {
                return;
            }
            DB::transaction(function () use ($order) {
                $fresh = self::whereKey($order->id)->lockForUpdate()->first();
                if ($fresh->credited_at) {
                    return;
                }
                $employer = Employer::whereKey($fresh->employer_id)->lockForUpdate()->first();
                $base = $employer->creditsValid() ? $employer : null;
                $expires = now('Asia/Dhaka')->addDays($fresh->validity_days)->toDateString();
                $employer->forceFill([
                    'post_credits' => ($base ? $employer->post_credits : 0) + $fresh->post_credits,
                    'featured_credits' => ($base ? $employer->featured_credits : 0) + $fresh->featured_credits,
                    'credits_expire_on' => max($expires, (string) $employer->credits_expire_on?->toDateString()),
                ])->save();
                $fresh->forceFill(['credited_at' => now(), 'verified_by' => auth()->id()])->saveQuietly();
            });
            $order->employer?->user?->notify(new StudentNotice(
                __('Payment received'),
                __(':n job posts were added to your account.', ['n' => $order->post_credits]),
                route('employer.packages'), 'success'
            ));
        });
    }

    public function employer()
    {
        return $this->belongsTo(Employer::class);
    }

    public function package()
    {
        return $this->belongsTo(EmployerPackage::class, 'employer_package_id');
    }
}
