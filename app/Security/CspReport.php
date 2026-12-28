<?php

namespace App\Security;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Logs what the Content-Security-Policy refused. Anyone can post here, and the
 * addresses of invitations and password resets hold secrets: only the rule, the
 * refused origin and the first part of the page's path are written.
 */
class CspReport
{
    private const int LARGEST = 8192;

    public function __invoke(Request $request): Response
    {
        $body = $request->getContent();
        $report = strlen($body) <= self::LARGEST ? data_get(json_decode($body, true), 'csp-report') : null;

        if (is_array($report)) {
            Log::warning('csp.violation', [
                'directive' => self::word($report['effective-directive'] ?? $report['violated-directive'] ?? null),
                'blocked' => self::source($report['blocked-uri'] ?? null),
                'area' => self::area($report['document-uri'] ?? null),
            ]);
        }

        return response()->noContent();
    }

    /** A directive or a keyword such as "inline": nothing with room for text of the sender's choice. */
    private static function word(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-z-]{1,40}/', $value, $match) === 1 ? $match[0] : null;
    }

    private static function source(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $scheme = parse_url($value, PHP_URL_SCHEME);
        $host = parse_url($value, PHP_URL_HOST);

        if (is_string($scheme) && is_string($host) && preg_match('/^[a-z0-9.\-\[\]:]{1,100}$/i', $host) === 1) {
            return Str::lower($scheme.'://'.$host);
        }

        return self::word($value);
    }

    private static function area(mixed $value): ?string
    {
        $path = is_string($value) ? parse_url($value, PHP_URL_PATH) : null;

        return is_string($path) ? '/'.self::word(Str::before(ltrim($path, '/'), '/')) : null;
    }
}
