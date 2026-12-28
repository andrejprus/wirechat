<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Services\Presence;

/** Configure sharing rules only. A real tab owns its lease and last-seen time. */
final class LastSeenPreferences
{
    /** Victoria hides her status from Andrey. Ieva shares hers only with him. */
    private const array EXCEPTIONS = [4 => false, 6 => true];

    private static function visibility(Dataset $spec, int $number): LastSeenVisibility
    {
        return match ($number) {
            1, 4 => LastSeenVisibility::EVERYBODY,
            2, 6 => LastSeenVisibility::NOBODY,
            3 => LastSeenVisibility::CONTACTS,
            default => match ($spec->number("last-seen/{$number}", 10)) {
                0 => LastSeenVisibility::NOBODY,
                1, 2, 3 => LastSeenVisibility::CONTACTS,
                default => LastSeenVisibility::EVERYBODY,
            },
        };
    }

    /** @param array<int, User> $users */
    public static function seed(Manifest $m, array $users): void
    {
        if (! Wirechat::getPanel('chats')->hasPresence()) {
            return;
        }

        // Run before creating any private peers. There are no subscribers to notify.
        $service = app(Presence::class);
        foreach (array_chunk($users, min(50, $m->spec->batch), true) as $page => $batch) {
            $m->checkpoint("sharing/{$page}", function () use ($batch, $m, $service, $users): void {
                foreach ($batch as $n => $user) {
                    $key = "sharing/{$n}";
                    Carbon::setTestNow($user->email_verified_at->toImmutable()->addMinutes(2));
                    Dataset::ensure($service->rowFor($user) === null, "Refusing an existing preference at {$key}.");
                    $service->setVisibility($user, self::visibility($m->spec, $n));
                    $row = $service->rowFor($user);
                    Dataset::ensure($row !== null, "Missing preference at {$key}.");
                    $m->own('presence', $key, $row);

                    if (isset(self::EXCEPTIONS[$n])) {
                        Carbon::setTestNow($m->spec->reference->subDays($m->spec->days + 1));
                        Dataset::ensure($service->exceptions($user)->isEmpty(), "Refusing an existing exception at {$key}.");
                        $service->setException($user, $users[1], self::EXCEPTIONS[$n]);
                        $m->own('presence_exception', "{$key}/1", $service->exceptions($user)->sole());
                    }
                }
            });
        }
    }

    /** @param array<int, User> $users */
    public static function verify(Manifest $m, array $users, bool $initial): void
    {
        $service = app(Presence::class);
        $enabled = $m->checkpoints()->where('step', 'sharing/0')->exists();
        $exceptions = $enabled ? array_intersect_key(self::EXCEPTIONS, $users) : [];
        $rows = $m->rows('presence')->get()->keyBy('owner_id');
        Dataset::ensure($rows->count() === ($enabled ? count($users) : 0)
            && $m->rows('presence_exception')->count() === count($exceptions), 'Incomplete last-seen preferences.');
        if (! $enabled) {
            return;
        }
        foreach ($users as $n => $user) {
            $row = $rows->get($user->id);
            Dataset::ensure($row && $row->owner_type === $user->getMorphClass()
                && $row->visibility === self::visibility($m->spec, $n)->value
                && (! $initial || ($row->last_seen_at === null && $row->leases === null && $row->online_until === null)),
                "Invalid last-seen preference at sharing/{$n} for user #{$user->id}.");
        }
        foreach ($exceptions as $n => $allowed) {
            $subject = $users[$n];
            $row = $service->exceptions($subject)->sole();
            Dataset::ensure($row->peer_type === $users[1]->getMorphClass() && (string) $row->peer_id === (string) $users[1]->id
                && $row->allowed === $allowed && $service->allows($subject, $users[1]) === $allowed,
                "Invalid presence exception #{$row->id} at sharing/{$n}/1.");
        }
    }
}
