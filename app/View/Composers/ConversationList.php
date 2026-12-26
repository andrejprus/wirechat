<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\View\View;
use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;

/**
 * livewire.chats.partials.list: one row per conversation.
 */
class ConversationList extends Composer
{
    /** The shipped list only frames its rows island, which renders the rows itself. */
    #[\Override]
    public function compose(View $view): void
    {
        $shipped = realpath(__DIR__.'/../../../resources/views/livewire/chats/partials/list.blade.php');

        if (($view->getData()['rowsOnly'] ?? false) || realpath($view->getPath()) !== $shipped) {
            parent::compose($view);
        }
    }

    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chats::class);
        $panel = $component->panel();
        $enabled = $panel->hasUnreadIndicator();
        $type = $panel->getUnreadIndicatorType();
        $rows = [];

        foreach ($data['conversations'] as $key => $conversation) {
            $isGroup = $conversation->isGroup();
            $lastMessage = $conversation->lastMessage;

            $count = $enabled && $type === UnreadIndicatorType::Count ? (int) $conversation->getAttribute('unread_messages_count') : null;
            $hasUnread = $count !== null ? $count > 0 : $enabled && (bool) $conversation->getAttribute('has_unread_messages');
            $chatRoute = $panel->chatRouteIfRegistered($conversation->id);

            $rows[] = [
                'key' => $key,
                'conversation' => $conversation,
                'group' => $isGroup ? $conversation->group : null,
                'receiver' => match (true) {
                    $isGroup => null,
                    $conversation->isPrivate() => $conversation->peer_participant?->participantable,
                    default => $component->auth,
                },
                'lastMessage' => $lastMessage,
                'belongsToAuth' => $lastMessage?->belongsToAuth(),
                'unreadIndicatorCount' => $count,
                'hasUnreadMessages' => $hasUnread,
                'unreadIndicatorKey' => $count ?? (int) $hasUnread,
                'showUnreadStatus' => $enabled
                    && $lastMessage != null
                    && $hasUnread
                    && ($data['selectedConversationId'] ?? null) != $conversation->id,
                'chatRoute' => $chatRoute,
                'useInternalChatNavigation' => ($data['widget'] ?? false) || $chatRoute === null,
            ];
        }

        return ['unreadIndicatorType' => $type, 'conversationRows' => $rows];
    }
}
