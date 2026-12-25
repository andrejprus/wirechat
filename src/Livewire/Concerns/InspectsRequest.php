<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/**
 * What the current Livewire request asks of this component. skipRender() counts
 * for the whole request, so it is safe only when nothing else came along.
 */
trait InspectsRequest
{
    /**
     * Whether the request is one call and no property changes besides the named
     * ones. False when in doubt.
     *
     * @param  list<string>  $allowedUpdates  typed values the browser already shows
     */
    protected function requestIsSingleCall(?string $method = null, array $allowedUpdates = []): bool
    {
        foreach ((array) request()->input('components') as $component) {
            $snapshot = json_decode((string) data_get($component, 'snapshot'), true);

            if (data_get($snapshot, 'memo.id') !== $this->getId()) {
                continue;
            }

            $calls = (array) data_get($component, 'calls');

            return count($calls) === 1
                && ($method === null || data_get($calls, '0.method') === $method)
                && array_diff(array_keys((array) data_get($component, 'updates')), $allowedUpdates) === [];
        }

        return false;
    }
}
