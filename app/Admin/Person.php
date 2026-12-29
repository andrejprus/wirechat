<?php

declare(strict_types=1);

namespace App\Admin;

use App\Models\User;
use App\Moderation\Appeal;
use App\Moderation\ApprovalKind;
use App\Moderation\JournalEntry;
use App\Moderation\Removal;
use App\Moderation\Restriction;
use App\Moderation\SubjectType;
use App\Services\Account\ProfileDetails;
use Illuminate\Support\Facades\Crypt;

/**
 * What the administration calls a person. A name never carries an address beside,
 * under or inside it: the name, without one the nickname, else "account #id". What
 * is stored as "Name <address>" is split when shown and stays as it was written.
 */
class Person
{
    /** "<address>" stored beside a name, also where the string was cut inside it. */
    private const string BESIDE = '/\s*<([^<>]*@[^<>]*)(?:>|$)/u';

    /** An address written as part of a name, with the brackets around it. */
    private const string INSIDE = '/[(\[]?[^\s<>()\[\]:;,"]+@[^\s<>()\[\]:;,"]+\.[^\s<>()\[\]:;,".]+[)\]]?/u';

    /** @return ($user is null ? null : string) */
    public static function name(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        $name = self::withoutAddress((string) $user->name);

        return $name === '' ? self::unnamed((int) $user->getKey()) : $name;
    }

    /** What stands for an account that has no name. */
    public static function unnamed(int $id): string
    {
        $nickname = $id > 0 && ProfileDetails::available()
            ? (string) (new User)->profile()->getRelated()->newQuery()->where('user_id', $id)->value('username') : '';

        return $nickname !== '' ? '@'.$nickname : __('account::records.kinds.user').($id > 0 ? ' #'.$id : '');
    }

    /** @return array{0: ?string, 1: ?string} who acted, and the address stored beside the name */
    public static function actor(JournalEntry $entry): array
    {
        return self::split($entry->actor_label, $entry->actor_id);
    }

    /** @return array{0: ?string, 1: ?string} what was acted on, and the address stored beside the name */
    public static function subject(JournalEntry $entry): array
    {
        return self::split($entry->subject_label, $entry->subject_type === 'user' ? $entry->subject_id : null);
    }

    /** @return array{0: string, 1: ?string} what is in the bin, and the address stored beside the name */
    public static function removal(Removal $removal): array
    {
        [$name, $email] = self::split($removal->label, $removal->kind === 'user' ? $removal->subject_id : null);

        return [(string) $name, $email];
    }

    /** @return array{0: string, 1: ?string, 2: ?int} what waits for approval, the address stored beside the name, and the account it is about */
    public static function approval(Approval $approval): array
    {
        [$about, $email] = self::split((string) $approval->getAttribute('label'));
        $account = self::approvalAccount($approval);
        $about = (string) $about;

        if ($account !== null) {
            $about = self::withoutAddress($about);
            // Without a name the label starts with what is asked, or is empty.
            $about = $about === '' || str_starts_with($about, ':') ? self::unnamed($account).$about : $about;
        }

        return [$about, $email, $account];
    }

    /**
     * Stored values of a journal entry, without the address beside any name in them.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>
     */
    public static function values(?array $values): array
    {
        return array_map(self::plain(...), $values ?? []);
    }

    /**
     * A string stored as "Name <address>", with whatever follows it. The label of an
     * account loses every address, and one left without a name says which account it is.
     *
     * @return array{0: ?string, 1: ?string} the words without the address, and the address
     */
    private static function split(?string $stored, mixed $account = null): array
    {
        if ($stored === null) {
            return [null, null];
        }

        $email = preg_match(self::BESIDE, $stored, $found) === 1 ? trim($found[1]) : null;
        $words = trim((string) preg_replace(self::BESIDE, '', $stored));

        if ($account !== null) {
            $words = self::withoutAddress($words);
            $words = $words === '' ? self::unnamed((int) $account) : $words;
        }

        return [$words, $email];
    }

    /** Only the sealed payload says which account a request is about; null when it is about a group. */
    private static function approvalAccount(Approval $approval): ?int
    {
        $payload = rescue(static fn (): mixed => json_decode(Crypt::decryptString((string) $approval->getAttribute('payload')), true), null, false);

        if (! is_array($payload)) {
            return null;
        }

        $id = match (ApprovalKind::tryFrom((string) $approval->getAttribute('kind'))) {
            ApprovalKind::AccountRemove => $payload['user'] ?? null,
            ApprovalKind::Restrict => ($payload['type'] ?? null) === SubjectType::User->value ? $payload['subject'] ?? null : null,
            ApprovalKind::Appeal => Restriction::query()->where('subject_type', SubjectType::User->value)
                ->whereKey(Appeal::query()->whereKey($payload['appeal'] ?? 0)->value('restriction_id'))->value('subject_id'),
            default => null,
        };

        return $id === null ? null : (int) $id;
    }

    private static function plain(mixed $value): mixed
    {
        return match (true) {
            is_string($value) => (string) preg_replace(self::BESIDE, '', $value),
            is_array($value) => array_map(self::plain(...), $value),
            default => $value,
        };
    }

    private static function withoutAddress(string $name): string
    {
        return trim((string) preg_replace([self::BESIDE, self::INSIDE], '', $name));
    }
}
