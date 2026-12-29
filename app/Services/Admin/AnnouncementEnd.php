<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Moderation\Announcement;
use App\Moderation\Journal;
use App\Services\Banners;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * The one thing about a sent announcement that may still change: how long its
 * banner stays. Texts, audience, channels and start have already reached people.
 */
class AnnouncementEnd
{
    public function __construct(private readonly Journal $journal, private readonly Banners $banners) {}

    /** Whether it is sent, shown as a banner and not yet over. */
    public function open(Announcement $one): bool
    {
        return $one->sent_at !== null && in_array('banner', $one->channels, true) && ($one->ends_at === null || $one->ends_at->isFuture());
    }

    /**
     * @param  Carbon|null  $ends  null leaves it without an end
     * @param  string  $field  the field a refusal is reported on
     *
     * @throws ValidationException when the end is past or not after the start
     */
    public function change(User $administrator, Announcement $one, ?Carbon $ends, string $zone, string $field): void
    {
        abort_unless($this->open($one), 409);

        // Saved as it was shown, to the minute the form holds: nothing changes and nothing is journaled.
        if ($ends?->format('Y-m-d H:i') === $one->ends_at?->format('Y-m-d H:i')) {
            return;
        }

        $earliest = $one->starts_at?->isFuture() ? $one->starts_at : now();

        if ($ends !== null && $ends->lessThanOrEqualTo($earliest)) {
            throw ValidationException::withMessages([$field => __('validation.after', ['attribute' => __('account::announcements.columns.ends'), 'date' => $earliest->copy()->setTimezone($zone)->format('Y-m-d H:i')])]);
        }

        $before = $one->ends_at?->toIso8601String();
        $one->forceFill(['ends_at' => $ends])->save();
        $this->journal->record($administrator, 'announcement_saved', $one, ['ends_at' => $before], ['ends_at' => $ends?->toIso8601String()]);
        $this->banners->changed();
    }
}
