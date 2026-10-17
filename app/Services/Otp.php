<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** One-time login codes: 6 digits, hashed, 5 minutes, 5 tries, one send per minute. */
class Otp
{
    public const TTL_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;

    /** @return int seconds to wait before another code can be sent (0 = sent) */
    public static function send(string $phone): int
    {
        $key = 'otp-send:'.$phone;
        if (RateLimiter::tooManyAttempts($key, 1)) {
            return RateLimiter::availableIn($key);
        }
        RateLimiter::hit($key, 60);
        if (RateLimiter::tooManyAttempts('otp-day:'.$phone, 10)) {
            return RateLimiter::availableIn('otp-day:'.$phone);
        }
        RateLimiter::hit('otp-day:'.$phone, 86400);

        $code = (string) random_int(100000, 999999);
        DB::table('otp_codes')->where('identifier', $phone)->whereNull('used_at')->delete();
        DB::table('otp_codes')->insert([
            'identifier' => $phone, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'ip' => request()->ip(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        Sms::send($phone, setting('site_name', 'Smart Vision Academy').': '.__('Your login code is :code. It expires in :min minutes.', ['code' => $code, 'min' => self::TTL_MINUTES]));
        // On the log driver (staging) the SMS only reaches the log; surface the code so testers can proceed.
        if (Sms::driver() === 'log' && app()->environment('local', 'testing')) {
            session()->flash('otp_dev', $code);
        }
        return 0;
    }

    public static function verify(string $phone, string $code): bool
    {
        $row = DB::table('otp_codes')->where('identifier', $phone)->whereNull('used_at')->latest('id')->first();
        if (! $row || now()->greaterThan($row->expires_at) || $row->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }
        if (! Hash::check(trim($code), $row->code_hash)) {
            DB::table('otp_codes')->where('id', $row->id)->increment('attempts');
            return false;
        }
        DB::table('otp_codes')->where('id', $row->id)->update(['used_at' => now()]);
        return true;
    }
}
