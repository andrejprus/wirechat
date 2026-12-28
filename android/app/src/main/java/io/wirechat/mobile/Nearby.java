package io.wirechat.mobile;

import android.Manifest;
import android.annotation.SuppressLint;
import android.content.Context;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.os.Build;
import android.os.Handler;
import android.os.Looper;
import android.os.SystemClock;
import android.security.keystore.KeyGenParameterSpec;
import android.security.keystore.KeyProperties;
import android.util.Log;

import java.io.IOException;
import java.security.GeneralSecurityException;
import java.security.KeyPairGenerator;
import java.security.KeyStore;
import java.security.PrivateKey;
import java.security.Signature;
import java.security.spec.ECGenParameterSpec;
import java.util.ArrayList;
import java.util.Iterator;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Set;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.ScheduledFuture;
import java.util.concurrent.Semaphore;
import java.util.concurrent.TimeUnit;
import java.util.function.Consumer;

/**
 * Messages between phones near each other, without a server. One engine for the
 * process: it runs while the Nearby screen is in use, and stays on behind other
 * apps only as long as the service for server notifications runs anyway.
 */
final class Nearby {
    private static final String TAG = "Wirechat";
    private static final String BLUETOOTH = "bluetooth";
    private static final String NAME = "name";
    private static final String ALIAS = "wirechat-nearby-identity";
    /** Requests that were neither accepted nor blocked. */
    private static final int PENDING_MOST = 8;
    /** How many of those one address may have, however many ids it shows. */
    private static final int PENDING_EACH = 2;
    private static final int RECORDS_MOST = 64;
    /** Seconds a connection may take. */
    private static final int DEADLINE = 30;
    /** Seconds an incoming one has until it shows that an accepted phone is calling. */
    private static final int GREETING = 10;

    /** One line of the list: a known phone, a request, or one that was only found. */
    static final class Entry {
        /** The id of the phone, or null for a Bluetooth device not talked to yet. */
        String id;
        String bluetooth;
        String name;
        boolean reachable;
        boolean known;
        boolean request;
        boolean blocked;
    }

    @SuppressLint("StaticFieldLeak") // Holds the application context only.
    private static Nearby instance;

    private final Context context;
    private final SharedPreferences preferences;
    final NearbyStore store;
    private final Handler main = new Handler(Looper.getMainLooper());
    private final Map<String, NearbyStore.Contact> pending = new LinkedHashMap<>();
    private final ExecutorService outbound = Executors.newSingleThreadExecutor();
    private final ExecutorService inbound = Executors.newCachedThreadPool();
    private final ScheduledExecutorService deadlines = Executors.newSingleThreadScheduledExecutor();
    private final Semaphore connections = new Semaphore(4);
    /** Addresses of incoming connections that have not shown an accepted phone. */
    private final Set<String> greeting = ConcurrentHashMap.newKeySet();
    private final NearbyProtocol.Limiter attempts = new NearbyProtocol.Limiter(120, 60000);
    private final NearbyProtocol.Limiter received = new NearbyProtocol.Limiter(60, 60000);
    private NearbyProtocol.Identity identity;
    private NearbyLan lan;
    private NearbyBluetooth bluetooth;
    private String announced;
    private boolean running;
    private boolean screen;
    private Runnable listener;
    private boolean posted;
    /** The chat that is being read, which needs no notification. */
    private volatile String reading;

    static synchronized Nearby get(Context context) {
        if (instance == null) instance = new Nearby(context.getApplicationContext());
        return instance;
    }

    private Nearby(Context context) {
        this.context = context;
        preferences = context.getSharedPreferences("nearby", Context.MODE_PRIVATE);
        store = new NearbyStore(context);
        outbound.execute(store::failUnsent);
    }

    String name() {
        return preferences.getString(NAME, "");
    }

    void rename(String name) {
        preferences.edit().putString(NAME, NearbyProtocol.cleanName(name)).apply();
        refresh();
    }

