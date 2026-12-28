<?php

namespace App\Moderation;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The answer to an appeal, in the recipient's language. */
class AppealNotice extends Notification
{
    public function __construct(private readonly Appeal $appeal) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('account::restrictions.appeal_mail_subject'))
            ->line(__('account::restrictions.case', ['number' => $this->appeal->restriction_id]))
            ->line(__('account::restrictions.appeal').': '.__('account::restrictions.appeal_states.'.$this->appeal->status))
            ->line((string) $this->appeal->answer);
    }
}
