<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\AutoArchivePeriod;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Enums\WaitingReplyDelay;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * What the "Chat list" settings write. The values are as the browser sent them, and
 * refused here; the caller has checked the window and gives the signed-in account.
 */
class ChatListSettings
{
    /** Most drafts one browser reports at once. */
    private const int DRAFTS = 500;

    public function __construct(
        private readonly WirechatSettingsManager $settings,
        private readonly AutoArchive $archive,
    ) {}

    public function setWaitingReply(Model $owner, mixed $delay): UserSettings
    {
        $delay = is_string($delay) ? WaitingReplyDelay::tryFrom($delay) : null;

        abort_unless($delay !== null, 422);

        return $this->settings->updateFor($owner, [UserSetting::WAITING_REPLY_AFTER->value => $delay->value]);
    }

    /**
     * The choice, and with it the mark on the chats this browser holds unsent text for. Both are
     * written or neither: a choice saved without the marks would let the hourly run archive those
     * chats. archiveInactive() follows, once the caller has said that the choice is saved.
     *
     * @param  mixed  $drafts  ids of the chats this browser holds unsent text for, which stay where they are
     */
    public function setAutoArchive(Model $owner, Panel $panel, mixed $period, mixed $drafts = []): UserSettings
    {
        $period = is_string($period) ? AutoArchivePeriod::tryFrom($period) : null;

        abort_unless($period !== null && $panel->hasChatArchive(), 422);

        return WriteTransaction::run(Wirechat::participantModel(), function () use ($owner, $period, $drafts): UserSettings {
            $saved = $this->settings->updateFor($owner, [UserSetting::AUTO_ARCHIVE_AFTER->value => $period->value]);

            if ($period !== AutoArchivePeriod::OFF) {
                $this->keepDrafted($owner, $drafts);
            }

            return $saved;
        });
    }

    /**
     * Turning it on archives what is inactive already.
     *
     * @param  UserSettings  $saved  what setAutoArchive() gave
     * @return bool whether the chat list has to be read again
     */
    public function archiveInactive(Model $owner, UserSettings $saved): bool
    {
        if ($saved->auto_archive_after === AutoArchivePeriod::OFF->value) {
            return false;
        }

        $this->archive->run($owner);

        return true;
    }

    private function keepDrafted(Model $owner, mixed $drafts): void
    {
        $ids = array_slice(array_filter(is_array($drafts) ? $drafts : [], static fn ($id): bool => is_int($id) || (is_string($id) && strlen($id) <= 64)), 0, self::DRAFTS);

        if ($ids !== []) {
            Wirechat::participantModelClass()::query()->whereParticipantable($owner)->whereIn('conversation_id', $ids)
                ->toBase()->update(['drafted_at' => now()]);
        }
    }
}
