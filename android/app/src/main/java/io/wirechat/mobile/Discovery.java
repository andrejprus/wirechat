package io.wirechat.mobile;

import android.content.Context;

import java.io.ByteArrayOutputStream;
import java.io.IOException;
import java.net.DatagramPacket;
import java.net.DatagramSocket;
import java.net.InetAddress;
import java.nio.charset.StandardCharsets;

/**
 * Finds the computer of the site again after the network gave it another
 * address. It asks for the computer's mDNS name (its .local name) once; the
 * answer counts only after that address proves to be the same server.
 */
final class Discovery {
    private static final int PORT = 5353;
    private static final int WAIT = 2000;

    private Discovery() {
    }

    /** The same server at its new address, or null. Blocks: not for the main thread. */
    static Server relocate(Context context, Server current) {
        // Without the identity key nothing would tell whose address it is.
        if (BuildConfig.LOCAL_NAME.isEmpty() || BuildConfig.SERVER_KEY.isEmpty()
                || current.lanIp == null || Server.USB.equals(current.lanIp)) return null;
        String address = find(BuildConfig.LOCAL_NAME);
        if (address == null || address.equals(current.lanIp)) return null;
        Server found = Server.parse(address, true);
        if (found == null || found.lanIp == null) return null;
        try (Site site = new Site(context, found)) {
            site.identify();
            return found;
        } catch (IOException | RuntimeException notThisServer) {
            return null;
        }
    }

    /** One question from an ordinary port, so the answer comes straight back to it. */
    private static String find(String name) {
        try (DatagramSocket socket = new DatagramSocket()) {
            byte[] question = question(name);
            socket.send(new DatagramPacket(question, question.length, InetAddress.getByName("224.0.0.251"), PORT));
            long end = System.nanoTime() + WAIT * 1_000_000L;
            byte[] buffer = new byte[1500];
            for (long left = WAIT; left > 0; left = (end - System.nanoTime()) / 1_000_000L) {
                socket.setSoTimeout((int) left);
                DatagramPacket answer = new DatagramPacket(buffer, buffer.length);
                socket.receive(answer);
                String address = read(buffer, answer.getLength(), name);
                if (address != null) return address;
            }
        } catch (IOException | RuntimeException unavailable) {
            return null;
        }
        return null;
    }

    private static byte[] question(String name) throws IOException {
        ByteArrayOutputStream packet = new ByteArrayOutputStream();
        packet.write(new byte[]{0, 0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0});
        for (String label : name.split("\\.")) {
            byte[] bytes = label.getBytes(StandardCharsets.UTF_8);
            packet.write(bytes.length);
            packet.write(bytes);
        }
        // End of the name, type A, class IN.
        packet.write(new byte[]{0, 0, 1, 0, 1});
        return packet.toByteArray();
    }

    /** The first private IPv4 address given for the name. A broken packet ends in an exception. */
    private static String read(byte[] data, int length, String name) {
        if (length < 12 || (data[2] & 0x80) == 0) return null;
        int at = 12;
        for (int i = number(data, 4); i > 0; i--) at = skip(data, at) + 4;
        for (int i = number(data, 6); i > 0 && at < length; i--) {
            boolean wanted = name.equalsIgnoreCase(nameAt(data, at));
            at = skip(data, at);
            int type = number(data, at);
            int size = number(data, at + 8);
            at += 10;
            if (wanted && type == 1 && size == 4 && at + 4 <= length) {
                String address = (data[at] & 0xff) + "." + (data[at + 1] & 0xff) + "."
                        + (data[at + 2] & 0xff) + "." + (data[at + 3] & 0xff);
                if (Server.isPrivateIp(address)) return address;
            }
            at += size;
        }
        return null;
    }

    private static int number(byte[] data, int at) {
        return (data[at] & 0xff) << 8 | (data[at + 1] & 0xff);
    }

    /** Where the name that starts here ends. A pointer to an earlier name ends it. */
    private static int skip(byte[] data, int at) {
        while (data[at] != 0) {
            if ((data[at] & 0xc0) == 0xc0) return at + 2;
            at += (data[at] & 0xff) + 1;
        }
        return at + 1;
    }

    private static String nameAt(byte[] data, int at) {
        StringBuilder name = new StringBuilder();
        // Bounded, so that pointers in a circle end.
        for (int steps = 0; data[at] != 0 && steps < 64; steps++) {
            if ((data[at] & 0xc0) == 0xc0) {
                at = number(data, at) & 0x3fff;
                continue;
            }
            if (name.length() > 0) name.append('.');
            name.append(new String(data, at + 1, data[at] & 0xff, StandardCharsets.UTF_8));
            at += (data[at] & 0xff) + 1;
        }
        return name.toString();
    }
}
