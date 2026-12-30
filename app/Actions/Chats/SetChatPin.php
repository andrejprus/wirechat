<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;

/**
 * Sets, changes and removes the viewer's own PIN on one chat. Each asks again
 * what opening the PIN window asks.
 *
 * `$refuse` says on a field of that window why an entry is refused: `pin` for the
 * new PIN, `current` and `remove` for the one in force.
 */
class SetChatPin
{
    /** What the PIN window asks of whoever opens it, and again with every request. */
    public function authorize(Panel $panel, ?Authenticatable $user, Conversation $conversation): Model
    {
        abort_unless($user instanceof Model, 401);
        abort_unless(Access::conversation($user, 'viewChat', $conversation) && $user->belongsToConversation($conversation),
            403, __('wirechat::errors.resource_forbidden'));
        abort_unless($panel->hasChatLocks() || app(ChatLocks::class)->has($conversation->getKey(), $user), 404);

        return $user;
    }

    /**
     * @param  mixed  $pin  as the browser sent it
     * @param  mixed  $repeat  the same once more
     * @param  Closure(string, string): mixed  $refuse
     * @return bool Whether the PIN was set. A chat that has one keeps it.
     */
    public function set(
        Panel $panel,
        ?Authenticatable $user,
        Conversation $conversation,
        #[\SensitiveParameter] mixed $pin,
        #[\SensitiveParameter] mixed $repeat,
        Closure $refuse,
    ): bool {
        $user = $this->authorize($panel, $user, $conversation);
        $locks = app(ChatLocks::class);
        abort_unless($panel->hasChatLocks() && $locks->ready(), 404);
        $participant = $conversation->participant($user) ?? abort(403);

        if ($locks->has($conversation->getKey(), $user) || ! $this->acceptable($pin, $repeat, $refuse)) {
            return false;
        }

        $locks->set($participant, $pin);
        $this->keepOpen($locks, $conversation, $user);

        return true;
    }

    /**
     * @param  mixed  $current  the PIN in force, as the browser sent it
     * @param  Closure(string, string): mixed  $refuse
     */
    public function change(
        Panel $panel,
        ?Authenticatable $user,
        Conversation $conversation,
        #[\SensitiveParameter] mixed $current,
        #[\SensitiveParameter] mixed $pin,
        #[\SensitiveParameter] mixed $repeat,
        Closure $refuse,
    ): bool {
        $user = $this->authorize($panel, $user, $conversation);
        $locks = app(ChatLocks::class);
        $lock = $locks->find($conversation->getKey(), $user) ?? abort(404);

        // The new one first, so that a mistyped one counts no wrong entry.
        if (! $this->acceptable($pin, $repeat, $refuse)) {
            return false;
        }

        $refusal = $locks->refusal($lock, $current);

        if ($refusal !== null) {
            $refuse('current', $refusal);

            return false;
        }

        $locks->change($lock, $pin);
        $this->keepOpen($locks, $conversation, $user);

        return true;
    }

    /**
     * @param  mixed  $current  the PIN in force, as the browser sent it
     * @param  Closure(string, string): mixed  $refuse
     */
    public function remove(
        Panel $panel,
        ?Authenticatable $user,
        Conversation $conversation,
        #[\SensitiveParameter] mixed $current,
        Closure $refuse,
    ): bool {
        $user = $this->authorize($panel, $user, $conversation);
        $locks = app(ChatLocks::class);
        $lock = $locks->find($conversation->getKey(), $user) ?? abort(404);
        $refusal = $locks->refusal($lock, $current);

        if ($refusal !== null) {
            $refuse('remove', $refusal);

            return false;
        }

        $locks->remove($lock);

        return true;
    }

    /**
     * @param  Closure(string, string): mixed  $refuse
     *
     * @phpstan-assert-if-true string $pin
     */
    private function acceptable(#[\SensitiveParameter] mixed $pin, #[\SensitiveParameter] mixed $repeat, Closure $refuse): bool
    {
        if (! app(ChatLocks::class)->isPin($pin)) {
            $refuse('pin', __('wirechat::chat_lock.digits'));

            return false;
        }

        if ($pin !== $repeat) {
            $refuse('pin', __('wirechat::chat_lock.mismatch'));

            return false;
        }

        return true;
    }

    /** Whoever has just chosen the PIN is not asked for it at once. */
    private function keepOpen(ChatLocks $locks, Conversation $conversation, Model $user): void
    {
        $lock = $locks->find($conversation->getKey(), $user);

        if ($lock !== null) {
            $locks->unlock($lock);
        }
    }
}
