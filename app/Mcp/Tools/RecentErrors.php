<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('The newest errors in storage/logs/laravel.log: time, level, exception class and the place it was thrown. Messages and context are never returned, they can hold private data.')]
#[IsReadOnly]
class RecentErrors extends Tool
{
    /** Only the end of the file is read, however large it has grown. */
    private const int READ = 2_000_000;

    public function handle(Request $request): ResponseFactory
    {
        $limit = $request->validate(['limit' => ['sometimes', 'integer', 'between:1,50']])['limit'] ?? 20;
        $path = (string) config('logging.channels.single.path');

        if (! is_file($path)) {
            return Response::structured(['errors' => []]);
        }

        $tail = (string) file_get_contents($path, false, null, max(0, filesize($path) - self::READ));
        $entries = preg_split('~^(?=\[\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\] )~m', $tail) ?: [];
        $errors = [];

        foreach (array_reverse($entries) as $entry) {
            if (preg_match('~\A\[([\d :-]{19})\] [\w-]+\.(ERROR|CRITICAL|ALERT|EMERGENCY):~', $entry, $head) !== 1) {
                continue;
            }

            // The exception as Laravel writes it: "[object] (Class(code: 0): message at /file.php:12)".
            $class = preg_match('~\[object\] \(([A-Za-z_\\\\][\w\\\\]*)\(code: ~', $entry, $found) === 1 ? $found[1] : null;
            // The context is JSON: a namespace separator is written twice.
            $class = $class === null ? null : str_replace('\\\\', '\\', $class);
            $place = preg_match('~ at (/[^\n]+?\.php):(\d+)\)\s*\n\[stacktrace\]~', $entry, $found) === 1
                ? str_replace(base_path().'/', '', $found[1]).':'.$found[2]
                : null;

            $errors[] = ['time' => $head[1], 'level' => $head[2], 'exception' => $class, 'at' => $place];

            if (count($errors) === $limit) {
                break;
            }
        }

        return Response::structured(['timezone' => config('app.timezone'), 'errors' => $errors]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return ['limit' => $schema->integer()->min(1)->max(50)->default(20)->description('How many of the newest errors.')];
    }
}
