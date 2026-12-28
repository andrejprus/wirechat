package io.wirechat.mobile;

import android.content.Context;
import android.webkit.CookieManager;
import android.webkit.WebSettings;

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
import java.util.ArrayList;
import java.util.Arrays;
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
        final byte[] body;

        Response(int code, byte[] body) {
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

    Site(Context context, Server server) throws IOException {
        this.server = server;
        userAgent = WebSettings.getDefaultUserAgent(context);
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

    private Response send(String path, String form) throws IOException {
        URL url = new URL(server.origin + path);
        HttpsURLConnection connection = (HttpsURLConnection) (proxy == null
                ? url.openConnection() : url.openConnection(proxy));
        connection.setSSLSocketFactory(ModernTls.INSTANCE);
        try {
            CookieManager jar = CookieManager.getInstance();
            String cookies = jar.getCookie(url.toString());
            connection.setInstanceFollowRedirects(false);
            connection.setUseCaches(false);
            connection.setConnectTimeout(10000);
            connection.setReadTimeout(20000);
            connection.setRequestProperty("Accept", "application/json, image/*");
            connection.setRequestProperty("Accept-Language", Locale.getDefault().toLanguageTag());
            connection.setRequestProperty("User-Agent", userAgent);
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
            return new Response(code, body);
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
