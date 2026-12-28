package io.wirechat.mobile;

import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.ActivityNotFoundException;
import android.content.ClipData;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.view.View;
import android.webkit.MimeTypeMap;
import android.webkit.PermissionRequest;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebView;
import android.widget.FrameLayout;
import android.widget.Toast;

import java.util.ArrayList;
import java.util.LinkedHashSet;
import java.util.Locale;
import java.util.Set;
import java.util.function.IntConsumer;

final class MediaChrome extends WebChromeClient {
    private static final int UPLOAD = 101;
    private static final int CAPTURE = 102;
    private final Activity activity;
    private final WebView web;
    private final Server site;
    private final IntConsumer progress;
    private ValueCallback<Uri[]> chooser;
    private PermissionRequest capture;
    private AlertDialog dialog;
    private View video;
    private CustomViewCallback fullscreen;

    MediaChrome(Activity activity, WebView web, Server site, IntConsumer progress) {
        this.activity = activity;
        this.web = web;
        this.site = site;
        this.progress = progress;
    }

    @Override public void onProgressChanged(WebView view, int percent) {
        progress.accept(percent);
    }

    @Override public boolean onShowFileChooser(WebView view, ValueCallback<Uri[]> callback,
                                               FileChooserParams params) {
        if (chooser != null || view != web || !site.owns(web.getUrl())) return false;
        int mode = params.getMode();
        if (mode != FileChooserParams.MODE_OPEN && mode != FileChooserParams.MODE_OPEN_MULTIPLE) return false;
        Set<String> types = new LinkedHashSet<>();
        for (String raw : params.getAcceptTypes()) {
            for (String token : raw.split(",")) {
                String type = token.trim().toLowerCase(Locale.ROOT);
                if (type.startsWith(".")) {
                    type = MimeTypeMap.getSingleton().getMimeTypeFromExtension(type.substring(1));
                }
                if (type != null && type.contains("/")) types.add(type);
            }
        }
        Intent intent = new Intent(Intent.ACTION_OPEN_DOCUMENT).addCategory(Intent.CATEGORY_OPENABLE)
                .setType(types.size() == 1 ? types.iterator().next() : "*/*")
                .putExtra(Intent.EXTRA_ALLOW_MULTIPLE, mode == FileChooserParams.MODE_OPEN_MULTIPLE);
        if (types.size() > 1) intent.putExtra(Intent.EXTRA_MIME_TYPES, types.toArray(new String[0]));
        chooser = callback;
        try {
            activity.startActivityForResult(intent, UPLOAD);
        } catch (ActivityNotFoundException | SecurityException unavailable) {
            finishChooser(null);
            Toast.makeText(activity, R.string.error_file, Toast.LENGTH_SHORT).show();
        }
        return true;
    }

    void onResult(int code, int result, Intent data) {
        if (code != UPLOAD || chooser == null) return;
        Set<Uri> uris = new LinkedHashSet<>();
        if (result == Activity.RESULT_OK && data != null && site.owns(web.getUrl())) {
            ClipData items = data.getClipData();
            if (items == null) addReadable(uris, data.getData());
            else for (int i = 0; i < items.getItemCount(); i++) addReadable(uris, items.getItemAt(i).getUri());
            if (uris.isEmpty()) Toast.makeText(activity, R.string.error_file, Toast.LENGTH_SHORT).show();
        }
        finishChooser(uris.isEmpty() ? null : uris.toArray(new Uri[0]));
    }

    private void addReadable(Set<Uri> uris, Uri uri) {
        if (uri != null && "content".equals(uri.getScheme()) && uri.getAuthority() != null
                && activity.checkUriPermission(uri, android.os.Process.myPid(), android.os.Process.myUid(),
                Intent.FLAG_GRANT_READ_URI_PERMISSION) == PackageManager.PERMISSION_GRANTED) uris.add(uri);
    }

    private void finishChooser(Uri[] uris) {
        ValueCallback<Uri[]> callback = chooser;
        chooser = null;
        if (callback != null) callback.onReceiveValue(uris);
    }

    @Override public void onPermissionRequest(PermissionRequest request) {
        if (capture != null || !web.hasWindowFocus() || !trusted(request)) {
            request.deny();
            return;
        }
        ArrayList<String> missing = new ArrayList<>();
        for (String resource : request.getResources()) {
            String permission = permissionFor(resource);
            if (permission == null) {
                request.deny();
                return;
            }
            if (activity.checkSelfPermission(permission) != PackageManager.PERMISSION_GRANTED) missing.add(permission);
        }
        capture = request;
        if (!missing.isEmpty()) {
            activity.requestPermissions(missing.toArray(new String[0]), CAPTURE);
            return;
        }
        // An Android grant can outlive a change of Wirechat server.
        dialog = new AlertDialog.Builder(activity).setTitle(site.origin).setMessage(R.string.media)
                .setPositiveButton(android.R.string.ok, (d, which) -> onPermissions(CAPTURE))
                .setNegativeButton(android.R.string.cancel, (d, which) -> deny())
                .setOnCancelListener(d -> deny()).show();
    }

    private boolean trusted(PermissionRequest request) {
        return site.owns(request.getOrigin().toString()) && site.owns(web.getUrl());
    }

    private static String permissionFor(String resource) {
        if (PermissionRequest.RESOURCE_AUDIO_CAPTURE.equals(resource)) return Manifest.permission.RECORD_AUDIO;
        if (PermissionRequest.RESOURCE_VIDEO_CAPTURE.equals(resource)) return Manifest.permission.CAMERA;
        return null;
    }

    void onPermissions(int code) {
        if (code != CAPTURE || capture == null) return;
        PermissionRequest request = capture;
        capture = null;
        if (!trusted(request)) {
            request.deny();
            return;
        }
        for (String resource : request.getResources()) {
            String permission = permissionFor(resource);
            if (permission == null || activity.checkSelfPermission(permission) != PackageManager.PERMISSION_GRANTED) {
                request.deny();
                return;
            }
        }
        request.grant(request.getResources());
    }

    private void deny() {
        if (capture != null) capture.deny();
        capture = null;
    }

    @Override public void onPermissionRequestCanceled(PermissionRequest request) {
        if (capture != request) return;
        capture = null;
        if (dialog != null) dialog.dismiss();
    }

    @Override public void onShowCustomView(View view, CustomViewCallback callback) {
        if (video != null) {
            callback.onCustomViewHidden();
            return;
        }
        video = view;
        fullscreen = callback;
        FrameLayout root = activity.findViewById(R.id.root);
        root.addView(video, FrameLayout.LayoutParams.MATCH_PARENT, FrameLayout.LayoutParams.MATCH_PARENT);
        web.setVisibility(View.INVISIBLE);
    }

    @Override public void onHideCustomView() {
        exitFullscreen();
    }

    boolean exitFullscreen() {
        if (video == null) return false;
        ((FrameLayout) activity.findViewById(R.id.root)).removeView(video);
        video = null;
        web.setVisibility(View.VISIBLE);
        fullscreen.onCustomViewHidden();
        fullscreen = null;
        return true;
    }

    void cancelRequests() {
        finishChooser(null);
        deny();
        if (dialog != null) dialog.dismiss();
        dialog = null;
    }
}
