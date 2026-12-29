<?php

namespace Wirechat\Wirechat\Support;

use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Keeps two requests of one send from running at once, and remembers a committed
 * one for ten minutes. The stored token still decides what is stored twice; this
 * spares the work and tells the second request that the first one is through.
 */
class SendRetry
{
    /**
     * @template TResult
     *
     * @param  Closure(?Closure=): TResult  $send  stores and delivers, calling its argument once committed
     * @param  Closure(): TResult  $alreadySent
     * @return TResult
     */
    public function protect(string $key, Closure $send, Closure $alreadySent): mixed
    {
        // A caller-owned transaction can outlive this request's cache lock.
        if (Wirechat::messageModel()->getConnection()->transactionLevel() > 0) {
            return $send();
        }

        $cache = rescue(static fn () => Cache::store(), report: false);
        $store = $cache?->getStore();

        if (! $store instanceof LockProvider) {
            return $send();
        }

        try {
            $lock = $store->lock($key.':lock', 120);
            $lock->block(10);
        } catch (LockTimeoutException) {
            abort(429, __('wirechat::chat.messages.rate_limit'));
        } catch (\Throwable) {
            return $send();
        }

        try {
            if (rescue(static fn () => $cache->get($key) === true, false, report: false)) {
                return $alreadySent();
            }

            return $send(static fn () => rescue(
                static fn () => $cache->put($key, true, 600),
                report: false
            ));
        } finally {
            rescue(static fn () => $lock->release(), report: false);
        }
    }
}
