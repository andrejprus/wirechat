<?php

namespace App\Moderation;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The answer to one side of a report. It never names the other side. */
class ReportNotice extends Notification
{
    public function __construct(private readonly int $number, private readonly string $status, private readonly string $answer) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('account::reports.mail_subject', ['number' => $this->number]))
            ->line(__('account::reports.statuses.'.$this->status))
            ->line($this->answer);
    }
}