    boolean usesBluetooth() {
        return preferences.getBoolean(BLUETOOTH, false);
    }

    void useBluetooth(boolean use) {
        preferences.edit().putBoolean(BLUETOOTH, use).apply();
        refresh();
    }

    boolean localNetworkAllowed() {
        return Build.VERSION.SDK_INT < 37 || context.checkSelfPermission(Manifest.permission.ACCESS_LOCAL_NETWORK)
                == PackageManager.PERMISSION_GRANTED;
    }

    synchronized boolean lanFailed() {
        return lan != null && lan.failed();
    }

    synchronized NearbyBluetooth bluetooth() {
        return bluetooth;
    }

    /** The screen is in front of the user. */
    synchronized void open(Runnable changed) {
        screen = true;
        running = true;
        listener = changed;
        refresh();
    }

    /** The screen is behind something else. */
    synchronized void leave(Runnable changed) {
        if (listener != changed) return;
        screen = false;
        reading = null;
        if (bluetooth != null) bluetooth.cancelSearch();
        if (!MessageService.isRunning()) shutdown();
    }

    /** The screen was closed for good. */
    synchronized void close(Runnable changed) {
        if (listener != changed) return;
        listener = null;
        screen = false;
        reading = null;
        shutdown();
    }

    /** A phone that never opened Nearby gets no engine for this. */
    static synchronized void serviceStopped() {
        if (instance == null) return;
        synchronized (instance) {
            if (!instance.screen) instance.shutdown();
        }
    }

    private synchronized void shutdown() {
        running = false;
        pending.clear();
        refresh();
    }

    /** Brings both transports to what the settings and the permissions allow. */
    synchronized void refresh() {
        String name = name();
        boolean visible = running && !name.isEmpty();
        if (lan != null && (!visible || !name.equals(announced) || !localNetworkAllowed())) {
            lan.stop();
            lan = null;
        }
        if (bluetooth != null && (!visible || !usesBluetooth() || !NearbyBluetooth.permitted(context))) {
            bluetooth.stop();
            bluetooth = null;
        }
        if (visible && ownIdentity() != null) {
            if (lan == null && localNetworkAllowed()) {
                lan = new NearbyLan(context, NearbyProtocol.hex(identity.id()), this::incoming, this::changed);
                announced = name;
                lan.start(name);
            }
            if (bluetooth == null && usesBluetooth() && NearbyBluetooth.adapter(context) != null
                    && NearbyBluetooth.permitted(context)) {
                bluetooth = new NearbyBluetooth(context, this::incoming, this::bluetoothChanged);
            }
            if (bluetooth != null) bluetooth.start();
        }
        changed();
    }

    private void bluetoothChanged() {
        synchronized (this) {
            // Bluetooth may have been switched on or off.
            if (bluetooth != null) bluetooth.start();
        }
        changed();
    }

    private void changed() {
        synchronized (main) {
            if (posted) return;
            posted = true;
        }
        main.post(() -> {
            synchronized (main) {
                posted = false;
            }
            Runnable current = listener;
            if (current != null && screen) current.run();
        });
    }

    void read(String id) {
        reading = id;
        if (id != null) new Notifier(context).cancelNearby(id);
    }

    synchronized NearbyStore.Contact contact(String id) {
        NearbyStore.Contact kept = store.contact(id);
        if (kept != null) return kept;
        NearbyStore.Contact asking = pending.get(id);
        return asking == null ? null : asking.copy();
    }

