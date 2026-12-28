package io.wirechat.mobile;

import java.io.Closeable;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.InetAddress;
import java.net.InetSocketAddress;
import java.net.ServerSocket;
import java.net.Socket;
import java.nio.charset.StandardCharsets;
import java.util.Set;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.RejectedExecutionException;
import java.util.concurrent.SynchronousQueue;
import java.util.concurrent.ThreadPoolExecutor;
import java.util.concurrent.TimeUnit;

/**
 * WebView cannot resolve the host computer's private .test name. Tunnel just
 * that name to one private IPv4 address. HTTPS and WSS still terminate at
 * Wirechat, with the original host, cookies, certificate checks and TLS SNI.
 */
final class LocalTunnel implements Closeable {
    private static final String CONNECT = "CONNECT " + Server.LAN_HOST + ":443 HTTP/1.1\r\n";
    private final ServerSocket listener;
    private final InetSocketAddress target;
    private final Set<Socket> sockets = ConcurrentHashMap.newKeySet();
    private final ThreadPoolExecutor pool = new ThreadPoolExecutor(
            0, 25, 30, TimeUnit.SECONDS, new SynchronousQueue<>());

    LocalTunnel(String ip) throws IOException {
        if (Server.USB.equals(ip)) {
            // Explicit wired mode, via adb reverse tcp:18443 tcp:443.
            target = new InetSocketAddress("127.0.0.1", 18443);
        } else {
            if (!Server.isPrivateIp(ip)) throw new IllegalArgumentException("Expected private IPv4");
            target = new InetSocketAddress(ip, 443);
        }
        listener = new ServerSocket(0, 12, InetAddress.getByName("127.0.0.1"));
        pool.execute(this::accept);
    }

    String proxyUrl() {
        return "http://127.0.0.1:" + listener.getLocalPort();
    }

    private void accept() {
        try {
            while (!listener.isClosed()) {
                Socket client = listener.accept();
                sockets.add(client);
                try {
                    pool.execute(() -> serve(client));
                } catch (RejectedExecutionException full) {
                    release(client);
                }
            }
        } catch (IOException stopped) {
            close();
        }
    }

    private void serve(Socket client) {
        Socket host = new Socket();
        sockets.add(host);
        try {
            if (listener.isClosed()) return;
            client.setSoTimeout(5000);
            if (!accepts(client.getInputStream())) return;
            host.connect(target, 6000);
            host.setSoTimeout(150000);
            client.setSoTimeout(150000);
            client.getOutputStream().write("HTTP/1.1 200 Connection Established\r\n\r\n"
                    .getBytes(StandardCharsets.US_ASCII));
            pool.execute(() -> pipe(client, host));
            pipe(host, client);
        } catch (IOException | RejectedExecutionException ignored) {
            // Closing the sockets reports connection failure directly to WebView.
        } finally {
            release(client);
            release(host);
        }
    }

    static boolean accepts(InputStream input) throws IOException {
        // Never consume the first bytes of the TLS stream following the headers.
        int last = 0;
        for (int i = 0; i < 8192; i++) {
            int b = input.read();
            if (b < 0 || (i < CONNECT.length() && b != CONNECT.charAt(i))) return false;
            last = (last << 8) | b;
            if (last == 0x0d0a0d0a) return true;
        }
        return false;
    }

    private static void pipe(Socket from, Socket to) {
        try {
            InputStream input = from.getInputStream();
            OutputStream output = to.getOutputStream();
            byte[] buffer = new byte[16384];
            for (int read; (read = input.read(buffer)) != -1; ) output.write(buffer, 0, read);
            to.shutdownOutput();
        } catch (IOException disconnected) {
            quietlyClose(to);
        }
    }

    private void release(Socket socket) {
        quietlyClose(socket);
        sockets.remove(socket);
    }

    @Override public void close() {
        quietlyClose(listener);
        pool.shutdownNow();
        for (Socket socket : sockets) release(socket);
    }

    private static void quietlyClose(Closeable connection) {
        try {
            connection.close();
        } catch (IOException ignored) {
            // Already disconnected.
        }
    }
}
