<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\PanelRegistry;

/**
 * Runs a panel's middleware() and chatMiddleware() again for the Livewire updates
 * of its pages. Livewire itself only repeats a short list, such as "auth".
 *
 * Only this class is on Livewire's persistent list, and only Wirechat's own routes
 * carry it, so the same middleware on an application's routes behaves as before.
 * When the page is loaded the route has just run everything, so nothing happens here.
 */
class PersistPanelMiddleware
{
    /**
     * Would fail or count twice if repeated: an update carries no URL signature.
     */
    private const array PAGE_ONLY = [
        ThrottleRequests::class,
        ThrottleRequestsWithRedis::class,
        ValidateSignature::class,
        // Components check membership themselves and send a removed member back to the list.
        BelongsToConversation::class,
    ];

    public function __construct(private readonly Router $router, private readonly PanelRegistry $panels) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $panelId): Response
    {
        $panel = $this->panels->get($panelId);

        if (! $panel || ! app(HandleRequests::class)->isLivewireRoute()) {
            return $next($request);
        }

        $middleware = $panel->getMiddleware();

        if ($request->route('conversation') !== null) {
            $middleware = [...$middleware, ...$panel->getChatMiddleware()];
        }

        return app(Pipeline::class)
            ->send($request)
            ->through($this->repeatable($middleware))
            ->then(fn (Request $request): Response => $next($request));
    }

    /**
     * Aliases and groups resolved, without what Livewire or the update route already runs.
     *
     * @param  array<string|Closure>  $middleware
     * @return list<string|Closure>
     */
    private function repeatable(array $middleware): array
    {
        $alreadyRun = [
            ...Livewire::getPersistentMiddleware(),
            ...$this->router->resolveMiddleware(['web']),
        ];

        return array_values(array_filter(
            $this->router->resolveMiddleware($middleware),
            function (string|Closure $entry) use ($alreadyRun): bool {
                if ($entry instanceof Closure) {
                    return true;
                }

                $class = Str::before($entry, ':');

                return ! in_array($class, $alreadyRun, true)
                    && ! array_any(self::PAGE_ONLY, fn (string $pageOnly): bool => is_a($class, $pageOnly, true));
            }
        ));
    }
}
