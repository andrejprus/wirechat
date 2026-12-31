<?php

namespace Wirechat\Wirechat;

use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Wirechat\Wirechat\Console\Commands\AutoArchiveChats;
use Wirechat\Wirechat\Console\Commands\CleanPhotos;
use Wirechat\Wirechat\Console\Commands\DeleteExpiredMessage;
use Wirechat\Wirechat\Console\Commands\InstallWirechat;
use Wirechat\Wirechat\Console\Commands\MakePanelCommand;
use Wirechat\Wirechat\Console\Commands\PrivatizeAttachments;
use Wirechat\Wirechat\Console\Commands\SetupNotifications;
use Wirechat\Wirechat\Console\Commands\SignMessages;
use Wirechat\Wirechat\Console\Commands\UpgradeMorphColumns;
use Wirechat\Wirechat\Console\Commands\VerifyMessages;
use Wirechat\Wirechat\Enums\ColorTone;
use Wirechat\Wirechat\Facades\WirechatColor;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Drawer;
use Wirechat\Wirechat\Livewire\Chat\Forward;
use Wirechat\Wirechat\Livewire\Chat\Group\AgeLimit;
use Wirechat\Wirechat\Livewire\Chat\Group\Countries as GroupCountries;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\PublicLobby;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Requests;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Create;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Links;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\ListLinks;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Send;
use Wirechat\Wirechat\Livewire\Chat\Group\Links\Show;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\AddMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chat\Group\Ownership as GroupOwnershipDrawer;
use Wirechat\Wirechat\Livewire\Chat\Group\Password as GroupPassword;
use Wirechat\Wirechat\Livewire\Chat\Group\Permissions;
use Wirechat\Wirechat\Livewire\Chat\Group\Rules as GroupRulesDrawer;
use Wirechat\Wirechat\Livewire\Chat\ImportantMessages;
use Wirechat\Wirechat\Livewire\Chat\Info;
use Wirechat\Wirechat\Livewire\Chat\LockScreen;
use Wirechat\Wirechat\Livewire\Chat\LockSettings;
use Wirechat\Wirechat\Livewire\Chat\SharedMedia;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\ChatsDrawer;
use Wirechat\Wirechat\Livewire\Chats\Lists as ChatsLists;
use Wirechat\Wirechat\Livewire\Chats\Requests as ChatsRequests;
use Wirechat\Wirechat\Livewire\Chats\Settings\ChatList as ChatsSettingsChatList;
use Wirechat\Wirechat\Livewire\Chats\Settings\DateAndTime as ChatsSettingsDateAndTime;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index as ChatsSettings;
use Wirechat\Wirechat\Livewire\Chats\Settings\Notifications as ChatsSettingsNotifications;
use Wirechat\Wirechat\Livewire\Chats\Settings\SecurityPrivacy as ChatsSettingsSecurityPrivacy;
use Wirechat\Wirechat\Livewire\Chats\Status as ChatsStatus;
use Wirechat\Wirechat\Livewire\Modals\Modal;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Livewire\Pages\Chat as View;
use Wirechat\Wirechat\Livewire\Pages\Chats as Index;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat;
use Wirechat\Wirechat\Middleware\BelongsToConversation;
use Wirechat\Wirechat\Middleware\EnsureUiPanelAccess;
use Wirechat\Wirechat\Middleware\EnsureUiScreen;
use Wirechat\Wirechat\Middleware\EnsureWirechatPanelAccess;
use Wirechat\Wirechat\Middleware\PersistPanelMiddleware;
use Wirechat\Wirechat\Middleware\PinUiViewer;
use Wirechat\Wirechat\Middleware\SetCurrentPanel;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\ChatLocks;
use Wirechat\Wirechat\Services\ColorService;
use Wirechat\Wirechat\Services\MembershipMessages;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Services\WirechatEncryption;
use Wirechat\Wirechat\Services\WirechatService;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Color;
use Wirechat\Wirechat\Support\InviteLookups;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\MessageSignatures;
use Wirechat\Wirechat\Support\PanelContext;
use Wirechat\Wirechat\Support\ParticipantChannel;
use Wirechat\Wirechat\Support\SQLiteConnectionFactory;
use Wirechat\Wirechat\Support\SQLiteDatabaseManager;
use Wirechat\Wirechat\Ui\Screens;
use Wirechat\Wirechat\Ui\UiErrors;
use Wirechat\Wirechat\Ui\UiRequest;
use Wirechat\Wirechat\View\Composers\AppLayout;
use Wirechat\Wirechat\View\Composers\AssetUrls;
use Wirechat\Wirechat\View\Composers\AttachmentAccept;
use Wirechat\Wirechat\View\Composers\AttachmentBubble;
use Wirechat\Wirechat\View\Composers\AudioPlayer;
use Wirechat\Wirechat\View\Composers\ChatFooter;
use Wirechat\Wirechat\View\Composers\ChatHeader;
use Wirechat\Wirechat\View\Composers\ChatListLastLine;
use Wirechat\Wirechat\View\Composers\ChatListResults;
use Wirechat\Wirechat\View\Composers\ChatMenu;
use Wirechat\Wirechat\View\Composers\ChatsHeader;
use Wirechat\Wirechat\View\Composers\ChatStatusLine;
use Wirechat\Wirechat\View\Composers\ComponentViewData;
use Wirechat\Wirechat\View\Composers\ConversationList;
use Wirechat\Wirechat\View\Composers\ErrorPage;
use Wirechat\Wirechat\View\Composers\FileAttachment;
use Wirechat\Wirechat\View\Composers\Glyph;
use Wirechat\Wirechat\View\Composers\GroupInvitePreview;
use Wirechat\Wirechat\View\Composers\Icon;
use Wirechat\Wirechat\View\Composers\ImageAttachment;
use Wirechat\Wirechat\View\Composers\InvitePage;
use Wirechat\Wirechat\View\Composers\MediaViewerConfig;
use Wirechat\Wirechat\View\Composers\MessageBubble;
use Wirechat\Wirechat\View\Composers\MessageList;
use Wirechat\Wirechat\View\Composers\PageLayout;
use Wirechat\Wirechat\View\Composers\PhotoEditorConfig;
use Wirechat\Wirechat\View\Composers\PhotoTagList;
use Wirechat\Wirechat\View\Composers\PinnedBar;
use Wirechat\Wirechat\View\Composers\PresenceConfig;
use Wirechat\Wirechat\View\Composers\RecordingPlayer;
use Wirechat\Wirechat\View\Composers\ReplyPreview;
use Wirechat\Wirechat\View\Composers\SelectGlyphs;
use Wirechat\Wirechat\View\Composers\SharedMediaData;
use Wirechat\Wirechat\View\Composers\Toast;
use Wirechat\Wirechat\View\Composers\UploadEdit;
use Wirechat\Wirechat\View\Composers\UserStatus;
use Wirechat\Wirechat\View\Composers\VideoPlayer;
use Wirechat\Wirechat\View\Composers\VueChatList;

