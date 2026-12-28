package io.wirechat.mobile;

import android.Manifest;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.graphics.Insets;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.view.KeyEvent;
import android.view.View;
import android.view.WindowInsets;
import android.view.inputmethod.EditorInfo;
import android.view.inputmethod.InputMethodManager;
import android.webkit.CookieManager;
import android.webkit.RenderProcessGoneDetail;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebResourceResponse;
import android.webkit.WebSettings;
import android.webkit.WebStorage;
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
import java.util.Collections;

public final class MainActivity extends Activity {
    private static final String SETUP = "io.wirechat.mobile.SERVER";
    private static final int NETWORK = 100;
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
    private final Runnable timeout = () -> showSetup(R.string.error_connect);

    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        setContentView(R.layout.main);
        preferences = getSharedPreferences("wirechat", MODE_PRIVATE);
        browser = findViewById(R.id.browser);
        strip = findViewById(R.id.loading_strip);
        setup = findViewById(R.id.setup);
        setup.setSmoothScrollingEnabled(android.animation.ValueAnimator.areAnimatorsEnabled());
        address = findViewById(R.id.address);
        View form = findViewById(R.id.form);
        View serverError = findViewById(R.id.server_error);
        View root = findViewById(R.id.root);
        // Keep the composer above the keyboard and both system bars. Limit the
        // width of the address form on tablets, never that of the chat itself.
        setup.addOnLayoutChangeListener((v, l, t, r, b, oldL, oldT, oldR, oldB) -> {
            int side = Math.max(0, (r - l - dp(448)) / 2);
            form.setPadding(side, 0, side, 0);
            serverError.setPadding(side, 0, side, 0);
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
        if (SETUP.equals(getIntent().getAction()) || address.length() == 0) showSetup(0);
        else connect();
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    @Override protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        // No incoming URL, IP or intent extras are trusted as a user selection.
        if (SETUP.equals(intent.getAction())) showSetup(0);
    }

    private void showSetup(int error) {
        dispose();
        showPanel(R.id.form);
        findViewById(R.id.reset).setVisibility(BuildConfig.DEFAULT_SERVER.isEmpty()
                || BuildConfig.DEFAULT_SERVER.contentEquals(address.getText()) ? View.GONE : View.VISIBLE);
        TextView message = findViewById(R.id.failure);
        message.setVisibility(error == 0 ? View.GONE : View.VISIBLE);
        if (error != 0) message.setText(error);
    }

    /** The server answered, so its address is right: offer a retry instead of the setup form. */
    private void showServerError() {
        dispose();
        showPanel(R.id.server_error);
    }

    private void showPanel(int panel) {
        setup.setVisibility(View.VISIBLE);
        for (int id : new int[]{R.id.progress, R.id.form, R.id.server_error}) {
            findViewById(id).setVisibility(id == panel ? View.VISIBLE : View.GONE);
        }
    }

    private void connect() {
        Server next = Server.parse(address.getText().toString(), BuildConfig.LOCAL_SITE);
        if (next == null) {
            showSetup(R.string.error_address);
            return;
        }
        dispose();
        server = next;
        address.setText(server.address);
        address.clearFocus();
        getSystemService(InputMethodManager.class).hideSoftInputFromWindow(address.getWindowToken(), 0);
        showPanel(R.id.progress);
        loading = true;
        if (Build.VERSION.SDK_INT >= 37 && server.needsLocalNetwork()
                && checkSelfPermission(Manifest.permission.ACCESS_LOCAL_NETWORK) != PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[]{Manifest.permission.ACCESS_LOCAL_NETWORK}, NETWORK);
            return;
        }
        open();
    }

    private void open() {
        final int request = generation;
        strip.start();
        browser.postDelayed(timeout, 18000);
        try {
            web = new WebView(this);
        } catch (RuntimeException missingWebView) {
            showSetup(R.string.error_webview);
            return;
        }
        String previous = preferences.getString("origin", null);
        if (previous != null && !previous.equals(server.origin)) {
            // Different installations can share a parent domain or use different ports.
            web.clearCache(true);
            WebStorage.getInstance().deleteAllData();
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
            if (web == view) view.loadUrl(site.origin + "/");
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
            setup.setVisibility(View.GONE);
            preferences.edit().putString("address", site.address).apply();
        }

        @Override public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
            if (request.isForMainFrame()) fail(view);
        }

        @Override public void onReceivedHttpError(WebView view, WebResourceRequest request,
                                                  WebResourceResponse response) {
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
            browser.post(() -> {
                if (view == web) showSetup(R.string.error_connect);
            });
        }
    }

    @Override public void onRequestPermissionsResult(int code, String[] permissions, int[] grants) {
        super.onRequestPermissionsResult(code, permissions, grants);
        if (code == NETWORK && loading && web == null) {
            if (grants.length == 1 && grants[0] == PackageManager.PERMISSION_GRANTED) open();
            else showSetup(R.string.error_network);
        } else if (chrome != null) chrome.onPermissions(code);
    }

    @Override protected void onActivityResult(int code, int result, Intent data) {
        super.onActivityResult(code, result, data);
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
        if (chrome != null && chrome.exitFullscreen()) return;
        if (loading) showSetup(0);
        else if (web != null && web.canGoBack()) web.goBack();
        else if (web != null) showSetup(0);
        else finish();
    }

    @Override protected void onPause() {
        if (web != null) {
            web.onPause();
            CookieManager.getInstance().flush();
        }
        super.onPause();
    }

    @Override protected void onResume() {
        super.onResume();
        if (web != null) web.onResume();
    }

    private void dispose() {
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
        dispose();
        super.onDestroy();
    }
}
