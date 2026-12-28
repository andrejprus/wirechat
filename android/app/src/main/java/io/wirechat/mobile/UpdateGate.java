package io.wirechat.mobile;

import android.content.ActivityNotFoundException;
import android.content.Context;
import android.content.Intent;
import android.net.Uri;
import android.provider.Settings;
import android.view.View;
import android.widget.TextView;

import java.io.IOException;
import java.util.function.Consumer;

/**
 * The screen in front of the site while it offers a newer app. Nothing but the
 * server address can be reached from it until that version is installed.
 */
final class UpdateGate {
    static final int SOURCES = 105;
    /** How long a start waits for the server before the site loads anyway. */
    private static final long PATIENCE = 4000;

    private static UpdateGate current;
    /** Android's question, kept until the app is on screen to ask it. */
    private static Intent question;

    private final MainActivity activity;
    private Server server;
    private Runnable patience;
    private boolean blocking;
    /** The installer opens by itself once per entry; after that the button does. */
    private boolean automatic = true;
    private boolean busy;
    private boolean permission;
    private byte[] apk;
    /** The version code of those bytes: a later publication replaces them. */
    private int fetched;

    UpdateGate(MainActivity activity) {
        this.activity = activity;
        current = this;
        activity.findViewById(R.id.update_action).setOnClickListener(v -> proceed());
        activity.findViewById(R.id.update_server).setOnClickListener(v -> activity.showSetup(0));
    }

    boolean blocking() {
        return blocking;
    }

    /** Runs open unless the site requires a newer app. */
    void enter(Server next, Runnable open) {
        server = next;
        String required = Updater.required(activity, next.origin);
        if (required != null) {
            block(required);
            check(null);
            return;
        }
        boolean[] opened = {false};
        int request = activity.generation();
        Runnable once = () -> {
            if (opened[0] || request != activity.generation()) return;
            opened[0] = true;
            open.run();
        };
        patience = once;
        activity.findViewById(R.id.root).postDelayed(once, PATIENCE);
        check(release -> once.run());
    }

    /** The site refused to serve this version. */
    void refused() {
        check(release -> activity.showServerError());
    }

    private void check(Consumer<Updater.Release> otherwise) {
        Server target = server;
        int request = activity.generation();
        Context context = activity.getApplicationContext();
        Updater.WORKER.execute(() -> {
            Updater.Release release = null;
            try (Site site = new Site(context, target)) {
                release = Updater.check(context, site);
            } catch (IOException | RuntimeException unavailable) {
                // As without an answer.
            }
            Updater.Release found = release;
            activity.runOnUiThread(() -> {
                if (activity.isDestroyed() || request != activity.generation()) return;
                // The address answered, so it is the one to start with after the update.
                if (found != null && found.newer()) activity.remember(target);
                if (found != null && found.code != fetched) apk = null;
                String required = Updater.required(activity, target.origin);
                if (required != null) block(required);
                else if (blocking) activity.connect();
                else if (otherwise != null) otherwise.accept(found);
            });
        });
    }

    private void block(String version) {
        boolean first = !blocking;
        if (first) {
            activity.dispose();
            blocking = true;
            activity.showPanel(R.id.update);
        }
        ((TextView) activity.findViewById(R.id.update_title))
                .setText(activity.getString(R.string.update_title, version));
        if (!first) return;
        Updater.announce(activity, version, false);
        if (automatic) {
            automatic = false;
            proceed();
        } else {
            show(R.string.update_confirm, R.string.update_install);
        }
    }

    /** Another screen takes over. */
    void leave() {
        if (patience != null) activity.findViewById(R.id.root).removeCallbacks(patience);
        blocking = false;
        automatic = true;
        permission = false;
    }

    /** The app was opened again, from its icon or a notification. */
    void again() {
        if (blocking && !busy) proceed();
    }

    void resume() {
        if (question != null) {
            ask(question);
        } else if (blocking && permission && activity.getPackageManager().canRequestPackageInstalls()) {
            permission = false;
            proceed();
        }
        // Nothing to ask while the server address is being typed.
        if (server != null && activity.showsSite()) check(null);
    }

