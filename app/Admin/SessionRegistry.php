<?php

namespace App\Admin;

use App\Broadcasting\ReverbSession;
use App\Models\User;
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
            DB::table('user_sessions')->upsert([[
                'user_id' => $user->getKey(), 'token' => $token, 'session_id' => Crypt::encryptString($request->session()->getId()),
                'ip' => $request->ip() === null ? null : Crypt::encryptString($request->ip()),
                'device' => Crypt::encryptString(Str::limit((string) $request->userAgent(), 250, '')),
                'created_at' => $now, 'last_seen_at' => $now,
            ]], ['token'], ['user_id', 'ip', 'device', 'last_seen_at']);
            // What can no longer be alive is forgotten.
            DB::table('user_sessions')->where('user_id', $user->getKey())
                ->where('last_seen_at', '<', $now->copy()->subMinutes((int) config('session.lifetime')))->delete();
        });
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

    /** Ends one session, or all of them. "Remember me" cookies end too, or a device would sign straight back in. */
    public function end(User $user, ?int $id = null): void
    {
        $sessions = DB::table('user_sessions')->where('user_id', $user->getKey())->when($id !== null, static fn ($query) => $query->where('id', $id));

        foreach ($sessions->get(['token', 'session_id']) as $session) {
            try {
                Session::getHandler()->destroy(Crypt::decryptString($session->session_id));
            } catch (DecryptException $e) {
                report($e);
            }

            Cache::forget('session-seen:'.$session->token);
            ReverbSession::revoke($session->token);
        }

        $sessions->delete();
        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }
}
