<?php

namespace Wirechat\Wirechat\Livewire\Chats\Settings;

use Illuminate\Support\Str;
use Wirechat\Wirechat\Enums\NotificationSetting;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Services\Statuses;
use Wirechat\Wirechat\View\Composers\ComponentViewData;

class Index extends SettingsPage
{
    public function render()
    {
        return view('wirechat::livewire.chats.settings.index');
    }

    /** @see ComponentViewData */
    protected function wirechatViewData(array $data): array
    {
        $user = auth()->user();
        $name = data_get($user, 'wirechat_name') ?? data_get($user, 'name') ?? __('wirechat::chats.settings.labels.profile');
        $words = Str::of($name)->squish()->explode(' ');
        $initials = Str::substr($words->first() ?? '', 0, 1);
        if ($words->count() > 1) {
            $initials .= Str::substr($words->last(), 0, 1);
        }

        $notifications = [];
        foreach (NotificationSetting::cases() as $option) {
            // Previews have no switch of their own: the content select covers them.
            if ($option === NotificationSetting::PREVIEWS) {
                $notifications['content'] = __('wirechat::chats.settings.notifications.content.label');

                continue;
            }

            $notifications[$option->value] = __('wirechat::chats.settings.notifications.options.'.$option->value.'.label');
        }

        $privacy = [];
        if ($this->panel()->hasPrivacySettings()) {
            $privacy = [
                'blocked' => __('wirechat::privacy.blocked.heading'),
                'messages' => __('wirechat::privacy.messages.heading'),
                'voice-messages' => __('wirechat::privacy.voice_messages.heading'),
                'profile-photo' => __('wirechat::privacy.profile_photo.heading'),
                'forwarded-messages' => __('wirechat::privacy.forwarded_messages.heading'),
                ...$this->panel()->hasProfilePrivacy() ? ['profile' => __('wirechat::privacy.profile.heading')] : [],
                ...$this->panel()->hasMaritalStatusPrivacy() ? ['marital-status' => __('wirechat::privacy.marital_status.heading')] : [],
            ];
        }

        $typing = [];
        if ($this->panel()->hasPresence() && $this->panel()->hasBroadcasting()) {
            $typing['typing-indicator'] = __('wirechat::chats.settings.security_privacy.typing_indicator.options.share.label');
        }

        if ($this->panel()->hasPresence()) {
            $privacy['last-seen'] = __('wirechat::presence.settings.heading');
        }

        $hasStatuses = $this->panel()->hasStatuses();

        return [
            'hasStatuses' => $hasStatuses,
            'ownStatus' => $hasStatuses && $user !== null
                ? app(Statuses::class)->forPeople($user, [$user])[PresenceAudience::key($user)] ?? null : null,
            'profileName' => $name,
            'profileAvatar' => data_get($user, 'wirechat_avatar_url'),
            'profileSubtitle' => data_get($user, 'wirechat_subtitle'),
            'initials' => Str::upper($initials),
            'sections' => [
                'notifications' => [
                    'component' => 'wirechat.chats.settings.notifications',
                    'icon' => 'bell',
                    'items' => $notifications,
                ],
                'chat_list' => [
                    'component' => 'wirechat.chats.settings.chat-list',
                    'icon' => 'messages',
                    'items' => [
                        'waiting' => __('wirechat::chats.settings.chat_list.waiting.label'),
                        ...$this->panel()->hasChatArchive() ? ['archive' => __('wirechat::chats.settings.chat_list.archive.label')] : [],
                    ],
                ],
                'security_privacy' => [
                    'component' => 'wirechat.chats.settings.security-privacy',
                    'icon' => 'lock',
                    // Each setting has its own icon, named like the setting.
                    'itemIcons' => true,
                    'items' => [
                        'add-me' => __('wirechat::chats.settings.security_privacy.groups.options.add_me.label'),
                        'read-receipts' => __('wirechat::chats.settings.security_privacy.read_receipts.options.share.label'),
                        ...$typing,
                        ...$privacy,
                    ],
                    'keywords' => [
                        'add-me' => __('wirechat::chats.settings.security_privacy.groups.heading'),
                        'read-receipts' => __('wirechat::chats.settings.security_privacy.read_receipts.heading'),
                        'typing-indicator' => __('wirechat::chats.settings.security_privacy.typing_indicator.heading'),
                    ],
                ],
            ],
        ];
    }
}
