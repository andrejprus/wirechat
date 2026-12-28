<?php

declare(strict_types=1);

namespace App\Auth;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Wirechat\Wirechat\Services\DateFormats;

/** The letter about a sign-in from a device the account has not used (Notification::locale()). */
final class NewDeviceSignIn extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly ?string $device,
        private readonly ?string $ip,
        private readonly CarbonImmutable $at,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('account::devices.mail.subject'))
            ->greeting(__('app::auth.mail.greeting', ['name' => (string) data_get($notifiable, 'name')]))
            ->line(__('account::devices.mail.intro'))
            ->line(__('account::devices.mail.device', ['device' => $this->device ?? __('account::devices.unknown')]))
            ->line(__('account::devices.mail.ip', ['ip' => $this->ip ?? '-']))
            ->line(__('account::devices.mail.time', ['time' => app(DateFormats::class)->for($notifiable)->dateTime($this->at, 'LLL z')]))
            ->line(__('account::devices.mail.advice'))
            ->action(__('account::devices.mail.action'), (string) config('app.url'))
            ->salutation((string) config('app.name'));
    }
}
