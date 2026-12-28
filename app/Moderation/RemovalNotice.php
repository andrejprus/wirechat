<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Wirechat\Wirechat\Services\DateFormats;

/** Tells an owner what is going to happen to the account. */
class RemovalNotice extends Notification
{
    public function __construct(private readonly Removal $removal) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $removal = $this->removal;

        $mail = (new MailMessage)
            ->subject(__('account::removal.mail.subject'))
            ->line(__('account::removal.mail.'.$removal->variant))
            ->line(__('account::restrictions.reason').': '.Reasons::label($removal->reason_code, app()->getLocale()));

        if ($removal->purge_at !== null) {
            $zone = $notifiable instanceof User ? ViewerZone::forMail($notifiable) : (string) config('app.timezone');
            $date = app(DateFormats::class)->for($notifiable)->date($removal->purge_at->toImmutable()->setTimezone($zone));
            $mail->line(__('account::removal.mail.purge_at', ['date' => $date]));
        }

        return $mail->action(__('account::restrictions.rules'), rtrim((string) config('app.url'), '/').'/rules');
    }
}
