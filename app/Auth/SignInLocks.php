<?php

declare(strict_types=1);

namespace App\Auth;

use App\Auth\Concerns\DecryptsColumns;
use App\Models\User;
use App\Moderation\SecurityNotice;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Support\WriteTransaction;

use function Illuminate\Support\defer;

/**
 * Longer and longer locks after repeated wrong passwords. Counted in the database, so that
 * parallel requests cannot slip past and the administration can see and lift them.
 *
 * A sign-in counts against the address it comes from (with the email address) and, for the
 * first few of each address, against the email address alone: one address cannot lock the
 * owner out, while many together are slowed. A device that signed in to the account before
 * has a counter of its own instead. Unknown email addresses are treated the same.
 */
final class SignInLocks
{
    use DecryptsColumns;

    /** Failures between one lock and the next. */
    private const int ROUND = 5;

    /** Failures from all addresses together before the account is locked. */
    private const int ACCOUNT_FIRST = 20;

    private const array SECONDS = [60, 300, 900, 3600];

    /** Shorter: this one also stops the owner on a new device. */
    private const array ACCOUNT_SECONDS = [60, 300, 900];

    /** Sign-ins to one account in any five minutes, from all addresses that are not a known device. */
    private const int ACCOUNT_CEILING = 30;

    /** A counter without a failure for this long starts again. */
    public const int FORGET_HOURS = 24;

    private bool $available = false;

    public function __construct(private readonly TrustedDevices $devices) {}

    public function available(): bool
    {
        return $this->available = $this->available || Schema::hasTable('sign_in_locks');
    }

    /** Counts a sign-in before the password is looked at. */
    public function signIn(Request $request, string $email): LockAttempt
    {
        if (! $this->available()) {
            return new LockAttempt;
        }

        $user = User::query()->where('email', $email)->first();
        $ip = (string) $request->ip();

        if ($user !== null && $this->devices->knows($request, $user)) {
            $device = (string) $request->cookies->get('wc_device_'.$user->getKey());

            return $this->count(['device' => $this->key('device', $email, $device)], $user, $email, $ip);
        }

        // An address past its first round no longer adds to the account's counter,
        // so many of them together are capped here as well.
        $ceiling = 'auth-login-account:'.$email;

        if (RateLimiter::tooManyAttempts($ceiling, self::ACCOUNT_CEILING)) {
            return new LockAttempt(wait: max(1, RateLimiter::availableIn($ceiling)));
        }

        $attempt = $this->count([
            'source' => $this->key('source', $email, $this->network($ip)),
            'account' => $this->key('account', $email),
        ], $user, $email, $ip);

        if ($attempt->wait > 0) {
            return $attempt;
        }

        return RateLimiter::hit($ceiling, 300) > self::ACCOUNT_CEILING
            ? new LockAttempt(wait: max(1, RateLimiter::availableIn($ceiling)))
            : new LockAttempt(keys: $attempt->keys, locked: $attempt->locked, user: $user, ceiling: $ceiling);
    }

    /** Counts a password asked again of somebody signed in. */
    public function confirmation(User $user, Request $request): LockAttempt
    {
        return $this->available()
            ? $this->count(['confirm' => $this->key('confirm', (string) $user->getKey())], $user, $user->email, (string) $request->ip())
            : new LockAttempt;
    }