    /** Each phone once, however many ways lead to it. */
    synchronized List<Entry> entries() {
        Map<String, NearbyLan.Route> network = lan == null ? new LinkedHashMap<>() : lan.found();
        Map<String, String> near = bluetooth == null ? new LinkedHashMap<>() : bluetooth.found();
        List<Entry> entries = new ArrayList<>();
        List<NearbyStore.Contact> contacts = store.contacts();
        for (NearbyStore.Contact asking : pending.values()) {
            if (store.contact(asking.id) == null) contacts.add(asking);
        }
        for (NearbyStore.Contact contact : contacts) {
            Entry entry = new Entry();
            entry.id = contact.id;
            entry.bluetooth = contact.bluetooth;
            entry.name = contact.name;
            entry.blocked = contact.blocked;
            entry.known = contact.accepted;
            entry.request = !contact.accepted && !contact.blocked;
            boolean seen = false;
            if (contact.bluetooth != null && near.remove(contact.bluetooth) != null) {
                seen = bluetooth.seen(contact.bluetooth);
            }
            entry.reachable = network.remove(contact.id) != null || seen;
            entries.add(entry);
        }
        for (Map.Entry<String, NearbyLan.Route> route : network.entrySet()) {
            Entry entry = new Entry();
            entry.id = route.getKey();
            entry.name = route.getValue().name;
            entry.reachable = true;
            entries.add(entry);
        }
        for (Map.Entry<String, String> device : near.entrySet()) {
            Entry entry = new Entry();
            entry.bluetooth = device.getKey();
            entry.name = device.getValue();
            entry.reachable = bluetooth.seen(device.getKey());
            entries.add(entry);
        }
        return entries;
    }

    synchronized void accept(String id, byte[] key) {
        NearbyStore.Contact contact = contact(id);
        // Only the key whose code was on the screen.
        if (contact == null || !contact.has(key) || store.contacts().size() >= NearbyStore.CONTACTS_KEPT) return;
        contact.accepted = true;
        store.save(contact);
        pending.remove(id);
        changed();
        hello(id, null, null);
    }

    synchronized void block(String id) {
        NearbyStore.Contact contact = contact(id);
        if (contact == null) return;
        contact.blocked = true;
        store.save(contact);
        pending.remove(id);
        new Notifier(context).cancelNearby(id);
        changed();
    }

    synchronized void unblock(String id) {
        NearbyStore.Contact contact = contact(id);
        if (contact == null) return;
        contact.blocked = false;
        // A request that was never accepted starts over.
        if (contact.accepted) store.save(contact);
        else store.delete(id);
        changed();
    }

    synchronized void delete(String id) {
        store.delete(id);
        pending.remove(id);
        new Notifier(context).cancelNearby(id);
        changed();
    }

    void send(String id, String text) {
        NearbyStore.Message message = new NearbyStore.Message();
        message.id = NearbyProtocol.hex(NearbyProtocol.random(NearbyProtocol.ID));
        message.outgoing = true;
        message.text = text;
        message.at = System.currentTimeMillis();
        message.state = NearbyStore.SENDING;
        store.save(id, message);
        changed();
        outbound.execute(() -> deliver(id, message.id));
    }

    void retry(String id, String message) {
        NearbyStore.Message failed = store.message(id, message, true);
        if (failed == null || failed.state != NearbyStore.FAILED) return;
        failed.state = NearbyStore.SENDING;
        store.save(id, failed);
        changed();
        outbound.execute(() -> deliver(id, message));
    }

    /**
     * Connects without a message: to meet a phone, or to tell and learn whether
     * it was accepted. {@code met} gets its id, or null when nobody answered.
     */
    void hello(String id, String address, Consumer<String> met) {
        picked(id);
        outbound.execute(() -> {
            String reached = null;
            for (Way way : ways(id, address)) {
                try (NearbyLink link = way.open()) {
                    ScheduledFuture<?> deadline = deadline(link, DEADLINE);
                    try {
                        NearbyProtocol.Session session = connect(link, id);
                        state(session);
                        reached = NearbyProtocol.hex(session.peer.id);
                        break;
                    } finally {
                        deadline.cancel(false);
                    }
                } catch (IOException | RuntimeException failed) {
                    Log.i(TAG, "Nearby phone not reached: " + failed.getClass().getSimpleName());
                }
            }
            changed();
            String result = reached;
            if (met != null) main.post(() -> met.accept(result));
        });
    }

