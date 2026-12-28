package io.wirechat.mobile;

import android.app.AlarmManager;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.ServiceInfo;
import android.net.ConnectivityManager;
import android.net.Network;
import android.os.Build;
import android.os.IBinder;
import android.os.PowerManager;
import android.os.SystemClock;
import android.util.Log;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.IOException;
import java.net.URLEncoder;
import java.util.concurrent.Executors;
import java.util.concurrent.RejectedExecutionException;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicBoolean;

/**
 * Keeps the site's realtime socket open while the app is not on screen. An
 * event only says that something changed: the feed says what to show.
 */
public final class MessageService extends Service {
    private static final String TAG = "Wirechat";
    private static final String FEED = "/wirechat/device/chats?lockscreen=1";
    private static final int LISTENING = 2;
    private static final long UPDATE_EVERY = AlarmManager.INTERVAL_FIFTEEN_MINUTES;

    private static volatile MessageService running;
    /** The chat on screen, which needs no notification. */
    static volatile String openPath;

    private final AtomicBoolean pending = new AtomicBoolean();
    private final Object pause = new Object();
    private ScheduledExecutorService worker;
    private volatile Notifier notifier;
    private PowerManager.WakeLock wakeLock;
    private ConnectivityManager.NetworkCallback network;
    private Thread listener;
    private volatile boolean stopped;
    private volatile Site site;
    private volatile WebSocket socket;
    private volatile String key;
    private volatile String channel;
    private String address;
    /** When the site was last asked for a newer app. */
    private long updateChecked = -UPDATE_EVERY;

    static void start(Context context) {
        try {
            context.startForegroundService(new Intent(context, MessageService.class));
        } catch (RuntimeException refused) {
            // Android does not let a restricted app start from the background.
            Log.w(TAG, "Notifications could not start: " + refused.getClass().getSimpleName());
        }
    }

    static void stop(Context context) {
        context.stopService(new Intent(context, MessageService.class));
        new Notifier(context).clear();
        context.getSharedPreferences("wirechat", MODE_PRIVATE).edit().remove("listening").apply();
    }

    /** Takes up a new language in the standing notification. */
    static void relabel() {
        MessageService service = running;
        if (service == null) return;
        service.notifier = new Notifier(service);
        service.getSystemService(NotificationManager.class).notify(LISTENING, service.notifier.listening());
    }

    static boolean isRunning() {
        return running != null;
    }

    /** Ask the server again, and reconnect at once if the socket is down. */
    static void poke() {
        MessageService service = running;
        if (service != null) {
            service.wake();
            service.sync(0);
        }
    }

