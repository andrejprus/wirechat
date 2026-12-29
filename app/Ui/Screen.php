<?php

namespace Wirechat\Wirechat\Ui;

/** The package's screens. A case is added together with the component that draws it. */
enum Screen: string implements SwitchableScreen
{
    /** The "Chat list" settings window. */
    case ChatListSettings = 'settings.chat-list';

    public function stage(): ScreenStage
    {
        return ScreenStage::Staff;
    }

    public function revision(): int
    {
        return 2;
    }
}
