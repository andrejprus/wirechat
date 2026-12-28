<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;

use function Illuminate\Support\defer;

/**
 * What the owner of an account is shown about a sign-in from a new device, and their answer.
 * Without its tables nothing here does anything.
 */
final class SignInAlerts
{
    /** How long an unanswered alert is shown, and a browser from before the devices is expected back. */
    private const int DAYS = 30;

    private const int BASELINE_DAYS = 90;

    /** Session key: alerts put aside by a device that could not answer them. */
    public const string HIDDEN = 'sign_in_alerts.hidden';

    private bool $available = false;

    public function __construct(private readonly TrustedDevices $devices) {}

    public function available(): bool
    {
        return $this->available = $this->available || (Schema::hasTable('sign_in_alerts') && $this->devices->available());
    }

    /** Whether the account used such a browser before devices were noted. Answers yes only once. */
    public function claim(User $user, ?string $agent): bool
    {
        $label = TrustedDevices::label($agent);

        if ($label === null || ! $this->available()) {
            return false;
        }

        $ids = DB::table('sign_in_baseline')->where('user_id', $user->getKey())
            ->where('created_at', '>=', now()->subDays(self::BASELINE_DAYS))->get()
            ->filter(fn (object $row): bool => $this->clear($row->label) === $label)->pluck('id');

        return $ids->isNotEmpty() && DB::table('sign_in_baseline')->whereIn('id', $ids)->delete() > 0;
    }

    /** After a new password no browser is taken for one the account had before. */
    public function forgetBaseline(User $user): void
    {
        if ($this->available()) {
            DB::table('sign_in_baseline')->where('user_id', $user->getKey())->delete();
        }
    }

    public function record(User $user, int $device, Request $request): void
    {
        if ($this->available()) {
            DB::table('sign_in_alerts')->insert([
                'user_id' => $user->getKey(), 'device_id' => $device,
                'agent' => Crypt::encryptString(Str::limit((string) $request->userAgent(), 250, '')),
                'ip' => $request->ip() === null ? null : Crypt::encryptString($request->ip()),
                'created_at' => now(),
            ]);
            $this->changed($user);
        }
    }

    /** Tells the open pages of the account to look again. Broadcasting that is down changes nothing else. */
    public function changed(User $user): void
    {
        // After the response: a server that hangs never holds up a sign-in.
        defer(static fn () => rescue(static function () use ($user): void {
            $panel = Wirechat::getDefaultPanel();

            if ($panel?->hasLiveUpdates()) {
                SignInAlertsChanged::dispatch($panel->getId().'.participant.'.MorphClassResolver::encode($user->getMorphClass()).'.'.$user->getKey());
            }
        }))->always();
    }

    /**
     * Unanswered sign-ins of other devices than the one asking.
     *
     * @return list<array{id: int, label: ?string, ip: ?string, at: string}>
     */
    public function pending(User $user, ?int $current): array
    {
        if (! $this->available()) {
            return [];
        }

        return $this->unanswered($user)->when($current !== null, static fn (Builder $query) => $query->where('device_id', '!=', $current))
            ->latest('id')->limit(100)->get()
            ->map(fn (object $alert): array => [
                'id' => (int) $alert->id,
                'label' => TrustedDevices::label($this->clear($alert->agent)),
                'ip' => $this->clear($alert->ip),
                'at' => (string) $alert->created_at,
            ])->all();
    }

    /** A device that is itself waiting for an answer cannot vouch for another one. */
    public function mayConfirm(User $user, ?int $current): bool
    {
        return $current !== null && $this->available() && ! $this->unanswered($user)->where('device_id', $current)->exists();
    }

    public function confirm(User $user, int $id, ?int $current): bool
    {
        $confirmed = $this->mayConfirm($user, $current)
            && $this->unanswered($user)->where('id', $id)->where('device_id', '!=', $current)
                ->update(['answer' => 'mine', 'closed_at' => now()]) === 1;

        if ($confirmed) {
            $this->changed($user);
        }

        return $confirmed;
    }

    /** Signs that device out. The alert stays until the password is changed or it is closed. */
    public function reject(User $user, int $id, ?int $current): bool
    {
        if ($current === null || ! $this->available()) {
            return false;
        }

        $alert = $this->unanswered($user)->where('id', $id)->where('device_id', '!=', $current)->first();

        if ($alert === null) {
            return false;
        }

        $this->devices->revoke($user, (int) $alert->device_id);
        $this->of($user)->where('id', $alert->id)->update(['answer' => 'not_me']);
        $this->changed($user);

        return true;
    }

    /** Whether a device was rejected and the password not changed since. */
    public function passwordDue(User $user): bool
    {
        return $this->available() && $this->of($user)->where('answer', 'not_me')->whereNull('closed_at')->exists();
    }

    public function closeRejected(User $user): void
    {
        if ($this->available()
            && $this->of($user)->where('answer', 'not_me')->whereNull('closed_at')->update(['closed_at' => now()]) > 0) {
            $this->changed($user);
        }
    }

    private function of(User $user): Builder
    {
        return DB::table('sign_in_alerts')->where('user_id', $user->getKey());
    }

    /** Only of devices the account still has: one ended elsewhere needs no answer. */
    private function unanswered(User $user): Builder
    {
        return $this->of($user)->whereNull('answer')->where('created_at', '>=', now()->subDays(self::DAYS))
            ->whereIn('device_id', DB::table('trusted_devices')->select('id')->where('user_id', $user->getKey()));
    }

    private function clear(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
}
