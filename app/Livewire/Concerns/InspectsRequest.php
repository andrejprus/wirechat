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
        $call = $this->singleWirechatCall($allowedUpdates);

        return $call !== null && ($method === null || ($call['method'] ?? null) === $method);
    }

    /**
     * A targeted action already asks Livewire to render its island. Never add
     * a second fragment or suppress the root for a bundled mutation.
     *
     * @param  list<string>  $methods
     * @param  list<string>  $allowedUpdates
     */
    protected function requestCanRenderIsland(array $methods, array $allowedUpdates = []): bool
    {
        $call = $this->singleWirechatCall($allowedUpdates);

        return ! isset($call['metadata']['island']) && in_array($call['method'] ?? null, $methods, true);
    }

    /** @param  list<string>  $allowedUpdates */
    private function singleWirechatCall(array $allowedUpdates): ?array
    {
        $entry = $this->wirechatRequestEntry();
        $calls = $entry['calls'] ?? [];

        return count($calls) === 1 && array_diff(array_keys($entry['updates'] ?? []), $allowedUpdates) === []
            ? $calls[0] ?? null
            : null;
    }

    /** One unambiguous entry for this component, independent of its bundled siblings. */
    protected function wirechatRequestEntry(): ?array
    {
        // A request may name one component several times; each entry runs.
        $entries = array_values(array_filter(
            (array) request()->input('components'),
            fn ($component) => data_get(json_decode((string) data_get($component, 'snapshot'), true), 'memo.id') === $this->getId(),
        ));

        return count($entries) === 1 ? $entries[0] : null;
    }
}
