package io.wirechat.mobile;

import java.io.ByteArrayOutputStream;
import java.io.DataInputStream;
import java.io.DataOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.math.BigInteger;
import java.net.InetAddress;
import java.nio.ByteBuffer;
import java.nio.charset.CharacterCodingException;
import java.nio.charset.CodingErrorAction;
import java.nio.charset.StandardCharsets;
import java.security.AlgorithmParameters;
import java.security.GeneralSecurityException;
import java.security.KeyFactory;
import java.security.KeyPair;
import java.security.KeyPairGenerator;
import java.security.MessageDigest;
import java.security.SecureRandom;
import java.security.Signature;
import java.security.interfaces.ECPublicKey;
import java.security.spec.ECFieldFp;
import java.security.spec.ECGenParameterSpec;
import java.security.spec.ECParameterSpec;
import java.security.spec.ECPoint;
import java.security.spec.X509EncodedKeySpec;
import java.util.ArrayDeque;
import java.util.Arrays;
import java.util.HashMap;
import java.util.Map;

import javax.crypto.Cipher;
import javax.crypto.KeyAgreement;
import javax.crypto.Mac;
import javax.crypto.spec.GCMParameterSpec;
import javax.crypto.spec.SecretKeySpec;

/**
 * The exchange between two phones over any pair of streams, on platform
 * cryptography only and free of Android classes. Both sides make a fresh P-256
 * key for each connection and prove their long-term key by signing the whole
 * exchange; identities travel encrypted. Each direction has its own AES-256-GCM
 * key and counts its records, so a replayed, reordered or altered record ends
 * the connection.
 */
public final class NearbyProtocol {
    public static final int ID = 16;
    /** Of a message, in UTF-8. */
    public static final int MAX_TEXT = 4000;
    public static final int MAX_NAME_CHARS = 40;
    private static final int MAX_NAME_BYTES = 160;
    private static final int KEY = 91;
    private static final int NONCE = 32;
    private static final int MAX_HANDSHAKE = 512;
    private static final int MAX_RECORD = 1 + ID + MAX_TEXT + 16;
    private static final byte[] MAGIC = {'W', 'C', 'N', 1};
    private static final String LABEL = "wirechat-nearby-1";

    public static final byte STATE = 1;
    public static final byte MESSAGE = 2;
    public static final byte ACK = 3;
    public static final byte REFUSED = 4;

    private NearbyProtocol() {
    }

    /** This phone: a random install id, its long-term key and the chosen name. */
    public interface Identity {
        byte[] id();

        /** X.509 encoding of a P-256 key. */
        byte[] publicKey();

        String name();

        /** SHA256withECDSA with the long-term key. */
        byte[] sign(byte[] data) throws GeneralSecurityException;
    }

    public static final class Peer {
        public final byte[] id;
        public final byte[] key;
        public final String name;

        public Peer(byte[] id, byte[] key, String name) {
            this.id = id;
            this.key = key;
            this.name = name;
        }
    }

    public static final class Record {
        public final byte type;
        public final byte[] id;
        public final byte[] body;

        Record(byte type, byte[] id, byte[] body) {
            this.type = type;
            this.id = id;
            this.body = body;
        }

        /** The text of a message, refused when it is not well-formed. */
        public String text() throws IOException {
            if (body.length == 0 || body.length > MAX_TEXT) throw new IOException("Text of a wrong size");
            return utf8(body);
        }
    }

    public static final class Session {
        public final Peer peer;
        /** Whether the other side says it has accepted this phone. Only the responder learns it here. */
        public final boolean accepted;
        private final DataInputStream in;
        private final DataOutputStream out;
        private final byte[] sending;
        private final byte[] receiving;
        private long sent;
        private long received;

        private Session(Peer peer, boolean accepted, DataInputStream in, DataOutputStream out,
                        byte[] sending, byte[] receiving) {
            this.peer = peer;
            this.accepted = accepted;
            this.in = in;
            this.out = out;
            this.sending = sending;
            this.receiving = receiving;
        }

