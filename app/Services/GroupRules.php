<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;

/** A group's rules: plain text with line breaks, in which addresses become links. */
class GroupRules
{
    public const int MAX_LENGTH = 4000;

    /**
     * Members read them, and anyone signed in when the group is public and has no
     * password. Somebody holding an invite link reads them through the link,
     * which is checked there.
     */
    public function canRead(Model|Authenticatable|null $reader, Group $group): bool
    {
        if (! $reader instanceof Model || $group->conversation === null) {
            return false;
        }

        return ($group->isPublic() && ! $group->hasPassword()) || $reader->belongsToConversation($group->conversation);
    }

    /** The text as stored: one kind of line break, null when there is nothing. */
    public function normalize(?string $text): ?string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));

        return $text === '' ? null : $text;
    }

    /** Why the text cannot be saved as rules, or null. */
    public function lengthProblem(string $text): ?string
    {
        if (mb_strlen((string) $this->normalize($text)) <= self::MAX_LENGTH) {
            return null;
        }

        return __('wirechat::validation.max.string', ['attribute' => __('wirechat::group_rules.title'), 'max' => self::MAX_LENGTH]);
    }

    /**
     * Pieces of text and links, for the view to escape one by one.
     *
     * @return list<array{text: string, href: string|null}>
     */
    public function segments(?string $text): array
    {
        if ($text === null || $text === '') {
            return [];
        }

        if (! Wirechat::containsLink($text)) {
            return [['text' => $text, 'href' => null]];
        }

        return array_map(
            static fn (array $segment): array => ['text' => $segment['text'], 'href' => $segment['href']],
            array_values(Wirechat::linkifyMessage($text)),
        );
    }
}
