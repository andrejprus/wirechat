<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/** Tells an owner of something that happened to the way into the account. */
class SecurityNotice extends Notification
{
    /** @param  'email_changed'|'password_changed'|'two_factor_enabled'|'two_factor_disabled'|'two_factor_reset'|'two_factor_attempts'|'sign_in_locked'  $event */
    public function __construct(private readonly string $event) {}

    /** To the given address in the owner's language. A mail server that is down changes nothing else. */
    public static function send(User $user, string $address, string $event): void
    {
        rescue(static fn () => Notifications::route('mail', $address)->notify((new self($event))->locale(RecipientLocale::of($user))));
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('account::security.'.$this->event.'.subject'))
            ->line(__('account::security.'.$this->event.'.line'));
    }
}
