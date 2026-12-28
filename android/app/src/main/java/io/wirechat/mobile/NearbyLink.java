package io.wirechat.mobile;

import java.io.Closeable;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;

/** One connection to a nearby phone, over either transport. */
final class NearbyLink implements Closeable {
    final InputStream in;
    final OutputStream out;
    /** Who is on the other end, for the limits: a network or a Bluetooth address. */
    final String remote;
    /** Set for Bluetooth only. */
    final String bluetooth;
    private final Closeable socket;

    NearbyLink(Closeable socket, InputStream in, OutputStream out, String remote, String bluetooth) {
        this.socket = socket;
        this.in = in;
        this.out = out;
        this.remote = remote;
        this.bluetooth = bluetooth;
    }

    @Override public void close() {
        close(socket);
    }

    static void close(Closeable socket) {
        if (socket == null) return;
        try {
            socket.close();
        } catch (IOException gone) {
            // Nothing is left to release.
        }
    }
}
