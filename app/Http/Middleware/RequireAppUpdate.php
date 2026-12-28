<?php

namespace App\Http\Middleware;

use App\Android\Release;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keeps an outdated Android app out until it is updated. Browsers and other apps pass. */
class RequireAppUpdate
{
    private const string PACKAGE = 'io.wirechat.mobile';

    public function __construct(private readonly Release $release) {}

    public function handle(Request $request, Closure $next): Response
    {
        $installed = $this->installed($request);

        // On the update page the language can still be chosen and an announcement closed.
        if ($installed === null || $request->is('locale*', 'announcements/*/read') || ($release = $this->release->current()) === null
            || $installed >= $this->number($release['version'])) {
            return $next($request);
        }

        $headers = ['Cache-Control' => 'no-store'];

        if ($request->hasHeader('X-Livewire') || $request->expectsJson()) {
            return response()->json([
                'message' => __('account::android.title', ['version' => $release['version']]),
                'version' => $release['version'],
            ], 426, $headers);
        }

        // Below 500: the app swaps a server error for its own screen.
        return response()->view('app::android-update', [
            'version' => $release['version'],
            'address' => $request->getSchemeAndHttpHost().'/android/Wirechat.apk',
        ], 426, $headers);
    }

    /** The version of the app that asks, 0 for the first one, which did not tell, and null for anything else. */
    private function installed(Request $request): ?int
    {
        if (preg_match('~WirechatApp/('.Release::VERSION.')(?![\d.])~', (string) $request->userAgent(), $match) === 1) {
            return $this->number($match[1]);
        }

        // A WebView names its app here. The app's background requests say XMLHttpRequest instead.
        return $request->header('X-Requested-With') === self::PACKAGE ? 0 : null;
    }

    private function number(string $version): int
    {
        return (int) str_replace('.', '', $version);
    }
}
