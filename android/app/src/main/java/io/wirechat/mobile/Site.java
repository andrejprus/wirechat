package io.wirechat.mobile;

import android.content.Context;
import android.webkit.CookieManager;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.Closeable;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.InetAddress;
import java.net.InetSocketAddress;
import java.net.Proxy;
import java.net.Socket;
import java.net.URI;
import java.net.URL;
import java.net.URLDecoder;
import java.nio.charset.StandardCharsets;
import java.security.GeneralSecurityException;
import java.security.KeyFactory;
import java.security.SecureRandom;
import java.security.Signature;
import java.security.spec.X509EncodedKeySpec;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.Base64;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Objects;

import javax.net.ssl.HttpsURLConnection;
import javax.net.ssl.SSLParameters;
import javax.net.ssl.SSLSocket;
import javax.net.ssl.SSLSocketFactory;

/**
 * Background requests to the configured site. They carry the session of the
 * WebView, so signing out or ending the session also ends notifications.
 */
final class Site implements Closeable {
    static final class Response {
        final int code;
        /** What the account chose, empty for nothing; null when the answer does not say. */
        final String language;
        final byte[] body;

        Response(int code, byte[] body, String language) {
            this.language = language;
            this.code = code;
            this.body = body;
        }

        String text() {
            return new String(body, StandardCharsets.UTF_8);
        }
    }

    private static final int LIMIT = 4 << 20;
    final Server server;
    final String userAgent;
    private final LocalTunnel tunnel;
    private final Proxy proxy;
    private volatile boolean proven;

    Site(Context context, Server server) throws IOException {
        this.server = server;
        userAgent = Updater.userAgent(context);
        tunnel = server.lanIp == null ? null : new LocalTunnel(server.lanIp);
        if (tunnel == null) {
            proxy = null;
        } else {
            URI local = URI.create(tunnel.proxyUrl());
            proxy = new Proxy(Proxy.Type.HTTP, InetSocketAddress.createUnresolved(local.getHost(), local.getPort()));
        }
    }

    Response get(String path) throws IOException {
        return send(path, null);
    }

    Response post(String path, String form) throws IOException {
        return send(path, form);
    }

    /** The server cannot show that it is the one this app was built for. */
    static final class Impostor extends IOException {
        Impostor() {
            super("Not the Wirechat server");
        }
    }

    /** It could not answer, which says nothing about who it is. */
    static final class Unavailable extends IOException {
        Unavailable(int code) {
            super("No answer: " + code);
        }
    }

    /**
     * Makes the server sign a fresh number with its own address. Nothing that
     * carries the session goes out before that, and a build without a key
     * takes any server.
     */
    synchronized void identify() throws IOException {
        if (proven || BuildConfig.SERVER_KEY.isEmpty()) return;
        byte[] random = new byte[32];
        new SecureRandom().nextBytes(random);
        StringBuilder nonce = new StringBuilder();
        for (byte b : random) nonce.append(String.format(Locale.ROOT, "%02x", b & 0xff));
        HttpsURLConnection connection = open(new URL(server.origin + "/android/identity?nonce=" + nonce));
        try {
            connection.setConnectTimeout(8000);
            connection.setReadTimeout(8000);
            connection.setRequestProperty("Accept", "application/json");
            int code = connection.getResponseCode();
            if (code >= 500 || code == 429) throw new Unavailable(code);
            if (code != 200) throw new Impostor();
            try (InputStream input = connection.getInputStream()) {
                String text = new String(read(input), StandardCharsets.UTF_8);
                Signature check = Signature.getInstance("SHA256withECDSA");
                check.initVerify(KeyFactory.getInstance("EC").generatePublic(
                        new X509EncodedKeySpec(Base64.getDecoder().decode(BuildConfig.SERVER_KEY))));
                check.update(("wirechat-server-identity-v1\n" + server.origin + "\n" + nonce)
                        .getBytes(StandardCharsets.UTF_8));
                if (!check.verify(Base64.getDecoder().decode(new JSONObject(text).getString("signature")))) {
                    throw new Impostor();
                }
            } catch (JSONException | GeneralSecurityException | IllegalArgumentException malformed) {
                throw new Impostor();
            }
            proven = true;
        } finally {
            connection.disconnect();
        }
    }

    /** After a lost connection or another network, the server has to show it again. */
    void forget() {
        proven = false;
    }

    private HttpsURLConnection open(URL url) throws IOException {
        HttpsURLConnection connection = (HttpsURLConnection) (proxy == null
                ? url.openConnection() : url.openConnection(proxy));
        connection.setSSLSocketFactory(ModernTls.INSTANCE);
        connection.setInstanceFollowRedirects(false);
        connection.setUseCaches(false);
        connection.setRequestProperty("User-Agent", userAgent);
        return connection;
    }