        public void send(byte type, byte[] id, byte[] body) throws IOException {
            if (body.length > MAX_TEXT) throw new IOException("Record too large");
            byte[] plain = ByteBuffer.allocate(1 + ID + body.length).put(type).put(id, 0, ID).put(body).array();
            write(out, seal(sending, sent++, plain));
        }

        public Record receive() throws IOException {
            byte[] plain = open(receiving, received, read(in, MAX_RECORD));
            received++;
            if (plain.length < 1 + ID) throw new IOException("Short record");
            return new Record(plain[0], Arrays.copyOfRange(plain, 1, 1 + ID),
                    Arrays.copyOfRange(plain, 1 + ID, plain.length));
        }
    }

    public interface Acceptance {
        boolean of(Peer peer) throws IOException;
    }

    /** The caller's side of the exchange. {@code accepted} is asked once the other side has proved who it is. */
    public static Session initiate(InputStream input, OutputStream output, Identity self, Acceptance accepted)
            throws IOException {
        try {
            DataInputStream in = new DataInputStream(input);
            DataOutputStream out = new DataOutputStream(output);
            KeyPair own = ephemeral();
            byte[] hello = concat(MAGIC, own.getPublic().getEncoded(), random(NONCE));
            write(out, hello);

            byte[] answer = read(in, MAX_HANDSHAKE);
            if (answer.length <= KEY + NONCE) throw new IOException("Short answer");
            byte[] theirs = Arrays.copyOf(answer, KEY);
            byte[] transcript = hash(LABEL.getBytes(StandardCharsets.US_ASCII), hello,
                    Arrays.copyOf(answer, KEY + NONCE));
            byte[] secret = agree(own, theirs);
            Block block = prove(open(derive(secret, transcript, "handshake responder"), 0,
                    Arrays.copyOfRange(answer, KEY + NONCE, answer.length)), "responder", transcript);

            byte[] second = hash(transcript, answer);
            byte flag = (byte) (accepted.of(block.peer) ? 1 : 0);
            byte[] proof = seal(derive(secret, second, "handshake initiator"), 0,
                    identity(self, "initiator", second, flag));
            write(out, proof);

            byte[] last = hash(second, proof);
            return new Session(block.peer, false, in, out,
                    derive(secret, last, "initiator to responder"), derive(secret, last, "responder to initiator"));
        } catch (GeneralSecurityException failed) {
            throw new IOException("Handshake failed", failed);
        }
    }

    /** The listening side of the exchange. */
    public static Session respond(InputStream input, OutputStream output, Identity self) throws IOException {
        try {
            DataInputStream in = new DataInputStream(input);
            DataOutputStream out = new DataOutputStream(output);
            byte[] hello = read(in, MAX_HANDSHAKE);
            if (hello.length != MAGIC.length + KEY + NONCE
                    || !Arrays.equals(Arrays.copyOf(hello, MAGIC.length), MAGIC)) {
                throw new IOException("Not this protocol");
            }
            byte[] theirs = Arrays.copyOfRange(hello, MAGIC.length, MAGIC.length + KEY);
            KeyPair own = ephemeral();
            byte[] clear = concat(own.getPublic().getEncoded(), random(NONCE));
            byte[] transcript = hash(LABEL.getBytes(StandardCharsets.US_ASCII), hello, clear);
            byte[] secret = agree(own, theirs);
            byte[] answer = concat(clear, seal(derive(secret, transcript, "handshake responder"), 0,
                    identity(self, "responder", transcript, (byte) 0)));
            write(out, answer);

            byte[] second = hash(transcript, answer);
            byte[] proof = read(in, MAX_HANDSHAKE);
            Block block = prove(open(derive(secret, second, "handshake initiator"), 0, proof), "initiator", second);

            byte[] last = hash(second, proof);
            return new Session(block.peer, block.flag == 1, in, out,
                    derive(secret, last, "responder to initiator"), derive(secret, last, "initiator to responder"));
        } catch (GeneralSecurityException failed) {
            throw new IOException("Handshake failed", failed);
        }
    }

