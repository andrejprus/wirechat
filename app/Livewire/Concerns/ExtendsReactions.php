<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Renderless;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * The quick reaction of a double tap and the list of who reacted. Choosing a
 * reaction stays in Chat::reactToMessage().
 */
trait ExtendsReactions
{
    use SendsToasts;

    /** Stored beside the typed settings, which keeps keys it does not know. */
    private const QUICK_REACTION = 'quick_reaction';

    /** The emoji a double tap leaves, or an empty string when the person turned it off. */
    #[Computed]
    public function quickReaction(): string
    {
        $allowed = $this->panel()->getReactionEmojis();
        $person = $this->auth;
        $stored = $person instanceof Model ? $person->getRelationValue('wirechatSettings')?->data[self::QUICK_REACTION] ?? null : null;

        if ($stored === '' || in_array($stored, $allowed, true)) {
            return $stored;
        }

        return in_array('❤️', $allowed, true) ? '❤️' : ($allowed[0] ?? '');
    }

    public function setQuickReaction(string $emoji): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless($this->panel()->hasMessageReactions(), 403);
        abort_unless($emoji === '' || in_array($emoji, $this->panel()->getReactionEmojis(), true), 422);
        $this->rateLimit();

        /** @var Model $person */
        $person = $this->auth;
        $settings = Wirechat::settingModelClass()::query()->firstOrNew([
            'owner_type' => $person->getMorphClass(),
            'owner_id' => $person->getKey(),
        ]);
        $settings->data = array_merge($settings->data ?? [], [self::QUICK_REACTION => $emoji]);
        $settings->save();
        $person->unsetRelation('wirechatSettings');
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
