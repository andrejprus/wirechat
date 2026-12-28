<?php

namespace App\Admin;

use App\Auth\TrustedDevices;
use App\Broadcasting\ReverbSession;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Which sessions an account has, so that an administrator can end one. Written at
 * most every few minutes: between those writes nothing is queried.
 */
class SessionRegistry
{
    private const int EVERY = 300;

    public function seen(Request $request, User $user): void
    {
        $token = hash('sha256', $request->session()->getId());

        if (! Cache::add('session-seen:'.$token, true, self::EVERY)) {
            return;
        }

        rescue(static function () use ($request, $user, $token): void {
            if (! Schema::hasTable('user_sessions')) {
                return;
            }

            $now = now();
            $row = [
                'user_id' => $user->getKey(), 'token' => $token, 'session_id' => Crypt::encryptString($request->session()->getId()),
                'ip' => $request->ip() === null ? null : Crypt::encryptString($request->ip()),
                'device' => Crypt::encryptString(Str::limit((string) $request->userAgent(), 250, '')),
                'created_at' => $now, 'last_seen_at' => $now,
            ];
            $update = ['user_id', 'ip', 'device', 'last_seen_at'];
            $devices = app(TrustedDevices::class);

            if ($devices->available()) {
                $row['device_id'] = $devices->current($request, $user);
                $update[] = 'device_id';
            }

            DB::table('user_sessions')->upsert([$row], ['token'], $update);
            // What can no longer be alive is forgotten. The newest session of a remembered device
            // stays: it may still hold a socket, which only its token can close.
            $idle = DB::table('user_sessions')->where('user_id', $user->getKey())
                ->where('last_seen_at', '<', $now->copy()->subMinutes((int) config('session.lifetime')))
                ->when($devices->available(), static fn ($query) => $query->whereNotIn('id', DB::table('user_sessions')->selectRaw('max(id)')
                    ->where('user_id', $user->getKey())
                    ->whereIn('device_id', DB::table('trusted_devices')->select('id')->where('user_id', $user->getKey())->where('remember', true))
                    ->groupBy('device_id')));

            // A dead session's socket can still be open, and only its token closes it.
            foreach ((clone $idle)->pluck('token') as $dead) {
                ReverbSession::revoke($dead);
            }

            $idle->delete();
        });
    }

    /** This browser goes on under a new session id: the row and the socket of the old one are dropped. */
    public function moved(string $previousId): void
    {
        $token = hash('sha256', $previousId);

        rescue(static function () use ($token): void {
            if (Schema::hasTable('user_sessions') && DB::table('user_sessions')->where('token', $token)->delete() > 0) {
                ReverbSession::revoke($token);
            }
        });
    }

    /**
     * Closes the sockets of these accounts without ending their sessions: each
     * one connects again and is authorized for what it may still read.
     *
     * @param  list<int|string>  $users
     */
    public function disconnect(array $users): void
    {
        if ($users === [] || ! Schema::hasTable('user_sessions')) {
            return;
        }

        foreach (DB::table('user_sessions')->whereIn('user_id', $users)->pluck('token') as $token) {
            ReverbSession::revoke($token);
        }
    }

    /** @return list<object{id: int, ip: ?string, device: ?string, created_at: string, last_seen_at: string}> */
    public function of(User $user): array
    {
        return DB::table('user_sessions')->where('user_id', $user->getKey())->orderByDesc('last_seen_at')
            ->get(['id', 'ip', 'device', 'created_at', 'last_seen_at'])
            ->map(self::readable(...))->all();
    }

    /** A row of the list with its address and device in the clear. */
    public static function readable(object $session): object
    {
        foreach (['ip', 'device'] as $column) {
            if ($session->{$column} !== null) {
                $session->{$column} = Crypt::decryptString($session->{$column});
            }
        }

        return $session;
    }

    /**
     * Ends one session and the device it belongs to, or all of them. "Remember me" cookies end
     * too, or a device would sign straight back in; other devices keep theirs.
     */
    public function end(User $user, ?int $id = null): void
    {
        $devices = app(TrustedDevices::class);

        if ($id === null) {
            $this->drop($user);
            $devices->forget($user);
            $user->forceFill(['remember_token' => Str::random(60)])->save();

            return;
        }

        $device = $devices->available()
            ? DB::table('user_sessions')->where('user_id', $user->getKey())->where('id', $id)->value('device_id')
            : null;

        if ($device !== null && $devices->revoke($user, (int) $device)) {
            return;
        }

        $this->drop($user, static fn ($query) => $query->where('id', $id));
        $devices->rotate($user);
    }

    /** Destroys the chosen sessions of an account and closes their sockets. */
    public function drop(User $user, ?Closure $only = null): void
    {
        $sessions = DB::table('user_sessions')->where('user_id', $user->getKey())->when($only !== null, $only);

        foreach ($sessions->get(['token', 'session_id']) as $session) {
            try {
                Session::getHandler()->destroy(Crypt::decryptString($session->session_id));
            } catch (DecryptException $e) {
                report($e);
            }

            // A request still running may write its session back: TrustDevice refuses it.
            Cache::put('session-ended:'.$session->token, true, now()->addMinutes((int) config('session.lifetime')));
            Cache::forget('session-seen:'.$session->token);
            ReverbSession::revoke($session->token);
        }

        $sessions->delete();
    }
}
