<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Wirechat\Wirechat\Services\ActionLimits;
use Wirechat\Wirechat\Support\Enums\ToastType;

trait RateLimitsActions
{
    /** Counts one attempt as ActionLimits does, and says it when that was one too many. */
    protected function withinRateLimit(string $action): bool
    {
        if (app(ActionLimits::class)->attempt($action, auth()->user())) {
            return true;
        }

        $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::chat.messages.rate_limit'));

        return false;
    }
}
