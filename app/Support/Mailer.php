<?php

namespace App\Support;

use App\Models\Taxonomy;
use Illuminate\Support\Facades\Mail;

/**
 * Branded website event emails (enquiry received, training application, payment
 * submitted/approved, appointment confirmed, certificate available). Sending is
 * best effort: the website and admin record stay authoritative if mail fails.
 */
class Mailer
{
    /** @param  array<string, ?string>  $rows */
    public static function event(?string $to, string $subject, string $heading, array $rows, string $department = 'general', ?string $actionText = null, ?string $actionUrl = null): void
    {
        if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $replyTo = setting(Taxonomy::DEPARTMENT_EMAIL[$department] ?? 'email_info') ?: setting('email_info');
        try {
            $html = view('emails.event', [
                'heading' => $heading, 'rows' => array_filter($rows, fn ($v) => $v !== null && $v !== ''),
                'actionText' => $actionText, 'actionUrl' => $actionUrl, 'replyTo' => $replyTo,
            ])->render();
            Mail::html($html, function ($m) use ($to, $subject, $replyTo) {
                $m->to($to)->subject($subject);
                if ($replyTo) {
                    $m->replyTo($replyTo);
                }
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
