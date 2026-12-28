<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Renderless;
use Wirechat\Wirechat\Livewire\Attributes\FlatInput;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Support\Mentions;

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
        if (! is_string($search) || mb_strlen($search) > 50 || ! $this->authParticipant || ! $this->conversation->isGroup()
            || ! $this->canStillRead() || ! $this->postingAllowed || ! $this->withinRateLimit('mentions')) {
            return [];
        }

        return $this->suggestedMembers($this->conversation->participants()->whereKeyNot($this->authParticipant->getKey()), $search);
    }

    /**
     * @param  HasMany<Participant, covariant Model>  $members
     * @return list<array{id: int, name: string, username: ?string, avatar: ?string}>
     */
    private function suggestedMembers(HasMany $members, string $search): array
    {
        $needle = ltrim(trim($search), '@');
        if ($needle !== '') {
            $matching = new ParticipantSearch($this->panel()->getSearchableAttributes(), $needle);
            $members->whereHas('participantable', function (Builder $accounts) use ($matching, $needle): void {
                $accounts->where(function (Builder $either) use ($matching, $needle): void {
                    $matching->apply($either);
                    $account = $either->getModel();
                    if (method_exists($account, 'applyWirechatUsernameSearch')) {
                        $account->applyWirechatUsernameSearch($either, $needle);
                    }
                });
            });
        }

        $found = $members->with('participantable')->orderBy('id')->limit(8)->get();
        Mentions::loadIdentities($found);

        return $found->map(function (Participant $participant): ?array {
            $account = $participant->getRelationValue('participantable');
            $name = $account instanceof Model ? trim((string) $account->getAttribute('wirechat_name')) : '';
            if ($name === '') {
                return null;
            }
            $username = trim((string) $account->getAttribute('wirechat_username'));
            $avatar = $account->getAttribute('wirechat_avatar_url');

            return [
                'id' => (int) $participant->getKey(),
                'name' => $name,
                'username' => $username === '' ? null : $username,
                'avatar' => is_string($avatar) && $avatar !== '' ? $avatar : null,
            ];
        })->filter()->values()->all();
    }

    /** @return array<string, mixed> The `meta` entry of the text being sent. */
    private function mentionsForSend(): array
    {
        $mentions = Mentions::resolve($this->conversation, $this->mentionIds, (string) $this->body);

        return $mentions === [] ? [] : ['mentions' => $mentions];
    }
}
