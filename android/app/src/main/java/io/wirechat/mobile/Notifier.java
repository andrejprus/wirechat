package io.wirechat.mobile;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Person;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.graphics.Canvas;
import android.graphics.Paint;
import android.graphics.PorterDuff;
import android.graphics.PorterDuffXfermode;
import android.graphics.Rect;
import android.graphics.drawable.Icon;
import android.net.Uri;
import android.os.Build;
import android.service.notification.StatusBarNotification;
import android.util.LruCache;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.io.IOException;
import java.util.ArrayList;
import java.util.HashSet;
import java.util.List;
import java.util.Set;

/** Makes the notification shade match the unread chats that the server reports. */
final class Notifier {
    static final String MESSAGES = "messages";
    private static final String SILENT = "messages_silent";
    static final String CONNECTION = "connection";
    static final String CHAT = "chat";
    /** The id the server gives the single notification of an account that hides names. */
    private static final String ACCOUNT = "account";
    private static final String STATE = "notified";
    private static final int MESSAGE_ID = 1;
    private static final int ACCOUNT_ID = 3;
    /** Apart from the server's chats, which {@link #apply} may cancel. */
    private static final int NEARBY_ID = 6;

    private final Context context;
    private final NotificationManager manager;
    private final SharedPreferences state;
    private final LruCache<String, Bitmap> avatars = new LruCache<>(40);

    Notifier(Context base) {
        context = Language.wrap(base);
        manager = context.getSystemService(NotificationManager.class);
        state = context.getSharedPreferences(STATE, Context.MODE_PRIVATE);
        channels(context);
    }

    static void channels(Context base) {
        Context context = Language.wrap(base);
        NotificationManager manager = context.getSystemService(NotificationManager.class);
        NotificationChannel loud = new NotificationChannel(MESSAGES,
                context.getString(R.string.channel_messages), NotificationManager.IMPORTANCE_HIGH);
        loud.enableVibration(true);
        // The sound of a channel is fixed, so the account's "no sound" needs its own.
        NotificationChannel silent = new NotificationChannel(SILENT,
                context.getString(R.string.channel_silent), NotificationManager.IMPORTANCE_DEFAULT);
        silent.setSound(null, null);
        NotificationChannel connection = new NotificationChannel(CONNECTION,
                context.getString(R.string.channel_connection), NotificationManager.IMPORTANCE_LOW);
        connection.setShowBadge(false);
        manager.createNotificationChannel(loud);
        manager.createNotificationChannel(silent);
        manager.createNotificationChannel(connection);
    }

    static boolean blocked(Context context) {
        NotificationManager manager = context.getSystemService(NotificationManager.class);
        NotificationChannel channel = manager.getNotificationChannel(MESSAGES);
        return !manager.areNotificationsEnabled()
                || (channel != null && channel.getImportance() == NotificationManager.IMPORTANCE_NONE);
    }

    synchronized void apply(JSONArray chats, String openPath, Site site) throws JSONException {
        // Nothing counts as announced while the phone refuses to show it.
        if (blocked(context)) return;
        Set<String> shown = new HashSet<>();
        for (StatusBarNotification posted : manager.getActiveNotifications()) {
            if (posted.getId() == MESSAGE_ID && posted.getTag() != null) shown.add(posted.getTag());
        }
        Set<String> wanted = new HashSet<>();
        // With the app lock on, a notification says that something arrived and nothing about it.
        boolean appLock = context.getSharedPreferences("wirechat", Context.MODE_PRIVATE)
                .getBoolean(AppLock.ENABLED, false);
        SharedPreferences.Editor editor = state.edit();
        // Oldest first: the newest chat ends up on top.
        for (int i = chats.length() - 1; i >= 0; i--) {
            JSONObject chat = chats.getJSONObject(i);
            String id = chat.getString("id");
            JSONArray messages = chat.getJSONArray("messages");
            if (messages.length() == 0) continue;
            wanted.add(id);
            String last = messages.getJSONObject(messages.length() - 1).getString("id");
            // With the mode and the lock, so that a changed privacy choice redraws what is shown.
            String signature = last + "|" + chat.getInt("unread") + "|" + chat.optString("mode")
                    + (appLock ? "|locked" : "");
            String before = state.getString(id, "");
            boolean fresh = !before.startsWith(last + "|");
            editor.putString(id, signature);
            if (chat.getString("path").equals(openPath)) {
                manager.cancel(id, MESSAGE_ID);
                continue;
            }
            // A notification that was swiped away returns only with a new message.
            if (!fresh && (signature.equals(before) || !shown.contains(id))) continue;
            manager.notify(id, MESSAGE_ID, appLock ? generic(chat, messages, fresh) : build(chat, messages, site, fresh));
        }
        for (String id : shown) {
            if (!wanted.contains(id)) manager.cancel(id, MESSAGE_ID);
        }
        for (String id : state.getAll().keySet()) {
            if (!wanted.contains(id)) editor.remove(id);
        }
        editor.apply();
        manager.cancel(ACCOUNT_ID);
    }