    @Override public void onCreate() {
        super.onCreate();
        notifier = new Notifier(this);
        if (Build.VERSION.SDK_INT >= 34) {
            startForeground(LISTENING, notifier.listening(), ServiceInfo.FOREGROUND_SERVICE_TYPE_SPECIAL_USE);
        } else {
            startForeground(LISTENING, notifier.listening());
        }
        wakeLock = getSystemService(PowerManager.class)
                .newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "wirechat:messages");
        wakeLock.setReferenceCounted(false);
        worker = Executors.newSingleThreadScheduledExecutor();
        // Catches what no event announces, such as a chat read on another device.
        worker.scheduleWithFixedDelay(this::refresh, 60, 60, TimeUnit.SECONDS);
        worker.scheduleWithFixedDelay(this::ping, 50, 50, TimeUnit.SECONDS);
        network = new ConnectivityManager.NetworkCallback() {
            private Network current;

            @Override public void onAvailable(Network available) {
                if (current != null && !current.equals(available)) disconnect();
                current = available;
                Site known = site;
                if (known != null) known.forget();
                wake();
                sync(500);
            }
        };
        getSystemService(ConnectivityManager.class).registerDefaultNetworkCallback(network);
        running = this;
    }

    @Override public int onStartCommand(Intent intent, int flags, int startId) {
        schedule(this);
        try {
            worker.execute(this::configure);
        } catch (RejectedExecutionException closing) {
            return START_NOT_STICKY;
        }
        return START_STICKY;
    }

    static void schedule(Context context) {
        PendingIntent again = PendingIntent.getBroadcast(context, 0,
                new Intent(context, Restart.class).setAction(Restart.CHECK), PendingIntent.FLAG_IMMUTABLE);
        context.getSystemService(AlarmManager.class).setAndAllowWhileIdle(AlarmManager.ELAPSED_REALTIME_WAKEUP,
                SystemClock.elapsedRealtime() + AlarmManager.INTERVAL_FIFTEEN_MINUTES, again);
    }

    private void configure() {
        SharedPreferences preferences = getSharedPreferences("wirechat", MODE_PRIVATE);
        String next = preferences.getString("address", BuildConfig.DEFAULT_SERVER);
        if (site != null && !next.equals(address)) {
            disconnect();
            site.close();
            site = null;
            key = null;
        }
        address = next;
        if (site == null) {
            Server server = Server.parse(next, BuildConfig.LOCAL_SITE);
            if (server == null) {
                stopSelf();
                return;
            }
            try {
                site = new Site(this, server);
            } catch (IOException | RuntimeException unavailable) {
                Log.w(TAG, "No connection for notifications: " + unavailable.getClass().getSimpleName());
                return;
            }
        }
        refresh();
    }

    private void sync(int delay) {
        if (stopped || !pending.compareAndSet(false, true)) return;
        try {
            wakeLock.acquire(30000);
            worker.schedule(() -> {
                pending.set(false);
                refresh();
            }, delay, TimeUnit.MILLISECONDS);
        } catch (RejectedExecutionException closing) {
            pending.set(false);
        }
    }

    /** Runs on the worker thread only. */
    private void refresh() {
        Site current = site;
        if (stopped || current == null) return;
        SharedPreferences preferences = getSharedPreferences("wirechat", MODE_PRIVATE);
        try {
            wakeLock.acquire(30000);
            lookForUpdate(current);
            Site.Response response = current.get(FEED);
            if (response.code == 200) {
                if (response.language != null) Language.account(this, response.language);
                JSONObject feed = new JSONObject(response.text());
                notifier.apply(feed.getJSONArray("chats"), openPath, current);
                preferences.edit().putBoolean("listening", true).apply();
                key = feed.isNull("key") ? null : feed.getString("key");
                channel = feed.getString("channel");
                if (listener == null) {
                    listener = new Thread(this::listen, "wirechat-socket");
                    listener.start();
                }
            } else if (response.code == 401 || response.code == 403 || response.code == 419 || response.code == 302) {
                notifier.clear();
                // Say so only when notifications stop by themselves, not while signing out.
                if (preferences.getBoolean("listening", false) && !MainActivity.visible) notifier.signedOut();
                preferences.edit().remove("listening").apply();
                stopSelf();
            } else if (response.code == 426
                    && SystemClock.elapsedRealtime() - updateChecked >= AlarmManager.INTERVAL_FIFTEEN_MINUTES / 15) {
                // The site no longer serves this version: no reason to wait for the next look.
                updateChecked = -UPDATE_EVERY;
                lookForUpdate(current);
            }
        } catch (IOException | JSONException | RuntimeException failed) {
            // Never the payload: it holds messages.
            Log.w(TAG, "Messages could not be checked: " + failed.getClass().getSimpleName());
            if (failed instanceof IOException) follow(current);
        }
    }

    /** Takes up the computer's new address, if that is why it did not answer. */
    private void follow(Site current) {
        Server moved = Discovery.relocate(this, current.server);
        if (moved == null) return;
        getSharedPreferences("wirechat", MODE_PRIVATE).edit().putString("address", moved.address).apply();
        try {
            worker.execute(this::configure);
        } catch (RejectedExecutionException closing) {
            // The service is going away, and reads the address when it starts.
        }
    }

    /** Only announces it: the installer never opens from the background. */
    private void lookForUpdate(Site current) {
        long now = SystemClock.elapsedRealtime();
        if (now - updateChecked < UPDATE_EVERY) return;
        updateChecked = now;
        Updater.Release release = Updater.check(this, current);
        if (release != null && release.newer() && !MainActivity.visible) Updater.announce(this, release.version, true);
    }

    private void listen() {
        int failures = 0;
        while (!stopped) {
            Site current = site;
            String app = key;
            if (current != null && app != null) {
                try (WebSocket opened = open(current, app)) {
                    socket = opened;
                    while (!stopped) {
                        JSONObject frame = new JSONObject(opened.read());
                        wakeLock.acquire(10000);
                        // Only a subscription counts: a refused one waits longer each time.
                        if (frame.getString("event").equals("pusher_internal:subscription_succeeded")) failures = 0;
                        receive(current, opened, frame);
                    }
                } catch (IOException | JSONException | RuntimeException lost) {
                    if (!stopped) Log.i(TAG, "Socket closed: " + lost.getClass().getSimpleName());
                } finally {
                    socket = null;
                    current.forget();
                }
            }
            synchronized (pause) {
                if (stopped) return;
                try {
                    pause.wait(Math.min(60000, 2000L << Math.min(failures++, 5)));
                } catch (InterruptedException interrupted) {
                    return;
                }
            }
        }
    }

    private static WebSocket open(Site site, String app) throws IOException {
        java.net.Socket transport = site.connect();
        try {
            java.net.URI origin = java.net.URI.create(site.server.origin);
            WebSocket opened = new WebSocket(transport, origin.getRawAuthority(),
                    "/app/" + URLEncoder.encode(app, "UTF-8") + "?protocol=7&client=android&version=1",
                    site.server.origin, site.userAgent);
            // Longer than the pings in either direction.
            opened.timeout(150000);
            return opened;
        } catch (IOException | RuntimeException failed) {
            transport.close();
            throw failed;
        }
    }

    private void receive(Site current, WebSocket opened, JSONObject frame) throws IOException, JSONException {
        String event = frame.getString("event");
        if (event.equals("pusher:connection_established")) {
            String id = new JSONObject(frame.getString("data")).getString("socket_id");
            Site.Response response = current.post("/broadcasting/auth",
                    "socket_id=" + URLEncoder.encode(id, "UTF-8")
                            + "&channel_name=" + URLEncoder.encode(channel, "UTF-8"));
            if (response.code != 200) {
                sync(0);
                throw new IOException("Subscription refused with " + response.code);
            }
            // Whatever the server signed goes back with the subscription, as the browser does.
            JSONObject data = new JSONObject(response.text()).put("channel", channel);
            opened.send(new JSONObject().put("event", "pusher:subscribe").put("data", data).toString());
        } else if (event.equals("pusher:subscription_error")) {
            throw new IOException("Subscription refused");
        } else if (event.equals("pusher:ping")) {
            opened.send("{\"event\":\"pusher:pong\",\"data\":{}}");
        } else if (event.equals("pusher_internal:subscription_succeeded")
                || event.endsWith("NotifyParticipant") || event.endsWith("ParticipantStateChanged")) {
            sync(300);
        }
    }

    private void ping() {
        WebSocket current = socket;
        if (current == null) return;
        try {
            current.send("{\"event\":\"pusher:ping\",\"data\":{}}");
        } catch (IOException lost) {
            current.close();
        }
    }

    private void disconnect() {
        WebSocket current = socket;
        if (current != null) current.close();
    }

    private void wake() {
        synchronized (pause) {
            pause.notifyAll();
        }
    }

    @Override public void onDestroy() {
        stopped = true;
        running = null;
        Nearby.get(this).serviceStopped();
        getSystemService(ConnectivityManager.class).unregisterNetworkCallback(network);
        worker.shutdownNow();
        // Sockets must not be closed on the main thread.
        new Thread(() -> {
            disconnect();
            wake();
            if (site != null) site.close();
        }).start();
        if (wakeLock.isHeld()) wakeLock.release();
        super.onDestroy();
    }

    @Override public IBinder onBind(Intent intent) {
        return null;
    }
}
