<?php

namespace Wirechat\Wirechat\Actions\SecretChats;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Stores the next version of a chat's key, wrapped for everybody who must have it.
 * The caller authorizes the reader, validates the shape and rate limits.
 */
class StoreKeyEpoch
{
    /**
     * @param  Model|null  $peer  The other side of the user's chat, or null for a group.
     * @param  string  $device  The uuid of the browser that made the key.
     * @param  array<array{recipient: string, ephemeral: string, iv: string, wrapped: string, signature: string}>  $wraps
     * @param  array<string>|null  $members  A group's members as the browser saw them.
     */
    public function handle(
        Conversation $chat,
        Model $user,
        ?Model $peer,
        int $version,
        string $device,
        #[\SensitiveParameter] array $wraps,
        ?array $members = null,
        ?string $commitment = null,
        ?string $signature = null,
    ): void {
        $secrets = app(SecretChats::class);
        $group = $peer === null;

        try {
            // Members, browsers and the version are read under the write lock the insert holds.
            WriteTransaction::run($chat, function () use ($secrets, $chat, $user, $peer, $group, $version, $device, $wraps, $members, $commitment, $signature): void {
                abort_unless($user->belongsToConversation($chat) && $secrets->canSend($chat, $user, $peer), 403);
                $people = $secrets->people($chat, $user, $peer);
                $secrets->sweep($people);
                $owners = $secrets->refs($people);
                $me = $secrets->ref($user);
                // In a group whoever has not set up yet is left out until they have.
                abort_unless($group || $secrets->query('identities')->whereIn('owner', $owners)->count() === 2, 409);
                abort_unless($secrets->query('devices')->where('owner', $me)->where('uuid', $device)->whereNull('revoked_at')->exists(), 403);
                abort_unless($version === $secrets->version($chat->getKey()) + 1, 409);
                $named = array_column($wraps, 'recipient');
                sort($named, SORT_STRING);
                abort_unless($named === $secrets->recipients($owners), 409);

                $listed = null;

                if ($group) {
                    $listed = array_values($members ?? []);
                    sort($listed, SORT_STRING);
                    abort_unless($listed === $owners, 409);
                }

                $secrets->query('epochs')->insert([
                    'conversation_id' => $chat->getKey(), 'version' => $version, 'recipients' => json_encode($named),
                    'signer' => $me, 'signer_device' => $device, 'members' => $listed === null ? null : json_encode($listed),
                    'commitment' => $commitment, 'signature' => $signature, 'created_at' => now(),
                ]);
                $secrets->query('keys')->insert(array_map(static fn (array $wrap): array => [
                    'conversation_id' => $chat->getKey(), 'version' => $version, 'recipient' => $wrap['recipient'],
                    'signer' => $me, 'signer_device' => $device, 'ephemeral' => $wrap['ephemeral'],
                    'iv' => $wrap['iv'], 'wrapped' => $wrap['wrapped'], 'signature' => $wrap['signature'], 'created_at' => now(),
                ], $wraps));
            });
        } catch (UniqueConstraintViolationException) {
            abort(409);
        }
    }
}
