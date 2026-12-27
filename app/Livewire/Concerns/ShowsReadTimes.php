<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Renderless;
use Wirechat\Wirechat\Services\MessageReceipts;

/** "Read: today at 14:05" in the menu of one's own message, and who has seen it in a group. */
trait ShowsReadTimes
{
    /**
     * @return array{group: bool, readers: list<array{name: string, avatar: ?string, at: ?string}>}
     */
    #[Renderless]
    public function readInfo(string $id): array
    {
        abort_unless($this->panel()->hasMessageReadTimes(), 403);
        $message = $this->resolveActionableMessage($id);
        abort_unless($message->ownedBy($this->auth), 403);

        $group = $this->conversation->isGroup();
        $result = ['group' => $group, 'readers' => []];

        if ($this->conversation->isSelfConversation()
            || ($group && $this->conversation->participants()->count() > MessageReceipts::SEEN_BY_MEMBERS)) {
            return $result;
        }

        foreach (app(MessageReceipts::class)->readers($this->auth, $message) as ['member' => $member, 'at' => $at]) {
            $result['readers'][] = [
                'name' => (string) ($member->wirechat_name ?? __('wirechat::chat.labels.user')),
                'avatar' => $member->wirechat_avatar_url,
                'at' => $at?->toIso8601String(),
            ];
        }

        return $result;
    }
}
