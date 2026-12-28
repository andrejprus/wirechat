<?php

namespace App\Moderation;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AnnouncementNotice extends Notification
{
    public function __construct(private readonly Announcement $announcement) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->announcement->title());

        foreach (preg_split('/\R+/', $this->announcement->body()) ?: [] as $line) {
            $mail->line($line);
        }

        return $mail;
    }
}
