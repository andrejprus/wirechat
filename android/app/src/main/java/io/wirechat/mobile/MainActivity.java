package io.wirechat.mobile;

import android.Manifest;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.graphics.Insets;
import android.net.Uri;
import android.net.http.SslError;
import android.os.Build;
import android.os.Bundle;
import android.provider.Settings;
import android.view.KeyEvent;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowInsets;
import android.view.WindowManager;
import android.view.inputmethod.EditorInfo;
import android.view.inputmethod.InputMethodManager;
import android.webkit.CookieManager;
import android.webkit.RenderProcessGoneDetail;
import android.webkit.SslErrorHandler;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebResourceResponse;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.EditText;
import android.widget.FrameLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;
import android.window.OnBackInvokedDispatcher;

import androidx.webkit.ProxyConfig;
import androidx.webkit.ProxyController;
import androidx.webkit.WebViewCompat;
import androidx.webkit.WebViewFeature;

import java.io.ByteArrayInputStream;
import java.io.IOException;
import java.security.cert.CertificateException;
import java.util.Collections;

import javax.net.ssl.SSLPeerUnverifiedException;

public final class MainActivity extends Activity {
    private static final String SETUP = "io.wirechat.mobile.SERVER";
    private static final int NETWORK = 100;
    private static final String LOCK = "io.wirechat.mobile.LOCK";
    private static final String NOTIFICATIONS = "io.wirechat.mobile.NOTIFICATIONS";
    /** On screen, so a signed-out session is plain to see. */
    static volatile boolean visible;
    private SharedPreferences preferences;
    private ScrollView setup;
    private EditText address;
    private FrameLayout browser;
    private LoadingStrip strip;
    private WebView web;
    private MediaChrome chrome;
    private Downloads downloads;
    private LocalTunnel tunnel;
    private Server server;
    private int generation;
    private boolean loading;
    private String chat;
    private UpdateGate update;
    private AppLock lock;
    private Permissions permissionScreen;
    /** The load that waits for the lock to open, by its generation. */
    private int held = -1;
    private final Runnable timeout = () -> showSetup(R.string.error_connect);
    /** What this screen was built with. */
    private String language;
    private String languageChoice;

