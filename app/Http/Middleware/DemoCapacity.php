<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Facades\Wirechat;

/** Leave the panel limit unchanged outside requests by registered demo accounts. */
final class DemoCapacity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! app()->environment(['local', 'testing']) || ! $user instanceof User || ! Schema::hasTable('demo_records')
            || ! DB::table('demo_records')->where('kind', 'user')->where('record_id', (string) $user->getKey())->exists()) {
            return $next($request);
        }

        $panel = Wirechat::getPanel('chats');
        $limit = $panel->getMaxGroupMembers();
        try {
            $panel->maxGroupMembers(max(100, $limit));

            return $next($request);
        } finally {
            $panel->maxGroupMembers($limit);
        }
    }
}