use function Livewire\before;

class WirechatServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        /**
         * Register default colors first so that when panel colors are registerd they would take presedence
         */
        $this->bootColors();

        // Register the command if we are using the application via the CLI
        if ($this->app->runningInConsole()) {
            $this->commands([
                AutoArchiveChats::class,
                CleanPhotos::class,
                DeleteExpiredMessage::class,
                SignMessages::class,
                VerifyMessages::class,
                PrivatizeAttachments::class,
                InstallWirechat::class,
                SetupNotifications::class,
                MakePanelCommand::class,
                UpgradeMorphColumns::class,
            ]);
        }

        $this->registerPolicies();
        $this->loadLivewireComponents();
        $this->configureRateLimiting();

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/secret.php');
        $this->app->make(SecretChats::class)->guard();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'wirechat');
        $this->loadBladeComponents();
        $this->registerViewComposers();

        // publish views
        if ($this->app->runningInConsole()) {
            // Publish views
            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/wirechat'),
            ], 'wirechat-views');

            // Self-hosted emoji picker, emoji data and fonts. Laravel applications
            // republish the "laravel-assets" tag after every composer update.
            $this->publishes([
                __DIR__.'/../dist' => public_path('vendor/wirechat'),
            ], ['wirechat-assets', 'laravel-assets']);

            // The local application also keeps its auth strings and JSON files in lang/.
            $translations = [];
            foreach (glob(__DIR__.'/../lang/*/*.php') ?: [] as $file) {
                if (basename($file) !== 'auth.php') {
                    $translations[$file] = lang_path('vendor/wirechat/'.basename(dirname($file)).'/'.basename($file));
                }
            }
            $this->publishes($translations, 'wirechat-translations');

            // Opt-in: the designed pages for HTTP errors. The package never replaces a host's own by itself.
            $this->publishes([
                __DIR__.'/../stubs/errors' => resource_path('views/errors'),
            ], 'wirechat-error-pages');

            // publish config
            $this->publishes([
                __DIR__.'/../config/wirechat.php' => config_path('wirechat.php'),
            ], 'wirechat-config');

            // publish migrations
            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'wirechat-migrations');

            // update morphs column migration
            $this->publishes([
                __DIR__.'/../stubs/upgradeMorphColumns.stub' => database_path('migrations/'.date('Y_m_d_His').'_upgrade_wirechat_morph_columns.php'),
            ], 'wirechat-update-morphs-migration');

            $this->publishes([
                __DIR__.'/../stubs/add_participant_id_to_messages_table.stub' => database_path('migrations/'.date('Y_m_d_His').'_add_participant_id_to_messages_table.php'),
            ], 'wirechat-upgrade-0.4');
        }

        /*
         * Broadcast channels are not part of the route cache, so loadRoutesFrom() is the
         * wrong helper here: it skips the file entirely once the application has cached
         * its routes. In production, where `route:cache` is part of almost every deploy
         * script, that leaves the chat with no channels at all — /broadcasting/auth
         * answers 403 and messages only appear after a page reload.
         */
        require __DIR__.'/../routes/channels.php';

        // load assets
        $this->loadAssets();

        // load styles
        $this->loadStyles();

        // load middleware
        $this->registerMiddlewares();

        // load translations
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'wirechat');
    }

    /**
     * Register the configured policies on the package's base models. Overridden
     * models inherit them, and policies registered by the application win.
     */
    public function registerPolicies(): void
    {
        $gate = $this->app->make(Gate::class);

        $policies = [
            Conversation::class => Facades\Wirechat::conversationPolicyClass(),
            Group::class => Facades\Wirechat::groupPolicyClass(),
            Message::class => Facades\Wirechat::messagePolicyClass(),
        ];

        foreach ($policies as $model => $policy) {
            if (! isset($gate->policies()[$model])) {
                $gate->policy($model, $policy);
            }
        }
    }

    protected function bootColors()
    {

        WirechatColor::register([
            'primary' => Color::Blue,
            'danger' => Color::Red,
            'success' => Color::Green,
            'warning' => Color::Amber,
            'info' => Color::Blue,
            'gray' => Color::Zinc,
            'dark' => Color::Zinc,
        ]);
    }

    #[\Override]
    public function register()
    {
        $this->app->scoped(Services\DateFormats::class);

        SQLiteDatabaseManager::restrictConnections($this->app['config']);
        $this->app->scoped(Privacy::class);
        $this->app->scoped(MessageSignatures::class);
        $this->app->scoped(SecretChats::class);
        $this->app->scoped(ChatLocks::class);
        $this->app->scoped(AgeRestrictions::class);
        // An application with its own limits on wrong passwords binds its own.
        $this->app->bindIf(Contracts\ConfirmsAccountPassword::class, Services\PasswordConfirmation::class);

        $this->app->singleton('db.factory', SQLiteConnectionFactory::class);
        $this->app->alias('db.factory', ConnectionFactory::class);
        $this->app->extend('db', static function (DatabaseManager $previous, $app) {
            $manager = SQLiteDatabaseManager::restrictManager($previous, $app['db.factory']);
            if (Model::getConnectionResolver() === $previous) {
                Model::setConnectionResolver($manager);
            }

            return $manager;
        });
        DB::clearResolvedInstance('db');

        $this->mergeConfigFrom(
            __DIR__.'/../config/wirechat.php',
            'wirechat'
        );

        // register facades
        $this->app->singleton('wirechat', function ($app) {
            return new WirechatService;
        });

        $this->app->singleton(ColorService::class, fn () => new ColorService);
        $this->app->singleton(WirechatEncryption::class, fn () => new WirechatEncryption);
        $this->app->singleton(WirechatSettingsManager::class, fn () => new WirechatSettingsManager);
        // One per request or job: it gathers what changed until the response is sent.
        $this->app->scoped(LiveUpdates::class);
        // Invite previews are looked up once per request or job, not once per process.
        $this->app->scoped(InviteLookups::class);
        $this->app->scoped(MembershipMessages::class);

        // Register PanelRegistry with auto-discovery
        // Bind PanelRegistry to the container
        $this->app->singleton(PanelRegistry::class, function ($app) {
            return new PanelRegistry;
        });
    }

    // custom methods for livewire components
    protected function loadLivewireComponents(): void
    {
        // Pages
        Livewire::component('wirechat.pages.index', Index::class);
        Livewire::component('wirechat.pages.view', View::class);

        // Chats
        Livewire::component('wirechat.chats', Chats::class);
        Livewire::component('wirechat.chats.drawer', ChatsDrawer::class);
        Livewire::component('wirechat.chats.lists', ChatsLists::class);
        Livewire::component('wirechat.chats.requests', ChatsRequests::class);
        Livewire::component('wirechat.chats.settings', ChatsSettings::class);
        Livewire::component('wirechat.chats.status', ChatsStatus::class);
        Livewire::component('wirechat.chats.settings.chat-list', ChatsSettingsChatList::class);
        Livewire::component('wirechat.chats.settings.notifications', ChatsSettingsNotifications::class);
        Livewire::component('wirechat.chats.settings.date-and-time', ChatsSettingsDateAndTime::class);
        Livewire::component('wirechat.chats.settings.security-privacy', ChatsSettingsSecurityPrivacy::class);

        // modal
        Livewire::component('wirechat.modal', Modal::class);

        Livewire::component('wirechat.new.chat', NewChat::class);
        Livewire::component('wirechat.new.group', NewGroup::class);

        // Chat/Group related components
        Livewire::component('wirechat.chat', Chat::class);
        Livewire::component('wirechat.chat.info', Info::class);
        Livewire::component('wirechat.chat.lock', LockScreen::class);
        Livewire::component('wirechat.chat.lock-settings', LockSettings::class);
        Livewire::component('wirechat.chat.group.info', GroupInfo::class);
        Livewire::component('wirechat.chat.drawer', Drawer::class);
        Livewire::component('wirechat.chat.shared', SharedMedia::class);
        Livewire::component('wirechat.chat.important', ImportantMessages::class);
        Livewire::component('wirechat.chat.group.members.add', AddMembers::class);
        Livewire::component('wirechat.chat.group.members.list', Members::class);
        Livewire::component('wirechat.chat.group.members.past', PastMembers::class);
        Livewire::component('wirechat.chat.group.members.banned', Banned::class);
        Livewire::component('wirechat.chat.group.permissions', Permissions::class);
        Livewire::component('wirechat.chat.group.countries', GroupCountries::class);
        Livewire::component('wirechat.chat.group.rules', GroupRulesDrawer::class);
        Livewire::component('wirechat.chat.group.ownership', GroupOwnershipDrawer::class);
        Livewire::component('wirechat.chat.group.age-limit', AgeLimit::class);
        Livewire::component('wirechat.chat.group.password', GroupPassword::class);
        Livewire::component('wirechat.chat.group.links.links', Links::class);
        Livewire::component('wirechat.chat.group.links.list', ListLinks::class);
        Livewire::component('wirechat.chat.group.links.create', Create::class);
        Livewire::component('wirechat.chat.group.links.show', Show::class);
        Livewire::component('wirechat.chat.group.join.lobby', Lobby::class);
        Livewire::component('wirechat.chat.group.join.public-lobby', PublicLobby::class);
        Livewire::component('wirechat.chat.group.join.requests', Requests::class);
        Livewire::component('wirechat.chat.forward', Forward::class);
        Livewire::component('wirechat.chat.group.links.send', Send::class);

        // Backwards-compatible aliases for existing integrations.
        Livewire::component('wirechat.chat.group.add-members', AddMembers::class);
        Livewire::component('wirechat.chat.group.members', Members::class);
        Livewire::component('wirechat.chat.group.past-members', PastMembers::class);
        Livewire::component('wirechat.chat.group.banned-members', Banned::class);
        Livewire::component('wirechat.chat.group.link.list', Links::class);
        Livewire::component('wirechat.chat.group.link.create', Create::class);
        Livewire::component('wirechat.chat.group.link.show', Show::class);
        Livewire::component('wirechat.chat.group.link.send', Send::class);
        Livewire::component('wirechat.chat.group.invite-link', Links::class);
        Livewire::component('wirechat.chat.group.create-invite-link', Create::class);
        Livewire::component('wirechat.chat.group.invite-link-details', Show::class);
        Livewire::component('wirechat.chat.group.send-invite-link', Send::class);

        // stand alone widget component
        Livewire::component('wirechat', Wirechat::class);
    }

    protected function configureRateLimiting(): void
    {
        // The endpoints of the Vue screens: budgets an account, above the limit of each action.
        // Syncing an open chat, which the page does by itself, has the larger one of its own.
        foreach (['wirechat-ui-read' => 240, 'wirechat-ui-write' => 120, 'wirechat-ui-sync' => 600] as $name => $perMinute) {
            RateLimiter::for($name, static function (Request $request) use ($perMinute): Limit {
                $user = $request->user();

                // By class and key: two participant models may share an id.
                return Limit::perMinute($perMinute)->by($user instanceof Model ? $user->getMorphClass().'|'.$user->getKey() : (string) $request->ip());
            });
        }

        RateLimiter::for('wirechat-invite', function (Request $request) {
            $token = (string) $request->route('token');
            $method = strtolower($request->method());
            $maxAttempts = $request->isMethod('POST') ? 10 : 30;

            return [
                Limit::perMinute($maxAttempts)->by(implode(':', [
                    'wirechat-invite',
                    $method,
                    $request->ip() ?? 'unknown',
                    $token,
                ])),
                // Trying one token after another counts against the address as a whole.
                Limit::perMinute(60)->by('wirechat-invite-ip:'.($request->ip() ?? 'unknown')),
            ];
        });
    }

    protected function registerMiddlewares(): void
    {
        $router = $this->app->make(Router::class);

        $router->aliasMiddleware('belongsToConversation', BelongsToConversation::class);
        $router->aliasMiddleware('wirechat.setPanel', SetCurrentPanel::class);
        $router->aliasMiddleware('wirechat.panelAccess', EnsureWirechatPanelAccess::class);

        Livewire::addPersistentMiddleware([SetCurrentPanel::class, PersistPanelMiddleware::class]);
        $arguments = new Support\RefusesUnbindableArguments;
        Livewire::listen('call', $arguments);
        before('call', $arguments->event(...));
        Livewire::listen('update', new Support\RefusesUnreachableKeys);

        $this->registerUi($router);
    }

    /**
     * What the endpoints of the Vue screens have where Livewire gave its components
     * the same: middleware, routes, input left as it was typed and refusals in one shape.
     */
    protected function registerUi(Router $router): void
    {
        // One per request: every part of a page hears the same.
        $this->app->scoped(Screens::class);

        $router->aliasMiddleware('wirechat.ui.viewer', PinUiViewer::class);
        $router->aliasMiddleware('wirechat.ui.panelAccess', EnsureUiPanelAccess::class);
        $router->aliasMiddleware('wirechat.ui.screen', EnsureUiScreen::class);

        // Message bodies and passwords must arrive unchanged, as they do in a Livewire update.
        $verbatim = static fn (Request $request): bool => UiRequest::matches($request);
        TrimStrings::skipWhen($verbatim);
        ConvertEmptyStringsToNull::skipWhen($verbatim);

        // Written by the browser itself, so not encrypted: see Ui\Screens.
        EncryptCookies::except(Screens::COOKIE);

        $this->callAfterResolving(
            ExceptionHandler::class,
            static function (ExceptionHandler $handler): void {
                if ($handler instanceof Handler) {
                    $handler->renderable(static fn (\Throwable $e, Request $request) => UiRequest::matches($request)
                        ? UiErrors::render($e, $request)
                        : null);
                }
            },
        );

        $this->loadRoutesFrom(__DIR__.'/../routes/ui.php');
    }

    /**
     * The variables of the package's partials are prepared in PHP, not in the views.
     */
    protected function registerViewComposers(): void
    {
        $composers = [
            'chat.partials.body' => MessageList::class,
            'chat.partials.message' => MessageBubble::class,
            'chat.partials.image' => ImageAttachment::class,
            'chat.partials.file' => FileAttachment::class,
            'chat.partials.group-invite' => GroupInvitePreview::class,
            'chat.partials.header' => ChatHeader::class,
            'chat.partials.status' => ChatStatusLine::class,
            'chat.partials.footer' => ChatFooter::class,
            'chat.partials.previews' => ReplyPreview::class,
            'chat.partials.upload-edit' => UploadEdit::class,
            'chat.partials.photo-editor' => PhotoEditorConfig::class,
            'chat.partials.photo-tags' => PhotoTagList::class,
            'chats.partials.header' => ChatsHeader::class,
            'chats.partials.chat-menu' => ChatMenu::class,
            'chats.partials.list' => ConversationList::class,
            'chats.partials.message-body' => ChatListLastLine::class,
            'chats.partials.results' => ChatListResults::class,
            'chats.partials.rows' => ConversationList::class,
            'presence' => PresenceConfig::class,
            'scripts' => AssetUrls::class,
            'chat.partials.media-viewer' => MediaViewerConfig::class,
            'chat.partials.pinned-bar' => PinnedBar::class,
            'chat.partials.shared-media' => SharedMediaData::class,
            'chat.shared-media' => SharedMediaData::class,
        ];

        foreach ($composers as $view => $composer) {
            ViewFactory::composer("wirechat::livewire.{$view}", $composer);
        }

        ViewFactory::composer(['wirechat::livewire.chat.partials.attach-menu', 'wirechat::livewire.chat.partials.previews'], AttachmentAccept::class);

        // Blade components and pages.
        foreach ([
            'components.appearance-script' => AssetUrls::class,
            'components.attachment-bubble' => AttachmentBubble::class,
            'components.audio-player' => AudioPlayer::class,
            'components.error-page' => ErrorPage::class,
            'components.glyph' => Glyph::class,
            'components.icon' => Icon::class,
            'components.message-alerts' => AssetUrls::class,
            'components.recording-player' => RecordingPlayer::class,
            'components.select' => SelectGlyphs::class,
            'components.toast' => Toast::class,
            'components.user-status' => UserStatus::class,
            'components.video' => VideoPlayer::class,
            'layouts.app' => AppLayout::class,
            'pages.chat' => PageLayout::class,
            'pages.chats' => PageLayout::class,
            'pages.invite' => InvitePage::class,
            'pages.invite-inactive' => InvitePage::class,
        ] as $view => $composer) {
            ViewFactory::composer("wirechat::{$view}", $composer);
        }

        ViewFactory::composer(['wirechat::pages.chat', 'wirechat::pages.chats', 'wirechat::livewire.pages.chat', 'wirechat::livewire.pages.chats'], VueChatList::class);

        foreach ([
            'chat.chat',
            'chat.group.age-limit',
            'chat.group.countries', 'chat.group.rules', 'chat.group.ownership',
            'chat.group.info',
            'chat.group.links.create',
            'chat.group.members.add',
            'chat.group.members.list',
            'chat.group.password',
            'chats.chats',
            'chats.requests',
            'chats.settings.index',
            'chats.settings.security-privacy',
            'new.group',
        ] as $view) {
            ViewFactory::composer("wirechat::livewire.{$view}", ComponentViewData::class);
        }
    }

    protected function loadBladeComponents(): void
    {
        $componentPath = __DIR__.'/../resources/views/components';

        Blade::anonymousComponentPath($componentPath, 'wirechat');

        foreach (File::allFiles($componentPath) as $file) {
            $component = Str::of($file->getRelativePathname())
                ->replace(DIRECTORY_SEPARATOR, '.')
                ->replace('\\', '.')
                ->beforeLast('.blade.php')
                ->toString();

            Blade::component("wirechat::components.{$component}", "wirechat::{$component}");
        }
    }

    /*
     * The directives only compile to a call: compiled views are cached and shared
     * by every request, so nothing that depends on the panel, the user or the
     * locale may be resolved while compiling.
     */
    protected function loadAssets(): void
    {
        Blade::directive('wirechatAssets', fn (string $expression = ''): string => '<?php echo \\'.self::class.'::renderAssets('.self::directiveArgument($expression).'); ?>');
    }

    protected function loadStyles(): void
    {
        Blade::directive('wirechatStyles', fn (string $expression = ''): string => '<?php echo \\'.self::class.'::renderStyles('.self::directiveArgument($expression).'); ?>');
    }

    /**
     * Turn the directive's expression into PHP: a bare panel id is quoted, and a
     * variable that the layout does not receive counts as "no panel".
     */
    private static function directiveArgument(string $expression): string
    {
        return match (true) {
            preg_match('/^(?!(?:null|true|false)$)[A-Za-z_][\w-]*$/i', $expression) === 1 => var_export($expression, true),
            preg_match('/^(?:panel\s*:\s*)?\$\w+$/', $expression) === 1 => $expression.' ?? null',
            default => $expression,
        };
    }

    /**
     * A layout can render a panel other than the one selected by the route.
     *
     * @param  Closure(?Panel, ?Authenticatable): string  $render
     */
    private static function renderDirective(Panel|string|null $panel, Closure $render): string
    {
        $current = match (true) {
            $panel instanceof Panel => $panel,
            filled($panel) => Facades\Wirechat::getPanel($panel),
            default => Facades\Wirechat::currentPanel(), // according to the route, or the default
        };

        if ($current === null) {
            return $render(null, auth()->user());
        }

        $context = new PanelContext;
        try {
            $guard = $context->activate($current);

            return $render($current, $guard === null ? null : auth($guard)->user());
        } finally {
            $context->restore();
        }
    }

    /**
     * Output of @wirechatAssets for the current request.
     */
    public static function renderAssets(Panel|string|null $panel = null): string
    {
        return self::renderDirective($panel, self::panelAssets(...));
    }

    private static function panelAssets(?Panel $currentPanel, ?Authenticatable $viewer): string
    {
        if ($viewer && $currentPanel && ! Access::panel($viewer, $currentPanel)) {
            return '';
        }

        $dialog = Blade::render('<x-wirechat::confirm-dialog :links="$links"/>', ['links' => (bool) $currentPanel?->warnsAboutExternalLinks()]);

        // A guest reads the rules behind an invite link, and they can hold links.
        if (! $viewer) {
            return $currentPanel?->warnsAboutExternalLinks() ? $dialog."\n".Blade::render('<x-wirechat::toast/>') : '';
        }

        $script = '';
        if ($viewer instanceof Model && $currentPanel?->hasWebPushNotifications() && $currentPanel->hasBroadcasting()) {
            $panelId = $currentPanel->getId();
            $script = view('wirechat::components.notifications', [
                'channel' => ParticipantChannel::for($panelId, $viewer),
                'panelId' => $panelId,
                'serviceWorkerPath' => $currentPanel->getServiceWorkerPath(),
            ])->render();
        }

        // The sound of a new message, on every page of the viewer's, with or without broadcasting.
        if ($viewer instanceof Model && $currentPanel !== null && Route::has($route = "wirechat.alerts.{$currentPanel->getId()}")) {
            $live = $script !== '';
            $script .= view('wirechat::components.message-alerts', [
                'url' => route($route, [], false),
                'channel' => ParticipantChannel::for($currentPanel->getId(), $viewer),
                // The notifications above announce messages as they are broadcast.
                'live' => $live,
            ])->render();
        }

        // What resources/js/wirechat/date-format.ts writes dates by.
        $formats = app(Services\DateFormats::class)->for($viewer);

        return '<span hidden data-wirechat-formats data-date="'.$formats->dateFormat->value.'" data-time="'.$formats->timeFormat->value.'"></span>'."\n"
            .Blade::render('@livewire("wirechat.modal")')."\n"
            .Blade::render('<x-wirechat::toast/>')."\n"
            .$dialog."\n"
            .$script;
    }

    /**
     * The palette of a panel alone, without looking up the viewer. Error pages use it.
     */
    public static function renderColors(?Panel $panel): string
    {
        return self::panelStyles($panel);
    }

    /**
     * Output of @wirechatStyles for the current request.
     */
    public static function renderStyles(Panel|string|null $panel = null): string
    {
        return self::renderDirective($panel, self::panelStyles(...));
    }

    private static function panelStyles(?Panel $currentPanel): string
    {
        $defaultPalettes = [
            'primary' => Color::Blue,
            'light' => Color::Zinc,
            'gray' => Color::Zinc,
            'dark' => Color::Zinc,
        ];

        $colors = $currentPanel?->getColors() ?? [];

        // White text sits on shade 600 and brand text uses 600 / 400. A palette
        // without them gets shades of its own 500, not the default blue.
        $custom = $colors['primary'] ?? null;

        if (is_array($custom) && isset($custom[500])) {
            $colors['primary'] += [
                400 => "color-mix(in oklab, {$custom[500]} 75%, white)",
                600 => "color-mix(in oklab, {$custom[500]} 85%, black)",
                700 => "color-mix(in oklab, {$custom[500]} 70%, black)",
            ];
        }

        foreach ($colors as $name => $palette) {
            if (isset($defaultPalettes[$name]) && is_array($palette)) {
                $colors[$name] = array_replace($defaultPalettes[$name], $palette);
            }
        }

        $primaryPalette = $colors['primary'] ?? $defaultPalettes['primary'];
        $grayPalette = $colors['gray'] ?? $defaultPalettes['gray'];
        $lightFallback = array_key_exists('light', $colors) ? $grayPalette : $defaultPalettes['light'];
        $lightPalette = $colors['light'] ?? $lightFallback;
        $darkPalette = $colors['dark'] ?? $defaultPalettes['dark'];

        $primary50 = $primaryPalette[50] ?? Color::Blue[50];
        $primary100 = $primaryPalette[100] ?? Color::Blue[100];
        $primary200 = $primaryPalette[200] ?? Color::Blue[200];
        $primary300 = $primaryPalette[300] ?? Color::Blue[300];
        $primary400 = $primaryPalette[400] ?? Color::Blue[400];
        $primary500 = $primaryPalette[500] ?? Color::Blue[500];
        $primary600 = $primaryPalette[600] ?? Color::Blue[600];
        $primary700 = $primaryPalette[700] ?? Color::Blue[700];
        $primary800 = $primaryPalette[800] ?? Color::Blue[800];
        $primary900 = $primaryPalette[900] ?? Color::Blue[900];
        $primary950 = $primaryPalette[950] ?? Color::Blue[950];

        $lightSecondary = $lightPalette[100] ?? Color::Zinc[100];
        $lightAccent = $lightPalette[50] ?? Color::Zinc[50];
        $lightBorder = $lightPalette[200] ?? Color::Zinc[200];
        $darkPrimary = $darkPalette[900] ?? Color::Zinc[900];
        $darkSecondary = $darkPalette[800] ?? Color::Zinc[800];
        $darkAccent = $darkPalette[700] ?? Color::Zinc[700];
        $darkBorder = $darkPalette[700] ?? Color::Zinc[700];
        $colorTone = $currentPanel?->getColorTone() ?? ColorTone::Soft;
        $toneLightBackground = 'color-mix(in srgb, var(--wc-primary-300) 35%, transparent)';
        $toneLightText = 'rgb(24 24 27)';
        $toneDarkBackground = 'color-mix(in srgb, var(--wc-primary-300) 40%, transparent)';
        $toneDarkText = '#fff';

        if ($colorTone === ColorTone::Solid) {
            $toneLightBackground = 'var(--wc-primary-600)';
            $toneLightText = '#fff';
            $toneDarkBackground = 'var(--wc-primary-600)';
        }

        return <<<HTML
                    <style>
                        :root {
                            --wc-primary-50: {$primary50};
                            --wc-primary-100: {$primary100};
                            --wc-primary-200: {$primary200};
                            --wc-primary-300: {$primary300};
                            --wc-primary-400: {$primary400};
                            --wc-primary-500: {$primary500};
                            --wc-primary-600: {$primary600};
                            --wc-primary-700: {$primary700};
                            --wc-primary-800: {$primary800};
                            --wc-primary-900: {$primary900};
                            --wc-primary-950: {$primary950};
                            --wc-brand-primary: var(--wc-primary-500);
                            --primary-50: {$primary50};
                            --primary-100:{$primary100};
                            --primary-200: {$primary200};
                            --primary-300: {$primary300};
                            --primary-400: {$primary400};
                            --primary-500: {$primary500};
                            --primary-600: {$primary600};
                            --primary-700: {$primary700};
                            --primary-800: {$primary800};
                            --primary-900: {$primary900};

                        --wc-light-primary: #fff;  /* white */
                        --wc-light-secondary: {$lightSecondary};/* --color-zinc-100 */
                        --wc-light-accent: {$lightAccent};/* --color-zinc-50 */
                        --wc-light-border: {$lightBorder};/* --color-zinc-200 */

                        --wc-dark-primary: {$darkPrimary}; /* --color-zinc-900 */
                        --wc-dark-secondary: {$darkSecondary};/* --color-zinc-800 */
                        --wc-dark-accent: {$darkAccent};/* --color-zinc-700 */
                        --wc-dark-border: {$darkBorder};/* --color-zinc-700 */

                        --wc-primary-tone-bg: {$toneLightBackground};
                        --wc-primary-tone-text: {$toneLightText};
                        --wc-primary-tone-dark-bg: {$toneDarkBackground};
                        --wc-primary-tone-dark-text: {$toneDarkText};
                    }
                    [x-cloak] {
                        display: none !important;
                    }
                </style>
        HTML;
    }
}
