<?php

namespace App\Moderation;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Casts\Json;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Lang;
use LogicException;

/**
 * One action of an administrator. Written once: it cannot be changed or removed.
 *
 * @property int $id
 * @property int|null $actor_id
 * @property string $actor_label
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string|null $subject_label
 * @property string|null $reason_code
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property string|null $ip
 * @property string|null $device
 * @property string|null $role
 * @property string $result
 * @property Carbon $created_at
 */
class JournalEntry extends Model
{
    public const null UPDATED_AT = null;

    #[\Override]
    protected $table = 'admin_journal';

    #[\Override]
    protected $guarded = [];

    /** The keys of "after" that copy text the application stores encrypted. */
    private const array PRIVATE_KEYS = ['why', 'comment'];

    #[\Override]
    protected $casts = ['before' => 'array'];

    /**
     * Stored as JSON with the private texts encrypted and the rest readable, so it
     * can still be searched. Older entries hold these texts in the clear.
     *
     * @return Attribute<array<string, mixed>|null, array<string, mixed>|null>
     */
    protected function after(): Attribute
    {
        return Attribute::make(
            get: static function (?string $stored): ?array {
                $values = $stored === null ? null : Json::decode($stored);

                foreach (self::PRIVATE_KEYS as $key) {
                    if (is_string($values[$key] ?? null)) {
                        try {
                            $values[$key] = Crypt::decryptString($values[$key]);
                        } catch (DecryptException) {
                            // Written before these texts were encrypted.
                        }
                    }
                }

                return $values;
            },
            set: static function (?array $values): ?string {
                foreach (self::PRIVATE_KEYS as $key) {
                    if (is_string($values[$key] ?? null)) {
                        $values[$key] = Crypt::encryptString($values[$key]);
                    }
                }

                return $values === null ? null : Json::encode($values);
            },
        );
    }

    /** The name of an action in the viewer's language. */
    public static function label(string $action): string
    {
        return Lang::has('account::journal.actions.'.$action)
            ? __('account::journal.actions.'.$action)
            : __('account::moderation.actions.'.$action);
    }

    #[\Override]
    protected static function booted(): void
    {
        static::updating(static fn () => throw new LogicException('The journal cannot be changed.'));
        static::deleting(static fn () => throw new LogicException('The journal cannot be changed.'));
    }
}
