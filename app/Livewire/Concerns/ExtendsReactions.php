<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Renderless;
use Wirechat\Wirechat\Actions\Messages\SaveQuickReaction;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Ui\Presenters\ChatMessagesPresenter;

/**
 * The quick reaction of a double tap and the list of who reacted. Choosing a
 * reaction stays in Chat::reactToMessage().
 */
trait ExtendsReactions
{
    use SendsToasts;

    /** The emoji a double tap leaves, or an empty string when the person turned it off. */
    #[Computed]
    public function quickReaction(): string
    {
        return app(ChatMessagesPresenter::class)->quickReaction($this->panel(), $this->auth);
    }

    public function setQuickReaction(string $emoji): void
    {
        app(SaveQuickReaction::class)->handle($this->panel(), $this->auth, $emoji, fn () => $this->rateLimit());

        unset($this->quickReaction);
        $this->notifyDone(__('wirechat::toasts.reaction_saved'));
    }

    /**
     * Who left which reaction on a message the viewer can see, newest first.
     *
     * @return list<array{name: string, avatar: ?string, emoji: string}>
     */
    #[Renderless]
    public function reactionDetails(string $id): array
    {
        abort_unless($this->panel()->hasMessageReactions(), 403);
        $message = $this->resolveActionableMessage($id);

        $reactions = Wirechat::messageReactionModelClass()::query()
            ->where('message_id', $message->getKey())
            ->with('participant.participantable')
            ->latest('updated_at')->latest('id')
            ->limit(100)->get();

        $details = [];
        foreach ($reactions as $reaction) {
            $person = $reaction->participant?->participantable;
            $details[] = [
                'name' => (string) ($person->wirechat_name ?? __('wirechat::chat.labels.user')),
                'avatar' => $person?->wirechat_avatar_url,
                'emoji' => (string) $reaction->emoji,
            ];
        }

        return $details;
    }
}