    private static final class Block {
        final Peer peer;
        final byte flag;

        Block(Peer peer, byte flag) {
            this.peer = peer;
            this.flag = flag;
        }
    }

    /** id, key, flag, name length, name, and the signature over all of it and the exchange so far. */
    private static byte[] identity(Identity self, String role, byte[] transcript, byte flag)
            throws GeneralSecurityException {
        byte[] name = cleanName(self.name()).getBytes(StandardCharsets.UTF_8);
        byte[] head = concat(self.id(), self.publicKey(), new byte[]{flag, (byte) name.length}, name);
        return concat(head, self.sign(signed(role, transcript, head)));
    }

    private static byte[] signed(String role, byte[] transcript, byte[] head) {
        return concat((LABEL + " " + role).getBytes(StandardCharsets.US_ASCII), transcript, head);
    }

    private static Block prove(byte[] block, String role, byte[] transcript)
            throws IOException, GeneralSecurityException {
        if (block.length < ID + KEY + 2) throw new IOException("Short identity");
        int length = block[ID + KEY + 1] & 0xff;
        int end = ID + KEY + 2 + length;
        if (length > MAX_NAME_BYTES || block.length <= end) throw new IOException("Broken identity");
        byte[] id = Arrays.copyOf(block, ID);
        byte[] key = Arrays.copyOfRange(block, ID, ID + KEY);
        Signature verify = Signature.getInstance("SHA256withECDSA");
        verify.initVerify(publicKey(key));
        verify.update(signed(role, transcript, Arrays.copyOf(block, end)));
        if (!verify.verify(Arrays.copyOfRange(block, end, block.length))) throw new IOException("Wrong signature");
        String name = cleanName(utf8(Arrays.copyOfRange(block, ID + KEY + 2, end)));
        return new Block(new Peer(id, key, name), block[ID + KEY]);
    }

    /** Refuses everything but a point on P-256. */
    private static ECPublicKey publicKey(byte[] encoded) throws GeneralSecurityException, IOException {
        if (encoded.length != KEY) throw new IOException("Wrong key size");
        ECPublicKey key = (ECPublicKey) KeyFactory.getInstance("EC").generatePublic(new X509EncodedKeySpec(encoded));
        AlgorithmParameters parameters = AlgorithmParameters.getInstance("EC");
        parameters.init(new ECGenParameterSpec("secp256r1"));
        ECParameterSpec curve = parameters.getParameterSpec(ECParameterSpec.class);
        ECParameterSpec theirs = key.getParams();
        BigInteger p = ((ECFieldFp) curve.getCurve().getField()).getP();
        ECPoint point = key.getW();
        if (point.equals(ECPoint.POINT_INFINITY) || !theirs.getOrder().equals(curve.getOrder())
                || !(theirs.getCurve().getField() instanceof ECFieldFp)
                || !((ECFieldFp) theirs.getCurve().getField()).getP().equals(p)) {
            throw new IOException("Not a P-256 key");
        }
        BigInteger x = point.getAffineX();
        BigInteger y = point.getAffineY();
        BigInteger right = x.pow(3).add(curve.getCurve().getA().multiply(x)).add(curve.getCurve().getB()).mod(p);
        if (x.signum() < 0 || x.compareTo(p) >= 0 || y.signum() < 0 || y.compareTo(p) >= 0
                || !y.multiply(y).mod(p).equals(right)) throw new IOException("Point off the curve");
        return key;
    }

    private static KeyPair ephemeral() throws GeneralSecurityException {
        KeyPairGenerator generator = KeyPairGenerator.getInstance("EC");
        generator.initialize(new ECGenParameterSpec("secp256r1"));
        return generator.generateKeyPair();
    }

