<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Tests;

use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Providers\Wirechat\AdminPanelProvider;
use App\Providers\Wirechat\ChatPanelProvider;
use Database\Seeders\Demo\Commands;
use Database\Seeders\Demo\Dataset;
use Database\Seeders\Demo\Manifest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase;
use Wirechat\Wirechat\WirechatServiceProvider;

/** A Testbench host with private test-only disks. Independent of an ignored tests/ tree. */
abstract class DemoTestCase extends TestCase
{
    protected string $root;

    #[\Override]
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class, WirechatServiceProvider::class, AppServiceProvider::class,
            AdminPanelProvider::class, ChatPanelProvider::class,
        ];
    }

    #[\Override]
    protected function defineEnvironment($app): void
    {
        $this->root = sys_get_temp_dir().'/wirechat-test-'.bin2hex(random_bytes(12));
        mkdir($this->root, 0700);
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)), 'app.env' => 'testing', 'app.url' => 'http://localhost',
            'app.timezone' => 'UTC', 'admin.emails' => [], 'auth.providers.users.model' => User::class,
            'wirechat.encryption.enabled' => true, 'wirechat.storage.disk' => 'public', 'wirechat.storage.protect_attachments' => true,
            'database.default' => 'sqlite', 'database.connections.sqlite' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true, 'prefix' => '',
            ],
            'queue.default' => 'sync', 'broadcasting.default' => 'null', 'hashing.bcrypt.rounds' => 4,
            'filesystems.disks.local.root' => $this->root.'/private',
            'filesystems.disks.public.root' => $this->root.'/public',
            'demo.password' => null, 'demo.media_directory' => null,
        ]);
    }

    #[\Override]
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__, 3).'/app-migrations');
        $this->loadMigrationsFrom(dirname(__DIR__, 3).'/migrations');
    }

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Commands::register();
        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();
        Queue::fake();
    }

    #[\Override]
    protected function tearDown(): void
    {
        try {
            if (isset($this->root)) {
                File::deleteDirectory($this->root);
            }
        } finally {
            parent::tearDown();
        }
    }

    protected function manifest(string $name = 'vilnius'): Manifest
    {
        $row = DB::table('demo_datasets')->where('name', $name)->first();
        self::assertNotNull($row);

        return new Manifest(Dataset::from(['dataset' => $name], json_decode($row->spec, true, flags: JSON_THROW_ON_ERROR)), $row->instance);
    }

    protected function micro(array $override = []): array
    {
        return $override + [
            'profile' => 'small', 'users' => 4, 'groups' => 1, 'private' => 1, 'messages' => 130,
            'without-media' => true, 'reference' => '2025-11-29T18:17:23+02:00',
        ];
    }
}
