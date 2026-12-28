<?php

namespace App\Moderation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A sign-in attempt. Never the password.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $email
 * @property bool $succeeded
 * @property string|null $ip
 * @property string|null $device
 * @property Carbon $created_at
 */
class SignIn extends Model
{
    public const null UPDATED_AT = null;

    #[\Override]
    protected $guarded = [];

    #[\Override]
    protected $casts = ['succeeded' => 'boolean', 'device' => 'encrypted'];
}
