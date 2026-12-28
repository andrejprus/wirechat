package io.wirechat.mobile;

import android.util.Base64;

import java.io.ByteArrayOutputStream;
import java.io.Closeable;
import java.io.DataInputStream;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.Socket;
import java.nio.charset.StandardCharsets;
import java.security.SecureRandom;

/** The text frames of RFC 6455, which is all a Reverb subscription needs. */
final class WebSocket implements Closeable {
    private static final int LIMIT = 1 << 20;
    private final Socket socket;
    private final DataInputStream input;
    private final OutputStream output;
    private final SecureRandom random = new SecureRandom();

    WebSocket(Socket socket, String host, String path, String origin, String userAgent) throws IOException {
        this.socket = socket;
        input = new DataInputStream(socket.getInputStream());
        output = socket.getOutputStream();
        byte[] key = new byte[16];
        random.nextBytes(key);
        output.write(("GET " + path + " HTTP/1.1\r\nHost: " + host + "\r\nUpgrade: websocket\r\n"
                + "Connection: Upgrade\r\nSec-WebSocket-Version: 13\r\nSec-WebSocket-Key: "
                + Base64.encodeToString(key, Base64.NO_WRAP) + "\r\nOrigin: " + origin
                + "\r\nUser-Agent: " + userAgent + "\r\n\r\n").getBytes(StandardCharsets.UTF_8));
        output.flush();
        if (!upgraded(input)) throw new IOException("The socket was refused");
    }

    static boolean upgraded(InputStream input) throws IOException {
        StringBuilder head = new StringBuilder();
        while (head.length() < 16384) {
            int b = input.read();
            if (b < 0) return false;
            head.append((char) b);
            if (b == '\n' && head.length() >= 4 && head.substring(head.length() - 4).equals("\r\n\r\n")) {
                return head.toString().startsWith("HTTP/1.1 101");
            }
        }
        return false;
    }

    /** The next text message; pings of the protocol are answered on the way. */
    String read() throws IOException {
        ByteArrayOutputStream message = new ByteArrayOutputStream();
        while (true) {
            int first = input.readUnsignedByte();
            int second = input.readUnsignedByte();
            long length = second & 0x7f;
            if (length == 126) length = input.readUnsignedShort();
            else if (length == 127) length = input.readLong();
            if ((second & 0x80) != 0 || length < 0 || length + message.size() > LIMIT) {
                throw new IOException("Unexpected frame");
            }
            byte[] payload = new byte[(int) length];
            input.readFully(payload);
            int code = first & 0x0f;
            if (code == 8) throw new IOException("Closed by the server");
            if (code == 9) write(10, payload);
            if (code > 2) continue;
            message.write(payload, 0, payload.length);
            if ((first & 0x80) != 0) return new String(message.toByteArray(), StandardCharsets.UTF_8);
        }
    }

    void send(String text) throws IOException {
        write(1, text.getBytes(StandardCharsets.UTF_8));
    }

    private synchronized void write(int code, byte[] payload) throws IOException {
        byte[] mask = new byte[4];
        random.nextBytes(mask);
        ByteArrayOutputStream frame = new ByteArrayOutputStream(payload.length + 8);
        frame.write(0x80 | code);
        if (payload.length < 126) {
            frame.write(0x80 | payload.length);
        } else {
            frame.write(0x80 | 126);
            frame.write(payload.length >> 8);
            frame.write(payload.length & 0xff);
        }
        frame.write(mask);
        for (int i = 0; i < payload.length; i++) frame.write(payload[i] ^ mask[i % 4]);
        output.write(frame.toByteArray());
        output.flush();
    }

    void timeout(int millis) throws IOException {
        socket.setSoTimeout(millis);
    }

    @Override public void close() {
        try {
            socket.close();
        } catch (IOException ignored) {
            // Already disconnected.
        }
    }
}
