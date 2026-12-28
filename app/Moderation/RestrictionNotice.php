<?php

namespace App\Moderation;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The letter about a new restriction, in the recipient's language (Notification::locale()). */
class RestrictionNotice extends Notification
{
    public function __construct(private readonly Restriction $restriction) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $restriction = $this->restriction;
        $until = $restriction->ends_at?->locale(app()->getLocale())->isoFormat('LLL z') ?? __('account::restrictions.forever');

        $mail = (new MailMessage)
            ->subject(__('account::restrictions.mail.subject'))
            ->line(__('account::restrictions.mail.intro'))
            ->line(__('account::restrictions.case', ['number' => $restriction->getKey()]))
            ->line(__('account::restrictions.type').': '.__('account::restrictions.types.'.$restriction->type))
            ->line(__('account::restrictions.reason').': '.$restriction->explanation())
            ->line(__('account::restrictions.started').': '.$restriction->starts_at->locale(app()->getLocale())->isoFormat('LLL z'))
            ->line(__('account::restrictions.ends').': '.$until);

        if ($forbidden = $restriction->forbidden()) {
            $mail->line(__('account::restrictions.forbidden_actions').': '.implode(', ', array_map(static fn (string $action): string => __('account::restrictions.actions.'.$action), $forbidden)));
        }

        if (filled($restriction->comment)) {
            $mail->line(__('account::restrictions.comment').': '.$restriction->comment);
        }

        if ($restriction->mayBeAppealed()) {
            $mail->line(__('account::restrictions.mail_appeal'));
        }

        return $mail->action(__('account::restrictions.rules'), rtrim((string) config('app.url'), '/').'/rules');
    }
}
