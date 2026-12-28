package io.wirechat.mobile;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;

/** Listens again after a restart or an update, and checks in while the phone dozes. */
public final class Restart extends BroadcastReceiver {
    static final String CHECK = "io.wirechat.mobile.CHECK";

    @Override public void onReceive(Context context, Intent intent) {
        if (Intent.ACTION_MY_PACKAGE_REPLACED.equals(intent.getAction())) Updater.replaced(context);
        // Channel names and the icon's menu follow the language, also before the app is opened.
        if (!CHECK.equals(intent.getAction())) Language.apply(context);
        if (!context.getSharedPreferences("wirechat", Context.MODE_PRIVATE).getBoolean("listening", false)) return;
        String action = intent.getAction();
        if (Intent.ACTION_BOOT_COMPLETED.equals(action) || Intent.ACTION_MY_PACKAGE_REPLACED.equals(action)) {
            // The shade was emptied: announce whatever is still unread.
            new Notifier(context).clear();
        }
        MessageService.schedule(context);
        MessageService.start(context);
        MessageService.poke();
    }
}