    private static byte[] agree(KeyPair own, byte[] theirs) throws GeneralSecurityException, IOException {
        KeyAgreement agreement = KeyAgreement.getInstance("ECDH");
        agreement.init(own.getPrivate());
        agreement.doPhase(publicKey(theirs), true);
        return agreement.generateSecret();
    }

    /** HKDF-SHA256, one block. */
    private static byte[] derive(byte[] secret, byte[] salt, String purpose) throws GeneralSecurityException {
        Mac mac = Mac.getInstance("HmacSHA256");
        mac.init(new SecretKeySpec(salt, "HmacSHA256"));
        byte[] pseudorandom = mac.doFinal(secret);
        mac.init(new SecretKeySpec(pseudorandom, "HmacSHA256"));
        mac.update((LABEL + " " + purpose).getBytes(StandardCharsets.US_ASCII));
        mac.update((byte) 1);
        return mac.doFinal();
    }

    private static byte[] seal(byte[] key, long sequence, byte[] plain) throws IOException {
        return gcm(Cipher.ENCRYPT_MODE, key, sequence, plain);
    }

    private static byte[] open(byte[] key, long sequence, byte[] sealed) throws IOException {
        return gcm(Cipher.DECRYPT_MODE, key, sequence, sealed);
    }

    private static byte[] gcm(int mode, byte[] key, long sequence, byte[] data) throws IOException {
        try {
            Cipher cipher = Cipher.getInstance("AES/GCM/NoPadding");
            cipher.init(mode, new SecretKeySpec(key, "AES"),
                    new GCMParameterSpec(128, ByteBuffer.allocate(12).putLong(4, sequence).array()));
            return cipher.doFinal(data);
        } catch (GeneralSecurityException failed) {
            throw new IOException("Record not authentic", failed);
        }
    }

    private static void write(DataOutputStream out, byte[] frame) throws IOException {
        // One write, so that a frame leaves as one piece.
        out.write(ByteBuffer.allocate(2 + frame.length).putShort((short) frame.length).put(frame).array());
        out.flush();
    }

    /** The length is checked before anything of that size is made. */
    private static byte[] read(DataInputStream in, int most) throws IOException {
        int length = in.readUnsignedShort();
        if (length == 0 || length > most) throw new IOException("Frame of a wrong size");
        byte[] frame = new byte[length];
        in.readFully(frame);
        return frame;
    }

    /**
     * The same digits on both phones, 30 for each long-term key: whoever sits in
     * between would have to make a key with the fingerprint of a given one.
     */
    public static String safetyCode(byte[] one, byte[] other) {
        String first = fingerprint(one);
        String second = fingerprint(other);
        String digits = first.compareTo(second) <= 0 ? first + second : second + first;
        StringBuilder code = new StringBuilder();
        for (int i = 0; i < digits.length(); i += 5) {
            if (i > 0) code.append(i % 20 == 0 ? '\n' : ' ');
            code.append(digits, i, i + 5);
        }
        return code.toString();
    }

    private static String fingerprint(byte[] key) {
        byte[] hash = hash("wirechat-nearby-safety".getBytes(StandardCharsets.US_ASCII), key);
        String digits = new BigInteger(1, Arrays.copyOf(hash, 16)).mod(BigInteger.TEN.pow(30)).toString();
        return "000000000000000000000000000000".substring(digits.length()) + digits;
    }

