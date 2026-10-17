<?php

namespace App\Support;

use App\Models\Taxonomy;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends operational email. Form submissions are routed to the department
 * mailbox configured in Settings > Email routing.
 */
class Notifier
{
    public static function departmentAddress(string $department): ?string
    {
        $key = Taxonomy::DEPARTMENT_EMAIL[$department] ?? 'email_info';
        return setting($key) ?: setting('email_info') ?: setting('email');
    }

    /** Email staff about a new submission. */
    public static function staff(string $department, string $subject, array $fields, ?string $replyTo = null): void
    {
        $to = self::departmentAddress($department);
        if (! $to) {
            return;
        }
        $body = collect($fields)->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v, $k) => $k.': '.$v)->implode("\n\n");
        $body .= "\n\nReceived: ".now()->timezone('Asia/Dhaka')->format('d M Y, h:i A').' (Dhaka time)';
        self::raw($to, $subject, $body, $replyTo);
    }

    /** Email a student or customer. */
    public static function person(?string $to, string $subject, string $body): void
    {
        if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $body .= "\n\n".setting('site_name', 'Smart Vision Academy')."\n".url('/');
        self::raw($to, $subject, $body);
    }

    protected static function raw(string $to, string $subject, string $body, ?string $replyTo = null): void
    {
        try {
            $subject = Sanitizer::headerSafe(mb_substr($subject, 0, 150));
            $replyTo = $replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : null;
            Mail::raw($body, function ($m) use ($to, $subject, $replyTo) {
                $m->to($to)->subject($subject);
                if ($replyTo) {
                    $m->replyTo($replyTo);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('Email failed: '.$e->getMessage());
        }
    }
}
