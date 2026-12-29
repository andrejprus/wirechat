<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Pins;

/**
 * The pinned messages of an open chat and the bar that names them. The caller has
 * checked that the viewer may see the chat.
 */
class PinnedMessagesPresenter
{
    /**
     * The ids pinned for everyone and for the viewer, and whether they pin for everyone.
     *
     * @return array{all: list<int>, mine: list<int>, forAll: bool}
     */
    public function state(Panel $panel, Model|Authenticatable|null $viewer, Conversation $conversation): array
    {
        if (! $panel->hasMessagePinning()) {
            return ['all' => [], 'mine' => [], 'forAll' => false];
        }

        $participant = $conversation->participant($viewer);

        return app(Pins::class)->ids($conversation, $participant)
            + ['forAll' => app(Pins::class)->mayPinForAll($viewer, $conversation, $participant)];
    }

    /**
     * The pinned messages the viewer can still see, newest first.
     *
     * @param  array{all: list<int>, mine: list<int>, forAll: bool}  $state
     * @return Collection<int, Message>
     */
    public function messages(Conversation $conversation, array $state): Collection
    {
        return app(Pins::class)->messages($conversation, array_values(array_unique([...$state['all'], ...$state['mine']])));
    }

    /**
     * @param  Collection<int, Message>  $pinned
     * @param  Message|null  $current  the one the bar names
     * @param  array{all: list<int>, mine: list<int>, forAll: bool}  $state
     * @return array{currentPinLabel: string, currentPinImage: ?string, pinLabels: array<int|string, string>, pinAsksForBoth: bool, unpinnablePins: list<int|string>, offersUnpinAll: bool}
     */
    public function bar(Conversation $conversation, Collection $pinned, ?Message $current, array $state, bool $attachmentsHidden): array
    {
        $shown = $current ? $this->current($current, $attachmentsHidden) : ['label' => '', 'image' => null];

        return [
            'currentPinLabel' => $shown['label'],
            'currentPinImage' => $shown['image'],
            'pinLabels' => $pinned
                ->mapWithKeys(fn (Message $message) => [$message->getKey() => $this->label($message, $attachmentsHidden)])->all(),
            // In a private chat the viewer chooses whether the other person sees the pin.
            'pinAsksForBoth' => $conversation->isPrivate() && ! $conversation->isSelf() && $state['forAll'],
            'unpinnablePins' => array_values($state['forAll'] ? $pinned->modelKeys() : $state['mine']),
            'offersUnpinAll' => $state['forAll'] || $state['mine'] !== [],
        ];
    }

    /**
     * What the bar shows of the pin it names. A file is named there; a recording only
     * by its kind, its file name means nothing.
     *
     * @return array{label: string, image: ?string}
     */
    public function current(Message $message, bool $attachmentsHidden): array
    {
        $attachment = $message->attachment;

        return [
            'label' => $this->label($message, $attachmentsHidden, named: true),
            'image' => $attachment && ! $attachmentsHidden && str_starts_with((string) $attachment->mime_type, 'image/')
                ? (string) $attachment->url
                : null,
        ];
    }

    private function label(Message $message, bool $hidden, bool $named = false): string
    {
        if (filled($message->body)) {
            return (string) $message->body;
        }

        $attachment = $message->attachment;
        $recording = $attachment?->isVoiceMessage() || $attachment?->isVideoMessage();

        return $named && ! $hidden && ! $recording && filled($attachment?->original_name)
            ? (string) $attachment->original_name
            : Attachment::previewLabel($attachment, $hidden);
    }
}
