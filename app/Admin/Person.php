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
use ArrayObject;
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
        self::prime([$id]);
        $nickname = (string) (self::memo('nicknames')[$id] ?? '');

        return $nickname !== '' ? '@'.$nickname : __('account::records.kinds.user').($id > 0 ? ' #'.$id : '');
    }

    /**
     * Looks up at once the nicknames that may stand for these accounts, without a
     * name or gone, so that a list does not ask for one at a time.
     *
     * @param  iterable<mixed>  $ids
     */
    public static function prime(iterable $ids): void
    {
        $known = self::memo('nicknames');
        $wanted = collect($ids)->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0 && ! $known->offsetExists($id))->unique()->values()->all();

        if ($wanted === [] || ! ProfileDetails::available()) {
            return;
        }

        $found = (new User)->profile()->getRelated()->newQuery()->whereIn('user_id', $wanted)->toBase()->pluck('username', 'user_id');

        foreach ($wanted as $id) {
            $known[$id] = (string) $found->get($id);
        }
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
        self::primeApprovals([$approval]);
        $account = self::memo('approvals')[(int) $approval->getKey()];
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

    /**
     * Looks up at once the accounts these requests are about, which only their sealed
     * payloads say, so that approval() asks nothing per request.
     *
     * @param  iterable<Approval>  $requests
     */
    public static function primeApprovals(iterable $requests): void
    {
        $known = self::memo('approvals');
        $payloads = [];

        foreach ($requests as $request) {
            if (! $known->offsetExists($id = (int) $request->getKey())) {
                $payload = rescue(static fn (): mixed => json_decode(Crypt::decryptString((string) $request->getAttribute('payload')), true), null, false);
                $payloads[$id] = [ApprovalKind::tryFrom((string) $request->getAttribute('kind')), is_array($payload) ? $payload : []];
            }
        }

        $appeals = array_filter(array_map(static fn (array $one): mixed => $one[0] === ApprovalKind::Appeal ? $one[1]['appeal'] ?? null : null, $payloads));
        $cases = $appeals === [] ? collect() : Appeal::query()->whereKey($appeals)->pluck('restriction_id', 'id');
        $subjects = $cases->isEmpty() ? collect() : Restriction::query()->where('subject_type', SubjectType::User->value)
            ->whereKey($cases->filter()->unique()->values()->all())->pluck('subject_id', 'id');

        foreach ($payloads as $id => [$kind, $payload]) {
            $account = match ($kind) {
                ApprovalKind::AccountRemove => $payload['user'] ?? null,
                ApprovalKind::Restrict => ($payload['type'] ?? null) === SubjectType::User->value ? $payload['subject'] ?? null : null,
                ApprovalKind::Appeal => $subjects->get($cases->get($payload['appeal'] ?? 0)),
                default => null,
            };
            $known[$id] = $account === null ? null : (int) $account;
        }

        self::prime(array_map(static fn (int $id): mixed => $known[$id], array_keys($payloads)));
    }

    /**
     * What was looked up in this request.
     *
     * @return ArrayObject<int, mixed>
     */
    private static function memo(string $name): ArrayObject
    {
        app()->scopedIf($key = self::class.':'.$name, static fn (): ArrayObject => new ArrayObject);

        return app($key);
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
