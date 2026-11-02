<?php

namespace App\Console\Commands;

use App\Models\Webinar;
use App\Notifications\StudentNotice;
use App\Services\Sms;
use Illuminate\Console\Command;

/** Reminds everyone registered for a webinar that starts within the next few hours. Safe to run every 15 minutes. */
class SendWebinarReminders extends Command
{
    protected $signature = 'community:webinar-reminders';

    protected $description = 'Send in-app and SMS reminders for webinars that start soon';

    public function handle(): int
    {
        $hours = max(1, (int) setting('webinar_reminder_hours', 3));
        $webinars = Webinar::active()->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours($hours)])->get();
        $smsOn = Sms::enabled();

        foreach ($webinars as $webinar) {
            $when = dhaka_time($webinar->starts_at, 'h:i A');
            $webinar->registrations()->whereNull('reminded_at')->with('user')->chunkById(200, function ($rows) use ($webinar, $when, $smsOn) {
                foreach ($rows as $reg) {
                    if ($reg->user) {
                        $reg->user->notify(new StudentNotice('Webinar today at '.$when, $webinar->title.'. The join link opens 30 minutes before the start.', $webinar->url(), 'info'));
                    } elseif ($smsOn) {
                        Sms::send($reg->phone, 'Reminder: "'.$webinar->title.'" starts at '.$when.'. Join: '.($webinar->platform_url ?: $webinar->url()));
                    }
                    $reg->forceFill(['reminded_at' => now()])->save();
                }
            });
            $webinar->forceFill(['reminder_sent_at' => now()])->save();
            $this->info('Reminded: '.$webinar->title);
        }
        return self::SUCCESS;
    }
}