    /** What every notification of a chat has, whether or not it names it. */
    private Notification.Builder message(JSONObject chat, long at, boolean alert) throws JSONException {
        String channel = chat.getBoolean("sound") ? MESSAGES : SILENT;
        Intent open = new Intent(context, MainActivity.class)
                .setData(Uri.fromParts("chat", chat.getString("id"), null))
                .putExtra(CHAT, chat.getString("path"))
                .setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        return new Notification.Builder(context, channel)
                .setSmallIcon(R.drawable.ic_notification)
                .setWhen(at)
                .setShowWhen(true)
                .setNumber(chat.getInt("unread"))
                .setBadgeIconType(Notification.BADGE_ICON_SMALL)
                // The account keeps these off a locked screen altogether.
                .setVisibility(chat.optBoolean("secret") ? Notification.VISIBILITY_SECRET : Notification.VISIBILITY_PRIVATE)
                // Shown instead where the phone hides sensitive content on its lock screen.
                .setPublicVersion(redacted(channel, at))
                .setCategory(Notification.CATEGORY_MESSAGE)
                .setOnlyAlertOnce(!alert)
                .setAutoCancel(true)
                .setContentIntent(PendingIntent.getActivity(context, 0, open,
                        PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE));
    }

    /** Neither who nor what: no title, no text, no picture. */
    private Notification generic(JSONObject chat, JSONArray messages, boolean alert) throws JSONException {
        return message(chat, messages.getJSONObject(messages.length() - 1).getLong("at"), alert)
                .setContentTitle(context.getString(R.string.app_name))
                .setContentText(context.getString(R.string.new_message))
                .build();
    }

    @SuppressWarnings("deprecation")
    private Notification build(JSONObject chat, JSONArray messages, Site site, boolean alert) throws JSONException {
        String id = chat.getString("id");
        boolean group = chat.getBoolean("group");
        Notification.MessagingStyle style;
        String you = context.getString(R.string.you);
        if (Build.VERSION.SDK_INT >= 28) {
            style = new Notification.MessagingStyle(new Person.Builder().setName(you).build())
                    .setGroupConversation(group);
        } else {
            style = new Notification.MessagingStyle(you);
        }
        if (group) style.setConversationTitle(chat.getString("title"));
        JSONObject latest = null;
        Bitmap face = null;
        for (int i = 0; i < messages.length(); i++) {
            latest = messages.getJSONObject(i);
            face = avatar(latest.isNull("avatar") ? null : latest.getString("avatar"), site);
            if (Build.VERSION.SDK_INT >= 28) {
                Person.Builder sender = new Person.Builder().setName(latest.getString("sender"))
                        .setKey(latest.getString("sender"));
                if (face != null) sender.setIcon(Icon.createWithBitmap(face));
                style.addMessage(new Notification.MessagingStyle.Message(
                        latest.getString("text"), latest.getLong("at"), sender.build()));
            } else {
                style.addMessage(latest.getString("text"), latest.getLong("at"), latest.getString("sender"));
            }
        }
        Bitmap large = avatar(chat.isNull("avatar") ? null : chat.getString("avatar"), site);
        // The one notification that names nobody carries no picture either.
        if (large == null && !ACCOUNT.equals(id)) large = face != null ? face : initial(chat.getString("title"));
        int unread = chat.getInt("unread");
        String line = group ? latest.getString("sender") + ": " + latest.getString("text") : latest.getString("text");
        return message(chat, latest.getLong("at"), alert)
                .setStyle(style)
                .setContentTitle(chat.getString("title"))
                .setContentText(line)
                .setLargeIcon(large)
                .setSubText(unread > 1 ? String.valueOf(unread) : null)
                .build();
    }

    /** A message from a phone nearby. Hidden: neither who nor what, wherever the phone is. */
    void nearby(String id, String name, String text, boolean hidden) {
        if (blocked(context)) return;
        long now = System.currentTimeMillis();
        Intent open = new Intent(context, NearbyActivity.class)
                .setData(Uri.fromParts("nearby", id, null))
                .putExtra(NearbyActivity.CONTACT, id)
                .setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        Notification.Builder notification = new Notification.Builder(context, MESSAGES)
                .setSmallIcon(R.drawable.ic_notification)
                .setContentTitle(hidden ? context.getString(R.string.app_name) : name)
                .setContentText(hidden ? context.getString(R.string.new_message) : text)
                .setWhen(now)
                .setShowWhen(true)
                .setVisibility(Notification.VISIBILITY_PRIVATE)
                .setPublicVersion(redacted(MESSAGES, now))
                .setCategory(Notification.CATEGORY_MESSAGE)
                .setAutoCancel(true)
                .setContentIntent(PendingIntent.getActivity(context, 0, open,
                        PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE));
        manager.notify(id, NEARBY_ID, notification.build());
    }

