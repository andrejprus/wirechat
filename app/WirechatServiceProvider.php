<?php

namespace Wirechat\Wirechat;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Wirechat\Wirechat\Console\Commands\InstallWirechat;
use Wirechat\Wirechat\Console\Commands\MakePanelCommand;
use Wirechat\Wirechat\Console\Commands\SetupNotifications;
use Wirechat\Wirechat\Console\Commands\UpgradeMorphColumns;
use Wirechat\Wirechat\Enums\ColorTone;
use Wirechat\Wirechat\Facades\WirechatColor;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Drawer;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chat\Group\Join\Lobby;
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
use Wirechat\Wirechat\Livewire\Chat\Group\Permissions;
use Wirechat\Wirechat\Livewire\Chat\Info;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\Chats\ChatsDrawer;
use Wirechat\Wirechat\Livewire\Chats\Requests as ChatsRequests;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index as ChatsSettings;
use Wirechat\Wirechat\Livewire\Chats\Settings\Notifications as ChatsSettingsNotifications;
use Wirechat\Wirechat\Livewire\Chats\Settings\SecurityPrivacy as ChatsSettingsSecurityPrivacy;
use Wirechat\Wirechat\Livewire\Modals\Modal;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Livewire\Pages\Chat as View;
use Wirechat\Wirechat\Livewire\Pages\Chats as Index;
use Wirechat\Wirechat\Livewire\Widgets\Wirechat;
use Wirechat\Wirechat\Middleware\BelongsToConversation;
use Wirechat\Wirechat\Middleware\EnsureWirechatPanelAccess;
use Wirechat\Wirechat\Middleware\PersistPanelMiddleware;
use Wirechat\Wirechat\Middleware\SetCurrentPanel;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Services\ColorService;
use Wirechat\Wirechat\Services\WirechatEncryption;
use Wirechat\Wirechat\Services\WirechatService;
use Wirechat\Wirechat\Services\WirechatSettingsManager;
use Wirechat\Wirechat\Support\Color;
use Wirechat\Wirechat\Support\InviteLookups;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\View\Composers\ChatFooter;
use Wirechat\Wirechat\View\Composers\ChatHeader;
use Wirechat\Wirechat\View\Composers\ChatsHeader;
use Wirechat\Wirechat\View\Composers\ComponentViewData;
use Wirechat\Wirechat\View\Composers\ConversationList;
use Wirechat\Wirechat\View\Composers\FileAttachment;
use Wirechat\Wirechat\View\Composers\GroupInvitePreview;
use Wirechat\Wirechat\View\Composers\ImageAttachment;
use Wirechat\Wirechat\View\Composers\MessageBubble;
use Wirechat\Wirechat\View\Composers\MessageList;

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
                InstallWirechat::class,
                SetupNotifications::class,
                MakePanelCommand::class,
                UpgradeMorphColumns::class,
            ]);
        }

        // Trigger auto-discovery
        //        app(\Wirechat\Wirechat\PanelRegistry::class)->autoDiscover();

        $this->registerPolicies();
        $this->loadLivewireComponents();
        $this->configureRateLimiting();

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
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
        Livewire::component('wirechat.chats.requests', ChatsRequests::class);
        Livewire::component('wirechat.chats.settings', ChatsSettings::class);
        Livewire::component('wirechat.chats.settings.notifications', ChatsSettingsNotifications::class);
        Livewire::component('wirechat.chats.settings.security-privacy', ChatsSettingsSecurityPrivacy::class);

        // modal
        Livewire::component('wirechat.modal', Modal::class);

        Livewire::component('wirechat.new.chat', NewChat::class);
        Livewire::component('wirechat.new.group', NewGroup::class);

        // Chat/Group related components
        Livewire::component('wirechat.chat', Chat::class);
        Livewire::component('wirechat.chat.info', Info::class);
        Livewire::component('wirechat.chat.group.info', GroupInfo::class);
        Livewire::component('wirechat.chat.drawer', Drawer::class);
        Livewire::component('wirechat.chat.group.members.add', AddMembers::class);
        Livewire::component('wirechat.chat.group.members.list', Members::class);
        Livewire::component('wirechat.chat.group.members.past', PastMembers::class);
        Livewire::component('wirechat.chat.group.members.banned', Banned::class);
        Livewire::component('wirechat.chat.group.permissions', Permissions::class);
        Livewire::component('wirechat.chat.group.links.links', Links::class);
        Livewire::component('wirechat.chat.group.links.list', ListLinks::class);
        Livewire::component('wirechat.chat.group.links.create', Create::class);
        Livewire::component('wirechat.chat.group.links.show', Show::class);
        Livewire::component('wirechat.chat.group.join.lobby', Lobby::class);
        Livewire::component('wirechat.chat.group.join.requests', Requests::class);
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
        RateLimiter::for('wirechat-invite', function (Request $request) {
            $token = (string) $request->route('token');
            $method = strtolower($request->method());
            $maxAttempts = $request->isMethod('POST') ? 10 : 30;

            return Limit::perMinute($maxAttempts)->by(implode(':', [
                'wirechat-invite',
                $method,
                $request->ip() ?? 'unknown',
                $token,
            ]));
        });
    }

    protected function registerMiddlewares(): void
    {
        $router = $this->app->make(Router::class);

        $router->aliasMiddleware('belongsToConversation', BelongsToConversation::class);
        $router->aliasMiddleware('wirechat.setPanel', SetCurrentPanel::class);
        $router->aliasMiddleware('wirechat.panelAccess', EnsureWirechatPanelAccess::class);

        Livewire::addPersistentMiddleware([SetCurrentPanel::class, PersistPanelMiddleware::class]);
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
            'chat.partials.footer' => ChatFooter::class,
            'chats.partials.header' => ChatsHeader::class,
            'chats.partials.list' => ConversationList::class,
        ];

        foreach ($composers as $view => $composer) {
            ViewFactory::composer("wirechat::livewire.{$view}", $composer);
        }

        foreach ([
            'chat.chat',
            'chat.group.info',
            'chat.group.links.create',
            'chat.group.members.add',
            'chat.group.members.list',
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

    private static function directivePanel(Panel|string|null $panel): ?Panel
    {
        return match (true) {
            $panel instanceof Panel => $panel,
            filled($panel) => Facades\Wirechat::getPanel($panel),
            default => Facades\Wirechat::currentPanel(), // according to the route, or the default
        };
    }

    /**
     * Output of @wirechatAssets for the current request.
     */
    public static function renderAssets(Panel|string|null $panel = null): string
    {
        if (! auth()->check()) {
            return '';
        }

        $currentPanel = self::directivePanel($panel);

        $script = '';

        if ($currentPanel?->hasWebPushNotifications()) {
            $panelId = $currentPanel->getId();
            $userId = auth()->id();
            $encodedType = MorphClassResolver::encode(auth()->user()?->getMorphClass());
            $privatePreviewDisabledTitle = json_encode(__('wirechat::chats.settings.notifications.preview_disabled.private_title'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            $privatePreviewDisabledBody = json_encode(__('wirechat::chats.settings.notifications.preview_disabled.private_body'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            $groupPreviewDisabledBody = json_encode(__('wirechat::chats.settings.notifications.preview_disabled.group_body'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            $groupNotificationFallbackTitle = json_encode(__('wirechat::chat.group.invite_link.page.labels.group_fallback'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

            $fallbackSenderName = json_encode(__('wirechat::chat.labels.user'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

            $script = <<<HTML
                         <script>
                            (function () {
                              // Runs again on wire:navigate, when DOMContentLoaded and load are long over.
                              const start = function() {
                                const listenerKey = "{$panelId}.{$encodedType}.{$userId}";
                                window.wirechatNotificationListeners ??= {};
                                if (window.wirechatNotificationListeners[listenerKey]) return;

                                if ('serviceWorker' in navigator) {
                                    const register = async () => {
                                        try {
                                            const registrations = await navigator.serviceWorker.getRegistrations();

                                            // Remove any old Wirechat SW
                                            const oldSw = registrations.find(reg =>
                                                reg.active?.scriptURL.includes("{$currentPanel->getServiceWorkerPath()}")
                                            );
                                            if (oldSw) await oldSw.unregister();

                                            // Register the current SW
                                            await navigator.serviceWorker.register("{$currentPanel->getServiceWorkerPath()}");
                                            console.log('Wirechat Service Worker registered/updated');
                                        } catch (err) {
                                            console.error('Wirechat Service Worker registration failed:', err);
                                        }
                                    };

                                    document.readyState === 'complete' ? register() : window.addEventListener('load', register, { once: true });
                                }

                                Echo.private(`{$panelId}.participant.{$encodedType}.{$userId}`)
                                    .listen('.Wirechat\\\\Wirechat\\\\Events\\\\NotifyParticipant', (e) => {
                                        if (window.Livewire) {
                                            if (e.is_request) {
                                                window.Livewire.dispatch('refresh-requests');
                                            } else {
                                                window.Livewire.dispatch('refresh-chats');
                                            }
                                        }

                                        if (e.redirect_url && !e.is_request && e.redirect_url !== window.location.href && e.notification?.enabled !== false) {
                                            if (Notification.permission === 'granted') {
                                                showNotification(e);
                                            } else if (Notification.permission !== 'denied') {
                                                Notification.requestPermission().then(permission => {
                                                    if (permission === 'granted') {
                                                        showNotification(e);
                                                    }
                                                });
                                            }
                                        }
                                });

                                window.wirechatNotificationListeners[listenerKey] = true;

                                function showNotification(e) {
                                    const senderName = e.message.sendable?.wirechat_name || {$fallbackSenderName};
                                    const showPreview = e.notification?.show_preview !== false;
                                    const privatePreviewDisabledTitle = {$privatePreviewDisabledTitle};
                                    const privatePreviewDisabledBody = {$privatePreviewDisabledBody};
                                    const groupPreviewDisabledBody = {$groupPreviewDisabledBody};
                                    const groupNotificationFallbackTitle = {$groupNotificationFallbackTitle};

                                    let title = senderName;
                                    let body  = showPreview ? (e.message.body || '') : privatePreviewDisabledBody.replace(':sender', senderName);
                                    let icon  = e.message.sendable?.wirechat_avatar_url;

                                    if (e.message.conversation.type === 'group') {
                                        title = e.notification?.conversation_name || e.message.conversation?.group?.name || groupNotificationFallbackTitle;
                                        body  = showPreview ? senderName + ': ' + (e.message.body || '') : groupPreviewDisabledBody.replace(':sender', senderName);
                                        icon  = e.notification?.conversation_avatar_url || e.message.conversation?.group?.cover_url;
                                    } else if (!showPreview) {
                                        title = privatePreviewDisabledTitle;
                                    }

                                    const options = {
                                        body: body,
                                        icon: icon,
                                        tag: 'wirechat-notification-' + e.message.conversation_id,
                                        renotify: true,
                                        data: {
                                            url: e.redirect_url,
                                            type: 'SHOW_NOTIFICATION',
                                            tab:`{$panelId}-wirechat-tab`,
                                            tag: 'wirechat-notification-' + e.message.conversation_id
                                        }
                                    };

                                    // Browsers throw a TypeError when `silent` is combined with `vibrate`.
                                    if (e.notification?.sound === false) {
                                        options.silent = true;
                                    } else {
                                        options.vibrate = [200, 100, 200];
                                    }

                                    if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
                                        navigator.serviceWorker.controller.postMessage({
                                            type: 'SHOW_NOTIFICATION',
                                            title: title,
                                            options: options
                                        });
                                    } else {
                                        new Notification(title, options);
                                    }
                                }
                              };

                              document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
                            })();
                         </script>
                      HTML;
        }

        return Blade::render('@livewire("wirechat.modal")')."\n"
            .Blade::render('<x-wirechat::toast/>')."\n"
            .$script;
    }

    /**
     * Output of @wirechatStyles for the current request.
     */
    public static function renderStyles(Panel|string|null $panel = null): string
    {
        $currentPanel = self::directivePanel($panel);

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
