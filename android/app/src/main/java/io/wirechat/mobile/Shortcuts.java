package io.wirechat.mobile;

import android.content.Context;
import android.content.Intent;
import android.content.pm.ShortcutInfo;
import android.content.pm.ShortcutManager;
import android.graphics.drawable.Icon;
import android.util.Log;

import java.util.ArrayList;
import java.util.List;

/**
 * The long-press menu of the app's icon. Set from code, so that it speaks the
 * app's language. A launcher that shows only four leaves out the last one, which
 * Android's own app info also offers.
 */
final class Shortcuts {
    private Shortcuts() {
    }

    static void publish(Context context) {
        Context localized = Language.wrap(context);
        List<ShortcutInfo> shortcuts = new ArrayList<>();
        add(shortcuts, localized, "app_server", R.drawable.ic_server, R.string.server,
                new Intent("io.wirechat.mobile.SERVER").setClass(context, MainActivity.class));
        add(shortcuts, localized, "app_nearby", R.drawable.ic_nearby, R.string.nearby,
                new Intent(Intent.ACTION_VIEW).setClass(context, NearbyActivity.class));
        add(shortcuts, localized, "app_language", R.drawable.ic_language, R.string.language,
                new Intent(Intent.ACTION_VIEW).setClass(context, LanguageActivity.class));
        add(shortcuts, localized, "app_lock", R.drawable.ic_lock, R.string.app_lock,
                new Intent(Intent.ACTION_VIEW).setClass(context, LockShortcutActivity.class));
        add(shortcuts, localized, "app_notifications", R.drawable.ic_bell, R.string.notifications,
                new Intent("io.wirechat.mobile.NOTIFICATIONS").setClass(context, MainActivity.class));
        try {
            context.getSystemService(ShortcutManager.class).setDynamicShortcuts(shortcuts);
        } catch (IllegalArgumentException | IllegalStateException refused) {
            // A locked phone or a rate limit: the next start publishes them.
            Log.w("Wirechat", "Shortcuts not set: " + refused.getClass().getSimpleName());
        }
    }

    private static void add(List<ShortcutInfo> shortcuts, Context context, String id, int icon, int label,
                            Intent intent) {
        shortcuts.add(new ShortcutInfo.Builder(context, id)
                .setShortLabel(context.getString(label))
                .setIcon(Icon.createWithResource(context, icon))
                .setRank(shortcuts.size())
                .setIntent(intent)
                .build());
    }
}
