package io.wirechat.mobile;

import android.content.SharedPreferences;

import java.net.URI;
import java.net.URISyntaxException;
import java.util.Locale;

/** One authenticated origin per WebView. A LAN address changes only the route to that origin. */
final class Server {
    static final String LAN_HOST = "wirechat.test";
    static final String USB = "USB";

    final String address;
    final String origin;
    final String lanIp;

    private Server(String address, String origin, String lanIp) {
        this.address = address;
        this.origin = origin;
        this.lanIp = lanIp;
    }

    static Server parse(String input, boolean allowLan) {
        String value = input.trim();
        if (allowLan && USB.equalsIgnoreCase(value)) {
            return new Server(USB, "https://" + LAN_HOST, USB);
        }
        if (allowLan && isPrivateIp(value)) {
            return new Server(value, "https://" + LAN_HOST, value);
        }
        try {
            URI uri = new URI(value);
            String path = uri.getRawPath();
            String origin = originOf(uri);
            if (origin == null || uri.getRawQuery() != null || uri.getRawFragment() != null
                    || !("".equals(path) || "/".equals(path) || "/chats".equals(path))) return null;
            return new Server(origin, origin, null);
        } catch (URISyntaxException invalid) {
            return null;
        }
    }

    /**
     * The address kept on the phone. A build for a public site cannot use what a
     * LAN build left there, so the built-in address takes its place and is saved.
     */
    static String saved(SharedPreferences preferences) {
        String address = preferences.getString("address", BuildConfig.DEFAULT_SERVER);
        if (BuildConfig.LOCAL_SITE) return address;
        Server kept = parse(address, false);
        if (kept != null && !LAN_HOST.equals(URI.create(kept.origin).getHost())) return address;
        Server built = parse(BuildConfig.DEFAULT_SERVER, false);
        if (built == null) return address;
        preferences.edit().putString("address", built.address).apply();
        return built.address;
    }

    boolean owns(String url) {
        if (url == null) return false;
        try {
            return origin.equals(originOf(new URI(url)));
        } catch (URISyntaxException invalid) {
            return false;
        }
    }

    boolean needsLocalNetwork() {
        if (USB.equals(lanIp)) return false;
        String host = URI.create(origin).getHost();
        return lanIp != null || isPrivateIp(host) || host.endsWith(".local") || host.endsWith(".test");
    }

    private static String originOf(URI uri) {
        if (!"https".equalsIgnoreCase(uri.getScheme()) || uri.getHost() == null
                || uri.getRawUserInfo() != null || uri.getPort() == 0 || uri.getPort() > 65535) return null;
        String host = uri.getHost().toLowerCase(Locale.ROOT);
        if (host.endsWith(".") || uri.getRawAuthority().endsWith(":")) return null;
        int port = uri.getPort();
        return "https://" + host + (port == -1 || port == 443 ? "" : ":" + port);
    }

    static boolean isPrivateIp(String value) {
        String[] parts = value.split("\\.", -1);
        if (parts.length != 4) return false;
        for (String part : parts) {
            if (!part.matches("0|[1-9][0-9]{0,2}") || Integer.parseInt(part) > 255) return false;
        }
        int a = Integer.parseInt(parts[0]);
        int b = Integer.parseInt(parts[1]);
        return a == 10 || (a == 172 && b >= 16 && b <= 31) || (a == 192 && b == 168);
    }
}
