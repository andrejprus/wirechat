<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use Wirechat\Wirechat\WirechatServiceProvider;

/*
 * The repository is also an application around the package. Nothing of that
 * application may reach an application that requires the package.
 */

/** @return array<int, string> Files a publish tag copies, relative to the repository root. */
function publishedFiles(string $tag): array
{
    $root = realpath(dirname(__DIR__, 2));
    $files = [];

    foreach (array_keys(ServiceProvider::pathsToPublish(WirechatServiceProvider::class, $tag)) as $source) {
        $found = is_dir($source)
            // vendor:publish copies directories recursively.
            ? array_map(fn (SplFileInfo $file) => $file->getPathname(), File::allFiles($source, hidden: true))
            : [$source];

        foreach ($found as $file) {
            // Finder recreates these at any time; the test below keeps them out of the repository.
            if (basename($file) === '.DS_Store') {
                continue;
            }

            $files[] = str_replace($root.'/', '', realpath($file));
        }
    }

    // Another test in the same process can register a source under a second spelling.
    $files = array_values(array_unique($files));
    sort($files);

    return $files;
}

test('every publish tag yields package files only', function (string $tag, string $pattern) {
    $files = publishedFiles($tag);

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        expect($file)->toMatch($pattern);
    }
})->with([
    'views' => ['wirechat-views', '~^resources/views/(layouts/app|pages/(chat|chats|invite)|(livewire|components)/.+)\.blade\.php$~'],
    'assets' => ['wirechat-assets', '~^dist/~'],
    'laravel assets' => ['laravel-assets', '~^dist/~'],
    'translations' => ['wirechat-translations', '~^lang/('.implode('|', array_keys(SetLocale::LOCALES)).')/(chat|chats|errors|new|pages|validation|widgets)\.php$~'],
    'config' => ['wirechat-config', '~^config/wirechat\.php$~'],
    'migrations' => ['wirechat-migrations', '~^database/migrations/\d{4}_\d{2}_\d{2}_\d{6}_(create_wirechat_\w+_table|add_wirechat_\w+_indexes)\.php$~'],
    'morph upgrade' => ['wirechat-update-morphs-migration', '~^stubs/upgradeMorphColumns\.stub$~'],
    '0.4 upgrade' => ['wirechat-upgrade-0.4', '~^stubs/add_participant_id_to_messages_table\.stub$~'],
]);

test('no Finder metadata is tracked in a published directory', function () {
    exec('git -C '.escapeshellarg(dirname(__DIR__, 2)).' ls-files -- resources/views lang database/migrations dist', $tracked, $status);

    expect($status)->toBe(0)
        ->and(preg_grep('~(^|/)\.DS_Store$~', $tracked))->toBe([]);
});

test('the package has no publish tag that is not covered above', function () {
    $paths = ServiceProvider::pathsToPublish(WirechatServiceProvider::class);
    $covered = collect([
        'wirechat-views', 'wirechat-assets', 'laravel-assets', 'wirechat-translations', 'wirechat-config',
        'wirechat-migrations', 'wirechat-update-morphs-migration', 'wirechat-upgrade-0.4',
    ])->flatMap(fn (string $tag) => array_keys(ServiceProvider::pathsToPublish(WirechatServiceProvider::class, $tag)));

    expect(array_diff(array_keys($paths), $covered->all()))->toBe([]);
});

test('only the package namespace and its helpers are autoloaded for consumers', function () {
    $composer = json_decode(file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);

    expect($composer['autoload']['psr-4'])->toBe(['Wirechat\\Wirechat\\' => 'app/'])
        ->and($composer['autoload']['files'])->toContain('app/Support/helpers.php')
        ->and($composer['autoload-dev']['psr-4']['App\\'])->toBe('app/');
});

test('the distribution retains package code and translations in the shared directories', function () {
    $root = dirname(__DIR__, 2);
    $files = publishedFiles('wirechat-translations');
    $files[] = 'app/Support/helpers.php';

    foreach (File::allFiles($root.'/app') as $file) {
        if (str_contains($file->getContents(), 'namespace Wirechat\\Wirechat')) {
            $files[] = 'app/'.$file->getRelativePathname();
        }
    }

    // A directory marked export-ignore hides its entire subtree in a distribution.
    $paths = [];
    foreach ($files as $file) {
        for ($path = $file; $path !== '.'; $path = dirname($path)) {
            $paths[$path] = escapeshellarg($path);
        }
    }

    exec('git -C '.escapeshellarg($root).' check-attr export-ignore -- '.implode(' ', $paths), $output, $status);

    expect($files)->toContain('app/WirechatServiceProvider.php', 'lang/en/chat.php')
        ->and($status)->toBe(0)
        ->and($output)->toHaveCount(count($paths))
        ->and(preg_grep('/: export-ignore: set$/', $output))->toBe([]);
});

test('the tests never use the application or its database', function () {
    expect(realpath(base_path()))->not->toBe(realpath(dirname(__DIR__, 2)))
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:');
});

test('the application reads its environment in config files only', function () {
    $root = dirname(__DIR__, 2);
    $offenders = [];

    foreach (['app', 'bootstrap', 'routes', 'lang'] as $directory) {
        foreach (File::allFiles($root.'/'.$directory) as $file) {
            // bootstrap/cache holds generated files.
            if (! str_starts_with($file->getRelativePathname(), 'cache/')
                && preg_match('/\b(env|getenv)\s*\(|\$_ENV\b|\bEnv::get/', $file->getContents())) {
                $offenders[] = $directory.'/'.$file->getRelativePathname();
            }
        }
    }

    // `php artisan config:cache` leaves those reads empty.
    expect($offenders)->toBe([]);
});

test('the files of the application are not distributed', function (string $path) {
    exec('git -C '.escapeshellarg(dirname(__DIR__, 2)).' check-attr export-ignore -- '.escapeshellarg($path), $output);

    expect(file_exists(dirname(__DIR__, 2).'/'.$path))->toBeTrue()
        ->and($output)->toBe(["{$path}: export-ignore: set"]);
})->with([
    '.env.example', 'app/Application.php', 'app/Broadcasting', 'app/Http/Controllers/Auth', 'app/Http/Middleware',
    'app/Http/Requests/Auth', 'app/Livewire/Account', 'app/Models/Admin.php', 'app/Models/User.php', 'app/Providers',
    'app/Services/Account',
    'app/View/Composers/AuthField.php', 'app/View/Composers/AuthIcon.php', 'app/View/Composers/LocaleSelector.php',
    'app/views', 'artisan', 'bootstrap', 'config/admin.php', 'config/view.php', 'database/app-migrations',
    'database/seeders/DatabaseSeeder.php', 'lang/en/auth.php', 'lang/ru.json', 'resources/css/application.scss',
    'resources/js', 'routes/app.php', 'routes/auth.php', 'routes/console.php',
]);
