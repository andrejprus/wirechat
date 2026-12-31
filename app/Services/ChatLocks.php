<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * The PIN a member sets on one of their chats. It concerns that member only.
 *
 * A chat with a PIN is closed until the PIN is entered in this session, and closes
 * again after a time without use. Wherever there is no session, such as a queued
 * job, it is closed. What leaves for notifications, lists and the search of all
 * chats asks only whether there is a PIN.
 */
class ChatLocks
{
    public const int IDLE_SECONDS = 300;

    public const string PIN_PATTERN = '/\A[0-9]{4,8}\z/';

    /** Wrong entries allowed before each further one has to wait. */
    private const int FREE_ATTEMPTS = 4;

    private const array DELAYS = [30, 60, 300, 900, 3600];

    private bool $ready = false;

    /** @var array<string, array<string, object>> the locks of one member by conversation */
    private array $locks = [];

    public function ready(): bool
    {
        return $this->ready = $this->ready || Schema::hasTable($this->table());
    }

    public function table(): string
    {
        return Wirechat::formatTableName('chat_locks');
    }

    /** @return list<int|string> the chats this member set a PIN on */
    public function lockedConversations(Model $user): array
    {
        return array_column($this->of($user), 'conversation_id');
    }

    public function has(mixed $conversationId, Model|Authenticatable|null $user): bool
    {
        return $this->find($conversationId, $user) !== null;
    }

    /** Whether nothing of the chat may be shown to this member in this session. */
    public function isClosed(mixed $conversationId, Model|Authenticatable|null $user): bool
    {
        $lock = $this->find($conversationId, $user);

        return $lock !== null && ! $this->isUnlocked($lock);
    }

    public function find(mixed $conversationId, Model|Authenticatable|null $user): ?object
    {
        return ! $user instanceof Model || $conversationId === null ? null : ($this->of($user)[(string) $conversationId] ?? null);
    }

    public function set(Participant $participant, string $pin): void
    {
        $this->query()->insert([
            'participant_id' => $participant->getKey(),
            'pin_hash' => Hash::make($pin),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->locks = [];

        // The member's other pages may hold the chat's messages from before the PIN.
        app(LiveUpdates::class)->participant(
            $participant,
            (string) $participant->getAttribute('participantable_type'),
            $participant->getAttribute('participantable_id'),
            $participant->getAttribute('conversation_id'),
            'lock',
        );
    }

    /** The new version ends every earlier unlock, in this and in other sessions. */
    public function change(object $lock, string $pin): void
    {
        $this->query()->where('id', $lock->id)->update([
            'pin_hash' => Hash::make($pin), 'version' => $lock->version + 1,
            'failed_attempts' => 0, 'locked_until' => null, 'updated_at' => now(),
        ]);
        $this->locks = [];
    }

    public function remove(object $lock): void
    {
        $this->lock($lock);
        $this->query()->where('id', $lock->id)->delete();
        $this->locks = [];
    }

    /**
     * Checks a PIN, counting the entry before it is compared, so that entries
     * sent at once cannot share one count.
     *
     * @return array{ok: bool, wait: int} seconds until another entry is accepted
     */
    public function attempt(object $lock, string $pin): array
    {
        $state = WriteTransaction::run(Wirechat::participantModel(), function () use ($lock): array {
            $row = $this->query()->where('id', $lock->id)->first();

            if ($row === null) {
                return ['hash' => null, 'wait' => 0];
            }

            $until = $row->locked_until === null ? null : Carbon::parse($row->locked_until);

            if ($until !== null && $until->isFuture()) {
                return ['hash' => null, 'wait' => (int) ceil(now()->diffInSeconds($until))];
            }

            $count = $row->failed_attempts + 1;
            $wait = $count > self::FREE_ATTEMPTS ? self::DELAYS[min($count - self::FREE_ATTEMPTS, count(self::DELAYS)) - 1] : 0;
            $this->query()->where('id', $lock->id)->update([
                'failed_attempts' => $count,
                'locked_until' => $wait > 0 ? now()->addSeconds($wait) : null,
            ]);

            return ['hash' => $row->pin_hash, 'wait' => $wait];
        });

        if ($state['hash'] === null || ! Hash::check($pin, $state['hash'])) {
            return ['ok' => false, 'wait' => $state['wait']];
        }

        $this->query()->where('id', $lock->id)->update(['failed_attempts' => 0, 'locked_until' => null]);

        return ['ok' => true, 'wait' => 0];
    }

    /** @phpstan-assert-if-true string $pin */
    public function isPin(#[\SensitiveParameter] mixed $pin): bool
    {
        return is_string($pin) && preg_match(self::PIN_PATTERN, $pin) === 1;
    }

    /**
     * Why an entry does not open the lock, as the person reads it; null where it
     * does. A wrong PIN is counted, what cannot be a PIN is not.
     */
    public function refusal(object $lock, #[\SensitiveParameter] mixed $pin): ?string
    {
        if (! $this->isPin($pin)) {
            return __('wirechat::chat_lock.digits');
        }

        ['ok' => $ok, 'wait' => $wait] = $this->attempt($lock, $pin);

        if ($ok) {
            return null;
        }

        return $wait > 0 ? __('wirechat::chat_lock.wait', ['seconds' => $wait]) : __('wirechat::chat_lock.wrong');
    }

    public function unlock(object $lock): void
    {
        if (($key = $this->key($lock)) !== null) {
            Cache::put($key, true, self::IDLE_SECONDS);
        }
    }

    public function lock(object $lock): void
    {
        if (($key = $this->key($lock)) !== null) {
            Cache::forget($key);
        }
    }

    /** The member is using the page: an open chat stays open. A closed one stays closed. */
    public function touch(mixed $conversationId, Model|Authenticatable|null $user): void
    {
        $lock = $this->find($conversationId, $user);

        if ($lock !== null && $this->isUnlocked($lock)) {
            $this->unlock($lock);
        }
    }

    private function isUnlocked(object $lock): bool
    {
        $key = $this->key($lock);

        return $key !== null && Cache::get($key) === true;
    }

    private function key(object $lock): ?string
    {
        $request = request();

        return $request->hasSession()
            ? 'wirechat:chat-unlock:'.hash('sha256', $request->session()->getId()).':'.$lock->id.':'.$lock->version
            : null;
    }

    /** @return array<string, object> */
    private function of(Model $user): array
    {
        if (! $this->ready()) {
            return [];
        }

        $table = $this->table();
        $participants = Wirechat::participantModelTable();

        return $this->locks[$user->getMorphClass().':'.$user->getKey()] ??= $this->query()
            ->join($participants, $participants.'.id', '=', $table.'.participant_id')
            ->where($participants.'.participantable_type', $user->getMorphClass())
            ->where($participants.'.participantable_id', (string) $user->getKey())
            ->get([$table.'.id', $table.'.version', $participants.'.conversation_id'])
            ->keyBy('conversation_id')->all();
    }

    private function query(): Builder
    {
        return Wirechat::participantModel()->getConnection()->table($this->table());
    }
}
