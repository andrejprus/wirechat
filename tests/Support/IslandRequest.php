<?php

namespace Wirechat\Wirechat\Tests\Support;

use Livewire\Features\SupportTesting\Testable;

/**
 * Replay the call metadata sent by Livewire 4.4.13. Testable::call('$refresh')
 * sends no calls, so it cannot carry the island selected by the browser.
 */
final class IslandRequest
{
    public static function call(
        Testable $component,
        string $island,
        string $method = '$refresh',
        array $params = [],
        array $updates = [],
        string $mode = 'morph',
    ): Testable {
        $metadata = ['island' => ['name' => $island, 'mode' => $mode]];

        if ($method === '$commit') {
            $metadata['type'] = 'model.live';
        }

        return $component->update(calls: [[
            'method' => $method,
            'params' => $params,
            'metadata' => $metadata,
        ]], updates: $updates);
    }

    // Testable::html() retains the previous component HTML on fragment responses.
    public static function effects(Testable $component): array
    {
        return $component->effects;
    }

    public static function snapshot(Testable $component): array
    {
        return $component->snapshot;
    }
}
