<?php

namespace App\Jobs;

use App\Models\User;
use App\Moderation\Announcement;
use App\Moderation\AnnouncementNotice;
use App\Moderation\RecipientLocale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Writes to everybody an announcement is meant for, in their language. */
class DeliverAnnouncement implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(private readonly Announcement $announcement, private readonly User $sender) {}

    public function handle(): void
    {
        // Stopped before its start: nothing goes out.
        if ($this->announcement->ends_at?->isPast()) {
            return;
        }

        $chat = in_array('chat', $this->announcement->channels, true);
        $mail = in_array('mail', $this->announcement->channels, true);

        foreach ($this->announcement->audienceQuery()->lazyById(200) as $user) {
            $locale = RecipientLocale::of($user);

            if ($chat && ! $user->is($this->sender)) {
                rescue(fn () => $this->sender->sendMessageTo($user, $this->announcement->title($locale)."\n\n".$this->announcement->body($locale), broadcast: true));
            }

            if ($mail) {
                rescue(fn () => $user->notify((new AnnouncementNotice($this->announcement))->locale($locale)));
            }
        }
    }
}
