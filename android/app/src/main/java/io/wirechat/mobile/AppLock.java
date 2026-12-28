package io.wirechat.mobile;

import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.KeyguardManager;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.SharedPreferences;
import android.hardware.biometrics.BiometricManager;
import android.hardware.biometrics.BiometricPrompt;
import android.os.Build;
import android.os.CancellationSignal;
import android.os.SystemClock;
import android.view.View;
import android.view.ViewGroup;
import android.view.inputmethod.InputMethodManager;
import android.widget.Toast;

/**
 * The optional lock in front of what the app shows, opened with the phone's own
 * screen lock or biometrics. Messages keep arriving behind it. A phone without
 * a screen lock is never kept out.
 */
final class AppLock {
    /** 101 to 105 are taken by other screens the activity opens. */
    static final int CONFIRM = 106;
    static final String ENABLED = "app_lock";
    /** A file picker or a glance at another app does not lock. */
    private static final long GRACE = 30000;

    /** Static: they outlive the activity, not the process. */
    private static boolean unlocked;
    private static long left;
    private static boolean switching;
    /** The shortcut asked for a switch and no screen has taken it yet. */
    private static boolean requested;
    /** How many of the app's screens are started: only time with none of them counts as away. */
    private static int screens;

    private final Activity activity;
    private final Runnable opened;
    private final SharedPreferences preferences;
    private final View screen;
    private CancellationSignal prompt;
    private boolean asking;
    /** The question opens by itself once per visit; after that the button asks. */
    private boolean offered;
    private boolean toggle;

    AppLock(Activity activity, SharedPreferences preferences, Runnable opened) {
        this.activity = activity;
        this.opened = opened;
        this.preferences = preferences;
        screen = activity.findViewById(R.id.lock);
        activity.findViewById(R.id.unlock).setOnClickListener(v -> {
            // The button can only be pressed while no question is in front of it.
            asking = false;
            authenticate(false);
        });
    }

    boolean locked() {
        return preferences.getBoolean(ENABLED, false) && !unlocked && keyguard().isDeviceSecure();
    }

    /** Shows the lock screen, or takes it away. The activity hides what lies behind it. */
    void cover(boolean covered) {
        boolean first = covered && screen.getVisibility() != View.VISIBLE;
        screen.setVisibility(covered ? View.VISIBLE : View.GONE);
        if (!first) return;
        View focus = activity.getCurrentFocus();
        if (focus != null) focus.clearFocus();
        activity.getSystemService(InputMethodManager.class).hideSoftInputFromWindow(screen.getWindowToken(), 0);
    }

    static void hide(ViewGroup view, boolean hidden, int focusability) {
        view.setImportantForAccessibility(hidden ? View.IMPORTANT_FOR_ACCESSIBILITY_NO_HIDE_DESCENDANTS
                : View.IMPORTANT_FOR_ACCESSIBILITY_AUTO);
        view.setDescendantFocusability(hidden ? ViewGroup.FOCUS_BLOCK_DESCENDANTS : focusability);
    }

    /** From the app's shortcut; the main screen carries it out once it is there. */
    static void requestToggle() {
        requested = true;
    }

    /** Takes over what the shortcut asked for, ahead of {@link #resume}. */
    void takeRequest() {
        toggle |= requested;
        requested = false;
    }

    /** Locks if the app was away too long. */
    void check() {
        if (screens > 0 || left == 0 || SystemClock.elapsedRealtime() - left <= GRACE) return;
        left = 0;
        unlocked = false;
    }

    void start() {
        check();
        screens++;
    }

    void resume(boolean covered) {
        left = 0;
        if (toggle) {
            toggle = false;
            offered = true;
            if (keyguard().isDeviceSecure()) authenticate(true);
            else Toast.makeText(activity, R.string.lock_needs_screen, Toast.LENGTH_LONG).show();
        } else if (covered && !offered) {
            offered = true;
            authenticate(false);
        }
    }

    void stop() {
        screens--;
        if (screens == 0 && unlocked && !activity.isChangingConfigurations()) left = SystemClock.elapsedRealtime();
        if (!asking) offered = false;
    }

    void destroy() {
        if (prompt != null) prompt.cancel();
    }

    private KeyguardManager keyguard() {
        return activity.getSystemService(KeyguardManager.class);
    }

    /** With change, a success turns the lock on or off; without, it only opens. */
    @SuppressWarnings("deprecation")
    @SuppressLint("MissingPermission")
    private void authenticate(boolean change) {
        if (asking) return;
        switching = change;
        asking = true;
        if (!keyguard().isDeviceSecure()) {
            answered(true);
            return;
        }
        // A switch says which way it goes.
        String title = activity.getString(!change ? R.string.unlock
                : preferences.getBoolean(ENABLED, false) ? R.string.app_lock_turn_off : R.string.app_lock_turn_on);
        if (Build.VERSION.SDK_INT >= 30) {
            prompt = new CancellationSignal();
            new BiometricPrompt.Builder(activity)
                    .setTitle(title)
                    .setSubtitle(activity.getString(R.string.app_name))
                    .setAllowedAuthenticators(BiometricManager.Authenticators.BIOMETRIC_WEAK
                            | BiometricManager.Authenticators.DEVICE_CREDENTIAL)
                    .build()
                    .authenticate(prompt, activity.getMainExecutor(), new BiometricPrompt.AuthenticationCallback() {
                        @Override public void onAuthenticationSucceeded(BiometricPrompt.AuthenticationResult result) {
                            answered(true);
                        }

                        @Override public void onAuthenticationError(int code, CharSequence message) {
                            answered(false);
                        }
                    });
            return;
        }
        // Android 8 to 10: the system's own screen, with the fingerprint where the phone offers it.
        Intent confirm = keyguard().createConfirmDeviceCredentialIntent(title, activity.getString(R.string.app_name));
        if (confirm == null) {
            answered(true);
            return;
        }
        try {
            activity.startActivityForResult(confirm, CONFIRM);
        } catch (ActivityNotFoundException missing) {
            answered(true);
        }
    }

    void onResult(int result) {
        answered(result == Activity.RESULT_OK);
    }

    private void answered(boolean proven) {
        asking = false;
        prompt = null;
        if (!proven || activity.isDestroyed()) return;
        unlocked = true;
        left = 0;
        if (switching) {
            switching = false;
            boolean enabled = !preferences.getBoolean(ENABLED, false);
            preferences.edit().putBoolean(ENABLED, enabled).apply();
            // The notifications that are up are redrawn to match.
            MessageService.poke();
            Toast.makeText(activity, enabled ? R.string.lock_on : R.string.lock_off, Toast.LENGTH_LONG).show();
        }
        opened.run();
    }
}
