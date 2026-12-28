<?php

declare(strict_types=1);

namespace App\Auth;

use App\Admin\Device;
use App\Admin\SessionRegistry;
use App\Models\User;
use App\Moderation\RecipientLocale;
use App\Moderation\ViewerZone;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

/**
 * The devices of an account. Each has its own remember credential in the usual recaller cookie,
 * so ending one device leaves the others signed in. Without its table nothing here does anything.
 */
final class TrustedDevices
{
    private const string CREDENTIAL = 'device.';

    private const int MINUTES = 576000;

    private bool $available = false;

    public function available(): bool
    {
        return $this->available = $this->available
            || (Schema::hasTable('trusted_devices') && Schema::hasColumn('user_sessions', 'device_id'));
    }

    /** The device this session belongs to. */
    public function current(Request $request, User $user): ?int
    {
        // The session store itself: a Livewire request object may not carry it.
        $id = session()->get($this->key($user));

        return is_int($id) ? $id : null;
    }

    public function exists(User $user, int $id): bool
    {
        return $this->of($user)->where('id', $id)->exists();
    }

    /** Whether this browser has signed in to the account before. */
    public function knows(Request $request, User $user): bool
    {
        return $this->available() && $this->recognised($request, $user) !== null;
    }

    public static function isDeviceCredential(string $token): bool
    {
        return str_starts_with($token, self::CREDENTIAL);
    }

    /** The device a remember cookie names, if its credential still holds. */
    public function byCredential(User $user, #[\SensitiveParameter] string $token): ?int
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3 || ! ctype_digit($parts[1])) {
            return null;
        }

        $device = $this->of($user)->where('id', (int) $parts[1])->where('remember', true)->first();

