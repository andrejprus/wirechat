<?php

namespace App\Moderation;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class AnnouncementNotice extends Notification
{
    public function __construct(private readonly Announcement $announcement) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->announcement->title());

        foreach (preg_split('/\R+/', $this->announcement->body()) ?: [] as $line) {
            $mail->line($line);
        }

        // Signed for this account: the button on that page is what gets counted.
        return $mail->action(__($this->announcement->needs_confirmation ? 'account::announcements.confirm' : 'account::announcements.close'),
            URL::temporarySignedRoute('announcements.mail', now()->addDays(90), ['announcement' => $this->announcement->id, 'user' => $notifiable->getKey()]));
    }
}
