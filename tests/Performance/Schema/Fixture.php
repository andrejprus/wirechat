<?php

namespace Wirechat\Wirechat\Tests\Performance\Schema;

use Illuminate\Config\Repository;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use RuntimeException;
use Wirechat\Wirechat\Services\WirechatService;

/**
 * Minimal Laravel container for disposable schema experiments. Never load the
 * surrounding application's bootstrap, configuration cache or database settings.
 */
final class Fixture
{
    public readonly Connection $db;

    public readonly Migrator $migrator;

    public readonly string $path;

    public function __construct(bool $uuid = false, string $prefix = 'wirechat_', array $server = [])
    {
        $root = dirname(__DIR__, 3);
        $this->path = $root.'/database/migrations';
        $app = new Application;
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);
        $app->instance('config', new Repository([
            'app' => ['env' => 'testing'],
            'database' => [
                'default' => 'fixture',
                'connections' => ['fixture' => $server ? self::socketConfig(...$server) : [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                    'foreign_key_constraints' => true,
                ]],
            ],
            'wirechat' => array_replace(require $root.'/config/wirechat.php', [
                'uses_uuid_for_conversations' => $uuid,
                'table_prefix' => $prefix,
            ]),
        ]));
        $app->instance('wirechat', new WirechatService);
        $provider = new DatabaseServiceProvider($app);
        $provider->register();
        $provider->boot();

        $this->db = $app['db']->connection();
        if ($server === []) {
            self::check($this->db->getDatabaseName() === ':memory:' && $this->db->scalar('pragma foreign_keys') === 1, 'Expected in-memory SQLite with foreign keys');
        } else {
            $this->verifyServer($server[0], $server[1], $server[2]);
        }
        $repository = new DatabaseMigrationRepository($app['db'], 'migrations');
        $repository->createRepository();
        $this->migrator = new Migrator($repository, $app['db'], new Filesystem, $app['events']);
    }

    public static function check(bool $ok, string $message): void
    {
        if (! $ok) {
            throw new RuntimeException($message);
        }
    }

    /** Only the socket in the private directory initialized by servers.py. */
    private static function socketConfig(string $engine, string $directory, string $database, string $username): array
    {
        self::check(in_array($engine, ['mysql', 'mariadb', 'pgsql'], true), 'Unknown server');
        self::check(realpath($directory) === $directory && preg_match('~/wirechat-schema-[a-zA-Z0-9_-]+$~D', $directory)
            && (fileperms($directory) & 077) === 0 && is_dir($directory.'/data') && ! is_link($directory.'/data'), 'Expected a private instance');
        self::check((bool) preg_match('/^wirechat_probe_[0-9a-f]{16}$/D', $database), 'Expected a fresh database name');
        $socket = $engine === 'pgsql' ? $directory.'/.s.PGSQL.5432' : $directory.'/db.sock';
        self::check(filetype($socket) === 'socket', 'No fixture socket');

        return [
            'driver' => $engine,
            'database' => $database,
            'username' => $username,
            'password' => '',
            'strict' => true,
        ] + ($engine === 'pgsql'
            ? ['host' => $directory, 'port' => 5432, 'charset' => 'utf8']
            : ['unix_socket' => $socket, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci']);
    }

    private function verifyServer(string $engine, string $directory, string $database): void
    {
        $instance = $this->db->selectOne($engine === 'pgsql'
            ? "select current_setting('data_directory') as dir, current_database() as db, current_setting('listen_addresses') = '' as isolated"
            : 'select @@datadir as dir, database() as db, @@skip_networking as isolated');
        self::check($instance->db === $database && $instance->isolated && realpath($instance->dir) === $directory.'/data', 'Refusing a non-fixture server');
        $schema = $this->db->getSchemaBuilder();
        self::check($schema->getTableListing($schema->getCurrentSchemaName()) === [], 'Database is not empty');
    }

    public function install(): void
    {
        $this->migrator->run([$this->path]);
    }

    public function seedMessages(int $count): void
    {
        $this->db->table('wirechat_conversations')->insert(['id' => 1, 'type' => 'group']);
        foreach ([1, 2] as $id) {
            $this->db->table('wirechat_participants')->insert([
                'id' => $id, 'conversation_id' => 1, 'role' => 'participant',
                'participantable_id' => $id, 'participantable_type' => 'x',
            ]);
        }
        $this->db->statement("with recursive n(i) as (select 1 union all select i+1 from n where i < ?)
            insert into wirechat_messages (conversation_id, participant_id, type, body)
            select 1, 1, 'text', 'x' from n", [$count]);
        self::check($this->db->table('wirechat_messages')->count() === $count, 'Incorrect row count');
    }
}
