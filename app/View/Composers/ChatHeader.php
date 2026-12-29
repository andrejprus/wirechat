<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Ui\Presenters\ChatHeaderPresenter;

/**
 * livewire.chat.partials.header.
 */
class ChatHeader extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chat::class);
        $conversation = $data['conversation'];
        $participant = $data['authParticipant'] ?? null;

        $header = app(ChatHeaderPresenter::class)->present(
            $component->panel(),
            auth()->user(),
            $conversation,
            $participant,
            $data['receiver'] ?? null,
            // The component has asked the policy already, about these two.
            $conversation === $component->conversation && $participant === $component->authParticipant
                ? static fn (): bool => $component->canReviewRequests
                : null,
        );

        // Names that no property of a subclass is likely to have.
        foreach ([
            'title' => 'headerTitle', 'avatarUrl' => 'headerAvatarUrl', 'disappearing' => 'headerDisappearing',
            'showsOnline' => 'headerShowsOnline', 'verified' => 'headerVerified',
            'announcement' => 'headerAnnouncement', 'offersSearch' => 'headerOffersSearch',
        ] as $name => $variable) {
            $header[$variable] = $header[$name];
            unset($header[$name]);
        }
        unset($header['self']);

        return $header;
    }
}
