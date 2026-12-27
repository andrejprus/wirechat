<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Renderless;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Support\Mentions;

/** "@name" in a group: the member suggestions and what a sent message keeps. */
trait MentionsMembers
{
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
     * @return list<array{id: int, name: string}>
     */
    #[Renderless]
    public function mentionCandidates(mixed $search): array
    {
        if (! is_string($search) || mb_strlen($search) > 50 || ! $this->authParticipant || ! $this->conversation->isGroup()
            || ! $this->canStillRead() || ! $this->postingAllowed || ! $this->withinRateLimit('mentions')) {
            return [];
        }

        $members = $this->conversation->participants()->whereKeyNot($this->authParticipant->getKey());

        if (trim($search) !== '') {
            $matching = new ParticipantSearch($this->panel()->getSearchableAttributes(), trim($search));
            $members->whereHas('participantable', $matching->apply(...));
        }

        return $members->with('participantable')->orderBy('id')->limit(8)->get()
            ->map(function (Participant $participant): ?array {
                $account = $participant->getRelationValue('participantable');
                $name = $account instanceof Model ? trim((string) $account->getAttribute('wirechat_name')) : '';

                return $name === '' ? null : ['id' => (int) $participant->getKey(), 'name' => $name];
            })
            ->filter()->values()->all();
    }

    /** @return array<string, mixed> The `meta` entry of the text being sent. */
    private function mentionsForSend(): array
    {
        $mentions = Mentions::resolve($this->conversation, $this->mentionIds, (string) $this->body);

        return $mentions === [] ? [] : ['mentions' => $mentions];
    }
}
