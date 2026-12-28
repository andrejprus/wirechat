<?php

namespace App\Services\Account;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Support\WriteTransaction;

/** Local sample data. Only an explicit seeder run can start a set of groups. */
final readonly class DemoHistory
{
    public function __construct(private DemoHistoryWriter $writer) {}

    public function welcome(User $user): void
    {
        if (! $user->hasVerifiedEmail() || ! app()->environment(['local', 'testing'])) {
            return;
        }

        // Joining shows the new account the groups' members and messages, so a
        // running site has to ask for it: registration is open to anybody.
        if (! config('demo.welcome_arrivals') && ! app()->runningUnitTests()) {
            return;
        }

        $user->getConnection()->afterCommit(function () use ($user): void {
            // A missing disk must not prevent sign-in. The next login can retry.
            rescue(function () use ($user): void {
                $missing = Wirechat::conversationModel()->newQuery()
                    ->groupChats()
                    ->whereNotNull('meta->demo_history')
                    ->whereDoesntHave('participants', fn ($query) => $query->withoutGlobalScopes()->whereParticipantable($user))
                    ->exists();
                if ($missing && $this->accounts()->whereKey($user->getKey())->exists()) {
                    $this->seed($user);
                }
            }, static fn () => Log::warning('Local chat history import failed. Retry with ChatHistorySeeder.'), report: false);
        });
    }

    /** @return Builder<User> */
    private function accounts(): Builder
    {
        return User::query()->verified()
            // Sam is the host's independent visibility check, including on later sign-ins.
            ->where('email', '<>', 'sam@example.test')
            ->when(Schema::hasTable('demo_records'), fn ($query) => $query->whereNotIn('id', fn ($records) => $records
                ->from('demo_records')->select('record_id')->where('kind', 'user')))
            ->orderBy('id');
    }

    /** Passing an account only adds that account to already seeded groups. */
    public function seed(?User $arrival = null): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        // Reserve the SQLite write lock before reading either accounts or groups.
        WriteTransaction::run(Wirechat::conversationModel(), function () use ($arrival): void {
            $panel = Wirechat::getPanel('chats');
            $users = $this->accounts()->when($arrival, fn ($query) => $query->whereKey($arrival->getKey()))
                ->get()->filter(fn (User $user) => $user->canAccessWirechatPanel($panel))->values()->all();
            if ($arrival && ! $users) {
                return;
            }

            $topics = require DemoHistoryWriter::SOURCE.'topics.php';
            $groups = Wirechat::conversationModel()->newQuery()
                ->groupChats()
                ->whereIn('meta->demo_history', array_keys($topics))
                ->withCount(['participants' => fn ($query) => $query->withoutGlobalScopes()])
                ->get()->keyBy(fn (Conversation $chat) => $chat->meta['demo_history']);
            $now = CarbonImmutable::now()->startOfMinute();
            $new = $users;
            if ($arrival && $groups->isEmpty()) {
                return;
            }

            foreach (array_keys($topics) as $index => $key) {
                $chat = $groups->get($key);
                $topic = $topics[$key];
                if (! $chat) {
                    if ($arrival) {
                        continue;
                    }
                    $this->startGroup($key, $topic, $users, $index, $now);

                    continue;
                }

                // Only an explicitly staged group can be filled from scratch.
                // A previously populated group may have been cleared on purpose.
                if ($users && ($chat->meta['demo_history_waiting'] ?? false) && ! $chat->participants_count) {
                    $this->populateGroup($chat, $topic, $users, $index);
                    $chat->meta = array_diff_key($chat->meta, ['demo_history_waiting' => true]);
                    $chat::withoutTimestamps(fn () => $chat->saveQuietly());

                    continue;
                }

                // Preserve exited, removed and blocked participants, including their history.
                $known = $chat->participants()->withoutGlobalScopes()
                    ->where('participantable_type', (new User)->getMorphClass())
                    ->when($arrival, fn ($query) => $query->whereParticipantable($arrival))
                    ->pluck('participantable_id')->flip();
                $seat = (int) $chat->participants_count;
                foreach ($users as $position => $user) {
                    if ($known->has($user->getKey())) {
                        // Repairing one missing membership must never add a second private thread.
                        unset($new[$position]);
                    } else {
                        $this->contribute($chat, $user, $topic, $seat++);
                    }
                }
            }

            if (! $new) {
                return;
            }

            // Even if all five groups were deleted, retain any earlier private samples.
            $previous = Wirechat::participantModel()->newQueryWithoutScopes()
                ->where('participantable_type', (new User)->getMorphClass())
                ->when($arrival, fn ($query) => $query->whereParticipantable($arrival))
                ->whereHas('conversation', fn ($query) => $query->privateChats()->where('meta->demo_history', 'private'))
                ->pluck('participantable_id')->flip();
            foreach ($new as $position => $user) {
                if (! $previous->has($user->getKey())) {
                    $this->personal($user, $arrival ? (int) $groups->max('participants_count') : $position, array_values($topics), $now);
                }
            }
        });
    }

    /** @param list<User> $users */
    private function startGroup(string $key, array $topic, array $users, int $index, CarbonImmutable $now): void
    {
        $chapters = $topic['chapters'];
        $end = $now->subMinutes(7 + $index * 43);
        $start = $end->subDays(array_key_first($chapters))->startOfDay()->addHours(9);
        $chat = $this->writer->conversation($key, $start, $end, waiting: ! $users);
        $this->writer->group($chat, $key, $topic);
        if ($users) {
            $this->populateGroup($chat, $topic, $users, $index);
        }
    }

    /** @param non-empty-list<User> $users */
    private function populateGroup(Conversation $chat, array $topic, array $users, int $index): void
    {
        $end = $chat->updated_at->toImmutable();

        // Rotate the owner and cast between topics, even on a small fresh install.
        $cast = [...array_slice($users, $index % count($users)), ...array_slice($users, 0, $index % count($users))];
        $speakers = [];
        foreach ($cast as $seat => $user) {
            if ($seat >= 9) {
                $this->contribute($chat, $user, $topic, $seat);

                continue;
            }
            $speakers[] = $this->writer->member($chat, $user, $seat === 0);
        }

        foreach ($topic['chapters'] as $days => $lines) {
            $time = $days === 0
                ? $end->subMinutes((count($lines) - 1) * 3)
                : $end->subDays($days)->setTime(9 + ($days + $index) % 10, $days % 60);
            $this->writer->chapter($speakers, $lines, $time);
        }
    }

    private function contribute(Conversation $chat, User $user, array $topic, int $position): void
    {
        $member = $this->writer->member($chat, $user, false);
        [$body, $name, $note] = $topic['extra'][$position % count($topic['extra'])];
        // Place the newcomer just before the closing exchange. Keep the
        // existing preview, ordering and other members' read markers intact.
        $time = $chat->created_at->toImmutable()
            ->addDays(array_key_first($topic['chapters']) - 1)->addMinutes(($position * 7) % 720);
        $this->writer->chapter([$member], [
            [0, $body, 'file' => [$name.'.txt', $note]],
        ], $time);
    }

    /** @return iterable<User> */
    private function contacts(User $user, int $position): iterable
    {
        $others = $this->accounts()->whereKeyNot($user->getKey());
        $samples = (clone $others)->where('email', 'like', '%@example.test');
        $count = $samples->count();
        $peers = $count ? $samples : $others;
        $count = $count ?: $others->count();
        if (! $count) {
            return;
        }

        // Rotate the starting point, loading only as many users as we try.
        $offset = $position % $count;
        yield from (clone $peers)->offset($offset)->limit($count - $offset)->cursor();
        if ($offset) {
            yield from $peers->limit($offset)->cursor();
        }
    }

    /**
     * Give each arrival an exchange with a demo contact. Leave existing
     * conversations and first-contact requests in either direction alone.
     */
    private function personal(User $user, int $position, array $topics, CarbonImmutable $now): void
    {
        $panel = Wirechat::getPanel('chats');
        $topic = $topics[$position % count($topics)];
        $round = intdiv($position, count($topics));
        $lines = $topic['private'][$round % count($topic['private'])];
        // Rotate a given dialogue to the next contact on each pass through
        // the catalogue, even when its size is a multiple of the roster.
        $catalogue = count($topics) * count($topic['private']);
        $offset = $position % $catalogue + intdiv($position, $catalogue);
        foreach ($this->contacts($user, $offset) as $peer) {
            if (! $peer->canAccessWirechatPanel($panel) || ! $user->canSendMessageTo($peer) || ! $peer->canSendMessageTo($user)
                || Wirechat::messageRequestModel()->newQuery()->whereInvolvesPair($user, $peer)->exists()
                || Wirechat::conversationModel()->newQuery()->privateChats()
                    ->whereHas('participants', fn ($query) => $query->withoutGlobalScopes()->whereParticipantable($user))
                    ->whereHas('participants', fn ($query) => $query->withoutGlobalScopes()->whereParticipantable($peer))
                    ->exists()) {
                continue;
            }

            $end = $now->subMinutes(23 + ($position * 37) % 720);
            $start = $end->subDays(19 + $position % 11);
            $chat = $this->writer->conversation('private', $start, $end);
            $pair = [$this->writer->member($chat, $user, true), $this->writer->member($chat, $peer, true)];
            $this->writer->chapter($pair, array_slice($lines, 0, 4), $start);
            $this->writer->chapter($pair, array_slice($lines, 4), $end->subMinutes(6));

            return;
        }
    }
}
