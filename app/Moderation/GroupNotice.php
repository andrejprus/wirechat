<?php

namespace App\Moderation;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Wirechat\Wirechat\Models\Group;

/** Tells a member what the administration did to a group, or has to say to it. */
class GroupNotice extends Notification
{
    private readonly string $group;

    public function __construct(Group $group, private readonly string $event, private readonly ?string $reason = null, private readonly ?string $text = null)
    {
        $this->group = (string) $group->name;
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('account::groups.mail.subject', ['name' => $this->group]))
            ->line(__('account::groups.mail.'.$this->event, ['name' => $this->group]));

        if ($this->reason !== null) {
            $mail->line(__('account::restrictions.reason').': '.Reasons::label($this->reason, app()->getLocale()));
        }

        if (filled($this->text)) {
            $mail->line($this->text);
        }

        return $mail->action(__('account::restrictions.rules'), rtrim((string) config('app.url'), '/').'/rules');
    }
}