    void destroy() {
        if (current == this) current = null;
    }

    private void proceed() {
        if (!blocking || busy) return;
        if (apk == null) {
            download();
        } else if (!activity.getPackageManager().canRequestPackageInstalls()) {
            permission = true;
            show(R.string.update_permission, R.string.update_settings);
            openSources();
        } else {
            install();
        }
    }

    private void download() {
        busy = true;
        show(R.string.update_downloading, 0);
        Server target = server;
        Context context = activity.getApplicationContext();
        Updater.WORKER.execute(() -> {
            byte[] file = null;
            int code = 0;
            boolean current = false;
            try (Site site = new Site(context, target)) {
                // Twice: the first answer may be from the middle of a publication.
                for (int attempt = 0; attempt < 2 && file == null && !current; attempt++) {
                    Updater.Release release = Updater.check(context, site);
                    if (release == null) continue;
                    if (!release.newer()) {
                        current = true;
                        continue;
                    }
                    try {
                        file = Updater.download(context, site, release);
                        code = release.code;
                    } catch (IOException mismatch) {
                        if (attempt > 0) throw mismatch;
                    }
                }
            } catch (IOException | RuntimeException unavailable) {
                file = null;
            }
            byte[] downloaded = file;
            boolean withdrawn = current;
            int offered = code;
            activity.runOnUiThread(() -> {
                busy = false;
                if (activity.isDestroyed() || !blocking) return;
                if (withdrawn) {
                    activity.connect();
                } else if (downloaded == null) {
                    show(R.string.update_unreachable, R.string.retry);
                    activity.findViewById(R.id.update_server).setVisibility(View.VISIBLE);
                } else {
                    apk = downloaded;
                    fetched = offered;
                    proceed();
                }
            });
        });
    }

    private void install() {
        busy = true;
        show(R.string.update_confirm, 0);
        byte[] file = apk;
        Context context = activity.getApplicationContext();
        Updater.WORKER.execute(() -> {
            boolean handed = false;
            try {
                Updater.install(context, file);
                handed = true;
            } catch (IOException | RuntimeException refused) {
                Updater.notInstalled(context);
            }
            boolean accepted = handed;
            activity.runOnUiThread(() -> {
                busy = false;
                if (activity.isDestroyed() || !blocking) return;
                if (accepted) show(R.string.update_confirm, R.string.update_install);
                else failed(false);
            });
        });
    }

    private void openSources() {
        try {
            activity.startActivityForResult(new Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                    Uri.fromParts("package", activity.getPackageName(), null)), SOURCES);
        } catch (ActivityNotFoundException missing) {
            activity.startActivity(new Intent(Settings.ACTION_SECURITY_SETTINGS));
        }
    }

    static void confirm(Intent intent) {
        question = intent;
        if (current != null && MainActivity.visible) current.ask(intent);
    }

    private void ask(Intent intent) {
        question = null;
        if (intent == null || !blocking) return;
        try {
            activity.startActivity(intent);
        } catch (ActivityNotFoundException | SecurityException unavailable) {
            failed(false);
        }
    }

    static void refusedInstall(boolean cancelled) {
        question = null;
        if (current != null && current.blocking) current.failed(cancelled);
    }

    private void failed(boolean cancelled) {
        if (cancelled) {
            show(R.string.update_confirm, R.string.update_install);
        } else {
            apk = null;
            show(R.string.update_failed, R.string.retry);
        }
    }

    /** Without a button, the step is under way. */
    private void show(int message, int button) {
        ((TextView) activity.findViewById(R.id.update_message)).setText(message);
        activity.findViewById(R.id.update_progress).setVisibility(button == 0 ? View.VISIBLE : View.GONE);
        TextView action = activity.findViewById(R.id.update_action);
        action.setVisibility(button == 0 ? View.GONE : View.VISIBLE);
        if (button != 0) action.setText(button);
        activity.findViewById(R.id.update_server).setVisibility(View.GONE);
    }
}
