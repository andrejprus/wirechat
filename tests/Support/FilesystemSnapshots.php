<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use Wirechat\Wirechat\WirechatServiceProvider;

if (! function_exists('wirechat_remove_path')) {
    function wirechat_remove_path(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }

        if (! is_dir($path)) {
            return;
        }

        try {
            $items = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($items as $item) {
                if ($item->isDir() && ! $item->isLink()) {
                    @rmdir($item->getPathname());
                } else {
                    @unlink($item->getPathname());
                }
            }

            @rmdir($path);
        } catch (UnexpectedValueException) {
            // Another cleanup may have already removed the directory.
        }
    }
}

/** Start with an empty host and use the publish paths registered by the real provider. */
function wirechat_create_filesystem_sandbox(): string
{
    $sandbox = sys_get_temp_dir().'/wirechat-command-sandbox-'.bin2hex(random_bytes(8));

    // Testbench tears the application down without running its termination callbacks.
    test()->beforeApplicationDestroyed(static function () use ($sandbox): void {
        wirechat_remove_path($sandbox);
    });

    foreach ([
        'app', 'bootstrap/cache', 'config', 'database/migrations', 'lang/vendor',
        'public/js/wirechat', 'resources/css', 'storage/app/public', 'storage/framework/cache/data',
        'storage/framework/sessions', 'storage/framework/testing', 'storage/framework/views', 'storage/logs',
    ] as $directory) {
        File::ensureDirectoryExists($sandbox.'/'.$directory);
    }

    File::put($sandbox.'/bootstrap/providers.php', "<?php\n\nreturn [\n];\n");

    $base = base_path().DIRECTORY_SEPARATOR;
    $provider = WirechatServiceProvider::class;
    $paths = ServiceProvider::pathsToPublish($provider);

    app()->setBasePath($sandbox);
    app()->useAppPath($sandbox.'/app');
    app()->useConfigPath($sandbox.'/config');
    app()->useDatabasePath($sandbox.'/database');
    app()->usePublicPath($sandbox.'/public');
    app()->useStoragePath($sandbox.'/storage');

    config()->set('filesystems.disks.public.root', storage_path('app/public'));
    config()->set('filesystems.links', [
        public_path('storage') => storage_path('app/public'),
    ]);

    foreach ($paths as $source => $destination) {
        if (! str_starts_with($destination, $base)) {
            throw new LogicException("Unexpected publish destination: {$destination}");
        }

        $target = base_path(substr($destination, strlen($base)));
        ServiceProvider::$publishes[$provider][$source] = $target;
        foreach (ServiceProvider::$publishGroups as $tag => $group) {
            if (isset($group[$source])) {
                ServiceProvider::$publishGroups[$tag][$source] = $target;
            }
        }
    }

    return $sandbox;
}
