<?php

namespace Wirechat\Wirechat\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Ui\Screens;
use Wirechat\Wirechat\Ui\UiErrors;

/**
 * Every endpoint names the screens that call it ("wirechat.ui.screen:one,two") and
 * is closed while all of them are closed to the signed-in account.
 */
class EnsureUiScreen
{
    public function __construct(private readonly Screens $screens) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$names): Response
    {
        $named = array_values(array_filter(array_map($this->screens->find(...), $names)));

        // A name that no screen has closes the endpoint.
        if (count($named) !== count($names) || ! $this->screens->serves(...$named)) {
            return UiErrors::response(404, 'screen_off');
        }

        return $next($request);
    }
}
