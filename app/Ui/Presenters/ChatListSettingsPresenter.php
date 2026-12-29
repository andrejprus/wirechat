<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Wirechat\Wirechat\Enums\AutoArchivePeriod;
use Wirechat\Wirechat\Enums\WaitingReplyDelay;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Glyphs;

/**
 * What the "Chat list" settings window shows, for its Blade view and for its Vue screen.
 * Both get these fields and no others, with the words translated for the request.
 *
 * @phpstan-type Glyph array{name: string, path: string}
 * @phpstan-type Option array{value: string, label: string, glyph: array{name: string, path: string, class: string}}
 * @phpstan-type Group array{key: 'waiting'|'archive', label: string, description: string, value: string, options: list<Option>}
 */
class ChatListSettingsPresenter
{
    /** A colour of its own for each delay, shortest first. */
    private const array COLOURS = [
        'text-sky-600 dark:text-sky-400', 'text-emerald-600 dark:text-emerald-400', 'text-amber-600 dark:text-amber-400',
        'text-orange-600 dark:text-orange-400', 'text-violet-600 dark:text-violet-400', 'text-pink-600 dark:text-pink-400',
    ];

    private const string OFF_COLOUR = 'text-red-600 dark:text-red-400';

    /** @return array{strings: array{heading: string, back: string, close: string, loading: string, failed: string, retry: string}, check: Glyph, groups: list<Group>} */
    public function present(Panel $panel, string $waitingReply, string $autoArchive): array
    {
        $groups = [$this->group('waiting', $waitingReply, array_column(WaitingReplyDelay::cases(), 'value'))];

        if ($panel->hasChatArchive()) {
            $groups[] = $this->group('archive', $autoArchive, array_column(AutoArchivePeriod::cases(), 'value'));
        }

        return [
            'strings' => [
                'heading' => (string) __('wirechat::chats.settings.chat_list.heading'),
                'back' => (string) __('wirechat::chats.settings.actions.back.label'),
                'close' => (string) __('wirechat::chats.settings.actions.close.label'),
                // Read out while the screen reads its content again.
                'loading' => (string) __('wirechat::chat.accessibility.loading'),
                // Where that read fails.
                'failed' => (string) __('wirechat::shared.failed'),
                'retry' => (string) __('wirechat::shared.retry'),
            ],
            // The mark of the chosen option.
            'check' => ['name' => 'check', 'path' => Glyphs::path('check')],
            'groups' => $groups,
        ];
    }

    /**
     * @param  'waiting'|'archive'  $key
     * @param  list<string>  $values
     * @return Group
     */
    private function group(string $key, string $value, array $values): array
    {
        $options = [];
        $shown = 0;

        foreach ($values as $option) {
            // None for "off".
            $name = $option === 'off' ? 'ban' : 'clock';

            $options[] = [
                'value' => $option,
                'label' => (string) __("wirechat::chats.settings.chat_list.{$key}.{$option}"),
                'glyph' => [
                    'name' => $name,
                    'path' => Glyphs::path($name),
                    'class' => $option === 'off' ? self::OFF_COLOUR : self::COLOURS[$shown++ % count(self::COLOURS)],
                ],
            ];
        }

        return [
            'key' => $key,
            'label' => (string) __("wirechat::chats.settings.chat_list.{$key}.label"),
            'description' => (string) __("wirechat::chats.settings.chat_list.{$key}.description"),
            'value' => $value,
            'options' => $options,
        ];
    }
}
