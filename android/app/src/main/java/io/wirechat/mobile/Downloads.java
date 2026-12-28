package io.wirechat.mobile;

import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.util.Base64;
import android.webkit.WebView;
import android.widget.Toast;

import androidx.webkit.JavaScriptReplyProxy;
import androidx.webkit.WebMessageCompat;
import androidx.webkit.WebViewCompat;
import androidx.webkit.WebViewFeature;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.IOException;
import java.io.OutputStream;
import java.util.Collections;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/** Save a same-origin download only to a document explicitly chosen by the user. */
final class Downloads {
    private static final int SAVE = 103;
    private static final int LIMIT = 50 * 1024 * 1024;
    private final ExecutorService io = Executors.newSingleThreadExecutor();
    private final Activity activity;
    private JavaScriptReplyProxy sender;
    private boolean ready;
    private int remaining;
    private int generation;
    // Accessed only by the serial IO executor.
    private OutputStream stream;

    Downloads(Activity activity, WebView web, Server site) {
        this.activity = activity;
        web.setDownloadListener((url, agent, disposition, type, length) -> notifyUser(R.string.error_save));
        if (!WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER)) return;
        if (!WebViewFeature.isFeatureSupported(WebViewFeature.DOCUMENT_START_SCRIPT)) return;
        WebViewCompat.addWebMessageListener(web, "wirechatSave", Collections.singleton(site.origin),
                (view, message, origin, main, reply) -> {
                    if (main && site.owns(origin.toString()) && site.owns(view.getUrl())
                            && message.getType() == WebMessageCompat.TYPE_STRING && !io.isShutdown()) {
                        receive(reply, message.getData());
                    }
                });
        WebViewCompat.addDocumentStartJavaScript(web, WebAssets.read(activity, "downloads.js"),
                Collections.singleton(site.origin));
    }

    private void receive(JavaScriptReplyProxy reply, String payload) {
        if (payload == null || payload.length() > 132000) return;
        if ("failed".equals(payload)) {
            fail();
            return;
        }
        if (sender == null && payload.startsWith("{")) {
            sender = reply;
            try {
                JSONObject info = new JSONObject(payload);
                long size = info.getLong("size");
                if (size < 0 || size > LIMIT) {
                    fail();
                    return;
                }
                remaining = (int) size;
                String name = info.optString("name").replaceAll("[\\p{Cntrl}/\\\\]", "_").trim();
                if (name.isEmpty() || name.length() > 200 || name.startsWith(".")) name = "Wirechat";
                String mime = info.optString("type");
                if (!mime.matches("[a-zA-Z0-9.+-]+/[a-zA-Z0-9.+-]+")) mime = "application/octet-stream";
                activity.startActivityForResult(new Intent(Intent.ACTION_CREATE_DOCUMENT)
                        .addCategory(Intent.CATEGORY_OPENABLE).setType(mime).putExtra(Intent.EXTRA_TITLE, name), SAVE);
            } catch (JSONException | ActivityNotFoundException | SecurityException invalid) {
                fail();
            }
            return;
        }
        if (sender != reply || !ready) return;
        ready = false;
        int id = generation;
        if ("done".equals(payload) && remaining == 0) {
            io.execute(() -> {
                try {
                    stream.close();
                    stream = null;
                    post(id, () -> {
                        cancel();
                        notifyUser(R.string.saved);
                    });
                } catch (IOException expired) {
                    post(id, this::fail);
                }
            });
        } else if (payload.startsWith("data:")) {
            int left = remaining;
            io.execute(() -> {
                try {
                    byte[] data = Base64.decode(payload.substring(5), Base64.DEFAULT);
                    if (data.length == 0 || data.length > left) throw new IOException("Invalid chunk size");
                    stream.write(data);
                    post(id, () -> {
                        remaining -= data.length;
                        next();
                    });
                } catch (IllegalArgumentException | IOException invalid) {
                    post(id, this::fail);
                }
            });
        } else fail();
    }

    void onResult(int code, int result, Intent data) {
        if (code != SAVE || sender == null) return;
        if (result != Activity.RESULT_OK || data == null) {
            cancel();
            return;
        }
        Uri uri = data.getData();
        if (uri == null || !"content".equals(uri.getScheme())
                || activity.checkUriPermission(uri, android.os.Process.myPid(), android.os.Process.myUid(),
                Intent.FLAG_GRANT_WRITE_URI_PERMISSION) != PackageManager.PERMISSION_GRANTED) {
            fail();
            return;
        }
        int id = generation;
        io.execute(() -> {
            try {
                stream = activity.getContentResolver().openOutputStream(uri, "wt");
                if (stream == null) throw new IOException("No writable document");
                post(id, this::next);
            } catch (IOException | SecurityException unavailable) {
                post(id, this::fail);
            }
        });
    }

    private void post(int id, Runnable action) {
        activity.runOnUiThread(() -> {
            if (id == generation) action.run();
        });
    }

    private void next() {
        ready = true;
        if (WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER)) sender.postMessage("next");
    }

    private void notifyUser(int text) {
        Toast.makeText(activity, text, Toast.LENGTH_SHORT).show();
    }

    private void fail() {
        cancel();
        notifyUser(R.string.error_save);
    }

    void cancel() {
        generation++;
        ready = false;
        if (sender == null) return;
        if (WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER)) sender.postMessage("stop");
        sender = null;
        io.execute(() -> {
            if (stream == null) return;
            try {
                stream.close();
            } catch (IOException ignored) {
                // The picker or page was dismissed.
            }
            stream = null;
        });
    }

    void close() {
        cancel();
        io.shutdown();
    }
}