        return $device !== null && ! self::expired($device) && $device->epoch === $this->epoch($user) && hash_equals($this->secret('remember', $device), $parts[2])
            ? (int) $device->id : null;
    }

    /** A sign-in, by password or by remember cookie. */
    public function signedIn(Request $request, User $user, bool $remember, bool $recalled): void
    {
        if ($recalled) {
            $known = $request->attributes->get('trusted_device');

            // A cookie from before the devices: the same one is noted and given its own credential.
            $known === null ? $this->adopt($request, $user) : $request->session()->put($this->key($user), $known);
        } else {
            $device = $this->recognised($request, $user);
            $new = $device === null;
            $device ??= $this->create($request, $user, Str::random(40));
            $request->session()->put($this->key($user), (int) $device->id);
            $this->identify($user, $device);
            // The password was just given: both limits count from now.
            $this->of($user)->where('id', $device->id)->update(['signed_in_at' => now(), 'last_seen_at' => now()]);

            if (! $remember) {
                $this->of($user)->where('id', $device->id)->update(['remember' => false, 'nonce' => Str::random(40)]);
            }

            if ($new && ! $user->wasRecentlyCreated && $user->hasVerifiedEmail()) {
                // Asked first: it also spends the remembered browser.
                $expected = rescue(static fn (): bool => app(SignInAlerts::class)->claim($user, $request->userAgent()), false);

                // Staff hear of every new device: a browser's name is easy to copy.
                if (! $expected || $user->isStaff()) {
                    $this->announce($request, $user);
                    // A busy database must not turn a sign-in into an error.
                    rescue(static fn () => app(SignInAlerts::class)->record($user, (int) $device->id, $request));
                }
            }
        }

        $id = $this->current($request, $user);

        if ($remember && $id !== null) {
            $this->grant($user, $id);
        }

        $this->rewriteSessionRow($request);
    }

    /**
     * Notes the device of a session that has none yet: one from before the devices, or one that
     * a remember cookie of that time opened. Nothing is announced.
     */
    public function adopt(Request $request, User $user): void
    {
        $legacy = $this->legacyToken($request, $user);
        $origin = hash('sha256', implode('|', $legacy === null
            ? ['session', $user->getKey(), $request->session()->getId()]
            : ['legacy', $user->getKey(), $legacy, $request->userAgent(), $request->ip()]));

        $device = $this->recognised($request, $user) ?? $this->create($request, $user, $origin);
        $request->session()->put($this->key($user), (int) $device->id);
        $this->identify($user, $device);
        $this->rewriteSessionRow($request);
        // Noted now, so it is no longer expected.
        rescue(static fn () => app(SignInAlerts::class)->claim($user, $request->userAgent()));
    }

    /**
     * Gives a browser that still carries the account-wide cookie one of its own. The same
     * credential every time, so a lost Set-Cookie does no harm.
     */
    public function upgrade(Request $request, User $user, int $id): void
    {
        if ($this->legacyToken($request, $user) !== null) {
            $this->grant($user, $id);
        }
    }

    public function touch(Request $request, User $user, int $id): void
    {
        // The Android app's background service asks and reconnects by itself: that is not someone
        // using the phone. A web view says what it fetches, and Livewire names its own requests.
        $background = str_contains((string) $request->userAgent(), 'WirechatApp/')
            && ! $request->headers->has('Sec-Fetch-Mode') && ! $request->headers->has('X-Livewire');

        if (! $background && Cache::add('device-seen:'.$id, true, 300)) {
            $this->of($user)->where('id', $id)->update([
                'last_seen_at' => now(),
                'ip' => $request->ip() === null ? null : Crypt::encryptString($request->ip()),
                'agent' => Crypt::encryptString(Str::limit((string) $request->userAgent(), 250, '')),
            ]);
        }
    }

    /** Whether a device has been idle, or signed in, for longer than allowed. */
    public function hasExpired(User $user, int $id): bool
    {
        $device = $this->of($user)->where('id', $id)->first();

        return $device !== null && self::expired($device);
    }

    /** Signs out every remembered device past a limit, with its sessions and sockets. */
    public function revokeExpired(): int
    {
        $revoked = 0;

        // Only the remembered ones can still get in. The rest ended with their sessions, and
        // stay known so that the same browser is not announced as a new one.
        foreach (DB::table('trusted_devices')->where('remember', true)->get() as $device) {
            $user = self::expired($device) ? User::query()->find($device->user_id) : null;

            if ($user !== null && $this->revoke($user, (int) $device->id)) {
                $revoked++;
            }
        }

        return $revoked;
    }

    private static function expired(object $device): bool
    {
        $idle = (int) config('security.device_idle_days');
        $max = (int) config('security.device_max_days');

        return ($idle > 0 && $device->last_seen_at < now()->subDays($idle)->toDateTimeString())
            || ($max > 0 && ($device->signed_in_at ?? $device->created_at) < now()->subDays($max)->toDateTimeString());
    }

    /** Signing out: the device stays known, but nothing of it can sign back in. */
    public function signedOut(Request $request, User $user): void
    {
        $id = $this->current($request, $user);

        if ($id === null) {
            return;
        }

        app(SessionRegistry::class)->drop($user, static fn ($query) => $query->where('device_id', $id));
        $this->of($user)->where('id', $id)->update(['remember' => false, 'nonce' => Str::random(40)]);
    }

    /** Ends one device of this account: its sessions, sockets and remember credential. */
    public function revoke(User $user, int $id): bool
    {
        if (! $this->exists($user, $id)) {
            return false;
        }

        app(SessionRegistry::class)->drop($user, static fn ($query) => $query->where('device_id', $id));
        $this->of($user)->where('id', $id)->delete();
        // A copy of the account-wide cookie from before the devices must not bring it back.
        $this->rotate($user);
        // An alert about this device needs no answer any more.
        app(SignInAlerts::class)->changed($user);

        return true;
    }

    /** Every session and device except the one asking. */
    public function revokeOthers(Request $request, User $user): void
    {
        $current = $this->current($request, $user);
        $token = hash('sha256', session()->getId());

        app(SessionRegistry::class)->drop($user, static fn ($query) => $query->where('token', '!=', $token));
        $this->of($user)->when($current !== null, static fn ($query) => $query->where('id', '!=', $current))->delete();
        $this->rotate($user);
        app(SignInAlerts::class)->changed($user);
    }

    public function forget(User $user): void
    {
        if ($this->available()) {
            $this->of($user)->delete();
        }
    }

    /** A new account-wide token. Devices keep their credential; cookies without a device end. */
    public function rotate(User $user): void
    {
        // From the database: the caller's instance may be older than the last sign-in.
        $before = hash('sha256', (string) $user->newQuery()->whereKey($user->getKey())->value($user->getRememberTokenName()));
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if ($this->available()) {
            $this->of($user)->where('epoch', $before)->update(['epoch' => $this->epoch($user)]);
        }
    }

    /** After a password change the cookie of this device carries the new password's digest. */
    public function refresh(Request $request, User $user): void
    {
        $id = $this->current($request, $user);

        if ($id !== null && $request->cookies->has(Auth::guard('web')->getRecallerName())
            && $this->of($user)->where('id', $id)->where('remember', true)->exists()) {
            $this->grant($user, $id);
        }
    }

    public function rename(User $user, int $id, string $name): bool
    {
        return $this->of($user)->where('id', $id)->update(['name' => $name === '' ? null : Crypt::encryptString($name)]) === 1;
    }

    /**
     * The devices that are signed in or can sign in without the password, and the sessions
     * that no device was noted for yet.
     *
     * @return list<array{key: string, id: int, device: bool, name: ?string, label: ?string, ip: ?string, seen: string, current: bool, remembered: bool}>
     */
    public function list(Request $request, User $user): array
    {
        $current = $this->current($request, $user);
        $sessions = DB::table('user_sessions')->where('user_id', $user->getKey())->get();
        $since = now()->subMinutes((int) config('session.lifetime'))->toDateTimeString();
        $live = $sessions->where('last_seen_at', '>=', $since);
        $epoch = $this->epoch($user);
        $list = [];

        foreach ($this->of($user)->orderByDesc('last_seen_at')->get() as $device) {
            $remembered = (bool) $device->remember && $device->epoch === $epoch;
            $mine = (int) $device->id === $current;

            if ($mine || $remembered || $live->contains('device_id', $device->id)) {
                $list[] = [
                    'key' => 'd'.$device->id, 'id' => (int) $device->id, 'device' => true,
                    'name' => $this->clear($device->name), 'label' => self::label($this->clear($device->agent)),
                    'ip' => $this->clear($device->ip), 'seen' => (string) $device->last_seen_at,
                    'current' => $mine, 'remembered' => $remembered,
                ];
            }
        }

        $token = hash('sha256', session()->getId());

        foreach ($live->whereNull('device_id')->where('token', '!=', $token) as $session) {
            $list[] = [
                'key' => 's'.$session->id, 'id' => (int) $session->id, 'device' => false,
                'name' => null, 'label' => self::label($this->clear($session->device)),
                'ip' => $this->clear($session->ip), 'seen' => (string) $session->last_seen_at,
                'current' => false, 'remembered' => false,
            ];
        }

        usort($list, static fn (array $a, array $b): int => [$b['current'], $b['seen']] <=> [$a['current'], $a['seen']]);

        return $list;
    }

    /** "Firefox · Windows", or nothing: the raw user agent is the visitor's text and is not repeated. */
    public static function label(?string $agent): ?string
    {
        $label = Device::describe($agent);

        return $label === null || $label === mb_substr((string) $agent, 0, 80) ? null : $label;
    }

    private function of(User $user): Builder
    {
        return DB::table('trusted_devices')->where('user_id', $user->getKey());
    }

    private function key(User $user): string
    {
        return 'trusted_device.'.$user->getKey();
    }

    private function epoch(User $user): string
    {
        return hash('sha256', (string) $user->getRememberToken());
    }

    private function secret(string $purpose, object $device): string
    {
        return hash_hmac('sha256', $purpose.'|'.$device->id.'|'.$device->nonce, (string) config('app.key'));
    }

    /** The account-wide token in this request's cookie, if it still signs in. */
    private function legacyToken(Request $request, User $user): ?string
    {
        $cookie = $request->cookies->get(Auth::guard('web')->getRecallerName());

        if (! is_string($cookie)) {
            return null;
        }

        [$id, $token] = array_pad(explode('|', $cookie), 2, '');

        return $id === (string) $user->getKey() && $token !== '' && hash_equals((string) $user->getRememberToken(), $token)
            ? $token : null;
    }

    /** The recognition cookie spares a known browser a new entry. It never signs anyone in. */
    private function recognised(Request $request, User $user): ?object
    {
        $cookie = $request->cookies->get('wc_device_'.$user->getKey());
        [$id, $secret] = array_pad(explode('.', is_string($cookie) ? $cookie : ''), 2, '');

        if (! ctype_digit($id)) {
            return null;
        }

        $device = $this->of($user)->where('id', (int) $id)->first();

        return $device !== null && hash_equals(hash_hmac('sha256', 'known|'.$device->id.'|'.$device->origin, (string) config('app.key')), $secret)
            ? $device : null;
    }

    private function identify(User $user, object $device): void
    {
        Cookie::queue(Cookie::make(
            'wc_device_'.$user->getKey(),
            $device->id.'.'.hash_hmac('sha256', 'known|'.$device->id.'|'.$device->origin, (string) config('app.key')),
            self::MINUTES,
        ));
    }

    private function create(Request $request, User $user, string $origin): object
    {
        $origin = strlen($origin) === 64 ? $origin : hash('sha256', $origin);
        $now = now();

        DB::table('trusted_devices')->insertOrIgnore([
            'user_id' => $user->getKey(), 'nonce' => Str::random(40), 'origin' => $origin,
            'agent' => Crypt::encryptString(Str::limit((string) $request->userAgent(), 250, '')),
            'ip' => $request->ip() === null ? null : Crypt::encryptString($request->ip()),
            'created_at' => $now, 'last_seen_at' => $now,
        ]);

        return $this->of($user)->where('origin', $origin)->first();
    }

    /** Queued under the framework's own cookie name, so it replaces the account-wide one. */
    private function grant(User $user, int $id): void
    {
        $guard = Auth::guard('web');

        if ((string) $user->getRememberToken() === '') {
            $user->forceFill(['remember_token' => Str::random(60)])->save();
        }

        $this->of($user)->where('id', $id)->update(['remember' => true, 'epoch' => $this->epoch($user)]);
        $device = $this->of($user)->where('id', $id)->first();

        if ($device !== null) {
            Cookie::queue(Cookie::make(
                $guard->getRecallerName(),
                $user->getKey().'|'.self::CREDENTIAL.$id.'.'.$this->secret('remember', $device).'|'.$guard->hashPasswordForCookie($user->getAuthPassword()),
                (int) config('auth.guards.web.remember', self::MINUTES),
            ));
        }
    }

    /** The session list is written every few minutes: this session's row is due now. */
    private function rewriteSessionRow(Request $request): void
    {
        Cache::forget('session-seen:'.hash('sha256', $request->session()->getId()));
    }

    private function announce(Request $request, User $user): void
    {
        $notice = (new NewDeviceSignIn(self::label((string) $request->userAgent()), $request->ip(), now()->toImmutable()->setTimezone(ViewerZone::forMail($user))))
            ->locale(RecipientLocale::of($user));

        // A mail server that is slow or down never holds up a sign-in.
        defer(static fn () => rescue(static fn () => $user->notify($notice)))->always();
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
