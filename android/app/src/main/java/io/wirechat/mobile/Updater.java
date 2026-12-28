package io.wirechat.mobile;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageInfo;
import android.content.pm.PackageInstaller;
import android.os.Build;
import android.webkit.WebSettings;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.OutputStream;
import java.security.MessageDigest;
import java.security.NoSuchAlgorithmException;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/** The server's APK: whether it is newer than this one, fetching it and handing it to Android. */
final class Updater {
    static final class Release {
        private static final Pattern VERSION = Pattern.compile("([0-9]{1,4})\\.([0-9]{2})");

        final String version;
        final int code;
        private final String sha256;
        private final int size;

        private Release(JSONObject json) throws JSONException {
            version = json.getString("version");
            code = json.getInt("code");
            sha256 = json.getString("sha256");
            size = json.getInt("size");
            Matcher parts = VERSION.matcher(version);
            if (!parts.matches() || code != Integer.parseInt(parts.group(1)) * 100 + Integer.parseInt(parts.group(2))
                    || !sha256.matches("[0-9a-f]{64}") || size <= 0) {
                throw new JSONException("Not a release");
            }
        }

        boolean newer() {
            return code > BuildConfig.VERSION_CODE;
        }
    }

    /** Off the main thread, one request at a time. */
    static final ExecutorService WORKER = Executors.newSingleThreadExecutor();
    /** The session whose result counts; older ones were abandoned. */
    static volatile int session;
    private static final String CHANNEL = "updates";
    private static final int NOTIFICATION = 4;

    private Updater() {}

    /** Tells the server which version of the app is asking. */
    static String userAgent(Context context) {
        return WebSettings.getDefaultUserAgent(context) + " WirechatApp/" + BuildConfig.VERSION_NAME;
    }

    private static SharedPreferences preferences(Context context) {
        return context.getSharedPreferences("wirechat", Context.MODE_PRIVATE);
    }

    /**
     * What the site offers now, or null when it cannot be told. A newer version
     * is remembered, so that it is still required without a connection.
     */
    static Release check(Context context, Site site) {
        try {
            Site.Response response = site.get("/android/release");
            if (response.code != 200) return null;
            Release release = new Release(new JSONObject(response.text()));
            SharedPreferences.Editor editor = preferences(context).edit();
            String key = "update_required " + site.server.origin;
            if (release.newer()) editor.putString(key, release.version + " " + release.code);
            else editor.remove(key);
            editor.apply();
            return release;
        } catch (IOException | JSONException | RuntimeException unavailable) {
            return null;
        }
    }

    /** The version this site is known to require and that is not installed yet, or null. */
    static String required(Context context, String origin) {
        String key = "update_required " + origin;
        String[] stored = preferences(context).getString(key, "").split(" ");
        if (stored.length != 2) return null;
        if (Integer.parseInt(stored[1]) > BuildConfig.VERSION_CODE) return stored[0];
        preferences(context).edit().remove(key).apply();
        return null;
    }

    /** The APK of this release, checked before Android sees it. */
    static byte[] download(Context context, Site site, Release release) throws IOException {
        Site.Response response = site.get("/android/Wirechat.apk");
        if (response.code != 200 || response.body.length != release.size
                || !release.sha256.equals(sha256(response.body))) {
            throw new IOException("Not the published file");
        }
        // Android reads a package only from a file, which does not stay.
        File file = File.createTempFile("update", ".apk", context.getCacheDir());
        try {
            try (OutputStream output = new FileOutputStream(file)) {
                output.write(response.body);
            }
            PackageInfo info = context.getPackageManager().getPackageArchiveInfo(file.getPath(), 0);
            if (info == null || !context.getPackageName().equals(info.packageName)
                    || code(info) != release.code || !release.newer()) {
                throw new IOException("Not an update of this app");
            }
        } finally {
            if (!file.delete()) file.deleteOnExit();
        }
        return response.body;
    }

    @SuppressWarnings("deprecation")
    private static long code(PackageInfo info) {
        return Build.VERSION.SDK_INT >= 28 ? info.getLongVersionCode() : info.versionCode;
    }

