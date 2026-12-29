<?php

namespace Wirechat\Wirechat\Actions\Chats;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Contracts\ConfirmsAccountPassword;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Support\Access;

/**
 * Opens a chat that stands behind the viewer's PIN, with the PIN or, where it was
 * forgotten, with the account password, which takes the PIN off.
 */
class UnlockChat
{
    /** Whose chat it is. The PIN closes it, so nothing of it is read here. */
    public function member(?Authenticatable $user, Conversation $conversation): Model
    {
        abort_unless($user instanceof Model, 401);
        abort_unless(Access::conversation($user, 'viewChat', $conversation)
            && $user->belongsToConversation($conversation), 403);

        return $user;
    }

    /**
     * @param  mixed  $pin  as the browser sent it
     * @return string|null Why the entry is refused, as the person reads it; null once the chat is open.
     */
    public function withPin(?Authenticatable $user, Conversation $conversation, #[\SensitiveParameter] mixed $pin): ?string
    {
        $user = $this->member($user, $conversation);
        $locks = app(ChatLocks::class);
        $lock = $locks->find($conversation->getKey(), $user);

        if ($lock === null) {
            return null;
        }

        $refusal = $locks->refusal($lock, $pin);

        if ($refusal === null) {
            $locks->unlock($lock);
        }

        return $refusal;
    }

    /**
     * @param  mixed  $password  as the browser sent it
     * @return string|null Why the password is refused; null once the chat is open.
     */
    public function withPassword(?Authenticatable $user, Conversation $conversation, #[\SensitiveParameter] mixed $password): ?string
    {
        $user = $this->member($user, $conversation);
        $refusal = app(ConfirmsAccountPassword::class)->refusal($user, is_string($password) ? $password : '');

        if ($refusal !== null) {
            return $refusal;
        }

        $locks = app(ChatLocks::class);
        $lock = $locks->find($conversation->getKey(), $user);

        if ($lock !== null) {
            $locks->remove($lock);
        }

        return null;
    }
}
