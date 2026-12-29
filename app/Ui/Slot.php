<?php

namespace Wirechat\Wirechat\Ui;

/**
 * The places of the Vue chat list and open chat where a host application may draw
 * components of its own (Panel::uiSlot()).
 */
enum Slot: string
{
    /** In the header of the chat list. */
    case ListHeader = 'list.header';

    /** Above the chats. */
    case ListNotice = 'list.notice';

    /** Under the chats. */
    case ListFooter = 'list.footer';

    /** In the header of an open chat. */
    case ChatHeader = 'chat.header';

    /** Above the messages of an open chat. */
    case ChatNotice = 'chat.notice';

    /** In the pane that stands beside the list while no chat is open. */
    case WelcomePane = 'pane.welcome';
}
