<?php

namespace App\Moderation;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Something an administrator should know of. Translated for each recipient when sent. */
class AdminNotice extends Notification
{
    /**
     * @param  list<array{string, array<string, string|int>}>  $lines  translation key and its values
     */
    public function __construct(private readonly string $subject, private readonly array $lines) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject(__($this->subject));

        foreach ($this->lines as [$key, $values]) {
            $mail->line(__($key, $values));
        }

        return $mail->action(__('account::alerts.open'), route('admin.statistics'));
    }
}
