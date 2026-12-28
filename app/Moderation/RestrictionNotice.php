<?php

namespace App\Moderation;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Wirechat\Wirechat\Services\DateFormats;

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
        $formats = app(DateFormats::class)->for($notifiable);
        $zone = $notifiable instanceof User ? ViewerZone::forMail($notifiable) : (string) config('app.timezone');
        $written = static fn (CarbonInterface $at): string => $formats->dateTime($at->toImmutable()->setTimezone($zone), 'LLL z');
        $until = $restriction->ends_at === null ? __('account::restrictions.forever') : $written($restriction->ends_at);

        $mail = (new MailMessage)
            ->subject(__('account::restrictions.mail.subject'))
            ->line(__('account::restrictions.mail.intro'))
            ->line(__('account::restrictions.case', ['number' => $restriction->getKey()]))
            ->line(__('account::restrictions.type').': '.__('account::restrictions.types.'.$restriction->type))
            ->line(__('account::restrictions.reason').': '.$restriction->explanation())
            ->line(__('account::restrictions.started').': '.$written($restriction->starts_at))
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
