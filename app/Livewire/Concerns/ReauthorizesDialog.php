<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * A dialog can stay open after its user was removed or demoted, so the check
 * made when it opened is repeated on every later request.
 */
trait ReauthorizesDialog
{
    public function hydrateReauthorizesDialog(): void
    {
        abort_unless(auth()->check(), 401);

        try {
            $this->authorizeDialog();
        } catch (HttpExceptionInterface|ModelNotFoundException $exception) {
            if ($exception instanceof HttpExceptionInterface && ! in_array($exception->getStatusCode(), [401, 403, 404, 410], true)) {
                throw $exception;
            }

            // A live update must not fail: it shares its request with other components,
            // and the user did nothing. The dialog closes instead of rendering.
            throw_unless(method_exists($this, 'noteAccessLostDuringLiveUpdate') && $this->noteAccessLostDuringLiveUpdate(), $exception);
        }
    }

    abstract protected function authorizeDialog(): void;
}
