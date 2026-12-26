<?php

// Only used by verify-settings.mjs. Its temporary public directory contains built assets.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

$directory = getenv('WIRECHAT_SETTINGS_FIXTURE');
if (! in_array(PHP_SAPI, ['cli', 'cli-server'], true) || ! $directory || ! is_dir($directory)) {
    throw new RuntimeException('Run node scripts/verify-settings.mjs');
}

if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path === '/vendor/wirechat/emoji/data.json') {
        $file = $directory.'/public'.$path;
        header('Content-Type: application/json');
        header('ETag: "'.filemtime($file).'-'.filesize($file).'"');
        readfile($file);

        return;
    }

    if (is_file($directory.'/public'.$path)) {
        return false;
    }
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->usePublicPath($directory.'/public');

if (PHP_SAPI === 'cli') {
    $app->make(ConsoleKernel::class)->bootstrap();
} else {
    $request = Request::capture();
    $app->instance('request', $request);
    $app->make(HttpKernel::class)->bootstrap();
}

if (config('database.default') !== 'sqlite' || DB::connection()->getDatabaseName() !== $directory.'/fixture.sqlite') {
    throw new RuntimeException('Expected an isolated SQLite fixture');
}

if (config('filesystems.disks.local.root') !== $directory.'/storage/app/private') {
    throw new RuntimeException('Expected isolated private storage for the profile editor');
}

if (PHP_SAPI === 'cli') {
    if (DB::connection()->getSchemaBuilder()->getTables() !== []) {
        throw new RuntimeException('Expected an empty database');
    }

    if (Artisan::call('migrate', ['--seed' => true]) !== 0) {
        throw new RuntimeException(Artisan::output());
    }

    $alice = User::where('email', 'alice@example.test')->firstOrFail();
    $others = User::whereKeyNot($alice->getKey())->get();
    foreach ($others as $other) {
        $other->sendMessageTo($alice->createConversationWith($other), 'See you on Friday!');
    }

    exit(0);
}

Route::middleware(['web', 'auth'])->get('/settings-widget', fn () => Blade::render(<<<'HTML'
    <!doctype html>
    <html lang="en">
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Wirechat widget</title>
        <link href="/vendor/wirechat/fonts/figtree.css" rel="stylesheet">
        @vite(['resources/css/application.scss'])
        @livewireStyles
        @wirechatStyles(panel: 'test')
    </head>
    <body style="padding: 40px; background: #d7dce3">
        <button id="outside">Page</button>
        <div id="widget-box" style="width: 344px; height: 525px; max-width: 100%">
            <livewire:wirechat panel="test" />
        </div>
        @livewireScripts
        @wirechatAssets(panel: 'test')
    </body>
    </html>
    HTML));

$app->handleRequest($request);
