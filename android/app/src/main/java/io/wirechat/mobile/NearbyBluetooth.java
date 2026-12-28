package io.wirechat.mobile;

import android.Manifest;
import android.annotation.SuppressLint;
import android.bluetooth.BluetoothAdapter;
import android.bluetooth.BluetoothClass;
import android.bluetooth.BluetoothDevice;
import android.bluetooth.BluetoothManager;
import android.bluetooth.BluetoothServerSocket;
import android.bluetooth.BluetoothSocket;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.content.pm.PackageManager;
import android.os.Build;

import java.io.IOException;
import java.util.HashSet;
import java.util.LinkedHashMap;
import java.util.Map;
import java.util.Set;
import java.util.UUID;
import java.util.function.Consumer;

/**
 * The Bluetooth transport: RFCOMM under the app's own service id, without
 * pairing, since the protocol brings its own security. A search lists phones
 * only; none is connected to until the user picks it.
 */
@SuppressLint("MissingPermission")
final class NearbyBluetooth {
    private static final UUID SERVICE = UUID.fromString("7d3f1c2a-9b4e-4f6a-8c1d-2e5a7b9c0d3f");
    private static final int FOUND_MOST = 32;

    private final Context context;
    private final BluetoothAdapter adapter;
    private final Consumer<NearbyLink> incoming;
    private final Runnable changed;
    /** Address to name, of the phones a search and the paired list show. */
    private final Map<String, String> found = new LinkedHashMap<>();
    /** Those a search saw; a paired phone alone says nothing about being near. */
    private final Set<String> seen = new HashSet<>();
    private BluetoothServerSocket server;
    private boolean receiving;

    private final BroadcastReceiver receiver = new BroadcastReceiver() {
        @SuppressWarnings("deprecation")
        @Override public void onReceive(Context from, Intent intent) {
            // The name often arrives only after the device was found.
            if (BluetoothDevice.ACTION_FOUND.equals(intent.getAction())
                    || BluetoothDevice.ACTION_NAME_CHANGED.equals(intent.getAction())) {
                add(intent.getParcelableExtra(BluetoothDevice.EXTRA_DEVICE),
                        intent.getStringExtra(BluetoothDevice.EXTRA_NAME), true);
            }
            changed.run();
        }
    };

    NearbyBluetooth(Context context, Consumer<NearbyLink> incoming, Runnable changed) {
        this.context = context;
        adapter = adapter(context);
        this.incoming = incoming;
        this.changed = changed;
    }

    static BluetoothAdapter adapter(Context context) {
        BluetoothManager manager = context.getSystemService(BluetoothManager.class);
        return manager == null ? null : manager.getAdapter();
    }

    /** What this Android version asks the user for before Bluetooth is used. */
    static String[] permissions() {
        if (Build.VERSION.SDK_INT >= 31) {
            return new String[]{Manifest.permission.BLUETOOTH_CONNECT, Manifest.permission.BLUETOOTH_SCAN,
                    Manifest.permission.BLUETOOTH_ADVERTISE};
        }
        // Before Android 12 a search gives results only with access to the location.
        return new String[]{Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION};
    }

    static boolean permitted(Context context) {
        for (String permission : permissions()) {
            // An approximate location alone is not enough for a search.
            if (!Manifest.permission.ACCESS_COARSE_LOCATION.equals(permission)
                    && context.checkSelfPermission(permission) != PackageManager.PERMISSION_GRANTED) return false;
        }
        return true;
    }

