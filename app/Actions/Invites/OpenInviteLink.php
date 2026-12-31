<?php

namespace Wirechat\Wirechat\Actions\Invites;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\ClientValues;

/**
 * A click on the card or the link of a group invite in a message: which group it
 * is, and whether the viewer is in it already. A member is sent to the chat, and
 * anybody else to the lobby with the token. The browser holds the address only
 * encrypted, so the raw invite never stands in an attribute of the page.
 */
class OpenInviteLink
{
    /** Invite cards opened a minute by one account. */
    private const int PER_MINUTE = 60;

    /**
     * Refuses with 404 where invites are off or the link names none of this panel,
     * and with 410 an invite that no longer works.
     *
     * @param  Closure(): void  $limit  counts this attempt, before anything is looked up
     * @param  Closure(string): ?string  $token  reads the token out of what the browser sent
     * @return array{token: string, conversation: Conversation, member: bool}
     */
    public function handle(?Panel $panel, Model|Authenticatable $viewer, string $link, Closure $limit, Closure $token): array
    {
        $limit();

        abort_if($panel === null || ! $panel->hasGroupInvitations(), 404);

        $found = $token($link);

        abort_if($found === null, 404);

        /** @var Invite|null $invite */
        $invite = Wirechat::inviteModelClass()::query()
            ->forPanel($panel->getId())
            ->where('token', $found)
            ->with('inviteable.conversation')
            ->first();

        abort_if($invite === null, 404);
        abort_unless($invite->isActive(), 410);

        $group = $invite->inviteable;

        abort_unless($group instanceof Group, 404);

        /** @var Conversation $conversation */
        $conversation = $group->conversation;

        return ['token' => $found, 'conversation' => $conversation, 'member' => $viewer->belongsToConversation($conversation)];
    }

    /** Refuses with 429 the attempt that is one too many. */
    public function countAttempt(Model|Authenticatable|null $viewer): void
    {
        $key = 'wirechat-open-chat:'.($viewer instanceof Model ? $viewer->getMorphClass() : '').':'.$viewer?->getAuthIdentifier();

        abort_if(RateLimiter::tooManyAttempts($key, self::PER_MINUTE), 429, __('wirechat::chat.messages.rate_limit'));

        RateLimiter::increment($key);
    }

    /**
     * Decrypts the link and takes an invite token out of a full address or a bare
     * token. Anything else is null, so that the caller refuses it without saying
     * what was wrong with it.
     */
    public function token(string $link): ?string
    {
        $link = ClientValues::read($link);

        if (! is_string($link)) {
            return null;
        }

        $link = trim($link);

        if ($link === '' || strlen($link) > 2048) {
            return null;
        }

        // Bare token form (no slashes / scheme). Match the route regex so we
        // never resolve tokens that the public invite route itself would 404.
        if (preg_match('~^[A-Za-z0-9]{16,64}$~', $link)) {
            return $link;
        }

        $path = parse_url($link, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        if (preg_match('~/invites/(?P<token>[A-Za-z0-9]{16,64})$~', $path, $matches)) {
            return $matches['token'];
        }

        return null;
    }
}
