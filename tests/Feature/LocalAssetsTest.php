<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Finder\Finder;
use Wirechat\Wirechat\Support\Enums\EmojiPickerPosition;
use Wirechat\Wirechat\WirechatServiceProvider;
use Workbench\App\Models\User;

/*
 * The package and the demo must work without internet access: every script,
 * stylesheet, font and data file is served by the application itself.
 */

function packageRoot(): string
{
    return dirname(__DIR__, 2);
}

/** Hosts that may be written down: XML namespaces, the local demo and examples. */
function isLocalHost(string $host): bool
{
    return in_array($host, ['www.w3.org', 'localhost', '127.0.0.1', 'wirechat.test', 'example.com', 'example.test'], true);
}

/** External hosts named in a text, as absolute, protocol-relative or websocket URLs. */
function externalHosts(string $text): array
{
    preg_match_all('~(?:(?:https?|wss?):\\\\?/\\\\?/|(?<=["\'(=])//)([a-z0-9-]+(?:\.[a-z0-9-]+)+)~i', $text, $matches);

    return array_values(array_filter($matches[1], fn (string $host) => ! isLocalHost(strtolower($host))));
}

test('the matcher catches CDN urls', function (string $code) {
    expect(externalHosts($code))->not->toBeEmpty();
})->with([
    '<script src="https://cdn.jsdelivr.net/npm/x"></script>',
    '<link href="//fonts.bunny.net/css?family=figtree">',
    "background: url('https://unpkg.com/a.png')",
    "@import 'https://fonts.googleapis.com/css';",
    'script.src = "https:\/\/cdn.example.org\/x.js"',
]);

test('no shipped or demo file names an external host', function () {
    $root = packageRoot();

    $folders = array_filter(array_map(fn (string $folder) => "{$root}/{$folder}", [
        'config', 'database', 'dist', 'lang', 'resources', 'routes', 'src', 'stubs', 'public/brand',
        'workbench/app', 'workbench/config', 'workbench/database', 'workbench/lang', 'workbench/resources', 'workbench/routes',
    ]), is_dir(...));

    $files = Finder::create()->files()->in($folders)
        ->name(['*.php', '*.blade.php', '*.js', '*.mjs', '*.css', '*.scss', '*.json', '*.svg', '*.stub', '*.html']);

    $found = [];

    foreach ($files as $file) {
        foreach (array_unique(externalHosts($file->getContents())) as $host) {
            $found[] = str_replace("{$root}/", '', $file->getPathname()).": {$host}";
        }
    }

    foreach (['workbench/sw.js', 'workbench/demo-env.php', 'workbench/vite.config.js', 'public/index.php'] as $file) {
        foreach (externalHosts(file_get_contents("{$root}/{$file}")) as $host) {
            $found[] = "{$file}: {$host}";
        }
    }

    expect($found)->toBe([]);
});

test('a rendered chat only loads local assets', function (EmojiPickerPosition $position) {
    testPanelProvider()->emojiPicker(position: $position);

    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create(['name' => 'John']));

    Auth::login($auth);

    $html = $this->withoutVite()
        ->get(testPanelProvider()->chatRoute($conversation->id))
        ->assertOk()
        ->getContent();

    preg_match_all('~(?:\s(?:src|data-source)=|<link\b[^>]*?\shref=)["\']([^"\']+)~i', $html, $matches);

    $external = array_filter($matches[1], function (string $url) {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && ! isLocalHost($host);
    });

    expect($external)->toBe([])
        ->and($html)->not->toContain('jsdelivr', 'fonts.bunny', 'unpkg.com')
        ->toContain('vendor/wirechat/fonts/figtree.css', 'data-source="'.asset('vendor/wirechat/emoji/data.json').'"')
        ->toContain('picker.js');
})->with([EmojiPickerPosition::Floating, EmojiPickerPosition::Docked]);

test('the self-hosted files exist and are publishable', function () {
    foreach (['emoji/picker.js', 'emoji/data.json', 'fonts/figtree.css'] as $file) {
        expect(packageRoot()."/dist/{$file}")->toBeFile();
    }

    preg_match_all('~url\(\./([^)]+)\)~', file_get_contents(packageRoot().'/dist/fonts/figtree.css'), $fonts);

    expect($fonts[1])->not->toBeEmpty();

    foreach ($fonts[1] as $font) {
        expect(packageRoot()."/dist/fonts/{$font}")->toBeFile();
    }

    foreach (['wirechat-assets', 'laravel-assets'] as $tag) {
        $paths = ServiceProvider::pathsToPublish(WirechatServiceProvider::class, $tag);

        expect(array_map(realpath(...), array_keys($paths)))->toContain(packageRoot().'/dist')
            ->and(array_values($paths))->toContain(public_path('vendor/wirechat'));
    }
});

test('the committed dist matches the locked npm versions', function () {
    $lock = json_decode(file_get_contents(packageRoot().'/workbench/package-lock.json'), true)['packages'];
    $built = json_decode(file_get_contents(packageRoot().'/dist/versions.json'), true);

    foreach ($built as $name => $version) {
        expect($version)->toBe($lock["node_modules/{$name}"]['version'], "Run `npm run build` in workbench/ after updating {$name}.");
    }
});