    /** Listens while Bluetooth is on; safe to call again. */
    synchronized void start() {
        if (!receiving) {
            IntentFilter events = new IntentFilter(BluetoothDevice.ACTION_FOUND);
            events.addAction(BluetoothDevice.ACTION_NAME_CHANGED);
            events.addAction(BluetoothAdapter.ACTION_STATE_CHANGED);
            events.addAction(BluetoothAdapter.ACTION_DISCOVERY_STARTED);
            events.addAction(BluetoothAdapter.ACTION_DISCOVERY_FINISHED);
            if (Build.VERSION.SDK_INT >= 33) {
                // The Bluetooth stack is not the system's own process; only it can send these.
                context.registerReceiver(receiver, events, Context.RECEIVER_EXPORTED);
            } else {
                context.registerReceiver(receiver, events);
            }
            receiving = true;
        }
        try {
            if (!adapter.isEnabled()) {
                NearbyLink.close(server);
                server = null;
                found.clear();
                seen.clear();
                return;
            }
            if (server != null) return;
            server = adapter.listenUsingInsecureRfcommWithServiceRecord("Wirechat Nearby", SERVICE);
            BluetoothServerSocket listening = server;
            new Thread(() -> accept(listening), "wirechat-nearby-bluetooth").start();
            for (BluetoothDevice paired : adapter.getBondedDevices()) add(paired, null, false);
        } catch (IOException | SecurityException unavailable) {
            server = null;
        }
    }

    synchronized void stop() {
        if (receiving) context.unregisterReceiver(receiver);
        receiving = false;
        cancelSearch();
        NearbyLink.close(server);
        server = null;
        found.clear();
        seen.clear();
    }

    boolean search() {
        try {
            adapter.cancelDiscovery();
            return adapter.startDiscovery();
        } catch (SecurityException refused) {
            return false;
        }
    }

    void cancelSearch() {
        try {
            adapter.cancelDiscovery();
        } catch (SecurityException refused) {
            // Without the permission there is no search to end.
        }
    }

    boolean searching() {
        try {
            return adapter.isDiscovering();
        } catch (SecurityException refused) {
            return false;
        }
    }

    synchronized Map<String, String> found() {
        return new LinkedHashMap<>(found);
    }

    synchronized boolean seen(String address) {
        return seen.contains(address);
    }

    /** Phones and handhelds only: headsets, cars, watches and computers are no peers. */
    private synchronized void add(BluetoothDevice device, String told, boolean near) {
        if (device == null || (found.size() >= FOUND_MOST && !found.containsKey(device.getAddress()))) return;
        try {
            BluetoothClass kind = device.getBluetoothClass();
            String name = device.getName() != null ? device.getName() : told;
            if (kind == null || name == null) return;
            int major = kind.getMajorDeviceClass();
            int exact = kind.getDeviceClass();
            if (major != BluetoothClass.Device.Major.PHONE
                    && exact != BluetoothClass.Device.COMPUTER_HANDHELD_PC_PDA
                    && exact != BluetoothClass.Device.COMPUTER_PALM_SIZE_PC_PDA) return;
            found.put(device.getAddress(), NearbyProtocol.cleanName(name));
            if (near) seen.add(device.getAddress());
        } catch (SecurityException refused) {
            // The permission was taken away meanwhile.
        }
    }

    private void accept(BluetoothServerSocket listening) {
        while (true) {
            BluetoothSocket socket = null;
            try {
                socket = listening.accept();
                incoming.accept(link(socket));
            } catch (IOException | SecurityException closed) {
                NearbyLink.close(socket);
                // The listening socket ends for good: stopped, or Bluetooth went off.
                if (socket == null) return;
            }
        }
    }

    NearbyLink connect(String address) throws IOException {
        BluetoothSocket socket = null;
        try {
            // A running search makes connections slow and unreliable.
            adapter.cancelDiscovery();
            socket = adapter.getRemoteDevice(address).createInsecureRfcommSocketToServiceRecord(SERVICE);
            socket.connect();
            return link(socket);
        } catch (IOException | RuntimeException failed) {
            NearbyLink.close(socket);
            throw new IOException("Not reachable", failed);
        }
    }

    private static NearbyLink link(BluetoothSocket socket) throws IOException {
        String address = socket.getRemoteDevice().getAddress();
        return new NearbyLink(socket, socket.getInputStream(), socket.getOutputStream(), address, address);
    }
}
