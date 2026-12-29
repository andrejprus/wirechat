<?php

namespace Wirechat\Wirechat\Actions\SecretChats;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Services\SecretChats;

/**
 * Keeps a person's public keys and encrypted key backup. The caller validates them
 * and rate limits.
 */
class StoreIdentity
{
    /** @param  bool  $reset  Replaces an identity the person has; without it that is a 409. */
    public function handle(
        Model $user,
        string $signPublic,
        string $recoveryPublic,
        string $recoverySignature,
        #[\SensitiveParameter] string $backup,
        string $salt,
        string $iv,
        bool $reset = false,
    ): void {
        $secrets = app(SecretChats::class);
        $owner = $secrets->ref($user);

        DB::transaction(function () use ($secrets, $owner, $signPublic, $recoveryPublic, $recoverySignature, $backup, $salt, $iv, $reset): void {
            $exists = $secrets->query('identities')->where('owner', $owner)->exists();
            abort_if($exists && ! $reset, 409);

            // A new identity: nothing wrapped for the old one opens again.
            if ($exists) {
                $recipients = ['recovery:'.$owner];

                foreach ($secrets->query('devices')->where('owner', $owner)->pluck('uuid') as $uuid) {
                    $recipients[] = 'device:'.$uuid;
                }

                $secrets->query('keys')->whereIn('recipient', $recipients)->delete();
                $secrets->query('devices')->where('owner', $owner)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }

            $secrets->query('identities')->updateOrInsert(['owner' => $owner], [
                'sign_public' => $signPublic, 'recovery_public' => $recoveryPublic,
                'recovery_signature' => $recoverySignature, 'backup' => $backup,
                'backup_salt' => $salt, 'backup_iv' => $iv, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }
}
