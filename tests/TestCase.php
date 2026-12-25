<?php

namespace Wirechat\Wirechat\Tests;

use App\Models\User;
use App\Providers\Wirechat\TestPanelProvider;
use Christophrumpel\MissingLivewireAssertions\MissingLivewireAssertionsServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Wirechat\Wirechat\WirechatServiceProvider;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    // use DatabaseTruncation; // Ensures migrations are run and database is refreshed for each test
    //  use WithLaravelMigrations;
    // use InteractsWithViews;
    //  use RefreshDatabase;

    use WithWorkbench;

    // use DatabaseMigrations;
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            WirechatServiceProvider::class,
            MissingLivewireAssertionsServiceProvider::class,
            TestPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        View::addLocation('../resources/views');
        tap($app['config'], function (Repository $config) {
            $config->set('app.debug', true);
            $config->set('app.env', 'testing');
            $config->set('app.timezone', 'UTC');

            $config->set('database.default', 'testbench');
            $config->set('database.connections.testbench', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ]);

            //            $config->set('database.connections.testbench', [
            //                'driver'   => 'pgsql',
            //                'host'     => env('DB_HOST', '127.0.0.1'),
            //                'port'     => env('DB_PORT', '5432'),
            //                'database' => env('DB_DATABASE', 'wirechat_test'),
            //                'username' => env('DB_USERNAME', 'yodah'),
            //                'password' => env('DB_PASSWORD', ''),
            //                'charset'  => 'utf8',
            //                'prefix'   => '',
            //                'sslmode'  => 'prefer',
            //            ]);

            $config->set('auth.providers.users.model', User::class);
            $config->set('wirechat.models.user', User::class);
            $config->set('wirechat.user_model', User::class);
            $wirechatConfig = require __DIR__.'/../config/wirechat.php';
            $config->set('wirechat.message_url_parsing', $wirechatConfig['message_url_parsing'] ?? []);

            $config->set('queue.batching.database', 'testbench');
            $config->set('queue.failed.database', 'testbench');
            $config->set('queue.default', 'sync');

            $config->set('filesystems.default', 'public');
            $config->set('livewire.temporary_file_upload.disk', 'public');
            //            $config->set('wirechat.uses_uuid_for_conversations',true);
            //              $config->set('wirechat.uuids',true);
        });

        if (! app()->runningInConsole()) {
            Model::shouldBeStrict();
        }

    }

    /** Stand-ins for the home and login pages of a host application. */
    protected function defineWebRoutes($router)
    {
        $router->get('/', fn () => 'welcome');
        $router->middleware('guest')->get('/login', fn () => 'login page')->name('login');
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/app-migrations');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        User::$wirechatMessageDenyList = [];

        $this->withoutVite();
    }
}
