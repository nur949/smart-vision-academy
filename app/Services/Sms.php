<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SMS sending behind a small driver switch (setting "sms_driver"):
 *   log       - writes the message to the log (local development only)
 *   bulksmsbd - BulkSMSBD HTTP API (api key + sender id)
 *   http      - any gateway with a GET URL template using {to} and {message}
 * Until a real gateway is configured, OTP login falls back to passwords.
 */
class Sms
{
    public static function driver(): string
    {
        return (string) setting('sms_driver', 'log');
    }

    /** True when a message would actually reach a phone (or local log in development). */
    public static function enabled(): bool
    {
        $d = self::driver();
        if ($d === 'log') {
            return app()->environment('local', 'testing');
        }
        return match ($d) {
            'bulksmsbd' => (bool) setting('sms_api_key') && (bool) setting('sms_sender_id'),
            'http' => (bool) setting('sms_url_template'),
            default => false,
        };
    }

    public static function send(string $phone, string $message): bool
    {
        $to = '88'.ltrim(preg_replace('/\D/', '', $phone), '88');
        try {
            switch (self::driver()) {
                case 'bulksmsbd':
                    $r = Http::timeout(10)->get('http://bulksmsbd.net/api/smsapi', [
                        'api_key' => setting('sms_api_key'), 'type' => 'text', 'number' => $to,
                        'senderid' => setting('sms_sender_id'), 'message' => $message,
                    ]);
                    return $r->successful();
                case 'http':
                    $url = strtr((string) setting('sms_url_template'), ['{to}' => rawurlencode($to), '{message}' => rawurlencode($message)]);
                    return Http::timeout(10)->get($url)->successful();
                default:
                    Log::info("SMS to {$to}: {$message}");
                    return true;
            }
        } catch (\Throwable $e) {
            Log::warning('SMS failed: '.$e->getMessage());
            return false;
        }
    }
}
