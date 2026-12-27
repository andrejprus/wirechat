<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\Demo\Accounts;
use Database\Seeders\Demo\Dataset;
use Database\Seeders\Demo\DemoRunner;
use Database\Seeders\Demo\Manifest;
use Database\Seeders\Demo\Reports;
use Database\Seeders\Demo\Statistics;
use Database\Seeders\Demo\Tests\ContentAudit;
use Database\Seeders\WirechatDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Output\ConsoleOutput;
use Wirechat\Wirechat\Facades\Wirechat;

/** End-to-end host test. This script never accepts a database or disk path from the caller. */
if (PHP_SAPI !== 'cli' || ! isset($argv) || array_diff(array_slice($argv, 1), ['--standard', '--seeder', '--database-seeder', '--public-media'])) {
    exit(2);
}
$withDevelopmentAccounts = in_array('--database-seeder', $argv, true);
if ($withDevelopmentAccounts && in_array('--seeder', $argv, true)) {
    exit(2);
}
$publicMedia = in_array('--public-media', $argv, true);
$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$dir = sys_get_temp_dir().'/wc-exercise-'.bin2hex(random_bytes(12));
mkdir($dir, 0700);
register_shutdown_function(static fn () => (new Filesystem)->deleteDirectory($dir));
foreach (['logs', 'framework/cache/data', 'framework/sessions', 'framework/views', 'app/public', 'app/private'] as $folder) {
    mkdir($dir.'/storage/'.$folder, 0700, true);
}
touch($dir.'/fixture.sqlite');
foreach ([
    'LARAVEL_STORAGE_PATH' => $dir.'/storage', 'APP_CONFIG_CACHE' => $dir.'/config.php',
    'APP_ROUTES_CACHE' => $dir.'/routes.php', 'VIEW_COMPILED_PATH' => $dir.'/storage/framework/views',
    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $dir.'/fixture.sqlite', 'DB_URL' => '',
    'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://localhost', 'ADMIN_EMAILS' => '',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'BCRYPT_ROUNDS' => '5',
    'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'BROADCAST_CONNECTION' => 'null', 'MAIL_MAILER' => 'array', 'WIRECHAT_SEED_DEMO' => $withDevelopmentAccounts ? 'true' : 'false',
    'WIRECHAT_DEMO_PASSWORD' => 'null', 'WIRECHAT_DEMO_MEDIA' => 'null', 'LOG_CHANNEL' => 'stderr',
    'WIRECHAT_PROTECT_ATTACHMENTS' => $publicMedia ? 'false' : 'true', 'WIRECHAT_STORAGE_DISK' => 'public',
    'WIRECHAT_ENCRYPTION_ENABLED' => 'true',
] as $key => $value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
}
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
Dataset::ensure(storage_path() === $dir.'/storage' && DB::connection()->getDatabaseName() === $dir.'/fixture.sqlite'
    && DB::connection()->getDriverName() === 'sqlite' && app()->environment('testing'), 'Isolation failed.');
