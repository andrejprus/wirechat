<?php

namespace Wirechat\Wirechat\Services;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Support\Mentions;

/**
 * The people offered while somebody writes: for "@name" in a group, and for the
 * names put on a photo. Nobody who may not write here is offered anybody.
 *
 * Each question takes the viewer's own participant, `$mayWrite`, which says whether
 * the viewer may still read the chat and post in it, and `$limit`, which counts one
 * search against the account's minute. Both are asked only for input that passed.
 */
class MemberSuggestions
{
    private const int SEARCH_LENGTH = 50;

    private const int ROWS = 8;

    /**
     * Members of this group whose name matches, without the viewer.
     *
     * @param  Closure(): bool  $mayWrite
     * @param  Closure(): bool  $limit
     * @return list<array{id: int, name: string, username: ?string, avatar: ?string}>
     */
    public function mentions(Panel $panel, Conversation $conversation, ?Participant $participant, mixed $search, Closure $mayWrite, Closure $limit): array
    {
        if (! $this->searchable($search) || ! $participant || ! $conversation->isGroup() || ! $mayWrite() || ! $limit()) {
            return [];
        }

        return $this->matching($panel, $conversation->participants()->whereKeyNot($participant->getKey()), $search);
    }

    /**
     * Who may be named on a photo: members of this group, or the two people of this private chat.
     *
     * @param  Closure(): bool  $mayWrite
     * @param  Closure(): bool  $limit
     * @return list<array{id: int, name: string, username: ?string, avatar: ?string}>
     */
    public function photoTags(Panel $panel, Conversation $conversation, ?Participant $participant, mixed $search, Closure $mayWrite, Closure $limit): array
    {
        if (! $this->searchable($search) || ! $participant || ! Mentions::canTag($conversation) || ! $mayWrite() || ! $limit()) {
            return [];
        }

        return $this->matching($panel, $conversation->participants(), $search);
    }

    /** @phpstan-assert-if-true string $search */
    private function searchable(mixed $search): bool
    {
        return is_string($search) && mb_strlen($search) <= self::SEARCH_LENGTH;
    }

    /**
     * @param  HasMany<Participant, covariant Model>  $members
     * @return list<array{id: int, name: string, username: ?string, avatar: ?string}>
     */
    private function matching(Panel $panel, HasMany $members, string $search): array
    {
        $needle = ltrim(trim($search), '@');
        if ($needle !== '') {
            $matching = new ParticipantSearch($panel->getSearchableAttributes(), $needle);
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

        $found = $members->with('participantable')->orderBy('id')->limit(self::ROWS)->get();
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
}