    /**
     * The password of somebody signed in, asked again: counted, then looked at. Null when it was
     * right; otherwise the seconds until another attempt is allowed, 0 when it was only wrong.
     */
    public function confirm(User $user, Request $request, #[\SensitiveParameter] ?string $password): ?int
    {
        $attempt = $this->confirmation($user, $request);

        if ($attempt->wait === 0 && $password !== null && Hash::check($password, $user->getAuthPassword())) {
            $this->succeeded($attempt);

            return null;
        }

        return $attempt->wait ?: $this->failed($attempt);
    }

    /** The password was right. The account's row stays, as it says when the owner was last told. */
    public function succeeded(LockAttempt $attempt): void
    {
        if ($attempt->keys !== []) {
            $counted = static fn (): Builder => DB::table('sign_in_locks')->whereIn('key', $attempt->keys);
            $counted()->where('scope', 'account')->update(['failures' => 0, 'locked_until' => null]);
            $counted()->where('scope', '!=', 'account')->delete();
        }

        if ($attempt->ceiling !== null) {
            RateLimiter::clear($attempt->ceiling);
        }
    }

    /** The password was wrong: the seconds it is now locked for, or 0. */
    public function failed(LockAttempt $attempt): int
    {
        foreach ($attempt->locked as $scope => $seconds) {
            Log::warning('Sign-in locked', ['scope' => $scope, 'seconds' => $seconds, 'user_id' => $attempt->user?->getKey()]);
        }

        if (isset($attempt->locked['account']) && $attempt->user !== null) {
            $this->tellOwner($attempt->user);
        }

        return $attempt->locked === [] ? 0 : max($attempt->locked);
    }

    /** A new password ends what was counted against the old one. */
    public function forget(User $user): void
    {
        if ($this->available()) {
            DB::table('sign_in_locks')->where('user_id', $user->getKey())->delete();
        }
    }

    /**
     * The locks in force, the longest first.
     *
     * @return list<array{id: int, scope: string, user_id: ?int, email: ?string, ip: ?string, failures: int, until: string}>
     */
    public function current(int $limit = 100): array
    {
        if (! $this->available()) {
            return [];
        }

        return $this->locked()->orderByDesc('locked_until')->limit($limit)->get()->map(fn (object $row): array => [
            'id' => (int) $row->id,
            'scope' => (string) $row->scope,
            'user_id' => $row->user_id === null ? null : (int) $row->user_id,
            'email' => $this->clear($row->email),
            'ip' => $this->clear($row->ip),
            'failures' => (int) $row->failures,
            'until' => (string) $row->locked_until,
        ])->all();
    }

    public function find(int $id): ?object
    {
        return $this->available() ? $this->locked()->where('id', $id)->first() : null;
    }

    public function lift(int $id): void
    {
        DB::table('sign_in_locks')->where('id', $id)->delete();
    }

    private function locked(): Builder
    {
        return DB::table('sign_in_locks')->where('locked_until', '>', now()->toDateTimeString());
    }

    /**
     * Refused attempts are not counted, so every lock runs out.
     *
     * @param  array<string, string>  $keys  scope => counter
     */
    private function count(array $keys, ?User $user, string $email, string $ip): LockAttempt
    {
        return WriteTransaction::run(new User, function () use ($keys, $user, $email, $ip): LockAttempt {
            $now = now();
            $rows = DB::table('sign_in_locks')->whereIn('key', $keys)->get()->keyBy('key');
            $until = (string) $rows->max('locked_until');

            if ($until > $now->toDateTimeString()) {
                return new LockAttempt(wait: max(1, (int) ceil($now->diffInSeconds($until))));
            }

            $locked = [];
            $fromSource = 0;

            foreach ($keys as $scope => $key) {
                // One address adds no more than its first round to the account's counter.
                if ($scope === 'account' && $fromSource > self::ROUND) {
                    continue;
                }

                $row = $rows->get($key);
                $fresh = $row === null || $row->last_failed_at < $now->copy()->subHours(self::FORGET_HOURS)->toDateTimeString();
                $failures = $fresh ? 1 : (int) $row->failures + 1;
                $seconds = $this->seconds($scope, $failures);
                $fromSource = $scope === 'source' ? $failures : $fromSource;

                if ($seconds > 0) {
                    $locked[$scope] = $seconds;
                }

                DB::table('sign_in_locks')->updateOrInsert(['key' => $key], [
                    'scope' => $scope,
                    'user_id' => $user?->getKey(),
                    'email' => Crypt::encryptString($email),
                    'ip' => Crypt::encryptString($ip),
                    'failures' => $failures,
                    'locked_until' => $seconds > 0 ? $now->copy()->addSeconds($seconds)->toDateTimeString() : null,
                    'last_failed_at' => $now->toDateTimeString(),
                ]);
            }

            return new LockAttempt(keys: array_values($keys), locked: $locked, user: $user);
        });
    }

    private function seconds(string $scope, int $failures): int
    {
        [$first, $steps] = $scope === 'account' ? [self::ACCOUNT_FIRST, self::ACCOUNT_SECONDS] : [self::ROUND, self::SECONDS];

        return $failures >= $first && ($failures - $first) % self::ROUND === 0
            ? $steps[min(intdiv($failures - $first, self::ROUND), count($steps) - 1)]
            : 0;
    }

    /** At most once a day, and after the response: the timing must not tell that the account exists. */
    private function tellOwner(User $user): void
    {
        $claimed = DB::table('sign_in_locks')->where('user_id', $user->getKey())->where('scope', 'account')
            ->where(static fn (Builder $query) => $query->whereNull('notified_at')->orWhere('notified_at', '<', now()->subDay()->toDateTimeString()))
            ->update(['notified_at' => now()->toDateTimeString()]);

        if ($claimed > 0) {
            defer(static fn () => SecurityNotice::send($user, $user->email, 'sign_in_locked'))->always();
        }
    }

    /** An IPv6 caller usually holds a whole /64. */
    private function network(string $ip): string
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
            ? bin2hex(substr((string) inet_pton($ip), 0, 8))
            : $ip;
    }

    private function key(string ...$parts): string
    {
        return hash_hmac('sha256', implode('|', $parts), (string) config('app.key'));
    }
}
