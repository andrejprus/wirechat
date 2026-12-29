<?php

namespace Wirechat\Wirechat\Ui;

use Illuminate\Http\Request;

/**
 * The requests of the Vue screens. They are known by their path alone, also where
 * no route was reached, and never by a header.
 */
final class UiRequest
{
    /** @var list<string> */
    private static array $paths = ['wirechat/ui/*'];

    /** An application adds the paths of its own screens' endpoints. */
    public static function also(string ...$paths): void
    {
        self::$paths = array_values(array_unique([...self::$paths, ...$paths]));
    }

    public static function matches(Request $request): bool
    {
        return $request->is(...self::$paths);
    }

    /** What the tab's runtime can draw, or 0 without the Vue one. It only selects which view is drawn. */
    public static function revision(Request $request): int
    {
        return (int) $request->header('X-Wirechat-Ui', '0');
    }

    /** The account that the page was drawn for, to be compared with the session's. */
    public static function viewer(Request $request): string
    {
        return (string) $request->header('X-Wirechat-Viewer', '');
    }
}
