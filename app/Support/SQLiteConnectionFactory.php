<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Support\ConfigurationUrlParser;
use InvalidArgumentException;

/** Restrict both named and on-demand connections before a connector can run. */
final class SQLiteConnectionFactory extends ConnectionFactory
{
    #[\Override]
    public function make(array $config, $name = null)
    {
        return parent::make(self::assertSQLite($config), $name);
    }

    #[\Override]
    public function createConnector(array $config)
    {
        return parent::createConnector(self::assertSQLite($config));
    }

    public static function assertSQLite(array $config): array
    {
        $config = self::checkDriver($config);

        // Check every possible reader and writer, including entries Laravel
        // did not select. Also reject foreign drivers in dormant direct options.
        foreach (['read', 'write', 'direct'] as $key) {
            if (! isset($config[$key])) {
                continue;
            }

            $pool = $config[$key];
            if (! is_array($pool)) {
                throw new InvalidArgumentException('Wirechat requires SQLite connection options for every endpoint.');
            }
            foreach (isset($pool[0]) ? $pool : [$pool] as $endpoint) {
                if (! is_array($endpoint)) {
                    throw new InvalidArgumentException('Wirechat requires SQLite connection options for every endpoint.');
                }
                self::checkDriver($endpoint + ['driver' => 'sqlite']);
            }
        }

        return $config;
    }

    private static function checkDriver(array $config): array
    {
        if (($config['driver'] ?? null) !== 'sqlite') {
            throw new InvalidArgumentException('Wirechat requires SQLite for every database connection.');
        }
        if (empty($config['url'])) {
            return $config;
        }

        // The URL query can overwrite even the driver selected by its scheme.
        if (! is_string($config['url']) || ! preg_match('/^sqlite3?:/', $config['url'])) {
            throw new InvalidArgumentException('Wirechat requires SQLite database URLs.');
        }
        $resolved = (new ConfigurationUrlParser)->parseConfiguration($config);
        if (($resolved['driver'] ?? null) !== 'sqlite' || isset($resolved['url'])) {
            throw new InvalidArgumentException('Wirechat requires SQLite database URLs.');
        }

        return $resolved;
    }
}
