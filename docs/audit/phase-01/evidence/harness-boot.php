<?php

/**
 * Audit evidence (Phase 01): boots a throwaway Testbench application around the
 * package for stand-alone scripts, on a file SQLite database with Laravel's stock
 * `sqlite` connection settings. WIRECHAT_ROOT is the checkout that provides
 * vendor/ and app/; AUDIT_SRC may point at another release of the package.
 */

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\Foundation\Application;
use Wirechat\Wirechat\WirechatServiceProvider;

function audit_root(): string
{
    return getenv('WIRECHAT_ROOT') ?: dirname(__DIR__, 4);
}

/**
 * @param  array<string, mixed>  $connection  overrides of the stock sqlite connection
 * @param  array<string, mixed>  $config
 */
function audit_boot(string $database, array $connection = [], array $config = [], ?string $databasePath = null): void
{
    $root = audit_root();
    $loader = require $root.'/vendor/autoload.php';
    $src = getenv('AUDIT_SRC') ?: null;

    if ($src) {
        spl_autoload_register(function (string $class) use ($src) {
            if (str_starts_with($class, 'Wirechat\\Wirechat\\')) {
                $file = $src.'/'.str_replace('\\', '/', substr($class, 18)).'.php';
                if (is_file($file)) {
                    require $file;
                }
            }
        }, prepend: true);
    }

    require_once __DIR__.'/harness-panel.php';

    $app = Application::create(
        resolvingCallback: $databasePath ? fn ($app) => $app->useDatabasePath($databasePath) : null,
        options: ['extra' => ['providers' => [
            LivewireServiceProvider::class,
            WirechatServiceProvider::class,
            AuditPanelProvider::class,
        ]]],
    );

    $stock = (require $root.'/vendor/laravel/framework/config/database.php')['connections']['sqlite'];

    config()->set(array_merge([
        'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
        'app.debug' => true,
        'database.default' => 'audit',
        'database.connections.audit' => array_merge($stock, ['database' => $database], $connection),
        'auth.providers.users.model' => User::class,
        'wirechat.user_model' => User::class,
        'broadcasting.default' => 'null',
        'queue.default' => 'sync',
        'cache.default' => 'array',
        'session.driver' => 'array',
        'filesystems.default' => 'public',
    ], $config));
}

function audit_migrate(string $path): string
{
    Artisan::call('migrate', ['--path' => $path, '--realpath' => true, '--force' => true]);

    return Artisan::output();
}

function audit_users_table(): void
{
    Schema::create('users', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->rememberToken();
        $table->timestamp('email_verified_at')->nullable();
        $table->timestamps();
    });
}

function audit_user(string $key): User
{
    $id = DB::table('users')->insertGetId(['name' => "User $key", 'email' => "$key@example.test", 'password' => 'x', 'email_verified_at' => '2026-01-01 00:00:00']);

    return User::query()->findOrFail($id);
}