    /** The user's own choice: strangers no longer push this request out of the list. */
    private synchronized void picked(String id) {
        NearbyStore.Contact asking = id == null ? null : pending.get(id);
        if (asking != null) asking.from = null;
    }

    /** Closes a connection that takes too long, however slowly its bytes keep coming. */
    private ScheduledFuture<?> deadline(NearbyLink link, int seconds) {
        Runnable end = link::close;
        return deadlines.schedule(end, seconds, TimeUnit.SECONDS);
    }

    private interface Way {
        NearbyLink open() throws IOException;
    }

    /** The network first, then Bluetooth. */
    private synchronized List<Way> ways(String id, String address) {
        List<Way> ways = new ArrayList<>();
        if (lan != null && id != null) {
            NearbyLan network = lan;
            NearbyLan.Route route = network.found().get(id);
            if (route != null) ways.add(() -> network.connect(route));
        }
        NearbyStore.Contact contact = id == null ? null : contact(id);
        String device = address != null ? address : contact == null ? null : contact.bluetooth;
        if (bluetooth != null && device != null) {
            NearbyBluetooth radio = bluetooth;
            ways.add(() -> radio.connect(device));
        }
        return ways;
    }

    /** The handshake as the caller. This phone's identity is not told to a phone that is not the expected one. */
    private NearbyProtocol.Session connect(NearbyLink link, String expected) throws IOException {
        return NearbyProtocol.initiate(link.in, link.out, ownIdentity(), peer -> {
            String id = NearbyProtocol.hex(peer.id);
            if (expected != null && !expected.equals(id)) throw new IOException("Another phone answered");
            return meet(peer, link.bluetooth, null, null).accepted;
        });
    }

    /** Reads what the other side says about having accepted this phone. */
    private boolean state(NearbyProtocol.Session session) throws IOException {
        NearbyProtocol.Record record = session.receive();
        if (record.type != NearbyProtocol.STATE || record.body.length != 1) throw new IOException("Expected a state");
        boolean theirs = record.body[0] == 1;
        meet(session.peer, null, theirs, null);
        return theirs;
    }

    /**
     * Takes note of a phone that has proved its key. Refuses a blocked one, and a known one with another key.
     * {@code from} is the address of a phone that called, and null for one this phone called.
     */
    private synchronized NearbyStore.Contact meet(NearbyProtocol.Peer peer, String address, Boolean theirs,
            String from) throws IOException {
        String id = NearbyProtocol.hex(peer.id);
        if (id.equals(NearbyProtocol.hex(ownIdentity().id()))) throw new IOException("This phone itself");
        for (NearbyStore.Contact other : store.contacts()) {
            if (other.blocked && (other.id.equals(id) || other.has(peer.key))) throw new IOException("Blocked");
        }
        NearbyStore.Contact kept = store.contact(id);
        if (kept != null && !kept.has(peer.key)) {
            kept.changed = true;
            store.save(kept);
            changed();
            throw new IOException("Another key");
        }
        NearbyStore.Contact contact = kept != null ? kept : pending.get(id);
        if (contact == null) {
            makeRoom(from);
            contact = new NearbyStore.Contact();
            contact.id = id;
            contact.key = peer.key;
            contact.from = from;
            pending.put(id, contact);
        } else if (!contact.has(peer.key)) {
            // The first key stays, so that the code on the screen keeps its meaning.
            throw new IOException("Another key");
        }
        contact.name = peer.name;
        contact.changed = false;
        // This phone called it, so the request is the user's own from now on.
        if (from == null) contact.from = null;
        if (address != null) contact.bluetooth = address;
        if (theirs != null) contact.theirs = theirs;
        if (kept != null) store.save(kept);
        changed();
        return contact;
    }

