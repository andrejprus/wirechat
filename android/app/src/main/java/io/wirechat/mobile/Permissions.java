package io.wirechat.mobile;

import android.Manifest;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.os.Build;
import android.view.View;
import android.view.ViewGroup;
import android.view.inputmethod.InputMethodManager;

/**
 * The screen that asks for notifications. Android shows no question while
 * installing, so it comes at the first start, and again a day after "Later".
 */
final class Permissions {
    static final int NOTIFY = 101;
    private static final String LATER = "permissions_later";
    /** Android answers a permanently refused request by itself, so it is made once without a reason to repeat. */
    private static final String ASKED = "notifications_asked";
    private static final long SNOOZE = 24 * 60 * 60 * 1000L;

    private final MainActivity activity;
    private final SharedPreferences preferences;
    private final View screen;

    Permissions(MainActivity activity, SharedPreferences preferences) {
        this.activity = activity;
        this.preferences = preferences;
        screen = activity.findViewById(R.id.permissions);
        activity.findViewById(R.id.allow).setOnClickListener(v -> allow());
        activity.findViewById(R.id.later).setOnClickListener(v -> later());
    }

    boolean showing() {
        return screen.getVisibility() == View.VISIBLE;
    }

    /** Shows or hides the screen. Nothing asks while a page loads, or above a lock or a required update. */
    void update(boolean busy, boolean covered) {
        boolean missing = Notifier.blocked(activity);
        long waited = System.currentTimeMillis() - preferences.getLong(LATER, 0);
        boolean show = missing && !busy && !covered && (waited < 0 || waited >= SNOOZE);
        boolean first = show && !showing();
        screen.setVisibility(show ? View.VISIBLE : View.GONE);
        for (int id : new int[]{R.id.browser, R.id.setup}) {
            AppLock.hide(activity.findViewById(id), show || covered, id == R.id.browser
                    ? ViewGroup.FOCUS_BEFORE_DESCENDANTS : ViewGroup.FOCUS_AFTER_DESCENDANTS);
        }
        if (first) {
            View focus = activity.getCurrentFocus();
            if (focus != null) focus.clearFocus();
            activity.getSystemService(InputMethodManager.class).hideSoftInputFromWindow(screen.getWindowToken(), 0);
        }
    }

    void later() {
        preferences.edit().putLong(LATER, System.currentTimeMillis()).apply();
        activity.applyLock();
    }

    /** The answer to the notification question of Android 13 and newer. */
    void answered() {
        activity.applyLock();
    }

    /** What can no longer be asked is switched on in the settings. */
    private void allow() {
        if (Build.VERSION.SDK_INT >= 33
                && activity.checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) {
            if (!preferences.getBoolean(ASKED, false)
                    || activity.shouldShowRequestPermissionRationale(Manifest.permission.POST_NOTIFICATIONS)) {
                preferences.edit().putBoolean(ASKED, true).apply();
                activity.requestPermissions(new String[]{Manifest.permission.POST_NOTIFICATIONS}, NOTIFY);
            } else {
                activity.notificationSettings();
            }
        } else if (Notifier.blocked(activity)) {
            activity.notificationSettings();
        } else {
            activity.applyLock();
        }
    }
}
