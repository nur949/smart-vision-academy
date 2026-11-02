<?php

namespace App\Notifications;

/** Daily MCQ reminder: in-app only, so a cron run never sends thousands of emails. */
class DailyMcqNotice extends StudentNotice
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }
}