$seeder = in_array('--seeder', $argv, true);
$standard = $seeder || $withDevelopmentAccounts || in_array('--standard', $argv, true);
$profile = $standard ? 'standard' : 'small';
$start = hrtime(true);
try {
    Http::preventStrayRequests();
    Notification::fake();
    Mail::fake();
    Queue::fake();
    Dataset::ensure(Artisan::call('migrate', ['--no-interaction' => true]) === 0, 'Host migrations failed.');
    $output = new ConsoleOutput;
    if ($withDevelopmentAccounts) {
        Dataset::ensure(config('demo.with_database_seeder') === true, 'Host opt-in was not loaded.');
        config(['demo.with_database_seeder' => false]);
        Dataset::ensure(Artisan::call('db:seed') === 0 && User::count() === 5 && ! DB::table('demo_datasets')->exists(),
            'The default seeder should only install the five development accounts and their local history.');
        $sam = User::where('email', 'sam@example.test')->firstOrFail();
        Dataset::ensure(! $sam->conversations()->exists(), 'Sam should start without any conversations.');
        config(['demo.with_database_seeder' => true]);
    }

    // Compare every host row and every file in place, keeping only hashes.
    // SQLite's internal counters can advance when an owned row is removed.
    $measure = static function () use ($dir): array {
        $rows = $media = [];
        foreach (DB::table('sqlite_master')->where('type', 'table')->where('name', 'not like', 'sqlite_%')->pluck('name') as $table) {
            $digest = hash_init('sha256');
            foreach (DB::table($table)->orderBy('rowid')->cursor() as $row) {
                hash_update($digest, serialize($row));
            }
            $rows[$table] = hash_final($digest);
        }
        foreach (File::allFiles($dir.'/storage/app', true) as $file) {
            $media[$file->getRelativePathname()] = hash_file('sha256', $file->getPathname());
        }
        ksort($rows);
        ksort($media);

        return [$rows, $media];
    };
    $original = $measure();
    $args = $seeder ? ['--class' => WirechatDemoSeeder::class] : ['--profile' => $profile, '--profiling' => true];
    $begin = hrtime(true);
    $code = $withDevelopmentAccounts
        ? Artisan::call('db:seed', [], $output)
        : Artisan::call($seeder ? 'db:seed' : 'wirechat:demo', $args, $output);
    $elapsed = round((hrtime(true) - $begin) / 1e9, 3);
    Dataset::ensure($code === 0, 'Initial generation failed.');
    $row = DB::table('demo_datasets')->where('name', 'vilnius')->first();
    $s = Dataset::from([], json_decode($row->spec, true, flags: JSON_THROW_ON_ERROR));
    $m = new Manifest($s, $row->instance);
    $reports = (new Reports($m))->path();
    $statistics = json_decode(File::get($reports.'/statistics.json'), true, flags: JSON_THROW_ON_ERROR);
    $validation = json_decode(File::get($reports.'/validation.json'), true, flags: JSON_THROW_ON_ERROR);
    $users = Accounts::load($m);
    if ($withDevelopmentAccounts) {
        $others = User::whereNotIn('id', $m->ids('user'))->select('id');
        Dataset::ensure(User::count() === 105 && $others->count() === 5 && ! $sam->conversations()->exists()
            && ! $m->rows('participant')->whereIn('participantable_id', $others)->exists(),
            'Demo membership overlaps a development account.');
    }
    // Both serving policies use the same local fixture. No HTTP request leaves this process.
    $photo = $m->models['attachment']->newQuery()->whereIn('id', $m->ids('attachment'))
        ->where('attachable_type', Wirechat::messageModel()->getMorphClass())
        ->where('mime_type', 'image/jpeg')->firstOrFail();
    $disk = Storage::disk('public');
    Dataset::ensure($disk->exists($photo->file_path) && Wirechat::storage()->protectsAttachments() !== $publicMedia,
        'Fixture storage is inconsistent with the requested policy.');
    if ($publicMedia) {
        Dataset::ensure($photo->url === $disk->url($photo->file_path)
            && getimagesize($disk->path($photo->file_path))['mime'] === 'image/jpeg', 'Public photo must resolve to a valid disk image.');
    } else {
        Dataset::ensure($photo->url !== $disk->url($photo->file_path)
            && ! str_contains($photo->url, $photo->file_path), 'Protected photo URL exposed a storage path.');
    }
    echo ($publicMedia ? 'Public' : 'Protected')." photo URL checked\n";
    $stats = [
        'command_seconds' => $elapsed, 'statistics' => $statistics, 'validation' => $validation,
        'directory' => (new Reports($m))->accounts($statistics),
        'files_bytes' => $m->files()->sum('bytes'), 'page_bytes' => Statistics::databaseBytes(),
        'reference' => $s->reference->toIso8601String(), 'size_on_disk' => filesize($dir.'/fixture.sqlite'),
    ];
    if ($standard) {
        $stats['quality'] = ContentAudit::run($m);
    }
    echo 'EVIDENCE ', json_encode($stats, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
    $files = $m->files()->orderBy('fixture')->pluck('sha256', 'path')->all();
    $count = $m->records()->count();
    $key = $users[1]->id;
    Dataset::ensure(Artisan::call('wirechat:demo', [], $output) === 0
        && $m->records()->count() === $count && Accounts::load($m)[1]->id === $key
        && $files === $m->files()->orderBy('fixture')->pluck('sha256', 'path')->all(), 'Rerun changed identity, records or files.');
    Dataset::ensure(Artisan::call('wirechat:demo:verify', [], $output) === 0 && ! DB::select('PRAGMA foreign_key_check'),
        'Verification failed.');
    Queue::assertNothingPushed();
    Notification::assertNothingSent();
    Mail::assertNothingSent();
    Mail::assertNothingQueued();
    Http::assertNothingSent();
    Dataset::ensure(Artisan::call('wirechat:demo:cleanup', [], $output) === 0, 'Cleanup failed.');
    if (! $withDevelopmentAccounts) {
        foreach (Manifest::KINDS as $kind) {
            Dataset::ensure(DB::table($m->table($kind))->count() === 0, "Leftover {$kind}.");
        }
    }
    Dataset::ensure(! DB::table('demo_datasets')->exists() && ! DB::select('PRAGMA foreign_key_check')
        && $measure() === $original, 'Cleanup changed pre-existing host records or files, or left generated data.');
    if ($withDevelopmentAccounts) {
        echo 'Host accounts preserved · Sam isolated · '.count($original[1])." original files unchanged\n";
    }
    echo strtoupper($profile).' audit passed in '.round((hrtime(true) - $start) / 1e9, 2)." s\n";
} catch (Throwable $e) {
    // The traditional seeder already removes any bindings from the diagnostic.
    $diagnostic = $e->getFile() === dirname(__DIR__, 2).'/WirechatDemoSeeder.php' ? $e->getMessage() : DemoRunner::error($e);
    fwrite(STDERR, $diagnostic."\n");
    exit(1);
}
