<?php

namespace Wirechat\Wirechat\Actions\SecretChats;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Wirechat\Wirechat\Services\SecretChats;

/**
 * Keeps the public keys of one of a person's browsers: 409 without an identity or
 * under a taken uuid, 422 with too many. The caller validates them and rate limits.
 */
class StoreDevice
{
    public function handle(Model $user, string $uuid, string $ecdhPublic, string $signPublic, string $certificate): void
    {
        $secrets = app(SecretChats::class);
        $owner = $secrets->ref($user);
        abort_unless($secrets->query('identities')->where('owner', $owner)->exists(), 409);
        $secrets->sweep([$user]);
        abort_if($secrets->query('devices')->where('owner', $owner)->whereNull('revoked_at')->count() >= SecretChats::MAX_DEVICES, 422);

        try {
            $secrets->query('devices')->insert([
                'owner' => $owner, 'uuid' => $uuid, 'ecdh_public' => $ecdhPublic, 'sign_public' => $signPublic,
                'certificate' => $certificate, 'trusted_device_id' => $secrets->currentDevice($user),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            abort(409);
        }
    }
}