    void cancelNearby(String id) {
        manager.cancel(id, NEARBY_ID);
    }

    /** Says that something arrived, without who or what. */
    private Notification redacted(String channel, long at) {
        return new Notification.Builder(context, channel)
                .setSmallIcon(R.drawable.ic_notification)
                .setContentTitle(context.getString(R.string.app_name))
                .setContentText(context.getString(R.string.new_message))
                .setWhen(at)
                .setShowWhen(true)
                .setCategory(Notification.CATEGORY_MESSAGE)
                .build();
    }

    /** Only the site's own photos, fetched with the session that may see them. */
    private Bitmap avatar(String address, Site site) {
        if (address == null) return null;
        String path = address.startsWith(site.server.origin + "/")
                ? address.substring(site.server.origin.length()) : address;
        if (!path.startsWith("/") || path.startsWith("//")) return null;
        Bitmap cached = avatars.get(path);
        if (cached != null) return cached;
        try {
            Site.Response response = site.get(path);
            if (response.code != 200) return null;
            BitmapFactory.Options options = new BitmapFactory.Options();
            options.inJustDecodeBounds = true;
            BitmapFactory.decodeByteArray(response.body, 0, response.body.length, options);
            options.inSampleSize = Math.max(1, Math.min(options.outWidth, options.outHeight) / 192);
            options.inJustDecodeBounds = false;
            Bitmap image = BitmapFactory.decodeByteArray(response.body, 0, response.body.length, options);
            if (image == null) return null;
            Bitmap round = round(image);
            avatars.put(path, round);
            return round;
        } catch (IOException unavailable) {
            return null;
        }
    }

    private static Bitmap round(Bitmap image) {
        int side = Math.min(image.getWidth(), image.getHeight());
        Bitmap result = Bitmap.createBitmap(192, 192, Bitmap.Config.ARGB_8888);
        Canvas canvas = new Canvas(result);
        Paint paint = new Paint(Paint.ANTI_ALIAS_FLAG | Paint.FILTER_BITMAP_FLAG);
        canvas.drawCircle(96, 96, 96, paint);
        paint.setXfermode(new PorterDuffXfermode(PorterDuff.Mode.SRC_IN));
        int left = (image.getWidth() - side) / 2;
        int top = (image.getHeight() - side) / 2;
        canvas.drawBitmap(image, new Rect(left, top, left + side, top + side), new Rect(0, 0, 192, 192), paint);
        return result;
    }

    /** For an account without a photo, its first letter as the chat list shows it. */
    private static Bitmap initial(String name) {
        Bitmap result = Bitmap.createBitmap(192, 192, Bitmap.Config.ARGB_8888);
        Canvas canvas = new Canvas(result);
        Paint paint = new Paint(Paint.ANTI_ALIAS_FLAG);
        paint.setColor(0xff71717a);
        canvas.drawCircle(96, 96, 96, paint);
        paint.setColor(0xffffffff);
        paint.setTextSize(96);
        paint.setTextAlign(Paint.Align.CENTER);
        if (!name.isEmpty()) {
            String letter = name.substring(0, name.offsetByCodePoints(0, 1)).toUpperCase(java.util.Locale.getDefault());
            canvas.drawText(letter, 96, 96 - (paint.ascent() + paint.descent()) / 2, paint);
        }
        return result;
    }

    Notification listening() {
        return new Notification.Builder(context, CONNECTION)
                .setSmallIcon(R.drawable.ic_notification)
                .setContentTitle(context.getString(R.string.listening))
                // Its own group, so that it is never bundled with a message.
                .setGroup(CONNECTION)
                .setOngoing(true)
                .setContentIntent(PendingIntent.getActivity(context, 1,
                        new Intent(context, MainActivity.class).setFlags(Intent.FLAG_ACTIVITY_NEW_TASK),
                        PendingIntent.FLAG_IMMUTABLE))
                .build();
    }

    void signedOut() {
        manager.notify(ACCOUNT_ID, new Notification.Builder(context, CONNECTION)
                .setSmallIcon(R.drawable.ic_notification)
                .setContentTitle(context.getString(R.string.sign_in_again))
                .setAutoCancel(true)
                .setContentIntent(PendingIntent.getActivity(context, 1,
                        new Intent(context, MainActivity.class).setFlags(Intent.FLAG_ACTIVITY_NEW_TASK),
                        PendingIntent.FLAG_IMMUTABLE))
                .build());
    }

    /** Removes every message notification and forgets what was announced. */
    synchronized void clear() {
        List<String> tags = new ArrayList<>();
        for (StatusBarNotification posted : manager.getActiveNotifications()) {
            if (posted.getId() == MESSAGE_ID && posted.getTag() != null) tags.add(posted.getTag());
        }
        for (String tag : tags) manager.cancel(tag, MESSAGE_ID);
        state.edit().clear().apply();
    }
}
