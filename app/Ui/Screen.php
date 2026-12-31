<?php

namespace Wirechat\Wirechat\Ui;

/**
 * The package's screens. A case is added with its endpoints or its component, and
 * stays off until a component draws it.
 */
enum Screen: string implements SwitchableScreen
{
    /** The "Chat list" settings window. */
    case ChatListSettings = 'settings.chat-list';

    /** The chat list. */
    case ChatList = 'chats.list';

    /** An open chat. */
    case Chat = 'chats.chat';

    public function stage(): ScreenStage
    {
        return match ($this) {
            self::ChatListSettings => ScreenStage::All,
            self::ChatList, self::Chat => ScreenStage::Off,
        };
    }

    public function revision(): int
    {
        return match ($this) {
            self::ChatListSettings => 2,
            self::ChatList => 3,
            self::Chat => 4,
        };
    }
}
