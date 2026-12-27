<?php

namespace Wirechat\Wirechat\Support;

use BackedEnum;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use UnitEnum;

final class SQLiteDatabaseManager extends DatabaseManager
{
    public static function restrictManager(DatabaseManager $manager, SQLiteConnectionFactory $factory): self
    {
        // Earlier providers may already have opened SQLite or registered a
        // resolver. Keep the same handles, including any in-memory databases.
        $restricted = new self($manager->app, $factory);
        $restricted->extensions = $manager->extensions;
        foreach ($manager->dynamicConnectionConfigurations as $name => $config) {
            $restricted->dynamicConnectionConfigurations[$name] = SQLiteConnectionFactory::assertSQLite($config);
        }
        foreach ($manager->getConnections() as $name => $connection) {
            SQLiteConnectionFactory::assertSQLite($connection->getConfig());
            $connection->setReconnector($restricted->reconnector);
            $restricted->connections[$name] = $connection;
        }

        // A provider can still hold the original manager after the container
        // and facades switch to the new one. Guard its future connections too.
        $manager->factory = $factory;

        return $restricted;
    }

    public static function restrictConnections(Repository $config): void
    {
        // Laravel merges framework defaults into database.connections, even
        // when the application declares only its own SQLite connection.
        $connections = array_filter($config->get('database.connections', []),
            static fn ($value) => is_array($value) && ($value['driver'] ?? null) === 'sqlite');
        $default = $config->get('database.default');
        if (! isset($connections[$default])) {
            throw new InvalidArgumentException('Wirechat requires SQLite. Select an SQLite connection with DB_CONNECTION.');
        }

        foreach ($connections as $connection) {
            SQLiteConnectionFactory::assertSQLite($connection);
        }
        $config->set('database.connections', $connections);
    }

    #[\Override]
    public function supportedDrivers(): array
    {
        return ['sqlite'];
    }

    private static function connectionName(UnitEnum|string $name): string
    {
        return match (true) {
            $name instanceof BackedEnum => (string) $name->value,
            $name instanceof UnitEnum => $name->name,
            default => $name,
        };
    }

    #[\Override]
    public function setDefaultConnection($name): void
    {
        $name = self::connectionName($name);
        if (! isset($this->connections[$name])) {
            [$database] = $this->parseConnectionName($name);
            $this->configuration($database);
        }

        parent::setDefaultConnection($name);
    }

    #[\Override]
    public function reconnect($name = null)
    {
        // Laravel disconnects first. Losing the only handle also destroys an
        // in-memory database, so check changed settings before that happens.
        $name = self::connectionName($name ?: $this->getDefaultConnection());
        if (isset($this->connections[$name])) {
            [$database] = $this->parseConnectionName($name);
            $this->configuration($database);
        }

        return parent::reconnect($name);
    }

    #[\Override]
    public function build(array $config)
    {
        // Validate before the manager stores the new settings or purges an
        // existing SQLite connection with the same name.
        SQLiteConnectionFactory::assertSQLite($config);

        return parent::build($config);
    }

    #[\Override]
    public function connectUsing(UnitEnum|string $name, array $config, bool $force = false)
    {
        // A forced connection purges the existing one before calling make().
        if ($force) {
            SQLiteConnectionFactory::assertSQLite($config);
        }

        return parent::connectUsing($name, $config, $force);
    }

    #[\Override]
    protected function configuration($name): array
    {
        // Validate the raw settings before Laravel merges the URL over them
        // and before any custom resolver is invoked.
        $config = $this->dynamicConnectionConfigurations[$name]
            ?? Arr::get($this->app['config']['database.connections'], $name);
        if (! is_array($config)) {
            throw new InvalidArgumentException("Wirechat requires SQLite. Connection [{$name}] is not configured.");
        }

        return SQLiteConnectionFactory::assertSQLite($config);
    }

    #[\Override]
    protected function configure(Connection $connection, $type)
    {
        // A named resolver can return a different configuration from the one
        // it was given. Check it before Laravel selects a PDO or caches it.
        SQLiteConnectionFactory::assertSQLite($connection->getConfig());

        return parent::configure($connection, $type);
    }
}
