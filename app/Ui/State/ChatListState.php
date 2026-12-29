<?php

namespace Wirechat\Wirechat\Ui\State;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatRowMenu;
use Wirechat\Wirechat\Services\OpenChat;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Ui\Presenters\ChatListChipsPresenter;

/** The reads of the chat list for its Vue screen. Nothing here writes. */
class ChatListState
{
    public function __construct(
        private readonly OpenChat $chats,
        private readonly ChatRowMenu $rowMenu,
        private readonly ChatListChipsPresenter $chips,
    ) {}

    /**
     * What the menu of a listed chat offers. A chat with a PIN that was not entered
     * keeps its menu, without the entries that would read or remove it.
     *
     * @return array{actions: list<string>, lists: list<array{id: int, icon: string, name: string, depth: int, in: bool}>}
     */
    public function menu(Panel $panel, Model $viewer, string $id): array
    {
        abort_unless(Access::panel($viewer, $panel), 403);
        $chat = $this->rowMenu->find($viewer, $id);
        abort_if($chat === null, 403);
        $this->chats->mustBeListed($panel, $viewer, $chat);

        $lists = fn () => $this->chips->lists($panel, $viewer);
        $actions = $this->rowMenu->actions($panel, $viewer, $chat, $lists);

        return [
            'actions' => $actions,
            'lists' => in_array('lists', $actions, true) ? $this->rowMenu->lists($viewer, $lists(), $chat) : [],
        ];
    }
}
