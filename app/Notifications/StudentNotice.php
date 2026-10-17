<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * In-app (and email when the student has an address) notification for
 * enrollment, payment, result and order updates.
 */
class StudentNotice extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null,
        public string $kind = 'info',
    ) {
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->email && (string) setting('mail_student_updates', '1') === '1' && config('mail.default') !== 'log') {
            $channels[] = 'mail';
        }
        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())->subject($this->title.' | '.setting('site_name', 'Smart Vision Academy'))
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message);
        if ($this->url) {
            $mail->action('Open', $this->url);
        }
        return $mail->salutation(setting('site_name', 'Smart Vision Academy'));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url, 'kind' => $this->kind];
    }
}