    /** A name fit to be shown: no control or direction characters, not too long. */
    public static String cleanName(String name) {
        StringBuilder clean = new StringBuilder();
        boolean space = false;
        int count = 0;
        for (int i = 0; i < name.length() && count < MAX_NAME_CHARS; ) {
            int point = name.codePointAt(i);
            i += Character.charCount(point);
            int type = Character.getType(point);
            if (Character.isWhitespace(point) || Character.isSpaceChar(point)) {
                space = clean.length() > 0;
                continue;
            }
            // Joiners are kept for emoji and Indic scripts; the other format characters are not.
            if (type == Character.CONTROL || type == Character.SURROGATE || type == Character.UNASSIGNED
                    || type == Character.PRIVATE_USE
                    || (type == Character.FORMAT && point != 0x200c && point != 0x200d)) continue;
            if (space) {
                clean.append(' ');
                count++;
                space = false;
            }
            if (count < MAX_NAME_CHARS) {
                clean.appendCodePoint(point);
                count++;
            }
        }
        String result = clean.toString();
        while (result.getBytes(StandardCharsets.UTF_8).length > MAX_NAME_BYTES) {
            result = result.substring(0, result.offsetByCodePoints(result.length(), -1));
        }
        return result;
    }

    public static String utf8(byte[] bytes) throws IOException {
        try {
            return StandardCharsets.UTF_8.newDecoder().onMalformedInput(CodingErrorAction.REPORT)
                    .onUnmappableCharacter(CodingErrorAction.REPORT).decode(ByteBuffer.wrap(bytes)).toString();
        } catch (CharacterCodingException broken) {
            throw new IOException("Not UTF-8", broken);
        }
    }

    /** Only addresses of the local network are talked to or listened to. */
    public static boolean isLocal(InetAddress address) {
        byte[] bytes = address.getAddress();
        return address.isSiteLocalAddress() || address.isLinkLocalAddress()
                // Unique local IPv6, fc00::/7.
                || (bytes.length == 16 && (bytes[0] & 0xfe) == 0xfc);
    }

    public static String hex(byte[] bytes) {
        StringBuilder hex = new StringBuilder();
        for (byte b : bytes) hex.append(Character.forDigit((b >> 4) & 15, 16)).append(Character.forDigit(b & 15, 16));
        return hex.toString();
    }

    public static byte[] unhex(String hex) {
        byte[] bytes = new byte[hex.length() / 2];
        for (int i = 0; i < bytes.length; i++) {
            bytes[i] = (byte) Integer.parseInt(hex.substring(2 * i, 2 * i + 2), 16);
        }
        return bytes;
    }

    public static byte[] random(int length) {
        byte[] bytes = new byte[length];
        new SecureRandom().nextBytes(bytes);
        return bytes;
    }

    private static byte[] hash(byte[]... parts) {
        try {
            MessageDigest digest = MessageDigest.getInstance("SHA-256");
            // With lengths, so that no two different sets of parts hash alike.
            for (byte[] part : parts) {
                digest.update(ByteBuffer.allocate(4).putInt(0, part.length).array());
                digest.update(part);
            }
            return digest.digest();
        } catch (GeneralSecurityException missing) {
            throw new IllegalStateException(missing);
        }
    }

    private static byte[] concat(byte[]... parts) {
        ByteArrayOutputStream all = new ByteArrayOutputStream();
        for (byte[] part : parts) all.write(part, 0, part.length);
        return all.toByteArray();
    }

    /** At most so many events per key within a window. Keys that fell quiet are forgotten. */
    public static final class Limiter {
        private final int most;
        private final long window;
        private final Map<String, ArrayDeque<Long>> seen = new HashMap<>();

        public Limiter(int most, long window) {
            this.most = most;
            this.window = window;
        }

        public synchronized boolean allow(String key, long now) {
            seen.values().removeIf(times -> {
                while (!times.isEmpty() && now - times.peekFirst() >= window) times.pollFirst();
                return times.isEmpty();
            });
            ArrayDeque<Long> times = seen.get(key);
            if (times == null) {
                // Bounded: a crowd of new keys waits until others fall quiet.
                if (seen.size() >= 64) return false;
                seen.put(key, times = new ArrayDeque<>());
            }
            if (times.size() >= most) return false;
            times.addLast(now);
            return true;
        }
    }
}
