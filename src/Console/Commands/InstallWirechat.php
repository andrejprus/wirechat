<?php

namespace Wirechat\Wirechat\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Wirechat\Wirechat\WirechatServiceProvider;

class InstallWirechat extends Command
{
    #[\Override]
    protected $signature = 'wirechat:install';

    #[\Override]
    protected $description = 'Install the Wirechat package and publish necessary files';

    public function handle()
    {
        $this->comment('Installing Wirechat Package...');

        // Publish configuration
        $this->comment('Publishing configuration...');
        if (! $this->configExists('wirechat.php')) {
            $this->publishConfiguration();
            $this->info('[✓] Published configuration');
        } else {
            if ($this->shouldOverwriteConfig()) {
                $this->comment('Overwriting configuration file...');
                $this->publishConfiguration(true);
            } else {
                $this->info('Existing configuration was not overwritten');
            }
        }

        // Generated files served by the application itself: always overwrite.
        $this->comment('Publishing assets...');
        $this->call('vendor:publish', [
            '--provider' => WirechatServiceProvider::class,
            '--tag' => 'wirechat-assets',
            '--force' => true,
        ]);
        $this->info('[✓] Published assets');

        // create storage sym link
        $this->comment('Creating storage symlink...');

        Artisan::call('storage:link');
        $this->info('[✓] Storage linked.');
        // Publish migrations
        $this->comment('Publishing migrations...');
        $this->publishMigrations();
        $this->info('[✓] Published migrations');

        // Create deafult panel
        $this->createDefaultPanel();

        $this->comment('Configuring frontend stylesheet...');
        $this->configureStylesheet();

        $this->info('[✓] Wirechat Package installed successfully.');
    }

    private function configExists($fileName)
    {
        return File::exists(config_path($fileName));
    }

    private function shouldOverwriteConfig()
    {
        return $this->confirm(
            'Config file already exists. Do you want to overwrite it?',
            false
        );
    }

    private function createDefaultPanel(): void
    {

        $this->call('make:wirechat-panel', [
            'id' => 'chats',
        ]);

    }

    private function publishConfiguration($forcePublish = false)
    {
        $params = [
            '--provider' => WirechatServiceProvider::class,
            '--tag' => 'wirechat-config',
        ];

        if ($forcePublish) {
            $params['--force'] = true;
        }
        $this->call('vendor:publish', $params);
    }

    private function publishMigrations()
    {
        $this->call('vendor:publish', [
            '--provider' => WirechatServiceProvider::class,
            '--tag' => 'wirechat-migrations',
        ]);
    }

    private function configureStylesheet(): void
    {
        $import = '../../vendor/wirechat/wirechat/resources/css/app.scss';
        $entries = array_values(array_filter([
            resource_path('css/app.css'),
            resource_path('css/app.scss'),
            resource_path('sass/app.scss'),
        ], File::exists(...)));

        if ($entries === []) {
            $this->warn('resources/css/app.css was not found. Add this import to your Tailwind CSS file:');
            $this->line("@import '{$import}';");

            return;
        }

        $configured = false;

        foreach ($entries as $entry) {
            $contents = $this->migrateStylesheetImport($entry, File::get($entry));

            $configured = $configured
                || str_contains($contents, 'vendor/wirechat/wirechat/resources/css/app.scss')
                || str_contains($contents, 'vendor/wirechat/wirechat-pro/resources/css/app.css');
        }

        if ($configured) {
            $this->info('[✓] Wirechat stylesheet already configured.');

            return;
        }

        $entry = $entries[0];
        $name = 'resources/'.basename(dirname($entry)).'/'.basename($entry);
        $contents = File::get($entry);

        // Sass passes an import through to Tailwind only in the url() form.
        $statement = str_ends_with($entry, '.scss') ? "@import url('{$import}');" : "@import '{$import}';";

        if (str_ends_with($entry, '.scss') && ! preg_match($this->tailwindImportPattern(), $contents)) {
            $this->warn("No Tailwind import was found in {$name}. Add this line to your Tailwind stylesheet:");
            $this->line($statement);

            return;
        }

        File::put($entry, $this->addStylesheetImport($contents, $statement));

        $this->info("[✓] Added Wirechat stylesheet import to {$name}");
    }

    /**
     * Point an import of the former app.css of the package at app.scss.
     */
    private function migrateStylesheetImport(string $path, string $contents): string
    {
        $sass = str_ends_with($path, '.scss');

        $updated = preg_replace_callback(
            '/@import\s+(?:url\(\s*)?([\'"])([^\'"\r\n]*vendor\/wirechat\/wirechat\/resources\/css\/app)\.css\1(?:\s*\))?/',
            fn (array $match): string => $sass
                ? "@import url('{$match[2]}.scss')"
                : "@import '{$match[2]}.scss'",
            $contents
        ) ?? $contents;

        if ($updated !== $contents) {
            File::put($path, $updated);

            $this->info('[✓] Updated the Wirechat stylesheet import to app.scss');
        }

        return $updated;
    }

    private function tailwindImportPattern(): string
    {
        return '/^\\s*@import\\s+[\'"]tailwindcss(?:\\/index\\.css)?[\'"][^;\\r\\n]*;/m';
    }

    private function addStylesheetImport(string $contents, string $import): string
    {
        $contents = rtrim($contents);
        $lines = preg_split('/\R/', $contents) ?: [];

        foreach ($lines as $index => $line) {
            if (preg_match($this->tailwindImportPattern(), $line) === 1) {
                array_splice($lines, $index + 1, 0, $import);

                return implode(PHP_EOL, $lines).PHP_EOL;
            }
        }

        return $import.PHP_EOL.PHP_EOL.$contents.PHP_EOL;
    }
}
