<?php

// This router is only for the loopback test process in scripts/rendering/fixture.mjs.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Tests\Fixtures\History\StudyChat;
use Wirechat\Wirechat\Tests\Fixtures\History\StudyData;
use Wirechat\Wirechat\Tests\Fixtures\Islands\IslandProbe;

$dir = getenv('WIRECHAT_RENDERING_FIXTURE');
if (! in_array(PHP_SAPI, ['cli', 'cli-server'], true)
    || ! $dir || ! str_starts_with(basename($dir), 'wirechat-rendering-')
    || ! is_file($dir.'/data.sqlite') || is_link($dir.'/data.sqlite')
    || getenv('DB_DATABASE') !== $dir.'/data.sqlite'
    || getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_URL') !== ''
    || getenv('LARAVEL_STORAGE_PATH') !== $dir.'/storage'
    || ! preg_match('#^http://127\.0\.0\.1:[0-9]+$#D', getenv('APP_URL'))) {
    throw new RuntimeException('Run node scripts/verify-rendering.mjs');
}

if (PHP_SAPI === 'cli-server') {
    if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1' || 'http://'.$_SERVER['HTTP_HOST'] !== getenv('APP_URL')
        || realpath($_SERVER['DOCUMENT_ROOT']) !== realpath($dir.'/public')) {
        http_response_code(403);

        return;
    }

    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path === '/vendor/wirechat/emoji/data.json') {
        // The PHP development server omits the static ETag used by the picker.
        $catalog = $dir.'/public'.$path;
        header('Content-Type: application/json');
        header('ETag: "'.sha1_file($catalog).'"');
        readfile($catalog);

        return;
    }

    if (str_starts_with($path, '/vendor/wirechat/') || str_starts_with($path, '/build/') || str_starts_with($path, '/brand/')) {
        return false;
    }
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->useEnvironmentPath($dir);
$app->usePublicPath($dir.'/public');
if (getenv('WIRECHAT_HISTORY_CACHE') === '1') {
    // Keep the fixture's normal temporary Blade cache consistent with the
    // already mounted Alpine data throughout a multi-minute walk.
    $app->afterBootstrapping(LoadConfiguration::class, static function () {
        config(['view.check_cache_timestamps' => false]);
    });
}
if (PHP_SAPI === 'cli') {
    $app->make(ConsoleKernel::class)->bootstrap();
} else {
    $request = Request::capture();
    $app->instance('request', $request);
    $app->make(HttpKernel::class)->bootstrap();
}

if (DB::connection()->getDatabaseName() !== $dir.'/data.sqlite'
    || config('filesystems.disks.local.root') !== $dir.'/storage/app/private'
    || config('filesystems.disks.public.root') !== $dir.'/storage/app/public'
    || config('view.compiled') !== $dir.'/storage/framework/views') {
    throw new RuntimeException('The browser fixture must have isolated storage');
}

$probes = dirname(__DIR__).'/tests/Fixtures/Islands';
View::addNamespace('island-probe', [$probes.'/browser', $probes.'/views']);
Livewire::component('render-probe', IslandProbe::class);

$historySize = (int) getenv('WIRECHAT_HISTORY_SIZE');
if ($historySize && isset($_SERVER['HTTP_X_WIRECHAT_STUDY'])) {
    StudyChat::registerExperiment($_SERVER['HTTP_X_WIRECHAT_STUDY']);
}