    /**
     * Keeps the list of requests short without letting callers crowd out each other
     * or the phones the user picked. {@code from} is null for such a phone.
     */
    private void makeRoom(String from) throws IOException {
        if (from != null) {
            int each = 0;
            for (NearbyStore.Contact asking : pending.values()) {
                if (from.equals(asking.from) && ++each >= PENDING_EACH) throw new IOException("Too many requests");
            }
        }
        if (pending.size() < PENDING_MOST) return;
        // The oldest request the user has not picked makes room.
        for (Iterator<NearbyStore.Contact> asking = pending.values().iterator(); asking.hasNext();) {
            if (asking.next().from != null) {
                asking.remove();
                return;
            }
        }
        if (from != null) throw new IOException("Too many requests");
        pending.remove(pending.keySet().iterator().next());
    }

    private void deliver(String id, String message) {
        for (Way way : ways(id, null)) {
            NearbyStore.Contact contact = store.contact(id);
            NearbyStore.Message waiting = store.message(id, message, true);
            if (contact == null || waiting == null || !contact.accepted || contact.blocked) break;
            try (NearbyLink link = way.open()) {
                ScheduledFuture<?> deadline = deadline(link, DEADLINE);
                try {
                    NearbyProtocol.Session session = connect(link, id);
                    if (!state(session)) break;
                    byte[] number = NearbyProtocol.unhex(message);
                    session.send(NearbyProtocol.MESSAGE, number,
                            waiting.text.getBytes(java.nio.charset.StandardCharsets.UTF_8));
                    mark(id, message, NearbyStore.SENT);
                    NearbyProtocol.Record answer = session.receive();
                    if (answer.type == NearbyProtocol.ACK
                            && NearbyProtocol.hex(answer.id).equals(message)) {
                        mark(id, message, NearbyStore.DELIVERED);
                        return;
                    }
                    break;
                } finally {
                    deadline.cancel(false);
                }
            } catch (IOException | RuntimeException failed) {
                // Never the text: only what went wrong. The other way may still work.
                Log.i(TAG, "Nearby message not delivered: " + failed.getClass().getSimpleName());
            }
        }
        mark(id, message, NearbyStore.FAILED);
    }

    private synchronized void mark(String id, String message, int state) {
        NearbyStore.Message current = store.message(id, message, true);
        if (current == null) return;
        current.state = state;
        store.save(id, current);
        changed();
    }

    private void incoming(NearbyLink link) {
        // One address holds one place until it shows an accepted phone.
        if (!attempts.allow(link.remote, SystemClock.elapsedRealtime()) || !greeting.add(link.remote)) {
            link.close();
            return;
        }
        if (!connections.tryAcquire()) {
            greeting.remove(link.remote);
            link.close();
            return;
        }
        inbound.execute(() -> {
            Visit visit = new Visit(link);
            try {
                serve(visit);
            } catch (IOException | RuntimeException ended) {
                // The usual end is the caller closing the connection.
                Log.d(TAG, "Nearby connection ended: " + ended.getClass().getSimpleName());
            } finally {
                visit.end();
            }
        });
    }

    /** One incoming connection: its time limit, and the place its address holds while the caller is unknown. */
    private final class Visit {
        final NearbyLink link;
        private ScheduledFuture<?> deadline;
        private boolean unknown = true;

        Visit(NearbyLink link) {
            this.link = link;
            deadline = deadline(link, GREETING);
        }

        /** An accepted phone gets the full time, and its next connection need not wait for this one. */
        void accepted() {
            unknown = false;
            greeting.remove(link.remote);
            deadline.cancel(false);
            deadline = deadline(link, DEADLINE);
        }

        void end() {
            deadline.cancel(false);
            if (unknown) greeting.remove(link.remote);
            link.close();
            connections.release();
        }
    }