    @Override protected void attachBaseContext(Context base) {
        super.attachBaseContext(Language.wrap(base));
    }

    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        // No screenshots, screen recordings or preview of a chat among the recent apps.
        getWindow().addFlags(WindowManager.LayoutParams.FLAG_SECURE);
        setContentView(R.layout.main);
        preferences = getSharedPreferences("wirechat", MODE_PRIVATE);
        language = Language.current(this);
        languageChoice = Language.choice(this);
        Shortcuts.publish(getApplicationContext());
        browser = findViewById(R.id.browser);
        strip = findViewById(R.id.loading_strip);
        setup = findViewById(R.id.setup);
        setup.setSmoothScrollingEnabled(android.animation.ValueAnimator.areAnimatorsEnabled());
        address = findViewById(R.id.address);
        View form = findViewById(R.id.form);
        View serverError = findViewById(R.id.server_error);
        View updating = findViewById(R.id.update);
        View asking = findViewById(R.id.permissions_form);
        View root = findViewById(R.id.root);
        // Keep the composer above the keyboard and both system bars. Limit the
        // width of the address form on tablets, never that of the chat itself.
        setup.addOnLayoutChangeListener((v, l, t, r, b, oldL, oldT, oldR, oldB) -> {
            int side = Math.max(0, (r - l - dp(448)) / 2);
            form.setPadding(side, 0, side, 0);
            serverError.setPadding(side, 0, side, 0);
            updating.setPadding(side, 0, side, 0);
            // Inside its own margin, which the screen keeps on a phone.
            int inner = Math.max(dp(24), side);
            asking.setPadding(inner, dp(24), inner, dp(24));
        });
        if (Build.VERSION.SDK_INT >= 30) {
            getWindow().setDecorFitsSystemWindows(false);
            root.setOnApplyWindowInsetsListener((v, insets) -> {
                Insets safe = insets.getInsets(WindowInsets.Type.systemBars()
                        | WindowInsets.Type.displayCutout() | WindowInsets.Type.ime());
                v.setPadding(safe.left, safe.top, safe.right, safe.bottom);
                return WindowInsets.CONSUMED;
            });
        }
        if (Build.VERSION.SDK_INT >= 33) {
            getOnBackInvokedDispatcher().registerOnBackInvokedCallback(
                    OnBackInvokedDispatcher.PRIORITY_DEFAULT, this::back);
        }
        ((TextView) findViewById(R.id.help)).setText(BuildConfig.LOCAL_SITE
                ? R.string.lan_help : R.string.web_help);
        findViewById(R.id.connect).setOnClickListener(v -> connect());
        // A fresh GET of the site, never a resubmission of the request that failed.
        findViewById(R.id.retry).setOnClickListener(v -> connect());
        findViewById(R.id.change_server).setOnClickListener(v -> showSetup(0));
        // Neighbouring phones need no server: offered wherever the server does not answer.
        for (int id : new int[]{R.id.nearby_from_setup, R.id.nearby_from_error}) {
            findViewById(id).setOnClickListener(v -> startActivity(new Intent(this, NearbyActivity.class)));
        }
        for (int id : new int[]{R.id.language_from_setup, R.id.language_from_error}) {
            findViewById(id).setOnClickListener(v -> startActivity(new Intent(this, LanguageActivity.class)));
        }
        findViewById(R.id.reset).setOnClickListener(v -> {
            address.setText(BuildConfig.DEFAULT_SERVER);
            connect();
        });
        address.setOnEditorActionListener((v, action, event) -> {
            if (action == EditorInfo.IME_ACTION_GO || (event != null && event.getKeyCode() == KeyEvent.KEYCODE_ENTER
                    && event.getAction() == KeyEvent.ACTION_DOWN)) {
                connect();
                return true;
            }
            return false;
        });
        address.setText(preferences.getString("address", BuildConfig.DEFAULT_SERVER));
        Notifier.channels(this);
        ((TextView) findViewById(R.id.version)).setText(getString(R.string.version_label, BuildConfig.VERSION_NAME));
        update = new UpdateGate(this);
        lock = new AppLock(this, preferences, this::unlocked);
        permissionScreen = new Permissions(this, preferences);
        if (state == null) handle(getIntent());
        if (SETUP.equals(getIntent().getAction()) || address.length() == 0) showSetup(0);
        else connect();
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    @Override protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        // May arrive before onStart: the time away counts before a chat is opened.
        lock.check();
        // No incoming URL or IP is trusted as a user selection.
        if (SETUP.equals(intent.getAction())) showSetup(0);
        else {
            handle(intent);
            update.again();
            if (web != null && !loading) openChat();
            else if (web == null && !loading && chat != null) connect();
        }
    }

    private void handle(Intent intent) {
        if (LOCK.equals(intent.getAction())) {
            lock.requestToggle();
            return;
        }
        if (NOTIFICATIONS.equals(intent.getAction())) {
            notificationSettings();
            return;
        }
        // Only the path of a chat on the site the user chose, whoever sent the intent.
        String path = intent.getStringExtra(Notifier.CHAT);
        if (path != null && path.matches("/chats/[A-Za-z0-9-]{1,64}")) chat = path;
    }

    private void openChat() {
        // Behind the lock a chat is not opened yet: it would count as read.
        if (chat == null || server == null || covered()) return;
        String path = chat;
        chat = null;
        web.loadUrl(server.origin + path);
    }

    void notificationSettings() {
        Intent settings = new Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS)
                .putExtra(Settings.EXTRA_APP_PACKAGE, getPackageName());
        try {
            startActivity(settings);
        } catch (ActivityNotFoundException missing) {
            Toast.makeText(this, R.string.notifications_off, Toast.LENGTH_LONG).show();
        }
    }

    /** A language picked on the site's own page replaces the one picked in the app. */
    private void siteLanguage(Server site) {
        String asked = Language.forSite(this);
        String kept = Site.cookie(CookieManager.getInstance().getCookie(site.origin), "wirechat_app_language");
        // Screens are rebuilt when next shown, and the cookie then matches.
        if (asked != null && kept != null && !kept.equals(asked) && Language.supported(kept)) {
            Language.choose(this, kept);
        }
    }

    /** Tells the service which chat is read right now, and whether there is a session to listen with. */
    private void follow(String url) {
        if (server == null || !server.owns(url)) return;
        String path = Uri.parse(url).getPath();
        if (path == null) return;
        MessageService.openPath = visible && !covered() ? path : null;
        if (path.equals("/login")) signedOut();
        if (path.equals("/chats") || path.startsWith("/chats/")) {
            preferences.edit().putBoolean("signed_in", true).apply();
            MessageService.start(this);
        }
        MessageService.poke();
    }

    /**
     * Drops what the phone kept of the account. The web storage stays: the pages
     * remove their drafts themselves, and keys may be kept there.
     */
    private void signedOut() {
        if (web == null || !preferences.getBoolean("signed_in", false)) return;
        preferences.edit().remove("signed_in").apply();
        Language.account(this, "");
        web.clearCache(true);
        web.clearHistory();
        new Notifier(this).clear();
    }

    private boolean covered() {
        // Nothing of a chat is on the screen of a required update.
        return lock.locked() && !update.blocking();
    }

    void applyLock() {
        boolean covered = covered();
        // A full-screen video would lie above the lock screen.
        if (covered && chrome != null) chrome.exitFullscreen();
        lock.cover(covered);
        // Permissions hides these too, and runs right after.
        AppLock.hide(browser, covered, ViewGroup.FOCUS_BEFORE_DESCENDANTS);
        AppLock.hide(setup, covered, ViewGroup.FOCUS_AFTER_DESCENDANTS);
        // Hidden from the page as well, so that nothing is read behind the lock.
        browser.setVisibility(covered && !loading ? View.INVISIBLE : View.VISIBLE);
        permissionScreen.update(loading || update.blocking(), covered);
        if (!covered && held == generation) {
            held = -1;
            openSite();
        }
    }

    /** The owner proved to be there. */
    private void unlocked() {
        applyLock();
        if (web == null) return;
        web.onResume();
        if (!loading) openChat();
        follow(web.getUrl());
    }

    void showSetup(int error) {
        update.leave();
        dispose();
        showPanel(R.id.form);
        findViewById(R.id.reset).setVisibility(BuildConfig.DEFAULT_SERVER.isEmpty()
                || BuildConfig.DEFAULT_SERVER.contentEquals(address.getText()) ? View.GONE : View.VISIBLE);
        TextView message = findViewById(R.id.failure);
        message.setVisibility(error == 0 ? View.GONE : View.VISIBLE);
        if (error != 0) message.setText(error);
    }

    /** The server answered, so its address is right: offer a retry instead of the setup form. */
    void showServerError() {
        update.leave();
        dispose();
        showPanel(R.id.server_error);
    }

    void showPanel(int panel) {
        setup.setVisibility(View.VISIBLE);
        findViewById(R.id.version).setVisibility(View.VISIBLE);
        for (int id : new int[]{R.id.progress, R.id.form, R.id.server_error, R.id.update}) {
            findViewById(id).setVisibility(id == panel ? View.VISIBLE : View.GONE);
        }
        applyLock();
    }

    int generation() {
        return generation;
    }

    /** The site, or the way to it, is what the user is looking at. */
    boolean showsSite() {
        return web != null || loading || update.blocking();
    }

    void remember(Server answered) {
        preferences.edit().putString("address", answered.address).apply();
    }

    void connect() {
        Server next = Server.parse(address.getText().toString(), BuildConfig.LOCAL_SITE);
        if (next == null) {
            showSetup(R.string.error_address);
            return;
        }
        update.leave();
        dispose();
        server = next;
        address.setText(server.address);
        address.clearFocus();
        getSystemService(InputMethodManager.class).hideSoftInputFromWindow(address.getWindowToken(), 0);
        loading = true;
        showPanel(R.id.progress);
        if (Build.VERSION.SDK_INT >= 37 && server.needsLocalNetwork()
                && checkSelfPermission(Manifest.permission.ACCESS_LOCAL_NETWORK) != PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[]{Manifest.permission.ACCESS_LOCAL_NETWORK}, NETWORK);
            return;
        }
        open();
    }

    /** The site loads only once no newer app is required. */
    private void open() {
        update.enter(server, this::openSite);
    }

    private void openSite() {
        // Behind the lock a page may never finish loading: it starts once the owner is in.
        if (covered()) {
            held = generation;
            return;
        }
        final int request = generation;
        strip.start();
        browser.postDelayed(timeout, 18000);
        identify(this::createSite);
    }

    /** Nothing of the site is loaded, and no cookie of it sent, before it proves to be the right one. */
    private void identify(Runnable proven) {
        if (BuildConfig.SERVER_KEY.isEmpty()) {
            proven.run();
            return;
        }
        final int request = generation;
        final Server target = server;
        Context context = getApplicationContext();
        new Thread(() -> {
            // 0: proven, -1: the server has no answer now, otherwise the message to show.
            int failure = 0;
            try (Site site = new Site(context, target)) {
                site.identify();
            } catch (Site.Impostor impostor) {
                failure = R.string.error_identity;
            } catch (Site.Unavailable unavailable) {
                failure = -1;
            } catch (IOException | RuntimeException failed) {
                failure = untrusted(failed) ? R.string.error_certificate : R.string.error_connect;
            }
            // Nothing right at this address: the computer may have been given another one.
            Server moved = failure > 0 ? Discovery.relocate(context, target) : null;
            int result = failure;
            runOnUiThread(() -> {
                if (isDestroyed() || request != generation) return;
                if (moved != null) {
                    remember(moved);
                    address.setText(moved.address);
                    connect();
                } else if (result == 0) proven.run();
                else if (result == -1) showServerError();
                else showSetup(result);
            });
        }, "wirechat-identity").start();
    }

    private static boolean untrusted(Throwable failure) {
        for (Throwable cause = failure; cause != null; cause = cause.getCause()) {
            if (cause instanceof CertificateException || cause instanceof SSLPeerUnverifiedException) return true;
        }
        return false;
    }

    private void createSite() {
        final int request = generation;
        try {
            web = new WebView(this);
        } catch (RuntimeException missingWebView) {
            showSetup(R.string.error_webview);
            return;
        }
        String previous = preferences.getString("origin", null);
        if (previous != null && !previous.equals(server.origin)) {
            MessageService.stop(this);
            // Different installations can share a parent domain or use different ports.
            // Web storage is kept apart by origin and may hold keys that nothing can restore.
            web.clearCache(true);
            CookieManager.getInstance().removeAllCookies(cleared -> {
                if (request == generation) load();
            });
        } else {
            load();
        }
    }

    @SuppressLint("SetJavaScriptEnabled")
    private void load() {
        final WebView view = web;
        final Server site = server;
        preferences.edit().putString("origin", site.origin).apply();
        // A language picked in the app is what its pages show too; without one the cookie goes.
        String picked = Language.forSite(this);
        CookieManager.getInstance().setCookie(site.origin, "wirechat_app_language="
                + (picked == null ? "; Max-Age=0" : picked + "; Max-Age=31536000") + "; Path=/; Secure; SameSite=Lax");
        WebSettings settings = view.getSettings();
        // Use density-independent page units. Text zoom must match the icon
        // grid, including when a Samsung keyboard resizes the viewport.
        settings.setTextZoom(100);
        settings.setSupportZoom(false);
        settings.setBuiltInZoomControls(false);
        settings.setDisplayZoomControls(false);
        settings.setJavaScriptEnabled(true); // Livewire and Alpine
        settings.setDomStorageEnabled(true);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(false);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        settings.setJavaScriptCanOpenWindowsAutomatically(false);
        settings.setSupportMultipleWindows(false);
        settings.setUserAgentString(Updater.userAgent(this));
        CookieManager.getInstance().setAcceptThirdPartyCookies(view, false);
        view.setBackgroundColor(getColor(R.color.canvas));
        view.setWebViewClient(new Client(site));
        chrome = new MediaChrome(this, view, site, percent -> {
            if (web == view) strip.progress(percent);
        });
        view.setWebChromeClient(chrome);
        downloads = new Downloads(this, view, site);
        if (WebViewFeature.isFeatureSupported(WebViewFeature.DOCUMENT_START_SCRIPT)) {
            WebViewCompat.addDocumentStartJavaScript(view, WebAssets.login(this), Collections.singleton(site.origin));
        }
        browser.addView(view, FrameLayout.LayoutParams.MATCH_PARENT, FrameLayout.LayoutParams.MATCH_PARENT);

        Runnable start = () -> {
            if (web != view) return;
            String path = "/";
            if (chat != null && !covered()) {
                path = chat;
                chat = null;
            }
            view.loadUrl(site.origin + path);
        };
        if (site.lanIp == null) {
            if (WebViewFeature.isFeatureSupported(WebViewFeature.PROXY_OVERRIDE)) {
                ProxyController.getInstance().clearProxyOverride(browser::post, start);
            } else {
                start.run();
            }
            return;
        }
        if (WebViewFeature.isFeatureSupported(WebViewFeature.PROXY_OVERRIDE)) {
            configureProxy(ProxyController.getInstance(), site, start);
        } else {
            showSetup(R.string.error_webview);
        }
    }

    private void configureProxy(ProxyController controller, Server site, Runnable start) {
        try {
            tunnel = new LocalTunnel(site.lanIp);
            ProxyConfig.Builder proxy = new ProxyConfig.Builder().addProxyRule(tunnel.proxyUrl());
            if (WebViewFeature.isFeatureSupported(WebViewFeature.PROXY_OVERRIDE_REVERSE_BYPASS)) {
                proxy.addBypassRule(Server.LAN_HOST).setReverseBypassEnabled(true);
            }
            controller.setProxyOverride(proxy.build(), browser::post, start);
        } catch (IOException unavailable) {
            showSetup(R.string.error_connect);
        }
    }

    private final class Client extends WebViewClient {
        private final Server site;
        /** The last page asked for, written off the UI thread. */
        private volatile String page;

        Client(Server site) {
            this.site = site;
        }

        @Override public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
            Uri uri = request.getUrl().normalizeScheme();
            if (site.owns(uri.toString())) return false;
            String scheme = uri.getScheme();
            if (view == web && request.isForMainFrame() && request.hasGesture()
                    && ("https".equals(scheme) || "http".equals(scheme) || "mailto".equals(scheme)
                    || "tel".equals(scheme))) {
                try {
                    startActivity(new Intent(Intent.ACTION_VIEW, uri).addCategory(Intent.CATEGORY_BROWSABLE));
                } catch (ActivityNotFoundException | SecurityException unavailable) {
                    Toast.makeText(MainActivity.this, R.string.error_link, Toast.LENGTH_SHORT).show();
                }
            } else if (request.isForMainFrame() && loading) {
                fail(view);
            }
            return true;
        }

        @Override public WebResourceResponse shouldInterceptRequest(WebView view, WebResourceRequest request) {
            if (request.isForMainFrame()) page = request.getUrl().toString();
            // POSTs do not always reach shouldOverrideUrlLoading.
            if (request.isForMainFrame() && !site.owns(request.getUrl().toString())) {
                return new WebResourceResponse("text/plain", "utf-8", 403, "Forbidden", null,
                        new ByteArrayInputStream(new byte[0]));
            }
            return null;
        }

        @Override public void onPageStarted(WebView view, String url, Bitmap favicon) {
            if (view != web) return;
            if (!site.owns(url)) {
                view.stopLoading();
                fail(view);
                return;
            }
            downloads.cancel();
            chrome.cancelRequests();
            strip.start();
        }

        @Override public void onPageFinished(WebView view, String url) {
            if (web == view && site.owns(url) && url.equals(view.getUrl())) strip.finish();
        }

        @Override public void onPageCommitVisible(WebView view, String url) {
            if (view != web || !site.owns(url)) return;
            if (!WebViewFeature.isFeatureSupported(WebViewFeature.DOCUMENT_START_SCRIPT)) {
                view.evaluateJavascript(WebAssets.login(MainActivity.this), null);
            }
            browser.removeCallbacks(timeout);
            loading = false;
            applyLock();
            setup.setVisibility(View.GONE);
            findViewById(R.id.version).setVisibility(View.GONE);
            preferences.edit().putString("address", site.address).apply();
            siteLanguage(site);
            follow(url);
            // A chat asked for while the page was loading.
            openChat();
        }

        @Override public void doUpdateVisitedHistory(WebView view, String url, boolean isReload) {
            // Chats opened inside the page change the address without loading one.
            if (view == web && !loading) follow(url);
        }

        @Override public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
            if (!request.isForMainFrame()) return;
            fail(view, error.getErrorCode() == ERROR_FAILED_SSL_HANDSHAKE
                    ? R.string.error_certificate : R.string.error_connect);
        }

        @Override public void onReceivedSslError(WebView view, SslErrorHandler handler, SslError error) {
            // Never proceed: no certificate problem is safe to pass over.
            handler.cancel();
            // Also reported for parts of a page, which only stay missing.
            String url = error.getUrl();
            if (site.owns(url) && (loading || url.equals(page))) fail(view, R.string.error_certificate);
        }

        @Override public void onReceivedHttpError(WebView view, WebResourceRequest request,
                                                  WebResourceResponse response) {
            if (request.isForMainFrame() && response.getStatusCode() == 426) {
                browser.post(() -> {
                    if (view == web) update.refused();
                });
                return;
            }
            if (!request.isForMainFrame() || response.getStatusCode() < 500) return;
            // Destroying the view drops the callbacks the error page still has to deliver.
            browser.post(() -> {
                if (view == web) showServerError();
            });
        }

        @Override public boolean onRenderProcessGone(WebView view, RenderProcessGoneDetail detail) {
            fail(view);
            return true;
        }

        private void fail(WebView view) {
            fail(view, R.string.error_connect);
        }

        private void fail(WebView view, int message) {
            browser.post(() -> {
                if (view == web) showSetup(message);
            });
        }
    }

    @Override public void onRequestPermissionsResult(int code, String[] permissions, int[] grants) {
        super.onRequestPermissionsResult(code, permissions, grants);
        if (code == Permissions.NOTIFY) {
            permissionScreen.answered();
            MessageService.poke();
        } else if (code == NETWORK && loading && web == null) {
            if (grants.length == 1 && grants[0] == PackageManager.PERMISSION_GRANTED) open();
            else showSetup(R.string.error_network);
        } else if (chrome != null) chrome.onPermissions(code);
    }

    @Override protected void onActivityResult(int code, int result, Intent data) {
        super.onActivityResult(code, result, data);
        if (code == AppLock.CONFIRM) {
            lock.onResult(result);
            return;
        }
        // onResume looks at what the user chose.
        if (code == UpdateGate.SOURCES) return;
        if (chrome != null) chrome.onResult(code, result, data);
        if (downloads != null) downloads.onResult(code, result, data);
    }

    // API 33+ registers the platform dispatcher in onCreate. This override only serves API 26–32.
    @SuppressLint("GestureBackNavigation")
    @SuppressWarnings("deprecation")
    @Override public void onBackPressed() {
        back();
    }

    private void back() {
        if (covered()) {
            moveTaskToBack(true);
            return;
        }
        if (chrome != null && chrome.exitFullscreen()) return;
        if (permissionScreen.showing()) {
            permissionScreen.later();
            return;
        }
        // Back leaves the app: there is nothing behind a required update.
        if (update.blocking()) moveTaskToBack(true);
        else if (loading) showSetup(0);
        else if (web != null && web.canGoBack()) web.goBack();
        else if (web != null) showSetup(0);
        else finish();
    }

    @Override protected void onPause() {
        if (web != null) {
            web.onPause();
            CookieManager.getInstance().flush();
        }
        visible = false;
        MessageService.openPath = null;
        MessageService.poke();
        super.onPause();
    }

    @Override protected void onResume() {
        super.onResume();
        // A pick made in the app redraws at once. The account's language, learnt while
        // a page is open, waits: rebuilding would load the page again.
        if (!java.util.Objects.equals(languageChoice, Language.choice(this))
                || (web == null && !loading && !language.equals(Language.current(this)))) {
            recreate();
            return;
        }
        visible = true;
        applyLock();
        if (web != null) {
            if (!covered()) web.onResume();
            follow(web.getUrl());
        }
        update.resume();
        lock.resume(covered());
    }

    @Override protected void onStart() {
        super.onStart();
        lock.start();
    }

    @Override protected void onStop() {
        lock.stop();
        super.onStop();
    }

    void dispose() {
        generation++;
        strip.reset();
        loading = false;
        browser.removeCallbacks(timeout);
        if (chrome != null) {
            chrome.cancelRequests();
            chrome.exitFullscreen();
            chrome = null;
        }
        if (downloads != null) {
            downloads.close();
            downloads = null;
        }
        if (web != null) {
            WebView previous = web;
            web = null;
            browser.removeView(previous);
            previous.destroy();
        }
        if (tunnel != null && WebViewFeature.isFeatureSupported(WebViewFeature.PROXY_OVERRIDE)) {
            tunnel.close();
            tunnel = null;
            ProxyController.getInstance().clearProxyOverride(browser::post, () -> {});
        }
    }

    @Override protected void onDestroy() {
        lock.destroy();
        update.destroy();
        dispose();
        super.onDestroy();
    }
}