    private Response send(String path, String form) throws IOException {
        identify();
        URL url = new URL(server.origin + path);
        HttpsURLConnection connection = open(url);
        try {
            CookieManager jar = CookieManager.getInstance();
            String cookies = jar.getCookie(url.toString());
            connection.setConnectTimeout(10000);
            connection.setReadTimeout(20000);
            connection.setRequestProperty("Accept", "application/json, image/*");
            connection.setRequestProperty("Accept-Language", Locale.getDefault().toLanguageTag());
            connection.setRequestProperty("X-Requested-With", "XMLHttpRequest");
            if (cookies != null) connection.setRequestProperty("Cookie", cookies);
            if (form != null) {
                String token = cookie(cookies, "XSRF-TOKEN");
                if (token != null) connection.setRequestProperty("X-XSRF-TOKEN", token);
                connection.setRequestProperty("Origin", server.origin);
                connection.setRequestProperty("Content-Type", "application/x-www-form-urlencoded");
                connection.setDoOutput(true);
                try (OutputStream output = connection.getOutputStream()) {
                    output.write(form.getBytes(StandardCharsets.UTF_8));
                }
            }
            int code = connection.getResponseCode();
            boolean stored = false;
            // A sign-in or sign-out while the request ran keeps its own newer session.
            boolean same = Objects.equals(cookies, jar.getCookie(url.toString()));
            for (Map.Entry<String, List<String>> header : connection.getHeaderFields().entrySet()) {
                if (!same || !"Set-Cookie".equalsIgnoreCase(header.getKey())) continue;
                // Keeps the session cookie as fresh as a visit of the page would.
                for (String value : header.getValue()) {
                    jar.setCookie(server.origin, value);
                    stored = true;
                }
            }
            if (stored) jar.flush();
            byte[] body = new byte[0];
            if (code == 200) {
                try (InputStream input = connection.getInputStream()) {
                    body = read(input);
                }
            }
            return new Response(code, body, connection.getHeaderField("X-Wirechat-Language"));
        } catch (IOException lost) {
            forget();
            throw lost;
        } finally {
            connection.disconnect();
        }
    }

    private static byte[] read(InputStream input) throws IOException {
        ByteArrayOutputStream output = new ByteArrayOutputStream();
        byte[] buffer = new byte[8192];
        for (int count; (count = input.read(buffer)) != -1; ) {
            if (output.size() + count > LIMIT) throw new IOException("Response too large");
            output.write(buffer, 0, count);
        }
        return output.toByteArray();
    }

    /** A TLS connection for the realtime socket, verified against the site's own name. */
    SSLSocket connect() throws IOException {
        identify();
        URI origin = URI.create(server.origin);
        int port = origin.getPort() == -1 ? 443 : origin.getPort();
        InetSocketAddress target;
        if (server.lanIp == null) target = new InetSocketAddress(origin.getHost(), port);
        else if (Server.USB.equals(server.lanIp)) target = new InetSocketAddress("127.0.0.1", 18443);
        else target = new InetSocketAddress(server.lanIp, 443);
        Socket plain = new Socket();
        try {
            plain.connect(target, 10000);
            plain.setSoTimeout(15000);
            SSLSocket secure = (SSLSocket) ModernTls.INSTANCE.createSocket(plain, origin.getHost(), port, true);
            SSLParameters parameters = secure.getSSLParameters();
            parameters.setEndpointIdentificationAlgorithm("HTTPS");
            secure.setSSLParameters(parameters);
            secure.startHandshake();
            return secure;
        } catch (IOException | RuntimeException failed) {
            forget();
            plain.close();
            throw failed;
        }
    }

    /**
     * The platform's sockets, so its trust checks and the network security
     * config still apply, limited to TLS 1.2 or newer.
     */
    private static final class ModernTls extends SSLSocketFactory {
        // One instance, so that HTTPS connections keep being reused.
        static final ModernTls INSTANCE = new ModernTls();
        private final SSLSocketFactory platform = (SSLSocketFactory) SSLSocketFactory.getDefault();

        private static Socket limit(Socket socket) {
            SSLSocket secure = (SSLSocket) socket;
            List<String> protocols = new ArrayList<>(Arrays.asList(secure.getSupportedProtocols()));
            protocols.retainAll(Arrays.asList("TLSv1.2", "TLSv1.3"));
            secure.setEnabledProtocols(protocols.toArray(new String[0]));
            return secure;
        }

        @Override public Socket createSocket() throws IOException {
            return limit(platform.createSocket());
        }

        @Override public Socket createSocket(Socket plain, String host, int port, boolean close) throws IOException {
            return limit(platform.createSocket(plain, host, port, close));
        }

        @Override public Socket createSocket(String host, int port) throws IOException {
            return limit(platform.createSocket(host, port));
        }

        @Override public Socket createSocket(String host, int port, InetAddress local, int localPort)
                throws IOException {
            return limit(platform.createSocket(host, port, local, localPort));
        }

        @Override public Socket createSocket(InetAddress host, int port) throws IOException {
            return limit(platform.createSocket(host, port));
        }

        @Override public Socket createSocket(InetAddress host, int port, InetAddress local, int localPort)
                throws IOException {
            return limit(platform.createSocket(host, port, local, localPort));
        }

        @Override public String[] getDefaultCipherSuites() {
            return platform.getDefaultCipherSuites();
        }

        @Override public String[] getSupportedCipherSuites() {
            return platform.getSupportedCipherSuites();
        }
    }

    static String cookie(String header, String name) {
        if (header == null) return null;
        for (String part : header.split(";")) {
            String pair = part.trim();
            if (pair.startsWith(name + "=")) {
                try {
                    // A plus sign is literal in a cookie.
                    return URLDecoder.decode(pair.substring(name.length() + 1).replace("+", "%2B"), "UTF-8");
                } catch (IOException | IllegalArgumentException invalid) {
                    return null;
                }
            }
        }
        return null;
    }

    @Override public void close() {
        if (tunnel != null) tunnel.close();
    }
}