    private void serve(Visit visit) throws IOException {
        NearbyLink link = visit.link;
        NearbyProtocol.Session session = NearbyProtocol.respond(link.in, link.out, ownIdentity());
        NearbyStore.Contact met = meet(session.peer, link.bluetooth, session.accepted, link.remote);
        if (met.accepted) visit.accepted();
        String id = met.id;
        session.send(NearbyProtocol.STATE, new byte[NearbyProtocol.ID], new byte[]{(byte) (met.accepted ? 1 : 0)});
        for (int i = 0; i < RECORDS_MOST; i++) {
            NearbyProtocol.Record record = session.receive();
            if (record.type != NearbyProtocol.MESSAGE) throw new IOException("Unexpected record");
            // Sent outside the lock: a stalled connection must not hold up the screen.
            boolean kept = keep(id, session.peer, record);
            session.send(kept ? NearbyProtocol.ACK : NearbyProtocol.REFUSED, record.id, new byte[0]);
            if (!kept) return;
            changed();
        }
    }

    /** Stores a received message before it is confirmed. False: nothing unsolicited is taken. */
    private synchronized boolean keep(String id, NearbyProtocol.Peer peer, NearbyProtocol.Record record)
            throws IOException {
        NearbyStore.Contact contact = store.contact(id);
        if (!running || contact == null || !contact.accepted || contact.blocked || !contact.has(peer.key)) {
            return false;
        }
        String number = NearbyProtocol.hex(record.id);
        String text = record.text();
        // A repeat means the answer got lost on the way: it is only confirmed again.
        if (store.message(id, number, false) != null) return true;
        if (!received.allow(id, SystemClock.elapsedRealtime())) throw new IOException("Too many");
        NearbyStore.Message message = new NearbyStore.Message();
        message.id = number;
        message.text = text;
        message.at = System.currentTimeMillis();
        message.state = NearbyStore.INCOMING;
        store.save(id, message);
        announce(contact, text);
        return true;
    }

    private void announce(NearbyStore.Contact contact, String text) {
        if (contact.id.equals(reading)) return;
        // With the app lock on, a notification names neither the sender nor the text.
        boolean hidden = context.getSharedPreferences("wirechat", Context.MODE_PRIVATE)
                .getBoolean(AppLock.ENABLED, false);
        new Notifier(context).nearby(contact.id, contact.name, text, hidden);
    }

    /** Made at the first use: the install id, and a signing key that never leaves the KeyStore. */
    synchronized NearbyProtocol.Identity ownIdentity() {
        if (identity != null) return identity;
        try {
            KeyStore keys = KeyStore.getInstance("AndroidKeyStore");
            keys.load(null);
            if (!keys.containsAlias(ALIAS)) {
                KeyPairGenerator generator = KeyPairGenerator.getInstance(KeyProperties.KEY_ALGORITHM_EC,
                        "AndroidKeyStore");
                generator.initialize(new KeyGenParameterSpec.Builder(ALIAS, KeyProperties.PURPOSE_SIGN)
                        .setAlgorithmParameterSpec(new ECGenParameterSpec("secp256r1"))
                        .setDigests(KeyProperties.DIGEST_SHA256)
                        .build());
                generator.generateKeyPair();
            }
            PrivateKey signing = (PrivateKey) keys.getKey(ALIAS, null);
            byte[] key = keys.getCertificate(ALIAS).getPublicKey().getEncoded();
            String id = preferences.getString("id", null);
            if (id == null) {
                id = NearbyProtocol.hex(NearbyProtocol.random(NearbyProtocol.ID));
                preferences.edit().putString("id", id).apply();
            }
            byte[] number = NearbyProtocol.unhex(id);
            identity = new NearbyProtocol.Identity() {
                @Override public byte[] id() {
                    return number;
                }

                @Override public byte[] publicKey() {
                    return key;
                }

                @Override public String name() {
                    return Nearby.this.name();
                }

                @Override public byte[] sign(byte[] data) throws GeneralSecurityException {
                    Signature signature = Signature.getInstance("SHA256withECDSA");
                    signature.initSign(signing);
                    signature.update(data);
                    return signature.sign();
                }
            };
        } catch (GeneralSecurityException | IOException unavailable) {
            Log.w(TAG, "No key for nearby chats: " + unavailable.getClass().getSimpleName());
        }
        return identity;
    }
}