    private static String sha256(byte[] data) throws IOException {
        try {
            StringBuilder hex = new StringBuilder();
            for (byte part : MessageDigest.getInstance("SHA-256").digest(data)) {
                hex.append(String.format(Locale.ROOT, "%02x", part));
            }
            return hex.toString();
        } catch (NoSuchAlgorithmException missing) {
            throw new IOException(missing);
        }
    }

    /** Android verifies the signature and reports to InstallResult. */
    static void install(Context context, byte[] apk) throws IOException {
        PackageInstaller installer = context.getPackageManager().getPackageInstaller();
        session = 0;
        for (PackageInstaller.SessionInfo old : installer.getMySessions()) {
            try {
                installer.abandonSession(old.getSessionId());
            } catch (SecurityException gone) {
                // Already finished.
            }
        }
        PackageInstaller.SessionParams params =
                new PackageInstaller.SessionParams(PackageInstaller.SessionParams.MODE_FULL_INSTALL);
        params.setAppPackageName(context.getPackageName());
        params.setSize(apk.length);
        // Honoured on Android 12+ for an app that updates itself; older ones ask.
        if (Build.VERSION.SDK_INT >= 31) {
            params.setRequireUserAction(PackageInstaller.SessionParams.USER_ACTION_NOT_REQUIRED);
        }
        int id = installer.createSession(params);
        try (PackageInstaller.Session writing = installer.openSession(id)) {
            try (OutputStream output = writing.openWrite("wirechat.apk", 0, apk.length)) {
                output.write(apk);
                writing.fsync(output);
            }
            session = id;
            // Written at once: the update ends this process.
            preferences(context).edit().putBoolean("updating", true).commit();
            // Mutable, as Android adds the result to this intent. It names our own receiver.
            PendingIntent result = PendingIntent.getBroadcast(context, id,
                    new Intent(context, InstallResult.class),
                    PendingIntent.FLAG_UPDATE_CURRENT
                            | (Build.VERSION.SDK_INT >= 31 ? PendingIntent.FLAG_MUTABLE : 0));
            writing.commit(result.getIntentSender());
        } catch (IOException | RuntimeException failed) {
            installer.abandonSession(id);
            throw failed;
        }
    }

    static void notInstalled(Context context) {
        preferences(context).edit().remove("updating").apply();
    }

    /** Says that a version is out. In the background, once for each version. */
    static void announce(Context context, String version, boolean once) {
        if (once && version.equals(preferences(context).getString("update_announced", null))) return;
        if (post(context, Language.wrap(context).getString(R.string.update_title, version))) {
            preferences(context).edit().putString("update_announced", version).apply();
        }
    }

    /** Android closed the app to replace it and lets nothing but the user open it again. */
    static void replaced(Context context) {
        context.getSystemService(NotificationManager.class).cancel(NOTIFICATION);
        if (!preferences(context).getBoolean("updating", false)) return;
        notInstalled(context);
        post(context, Language.wrap(context).getString(R.string.update_done, BuildConfig.VERSION_NAME));
    }

    private static boolean post(Context base, String text) {
        Context context = Language.wrap(base);
        NotificationManager manager = context.getSystemService(NotificationManager.class);
        manager.createNotificationChannel(new NotificationChannel(CHANNEL,
                context.getString(R.string.channel_updates), NotificationManager.IMPORTANCE_HIGH));
        if (!manager.areNotificationsEnabled()) return false;
        Intent open = new Intent(context, MainActivity.class)
                .setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        manager.notify(NOTIFICATION, new Notification.Builder(context, CHANNEL)
                .setSmallIcon(R.drawable.ic_notification)
                .setContentTitle(context.getString(R.string.app_name))
                .setContentText(text)
                .setStyle(new Notification.BigTextStyle().bigText(text))
                .setOnlyAlertOnce(true)
                .setAutoCancel(true)
                .setContentIntent(PendingIntent.getActivity(context, 2, open, PendingIntent.FLAG_IMMUTABLE))
                .build());
        return true;
    }
}
