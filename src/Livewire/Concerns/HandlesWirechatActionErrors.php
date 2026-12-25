<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use Wirechat\Wirechat\Support\Enums\ToastType;

trait HandlesWirechatActionErrors
{
    use DetectsConcurrencyErrors;

    protected ?string $wirechatActionMethod = null;

    public function callHandlesWirechatActionErrors(string $methodName): void
    {
        if ($this->isWirechatGroupComponent()) {
            $this->wirechatActionMethod = $methodName;
        }
    }

    public function exceptionHandlesWirechatActionErrors(Throwable $e, callable $stopPropagation): void
    {
        if (! $this->isWirechatGroupComponent() || $this->wirechatActionMethod === null) {
            return;
        }

        // Still locked after the retries: nothing was changed, so the user can try again.
        $busy = $this->causedByConcurrencyError($e);

        if (! $busy && ! $e instanceof HttpExceptionInterface && ! $e instanceof ModelNotFoundException) {
            return;
        }

        if ($busy) {
            report($e);
        }

        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 404;
        $message = $busy ? __('wirechat::errors.busy') : trim($e->getMessage());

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

    protected function isWirechatGroupComponent(): bool
    {
        return str_starts_with(static::class, 'Wirechat\\Wirechat\\Livewire\\Chat\\Group\\');
    }
}
