<?php

namespace App\Admin;

/** "Firefox · Windows" from a user agent, or the agent itself when neither is recognised. */
class Device
{
    private const array BROWSERS = ['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari'];

    private const array SYSTEMS = ['iPhone' => 'iOS', 'iPad' => 'iPadOS', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux'];

    public static function describe(?string $agent): ?string
    {
        if ($agent === null || $agent === '') {
            return null;
        }

        $first = static function (array $names) use ($agent): ?string {
            foreach ($names as $needle => $name) {
                if (str_contains($agent, $needle)) {
                    return $name;
                }
            }

            return null;
        };

        return implode(' · ', array_filter([$first(self::BROWSERS), $first(self::SYSTEMS)])) ?: mb_substr($agent, 0, 80);
    }
}
