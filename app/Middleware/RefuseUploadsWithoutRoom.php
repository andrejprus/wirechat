<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Support\StorageRoom;

/**
 * For the upload routes, Livewire's and the Vue screens': no file is taken while
 * the disk is nearly full, or from an account that has uploaded twice its daily
 * limit within a day.
 */
class RefuseUploadsWithoutRoom
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bytes = 0;

        // Every file of the request, whatever its field is called.
        foreach (Arr::flatten($request->allFiles()) as $file) {
            $bytes += (int) $file->getSize();
        }

        abort_unless(StorageRoom::has($bytes), 507);

        if (StorageRoom::daily() > 0) {
            $account = $request->user();
            $key = 'wirechat-upload-bytes:'.($account ? $account->getMorphClass().':'.$account->getKey() : $request->ip());

            // A file picked, dropped and picked again counts each time, hence twice.
            if (RateLimiter::attempts($key) + $bytes > 2 * StorageRoom::daily()) {
                abort(429, headers: ['Retry-After' => RateLimiter::availableIn($key)]);
            }
            RateLimiter::increment($key, 86400, $bytes);
        }

        return $next($request);
    }
}
