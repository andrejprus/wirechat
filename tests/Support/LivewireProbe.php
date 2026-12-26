<?php

namespace Wirechat\Wirechat\Tests\Support;

use Closure;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Features\SupportTesting\Testable;
use LogicException;
use UnexpectedValueException;

use function Livewire\on;

/** Diagnostics for a single Testbench request. Never export payloads or bindings. */
#[Singleton]
final class LivewireProbe
{
    private bool $active = false;

    private array $seen = [];

    private array $views = [];

    private array $requests = [];

    public function __construct(private readonly QueryProbe $queries)
    {
        DB::listen(function (QueryExecuted $query): void {
            if ($this->active) {
                $key = serialize([$query->connectionName, $query->sql, $query->connection->prepareBindings($query->bindings)]);
                $this->seen[$key] = true;
            }
        });
        Event::listen('composing: wirechat::*', function (string $event): void {
            if ($this->active) {
                $name = substr($event, strlen('composing: wirechat::'));
                $this->views[$name] = 1 + ($this->views[$name] ?? 0);
            }
        });
        Event::listen(RequestHandled::class, function (RequestHandled $event): void {
            if ($this->active) {
                $this->requests[] = $event->request;
            }
        });
    }

    /** @param Closure(): Testable $request */
    public function measure(Closure $request): array
    {
        if ($this->active) {
            throw new LogicException('A Livewire measurement is already in progress.');
        }

        $mounts = $islands = 0;
        $renders = $children = [];
        $off = [
            on('mount', static function () use (&$mounts) {
                $mounts++;
            }),
            on('hydrate', static function ($component, $memo) use (&$children) {
                $children[$component->getId()] = $memo['children'] ?? [];
            }),
            on('render', static function ($component) use (&$renders) {
                $id = $component->getId();
                $renders[$id] = 1 + ($renders[$id] ?? 0);
            }),
            on('renderIsland', static function () use (&$islands) {
                $islands++;
            }),
        ];
        $this->active = true;
        try {
            [$result, $metrics] = $this->queries->measure($request);
            if (count($this->requests) !== 1) {
                throw new LogicException('Measure exactly one Livewire mount or update at a time.');
            }

            $http = $this->requests[0];
            $body = $http->getContent();
            $response = (fn () => $this->lastState->getResponse())->call($result);
            $snapshot = $result->snapshot;
            $effects = $result->effects;
            $id = $snapshot['memo']['id'] ?? null;
            $old = $children[$id] ?? [];
            $current = $snapshot['memo']['children'] ?? [];
            $remounts = count(array_filter(
                array_intersect_key($current, $old),
                static fn ($value, $key) => $value[1] !== $old[$key][1],
                ARRAY_FILTER_USE_BOTH
            ));
            $sizes = array_map(self::jsonBytes(...), $snapshot['data'] ?? []);
            arsort($sizes);
            $initial = $http->isMethod('GET');
            $bytes = self::effectSizes($effects, $initial ? $result->html(false) : null);

            return [$result, $metrics + $bytes + [
                'status' => $response->getStatusCode(),
                'duplicate_queries' => $metrics['queries'] - count($this->seen),
                'mounts' => $mounts,
                'remounts' => $remounts,
                'renders' => array_sum($renders),
                'root_renders' => $renders[$id] ?? 0,
                'island_renders' => $islands,
                'dispatches' => count($effects['dispatches'] ?? []),
                'views' => $this->views,
                'response' => strlen((string) $response->getContent()),
                // RequestBroker posts parameters without encoding an HTTP body.
                'request' => $initial ? 0 : ($body !== '' ? strlen($body) : null),
                'request_json' => $initial ? null : self::jsonBytes($http->request->all()),
                'snapshot' => $snapshot ? self::jsonBytes($snapshot) : null,
                'public_state' => $snapshot ? self::jsonBytes($snapshot['data']) : null,
                'island_memo' => isset($snapshot['memo']['islands']) ? self::jsonBytes($snapshot['memo']['islands']) : null,
                'largest_fields' => array_slice($sizes, 0, 3, true),
            ]];
        } finally {
            $this->active = false;
            $this->seen = $this->views = $this->requests = [];
            foreach ($off as $unsubscribe) {
                $unsubscribe();
            }
        }
    }

    /** Mounts carry inline markup. Updates can contain both root HTML and fragment strings. */
    public static function effectSizes(array $effects, ?string $initial = null): array
    {
        $root = $initial ?? (array_key_exists('html', $effects) ? $effects['html'] : '');
        $hasFragments = array_key_exists('islandFragments', $effects);
        $fragments = $hasFragments ? $effects['islandFragments'] : [];
        if (! is_string($root) || ! is_array($fragments) || ! array_is_list($fragments)
            || ! array_all($fragments, static fn ($value) => is_string($value))) {
            throw new UnexpectedValueException('Expected HTML and a list of Livewire island fragment strings.');
        }

        $rootBytes = strlen($root);
        $fragmentBytes = array_sum(array_map(strlen(...), $fragments));
        $json = $hasFragments ? self::jsonBytes($fragments) : 0;
        $other = array_diff_key($effects, ['html' => true, 'islandFragments' => true]);
        $encodedRoot = isset($effects['html']) ? self::jsonBytes($effects['html']) : 0;
        $markerBytes = 0;
        foreach ([$root, ...$fragments] as $html) {
            preg_match_all('/<!--\[if (?:END)?FRAGMENT:type=island\|[^\]]*\]><!\[endif\]-->/', $html, $markers);
            $markerBytes += array_sum(array_map(strlen(...), $markers[0]));
        }

        return [
            'html' => $rootBytes, // Historical field.
            'root_html' => $rootBytes,
            'fragment_count' => count($fragments),
            'fragment_html' => $fragmentBytes,
            'total_html' => $rootBytes + $fragmentBytes,
            'root_json' => $encodedRoot,
            'root_json_overhead' => $encodedRoot ? $encodedRoot - strlen($effects['html']) : 0,
            'fragment_json' => $json,
            'fragment_json_overhead' => $json - $fragmentBytes,
            'other_effects_json' => $other === [] ? 0 : self::jsonBytes($other),
            'effects_json' => self::jsonBytes($effects),
            'island_markers' => $markerBytes,
        ];
    }

    private static function jsonBytes(mixed $value): int
    {
        return strlen(json_encode($value, JSON_THROW_ON_ERROR));
    }
}
