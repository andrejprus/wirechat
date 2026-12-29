<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;

/**
 * Who a group message mentions. The text reads "@Name"; `meta.mentions` of the
 * message keeps the participant type and id behind each name, as names are
 * neither unique nor parseable.
 */
final class Mentions
{
    public const LIMIT = 20;

    /**
     * The mentions of a new message, from the participant ids the browser picked.
     * Only members of this group count, and only while their name is in the text.
     *
     * @return list<array{type: string, id: int|string, label: string}>
     */
    public static function resolve(Conversation $conversation, mixed $ids, string $body): array
    {
        if (! is_array($ids) || ! $conversation->isGroup() || ! str_contains($body, '@')) {
            return [];
        }

        $ids = array_slice(array_unique(array_filter($ids, is_int(...))), 0, self::LIMIT);
        if ($ids === []) {
            return [];
        }

        $participants = $conversation->participants()->whereKey($ids)->with('participantable')->get();
        self::loadIdentities($participants);
        $mentions = [];

        foreach ($participants as $participant) {
            $account = $participant->getRelationValue('participantable');
            if (! $account instanceof Model) {
                continue;
            }

            // The browser writes the nickname; a text typed or drafted with the name counts too.
            foreach (['wirechat_username', 'wirechat_name'] as $attribute) {
                $label = trim((string) $account->getAttribute($attribute));
                if ($label !== '') {
                    $mentions[] = [
                        'type' => (string) $participant->participantable_type,
                        'id' => $participant->participantable_id,
                        'label' => $label,
                    ];
                }
            }
        }

        return self::present($mentions, $body);
    }

    /**
     * The participants of this conversation among the ids the browser picked.
     *
     * @return Collection<int, Participant>
     */
    public static function members(Conversation $conversation, mixed $ids): Collection
    {
        $ids = array_slice(array_unique(array_filter(is_array($ids) ? $ids : [], is_int(...))), 0, self::LIMIT);
        if ($ids === []) {
            return new Collection;
        }

        $participants = $conversation->participants()->whereKey($ids)->with('participantable')->orderBy('id')->get();
        self::loadIdentities($participants);

        return $participants;
    }

    /** Whether people can be named on a photo of this chat: a group, or the two people of a private one. */
    public static function canTag(Conversation $conversation): bool
    {
        return $conversation->isGroup() || $conversation->isPrivate();
    }

    /**
     * The people named on a photo, one entry each: there is no text their name must be in.
     *
     * @return list<array{type: string, id: int|string, label: string}>
     */
    public static function tagged(Conversation $conversation, mixed $ids): array
    {
        $mentions = [];

        foreach (self::members($conversation, $ids) as $participant) {
            $account = $participant->getRelationValue('participantable');
            $label = $account instanceof Model ? self::label($account) : '';
            if ($label !== '') {
                $mentions[] = [
                    'type' => (string) $participant->participantable_type,
                    'id' => $participant->participantable_id,
                    'label' => $label,
                ];
            }
        }

        return $mentions;
    }

    /** The nickname, which tells apart people of the same name, else the name. */
    public static function label(Model $account): string
    {
        $username = trim((string) $account->getAttribute('wirechat_username'));

        return $username !== '' ? $username : trim((string) $account->getAttribute('wirechat_name'));
    }

    /**
     * Loads what the accounts of many participants need for their names, at once per model.
     *
     * @param  Collection<int, Participant>  $participants
     */
    public static function loadIdentities(Collection $participants): void
    {
        $participants->map(fn (Participant $participant) => $participant->getRelationValue('participantable'))
            ->filter()->groupBy(fn (Model $account) => $account::class)
            ->each(function ($accounts, string $class): void {
                if (method_exists($class, 'wirechatIdentityRelations')) {
                    (new Collection($accounts->all()))->loadMissing($class::wirechatIdentityRelations());
                }
            });
    }

    /**
     * Those already in a message and those picked since.
     *
     * @param  list<array{type: string, id: int|string, label: string}>  $added
     * @return list<array{type: string, id: int|string, label: string}>
     */
    public static function merge(mixed $current, array $added): array
    {
        $merged = [];

        foreach ([...self::valid($current), ...$added] as $mention) {
            $merged[$mention['type'].':'.$mention['id'].':'.$mention['label']] = $mention;
        }

        return array_slice(array_values($merged), 0, self::LIMIT);
    }

    /**
     * The entries whose name the text still holds.
     *
     * @return list<array{type: string, id: int|string, label: string}>
     */
    public static function present(mixed $mentions, string $body): array
    {
        $mentions = self::valid($mentions);
        $pattern = self::pattern($mentions);

        if ($pattern === null || ! preg_match_all($pattern, $body, $found)) {
            return [];
        }

        return array_values(array_filter($mentions, fn (array $mention): bool => in_array('@'.$mention['label'], $found[0], true)));
    }

    /**
     * Splits the plain segments of a message at its mentions. Links stay whole.
     *
     * @param  array<int, array<string, mixed>>  $segments
     * @return list<array<string, mixed>>
     */
    public static function mark(array $segments, mixed $mentions, mixed $viewer): array
    {
        $mentions = self::valid($mentions);
        $pattern = self::pattern($mentions);

        if ($pattern === null) {
            return array_values($segments);
        }

        $own = [];
        foreach ($mentions as $mention) {
            if ($viewer instanceof Model && $mention['type'] === $viewer->getMorphClass() && (string) $mention['id'] === (string) $viewer->getKey()) {
                $own['@'.$mention['label']] = true;
            }
        }

        $marked = [];
        foreach ($segments as $segment) {
            $parts = $segment['is_link'] ? false : preg_split($pattern, (string) $segment['text'], -1, PREG_SPLIT_DELIM_CAPTURE);
            if ($parts === false) {
                $marked[] = $segment;

                continue;
            }

            // Text and captured names alternate.
            foreach ($parts as $index => $part) {
                if ($part !== '') {
                    $marked[] = ['text' => $part, 'is_mention' => $index % 2 === 1, 'is_own' => isset($own[$part])] + $segment;
                }
            }
        }

        return $marked;
    }

    /**
     * The longest name first, so that "@Ann Lee" is not read as "@Ann". A name
     * ends at a word boundary and is not the middle of an address.
     *
     * @param  array<array-key, array{type: string, id: int|string, label: string}>  $mentions
     */
    private static function pattern(array $mentions): ?string
    {
        $labels = array_unique(array_column($mentions, 'label'));
        usort($labels, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $labels === [] ? null : '~(?<![\p{L}\p{N}_])(@(?:'.implode('|', array_map(
            fn (string $label): string => preg_quote($label, '~'),
            $labels,
        )).'))(?![\p{L}\p{N}_]|[.\-][\p{L}\p{N}_])~u';
    }

    /** @return list<array{type: string, id: int|string, label: string}> */
    private static function valid(mixed $mentions): array
    {
        $valid = [];

        foreach (is_array($mentions) ? $mentions : [] as $mention) {
            $type = $mention['type'] ?? null;
            $id = $mention['id'] ?? null;
            $label = $mention['label'] ?? null;

            if (is_string($type) && (is_int($id) || is_string($id)) && is_string($label) && $label !== '') {
                $valid[] = ['type' => $type, 'id' => $id, 'label' => $label];
            }
        }

        return $valid;
    }
}