if (PHP_SAPI === 'cli') {
    if (in_array($argv[1] ?? null, ['view:clear', 'view:cache'], true)) {
        if (Artisan::call($argv[1]) !== 0) {
            throw new RuntimeException(Artisan::output());
        }

        echo json_encode(['compiled' => count(glob(config('view.compiled').'/*.php'))]);
        exit;
    }

    if (isset($argv[1])) {
        // Only this CLI process changes the peer's state while a response is
        // in flight. No HTTP endpoints can create, delete or demote users.
        $alice = User::whereEmail('alice@example.test')->firstOrFail();
        $bob = User::whereEmail('bob@example.test')->firstOrFail();
        Auth::setUser($bob);
        $chat = $bob->createConversationWith($alice);
        $entry = static fn () => $chat->messages()->where('body', 'like', "Entry #49\n%")->sole();
        $result = match ($argv[1]) {
            'incoming' => $bob->sendMessageTo($chat, 'Peer event '.$argv[2])->getKey(),
            'remote-edit' => $entry()->editBody("Entry #49\nChanged by another client"),
            'remote-delete' => $entry()->forceDelete(),
            'group' => (static function () use ($bob, $alice) {
                $team = $bob->createGroup('Rendering team');
                $team->addParticipant($alice, ParticipantRole::ADMIN);
                foreach (range(1, 23) as $i) {
                    $peer = User::factory()->create(['name' => sprintf('Member %02d', $i)]);
                    $team->addParticipant($peer);
                    $peer->sendMessageTo($peer->createConversationWith($alice), 'Paging '.$i);
                }

                return $team->getKey();
            })(),
            'demote', 'promote' => Wirechat::conversationModelClass()::findOrFail($argv[2])
                ->participant($alice)->forceFill(['role' => $argv[1] === 'demote' ? ParticipantRole::PARTICIPANT : ParticipantRole::ADMIN])->save(),
            'restrict', 'permit' => Wirechat::conversationModelClass()::findOrFail($argv[2])->group
                ->forceFill(['allow_members_to_send_messages' => $argv[1] === 'permit'])->save(),
            'unverify' => $alice->forceFill(['email_verified_at' => null])->save(),
            'activate' => (static function () use ($bob, $argv) {
                $team = Wirechat::conversationModelClass()::findOrFail($argv[2]);
                $message = $bob->sendMessageTo($team, 'Members only');
                // Keep this group on the first page even when all fixtures were created in one second.
                $team->forceFill(['updated_at' => now()->addSecond()])->save();

                return $message->getKey();
            })(),
            'revoke' => Wirechat::conversationModelClass()::findOrFail($argv[2])->participant($alice)->removeByAdmin($bob),
            default => throw new InvalidArgumentException('Unknown fixture command'),
        };
        echo json_encode($result, JSON_THROW_ON_ERROR);
        exit;
    }

    if (DB::connection()->getSchemaBuilder()->getTables() !== [] || Artisan::call('migrate', ['--seed' => true]) !== 0) {
        throw new RuntimeException('Could not seed a new fixture. '.Artisan::output());
    }

    $alice = User::whereEmail('alice@example.test')->firstOrFail();
    $bob = User::whereEmail('bob@example.test')->firstOrFail();
    $carol = User::whereEmail('carol@example.test')->firstOrFail();
    $carol->sendMessageTo($alice->createConversationWith($carol), 'Second conversation');
    // The last 20 entries form the measured window. The jump further back
    // exercises date boundaries and ties in both directions.
    $start = now()->startOfDay();
    Carbon::setTestNow($start->copy()->subDays(2));
    $chat = $alice->createConversationWith($bob);
    $messages = [];
    foreach (range(1, 50) as $index) {
        if ($index === 16) {
            Carbon::setTestNow($start->copy()->subDay());
        } elseif ($index === 31) {
            Carbon::setTestNow();
        }

        $messages[$index] = ($index % 2 ? $alice : $bob)->sendMessageTo($chat, "Entry #$index\nNext line\nLast line")->getKey();
    }

    $seed = ['conversation' => $chat->getKey(), 'messages' => $messages];
    if ($historySize) {
        $seed['study'] = StudyData::group($alice, $bob, $historySize);
    }
    echo json_encode($seed, JSON_THROW_ON_ERROR);

    exit;
}

Route::middleware(['web', 'auth', 'verified'])->get('/rendering/panels/{id}', fn ($id) => Blade::render(<<<'HTML'
    <!doctype html>
    <html lang="en">
    <head>
        <title>Group and preference updates</title>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" href="/brand/favicon.svg">
        @vite(['resources/css/application.scss', 'resources/js/app.js'])
        @livewireStyles
        @wirechatStyles(panel: 'test')
    </head>
    <body>
        <main style="display: flex; height: 680px">
            <section id="members" style="width: 450px">
                <livewire:wirechat.chat.group.members.list :conversation="$team" panel="test" />
            </section>
            <section id="options" style="width: 450px">
                <livewire:wirechat.chats.settings.notifications panel="test" />
            </section>
        </main>
        @livewireScripts
        @wirechatAssets(panel: 'test')
    </body>
    </html>
    HTML, ['team' => Wirechat::conversationModelClass()::findOrFail($id)]));

Route::middleware(['web', 'auth', 'verified'])->get('/rendering/islands', fn () => Blade::render(<<<'HTML'
    <!doctype html>
    <html lang="en">
    <head>
        <title>Rendering probe</title>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" href="/brand/favicon.svg">
        @livewireStyles
    </head>
    <body>
        <livewire:render-probe />
        @livewireScripts
    </body>
    </html>
    HTML));

Route::middleware(['web', 'auth', 'verified'])->get('/rendering/widgets', fn () => Blade::render(<<<'HTML'
    <!doctype html>
    <html lang="en">
    <head>
        <title>Embedded chats</title>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/brand/favicon.svg">
        <link rel="stylesheet" href="/vendor/wirechat/fonts/figtree.css">
        @vite(['resources/css/application.scss', 'resources/js/app.js'])
        @livewireStyles
        @wirechatStyles(panel: 'test')
    </head>
    <body>
        <button id="outside">Host</button>
        <main style="display: flex; gap: 20px; height: 660px">
            <section id="wide" style="width: 930px"><livewire:wirechat panel="test" /></section>
            <section id="narrow" style="width: 370px"><livewire:wirechat panel="test" /></section>
        </main>
        @livewireScripts
        @wirechatAssets(panel: 'test')
    </body>
    </html>
    HTML));

$app->handleRequest($request);
