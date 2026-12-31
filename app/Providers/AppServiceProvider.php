<?php

namespace App\Providers;

use App\Admin\SessionRegistry;
use App\Auth\LockedPasswordConfirmation;
use App\Broadcasting\AuthorizeChannel;
use App\Broadcasting\ReverbBroadcaster;
use App\Broadcasting\ReverbEvents;
use App\Broadcasting\ReverbServer;
use App\Broadcasting\ReverbSession;
use App\Broadcasting\TolerantPusherBroadcaster;
use App\Models\User;
use App\Security\BackupCommand;
use App\Security\BackupKeyCommand;
use App\Security\CacheConfigWithoutKey;
use App\Security\PrivateFiles;
use App\Security\ProjectPath;
use App\Security\RestoreCommand;
use App\Services\Account\AccountScreen;
use App\Services\Account\DemoHistory;
use Illuminate\Auth\Events\CurrentDeviceLogout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Foundation\Console\ConfigCacheCommand;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Laravel\Reverb\Protocols\Pusher\EventHandler;
use Laravel\Reverb\Protocols\Pusher\Server;
use Livewire\Drawer\Utils;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;
use Pusher\Pusher;
use Wirechat\Wirechat\Contracts\ConfirmsAccountPassword;
use Wirechat\Wirechat\Events\ConversationAccessRevoked;
use Wirechat\Wirechat\Ui\Screen;
use Wirechat\Wirechat\Ui\Screens;
use Wirechat\Wirechat\Ui\UiRequest;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Whether events reach a broadcaster; "null" and "log" deliver nothing.
     */
    public static function hasBroadcaster(): bool
    {
        return ! in_array(config('broadcasting.default'), [null, 'null', 'log'], true);
    }

    /**
     * Register services.
     */
    #[\Override]
    public function register(): void
    {
        // The private "local" disk is not served over HTTP.
        config(['filesystems.disks.local.serve' => false]);
        // "report.pdf" is a file name, not an address: only http(s), www and e-mail become links.
        config(['wirechat.message_url_parsing.allow_bare_domains' => false]);

        $this->letSqliteReadWhileWriting();
        $this->leaveRoomOnTheDisk();
        $this->fallBackWithoutRedis();
        $this->protectSecrets();
        $this->app->bind(ConfirmsAccountPassword::class, LockedPasswordConfirmation::class);

        $this->registerRealtime();
        // Who may open the Pulse dashboard, and what it records.
        $this->app->register(PulseServiceProvider::class);
    }

    /**
     * The disk also holds the database: uploads stop before it fills, and one
     * account cannot fill it alone. The WIRECHAT_* variables change the numbers.
     */
    protected function leaveRoomOnTheDisk(): void
    {
        foreach (['min_free_mb' => 2048, 'account_daily_mb' => 1024, 'account_total_mb' => 5120] as $limit => $megabytes) {
            config(['wirechat.storage.'.$limit => config('wirechat.storage.'.$limit) ?? $megabytes]);
        }
    }

    /**
     * Owner-only secret files, a config cache without the key and the manual encrypted backups.
     */
    protected function protectSecrets(): void
    {
        // Not from the console: its user may differ from the web server's, which would lose access.
        if (! $this->app->runningInConsole()) {
            PrivateFiles::restrict(
                (string) config('database.connections.sqlite.database'),
                $this->app->environmentFilePath(),
                base_path('keys'),
                ProjectPath::resolve((string) config('security.key_file')),
                ProjectPath::resolve((string) config('security.backup_key_file')),
            );
        }

        $this->app->extend(ConfigCacheCommand::class, static fn ($command, $app) => new CacheConfigWithoutKey($app['files']));
        $this->commands([BackupKeyCommand::class, BackupCommand::class, RestoreCommand::class]);
    }

    /**
     * What CACHE_STORE=failover and QUEUE_CONNECTION=failover mean here: Redis,
     * and while it is down files for the cache and the request itself for jobs.
     */
    protected function fallBackWithoutRedis(): void
    {
        config([
            'cache.stores.failover' => ['driver' => 'failover', 'stores' => ['redis', 'file']],
            'queue.connections.failover' => ['driver' => 'failover', 'connections' => ['redis', 'sync']],
            // A worker waits on Redis and takes a job at once, instead of sleeping.
            'queue.connections.redis.block_for' => 2,
        ]);
    }

    /**
     * Every tab's heartbeat writes. With a write-ahead log those writes do not
     * hold up readers. A transaction takes the write lock when it begins: under
     * WAL, one that reads first and writes later fails as soon as another
     * connection has written in between, whatever the busy timeout is.
     */
    protected function letSqliteReadWhileWriting(): void
    {
        config([
            'database.connections.sqlite.journal_mode' => 'wal',
            'database.connections.sqlite.transaction_mode' => 'IMMEDIATE',
            // PHP's own wait is a minute, longer than a request may run: a writer
            // gives up well before that and is told to try again (bootstrap/app.php).
            'database.connections.sqlite.busy_timeout' => 5000,
        ]);
    }

    /**
     * Livewire serves its unminified script while debugging, over twice the
     * bytes of the minified one on every full page load. The source map stays.
     */
    protected function serveMinifiedLivewire(): void
    {
        if (! config('app.debug')) {
            return;
        }

        Livewire::setScriptRoute(static fn () => Route::get(
            EndpointResolver::scriptPath(minified: false),
            static fn () => Utils::pretendResponseIsFile(base_path('vendor/livewire/livewire/dist/livewire'
                .(app('livewire')->isCspSafe() ? '.csp' : '').'.min.js')),
        ));
    }

    /**
     * The Reverb and Pusher drivers need the Pusher library, which arrives with
     * laravel/reverb, a development dependency of this repository. After
     * `composer install --no-dev` the application runs without realtime updates.
     */
    protected function registerRealtime(): void
    {
        $driver = config('broadcasting.connections.'.config('broadcasting.default').'.driver');

        if ($this->app->runningInConsole() && class_exists(Server::class)) {
            $this->app->bind(Server::class, ReverbServer::class);
            $this->app->bind(EventHandler::class, ReverbEvents::class);
        }

        if (($driver === 'reverb' && ! config('reverb.apps.apps'))
            || (in_array($driver, ['reverb', 'pusher'], true) && ! class_exists(Pusher::class))) {
            config(['broadcasting.default' => 'null']);
        }

        if (config('broadcasting.default') === 'reverb') {
            $this->registerReverbBroadcaster();
        }
    }

    /**
     * Registered early: the package resolves the broadcaster while booting, to
     * attach its channels, so the replacement has to be in place before that.
     */
    protected function registerReverbBroadcaster(): void
    {
        // A queue worker must propagate failures so its job can be retried. The
        // other queues run a job once, so there a failure has nobody to go to.
        $queue = config('queue.connections.'.config('queue.default').'.driver');
        $inRequest = in_array($queue, ['sync', 'deferred', 'background'], true) || ! $this->app->runningInConsole();
        if ($inRequest) {
            // Pusher puts a timeout of its own on every request, 30 seconds
            // unless it is set, so the client's alone does not count.
            config([
                'broadcasting.connections.reverb.client_options' => ['connect_timeout' => 1, 'timeout' => 3],
                'broadcasting.connections.reverb.options.timeout' => 3,
            ]);
        }

        $this->callAfterResolving(BroadcastManager::class, function (BroadcastManager $manager) use ($inRequest) {
            $manager->extend('reverb', function ($app, array $config) use ($inRequest) {
                $pusher = $app->make(BroadcastManager::class)->pusher($config);

                return $inRequest ? new TolerantPusherBroadcaster($pusher) : new ReverbBroadcaster($pusher);
            });
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // The application's own tables, kept out of database/migrations, which the package publishes.
        $this->loadMigrationsFrom(database_path('app-migrations'));

        $this->serveMinifiedLivewire();

        // The endpoints of the application's own Vue screens, beside the package's.
        UiRequest::also('account/ui/*', 'admin/ui/*');
        Screens::register(AccountScreen::class);
        $this->loadRoutesFrom(base_path('routes/account.php'));
        // Their script reads the Vue runtime, so it is printed only where one of them is drawn, or
        // the chat list or open chat, whose slots ask for them whatever their own stage is. Each
        // of those also means that the page has that runtime.
        View::composer('app::layouts.app-ui', static function (ViewContract $view): void {
            $view->with('appUi', array_any(
                [...AccountScreen::cases(), Screen::ChatList, Screen::Chat],
                app(Screens::class)->draws(...),
            ));
        });

        // Notification letters are Markdown, and names, reasons and answers go into
        // their lines: "[...](address)" must stay text and not become a link or image.
        Markdown::withSecuredEncoding();

        // The application's Vite entry is SCSS.
        config(['wirechat.stylesheet' => 'resources/css/app.scss']);

        // Livewire retains the chat assets across navigation and component updates.
        // Opening the profile editor also imports a module the page already loaded.
        Vite::usePreloadTagAttributes(static function (string $src, string $url, ?array $chunk, array $manifest): array|false {
            $entry = 'resources/js/app.js';
            $shared = ['resources/css/app.scss', $entry, ...($manifest[$entry]['imports'] ?? [])];

            if (! in_array($src, $shared, true)) {
                return [];
            }

            if (request()->header('X-Livewire-Navigate') === '1' || request()->hasHeader('X-Livewire') || UiRequest::matches(request())) {
                return false;
            }

            return ['data-chat-preload' => true];
        });

        if (static::hasBroadcaster()) {
            $this->configureBroadcasting();
        }

        // Login, registration and password reset pages.
        $this->app->register(AuthServiceProvider::class);
        // The pages under /admin.
        $this->app->register(AdminServiceProvider::class);
        // Reminders of birthdays and anniversaries.
        $this->app->register(OccasionServiceProvider::class);

        if ($this->app->environment(['local', 'testing'])) {
            User::saved(static function (User $user): void {
                if ($user->wasRecentlyCreated || $user->wasChanged('email_verified_at')) {
                    app(DemoHistory::class)->welcome($user);
                }
            });
            Event::listen(Login::class, static function (Login $event): void {
                if ($event->user instanceof User) {
                    app(DemoHistory::class)->welcome($event->user);
                }
            });
        }
    }

    /**
     * Realtime updates.
     */
    protected function configureBroadcasting(): void
    {
        if (config('broadcasting.default') !== 'reverb') {
            Broadcast::routes(['middleware' => ['web', 'auth']]);

            return;
        }

        Event::listen([Logout::class, CurrentDeviceLogout::class], static function (Logout|CurrentDeviceLogout $event): void {
            if ($event->guard === 'web' && request()->hasSession()) {
                ReverbSession::revoke(hash('sha256', request()->session()->getId()));
            }
        });

        Event::listen(ConversationAccessRevoked::class, static function (ConversationAccessRevoked $event): void {
            $type = (new User)->getMorphClass();

            app(SessionRegistry::class)->disconnect(array_column(
                array_filter($event->participants, static fn (array $participant): bool => $participant['type'] === $type),
                'id',
            ));
        });

        RateLimiter::for('wirechat-reverb', static function (Request $request): array {
            $user = $request->user();

            return [
                Limit::perMinute(config('reverb.auth_per_ip'))->by('ip:'.$request->ip()),
                Limit::perMinute(config('reverb.auth_per_minute'))->by('account:'.$user::class.':'.$user->getAuthIdentifier()),
            ];
        });

        // Keep the web group's request forgery protection. Laravel's default
        // broadcasting endpoint also accepts GET and excludes that middleware.
        if (! $this->app->routesAreCached()) {
            Route::post('/broadcasting/auth', AuthorizeChannel::class)
                ->middleware(['web', 'auth', 'verified', 'throttle:wirechat-reverb']);
        }
    }
}
