<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\ChatFooterPresenter;

/**
 * livewire.chat.partials.footer.
 */
class ChatFooter extends Composer
{
    /** A custom header or message may also show the current reply or upload. */
    public static function canKeepWindow(): bool
    {
        return self::shippedViews(
            'livewire.chat.chat', 'livewire.chat.partials.header', 'livewire.chat.partials.body',
            'livewire.chat.partials.footer', 'livewire.chat.partials.footer-notice', 'livewire.chat.partials.draft-form',
            'livewire.chat.partials.edit-form', 'livewire.chat.partials.emoji-picker', 'livewire.chat.partials.emoji-catalog',
            'livewire.chat.partials.message', 'livewire.chat.partials.image',
            'livewire.chat.partials.file', 'livewire.chat.partials.group-invite',
            'livewire.chat.partials.previews', 'livewire.chat.partials.recorder', 'livewire.chat.partials.media-viewer',
            'livewire.presence', 'livewire.chat.partials.activity', 'livewire.chat.partials.status',
            'livewire.chat.partials.receiver-name', 'livewire.chat.partials.upload-edit', 'livewire.chat.partials.photo-editor',
            'livewire.chat.partials.photo-tags',
        );
    }

    /** The views that may show how far the history reaches must be the shipped ones too. */
    public static function canKeepHistory(): bool
    {
        return self::canKeepWindow() && self::shippedViews(
            'livewire.chat.partials.scroll-latest', 'livewire.chat.partials.first-unread', 'livewire.chat.partials.next-unread',
        );
    }

    /** A published search bar may show what changes; the shipped one never updates itself. */
    public static function canKeepSearchBar(): bool
    {
        return self::shippedViews('livewire.chat.partials.search-bar');
    }

    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chat::class);

        return app(ChatFooterPresenter::class)->present(
            $component->panel(),
            auth()->user(),
            $component->conversation,
            $data['authParticipant'] ?? null,
            $component->receiver,
            $component->canRespondToMessageRequest,
            $component->hasPendingOutgoingMessageRequest,
            static fn (): bool => $component->postingAllowed,
        );
    }
}
