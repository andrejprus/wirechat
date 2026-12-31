<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Livewire\Attributes\Renderless;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Services\MemberSuggestions;

/** "@name" in a group: the member suggestions and what a sent message keeps. */
trait MentionsMembers
{
    use TagsPhotos;

    /**
     * Participant ids picked from the suggestions for the message being written.
     * Only a hint: sending checks each against the group and the text.
     *
     * @var array<array-key, mixed>
     */
    #[FlatInput]
    public array $mentionIds = [];

    /**
     * The same for the message being edited.
     *
     * @var array<array-key, mixed>
     */
    #[FlatInput]
    public array $editMentionIds = [];

    /**
     * A few members whose name matches, for somebody who may write here.
     *
     * @return list<array{id: int, name: string, username: ?string, avatar: ?string}>
     */
    #[Renderless]
    public function mentionCandidates(mixed $search): array
    {
        return app(MemberSuggestions::class)->mentions(
            $this->panel(), $this->conversation, $this->authParticipant, $search,
            fn (): bool => $this->canStillRead() && $this->postingAllowed,
            fn (): bool => $this->withinRateLimit('mentions'),
        );
    }
}
