<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use Wirechat\Wirechat\Support\Enums\ToastType;

trait HandlesWirechatActionErrors
{
    use DetectsConcurrencyErrors;

    protected ?string $wirechatActionMethod = null;

    /** Delivery happens after the write. A provider error can include the payload or a signed URL. */
    protected function logDeliveryFailure(string $event, Throwable $failure): void
    {
        rescue(fn () => Log::error('Wirechat message delivery failed.', [
            'event' => $event,
            'exception' => $failure::class,
            'code' => $failure->getCode(),
        ]), report: false);
    }

    public function callHandlesWirechatActionErrors(string $methodName): void
    {
        // Set for actions only, so an error from a hydrate check is never swallowed,
        // and per call: a later action of the request must not pass as the earlier one.
        $this->wirechatActionMethod = $this->isWirechatGroupComponent() || $this->toastsWhenBusy($methodName) ? $methodName : null;
    }

    protected function handlesWirechatActionError(Throwable $e): bool
    {
        return $this->wirechatActionMethod !== null
            && ($this->causedByConcurrencyError($e)
                || ($this->isWirechatGroupComponent() && ($e instanceof HttpExceptionInterface || $e instanceof ModelNotFoundException)));
    }

    public function exceptionHandlesWirechatActionErrors(Throwable $e, callable $stopPropagation): void
    {
        if (! $this->handlesWirechatActionError($e)) {
            return;
        }

        $busy = $this->causedByConcurrencyError($e);
        if ($busy) {
            report($e);
        }

        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 404;
        $message = match (true) {
            $busy => __('wirechat::errors.busy'),
            $e instanceof HttpExceptionInterface && $status < 500 => trim($e->getMessage()),
            default => '',
        };

        if ($message === '') {
            $message = match ($status) {
                401 => __('wirechat::errors.signed_in_required'),
                403 => __('wirechat::errors.action_forbidden'),
                404 => __('wirechat::errors.group_action_gone'),
                405 => __('wirechat::errors.action_unavailable'),
                410 => __('wirechat::errors.invite_no_longer_active'),
                422 => __('wirechat::errors.action_incomplete'),
                default => __('wirechat::errors.unexpected'),
            };
        }

        $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $message);
        $stopPropagation();
    }

    /** Actions outside the group dialogs that change nothing when the database stays locked. */
    protected function toastsWhenBusy(string $methodName): bool
    {
        return false;
    }

    /** For property updates, which have no call hook. Rethrows anything but a lock error. */
    protected function toastBusy(Throwable $e): void
    {
        throw_unless($this->causedByConcurrencyError($e), $e);
        report($e);
        $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: __('wirechat::errors.busy'));
    }

    protected function isWirechatGroupComponent(): bool
    {
        return str_starts_with(static::class, 'Wirechat\\Wirechat\\Livewire\\Chat\\Group\\');
    }
}
