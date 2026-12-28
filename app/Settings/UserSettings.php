<?php

namespace Wirechat\Wirechat\Settings;

use Wirechat\Wirechat\Contracts\TypedColumn;
use Wirechat\Wirechat\Enums\AutoArchivePeriod;
use Wirechat\Wirechat\Enums\DateFormat;
use Wirechat\Wirechat\Enums\NotificationContent;
use Wirechat\Wirechat\Enums\TimeFormat;
use Wirechat\Wirechat\Enums\WaitingReplyDelay;

final class UserSettings implements TypedColumn
{
    public function __construct(
        public bool $notifications_enabled = true,
        public bool $direct_message_notifications_enabled = true,
        public bool $group_message_notifications_enabled = true,
        public bool $notification_previews_enabled = true,
        public bool $sound_enabled = true,
        public bool $read_receipts_enabled = true,
        public bool $groups_can_add_me = true,
        public string $notification_content = 'name_text',
        public bool $typing_indicator_enabled = true,
        public string $waiting_reply_after = 'off',
        public string $auto_archive_after = 'off',
        public string $date_format = 'auto',
        public string $time_format = 'auto',
    ) {}

    /** Without a choice of its own, the older previews switch decides. */
    public function notificationContent(): NotificationContent
    {
        $content = NotificationContent::from($this->notification_content);

        return $content->showsText() && ! $this->notification_previews_enabled ? NotificationContent::NAME : $content;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data = []): self
    {
        return new self(
            notifications_enabled: (bool) ($data['notifications_enabled'] ?? true),
            direct_message_notifications_enabled: (bool) ($data['direct_message_notifications_enabled'] ?? true),
            group_message_notifications_enabled: (bool) ($data['group_message_notifications_enabled'] ?? true),
            notification_previews_enabled: (bool) ($data['notification_previews_enabled'] ?? true),
            sound_enabled: (bool) ($data['sound_enabled'] ?? true),
            read_receipts_enabled: (bool) ($data['read_receipts_enabled'] ?? true),
            groups_can_add_me: (bool) ($data['groups_can_add_me'] ?? true),
            notification_content: (NotificationContent::tryFrom(is_string($data['notification_content'] ?? null) ? $data['notification_content'] : '')
                ?? NotificationContent::NAME_AND_TEXT)->value,
            typing_indicator_enabled: (bool) ($data['typing_indicator_enabled'] ?? true),
            waiting_reply_after: (WaitingReplyDelay::tryFrom(is_string($data['waiting_reply_after'] ?? null) ? $data['waiting_reply_after'] : '')
                ?? WaitingReplyDelay::OFF)->value,
            auto_archive_after: (AutoArchivePeriod::tryFrom(is_string($data['auto_archive_after'] ?? null) ? $data['auto_archive_after'] : '')
                ?? AutoArchivePeriod::OFF)->value,
            date_format: (DateFormat::tryFrom(is_string($data['date_format'] ?? null) ? $data['date_format'] : '')
                ?? DateFormat::AUTO)->value,
            time_format: (TimeFormat::tryFrom(is_string($data['time_format'] ?? null) ? $data['time_format'] : '')
                ?? TimeFormat::AUTO)->value,
        );
    }

    /**
     * @return array<string, bool|string>
     */
    public function toArray(): array
    {
        return [
            'notifications_enabled' => $this->notifications_enabled,
            'direct_message_notifications_enabled' => $this->direct_message_notifications_enabled,
            'group_message_notifications_enabled' => $this->group_message_notifications_enabled,
            'notification_previews_enabled' => $this->notification_previews_enabled,
            'sound_enabled' => $this->sound_enabled,
            'read_receipts_enabled' => $this->read_receipts_enabled,
            'groups_can_add_me' => $this->groups_can_add_me,
            'notification_content' => $this->notification_content,
            'typing_indicator_enabled' => $this->typing_indicator_enabled,
            'waiting_reply_after' => $this->waiting_reply_after,
            'auto_archive_after' => $this->auto_archive_after,
            'date_format' => $this->date_format,
            'time_format' => $this->time_format,
        ];
    }

    /**
     * The settings that differ from their defaults, which is all that gets stored.
     *
     * @return array<string, bool|string>
     */
    public function changed(): array
    {
        $defaults = (new self)->toArray();

        return array_filter(
            $this->toArray(),
            fn (bool|string $value, string $key): bool => $value !== $defaults[$key],
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * Changed settings, plus any keys of the stored data that are not settings.
     *
     * @param  array<array-key, mixed>  $current
     * @return array<array-key, mixed>
     */
    public function toColumn(array $current): array
    {
        // Nothing to write when the stored data already means these settings.
        if (self::fromArray($current)->toArray() === $this->toArray()) {
            return $current;
        }

        return array_merge(array_diff_key($current, $this->toArray()), $this->changed());
    }

    /**
     * @return array<string, bool|string>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
