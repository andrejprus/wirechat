package io.wirechat.mobile;

import android.content.Context;
import android.net.ConnectivityManager;
import android.net.LinkProperties;
import android.net.Network;
import android.net.NetworkCapabilities;
import android.net.RouteInfo;
import android.net.nsd.NsdManager;
import android.net.nsd.NsdServiceInfo;
import android.os.Build;

import java.io.IOException;
import java.net.InetAddress;
import java.net.InetSocketAddress;
import java.net.ServerSocket;
import java.net.Socket;
import java.nio.charset.StandardCharsets;
import java.util.ArrayDeque;
import java.util.Collections;
import java.util.HashMap;
import java.util.Map;
import java.util.function.Consumer;

/** The Wi-Fi or hotspot transport: TCP, announced and found with mDNS. */
final class NearbyLan {
    private static final String TYPE = "_wirechat._tcp";
    private static final String PREFIX = "wc-";
    private static final int FOUND_MOST = 64;

    static final class Route {
        final InetAddress address;
        final int port;
        final Network network;
        final String name;

        Route(InetAddress address, int port, Network network, String name) {
            this.address = address;
            this.port = port;
            this.network = network;
            this.name = name;
        }
    }

    private final Context context;
    private final NsdManager nsd;
    private final String own;
    private final Consumer<NearbyLink> incoming;
    private final Runnable changed;
    private final Map<String, Route> found = new HashMap<>();
    /** Android before 14 resolves one service at a time. */
    private final ArrayDeque<NsdServiceInfo> unresolved = new ArrayDeque<>();
    private boolean resolving;
    private boolean closed;
    private boolean failed;
    private ServerSocket server;
    private NsdManager.RegistrationListener registration;
    private NsdManager.DiscoveryListener discovery;

    NearbyLan(Context context, String own, Consumer<NearbyLink> incoming, Runnable changed) {
        this.context = context;
        nsd = context.getSystemService(NsdManager.class);
        this.own = own;
        this.incoming = incoming;
        this.changed = changed;
    }

    synchronized void start(String name) {
        try {
            server = new ServerSocket(0);
            ServerSocket listening = server;
            new Thread(() -> accept(listening), "wirechat-nearby-lan").start();
            NsdServiceInfo service = new NsdServiceInfo();
            service.setServiceName(PREFIX + own);
            service.setServiceType(TYPE);
            service.setPort(server.getLocalPort());
            service.setAttribute("n", name);
            registration = new NsdManager.RegistrationListener() {
                @Override public void onServiceRegistered(NsdServiceInfo info) {
                }

                @Override public void onRegistrationFailed(NsdServiceInfo info, int error) {
                    fail();
                }

                @Override public void onServiceUnregistered(NsdServiceInfo info) {
                }

                @Override public void onUnregistrationFailed(NsdServiceInfo info, int error) {
                }
            };
            nsd.registerService(service, NsdManager.PROTOCOL_DNS_SD, registration);
            discovery = new NsdManager.DiscoveryListener() {
                @Override public void onDiscoveryStarted(String type) {
                }

                @Override public void onStartDiscoveryFailed(String type, int error) {
                    fail();
                }

                @Override public void onDiscoveryStopped(String type) {
                }

                @Override public void onStopDiscoveryFailed(String type, int error) {
                }

                @Override public void onServiceFound(NsdServiceInfo info) {
                    seen(info);
                }

                @Override public void onServiceLost(NsdServiceInfo info) {
                    lost(info);
                }
            };
            nsd.discoverServices(TYPE, NsdManager.PROTOCOL_DNS_SD, discovery);
        } catch (IOException | RuntimeException unavailable) {
            fail();
        }
    }

    synchronized void stop() {
        closed = true;
        found.clear();
        unresolved.clear();
        try {
            if (registration != null) nsd.unregisterService(registration);
        } catch (IllegalArgumentException neverRegistered) {
            // It failed to start, and there is nothing to take back.
        }
        try {
            if (discovery != null) nsd.stopServiceDiscovery(discovery);
        } catch (IllegalArgumentException neverStarted) {
            // The same for the search.
        }
        NearbyLink.close(server);
    }

    private synchronized void fail() {
        failed = true;
        changed.run();
    }

    synchronized boolean failed() {
        return failed;
    }

    synchronized Map<String, Route> found() {
        return new HashMap<>(found);
    }

    private static String id(NsdServiceInfo info) {
        String name = info.getServiceName();
        if (name == null || !name.startsWith(PREFIX) || name.length() < PREFIX.length() + 32) return null;
        String id = name.substring(PREFIX.length(), PREFIX.length() + 32);
        return id.matches("[0-9a-f]{32}") ? id : null;
    }

    private synchronized void seen(NsdServiceInfo info) {
        String id = id(info);
        if (closed || id == null || id.equals(own) || unresolved.size() >= FOUND_MOST) return;
        unresolved.add(info);
        resolve();
    }

    private synchronized void lost(NsdServiceInfo info) {
        String id = id(info);
        if (id != null && found.remove(id) != null) changed.run();
    }

    @SuppressWarnings("deprecation")
    private synchronized void resolve() {
        if (resolving || closed || unresolved.isEmpty()) return;
        resolving = true;
        nsd.resolveService(unresolved.poll(), new NsdManager.ResolveListener() {
            @Override public void onResolveFailed(NsdServiceInfo info, int error) {
                resolved(null);
            }

            @Override public void onServiceResolved(NsdServiceInfo info) {
                resolved(info);
            }
        });
    }

    @SuppressWarnings("deprecation")
    private synchronized void resolved(NsdServiceInfo info) {
        resolving = false;
        String id = info == null ? null : id(info);
        if (!closed && id != null && info.getPort() > 0 && (found.size() < FOUND_MOST || found.containsKey(id))) {
            InetAddress address = null;
            for (InetAddress candidate : Build.VERSION.SDK_INT >= 34 ? info.getHostAddresses()
                    : Collections.singletonList(info.getHost())) {
                // IPv4 first: a link-local IPv6 address needs its interface.
                if (candidate != null && NearbyProtocol.isLocal(candidate)
                        && (address == null || candidate.getAddress().length == 4)) address = candidate;
            }
            if (address != null) {
                byte[] name = info.getAttributes().get("n");
                found.put(id, new Route(address, info.getPort(),
                        Build.VERSION.SDK_INT >= 33 ? info.getNetwork() : null,
                        name == null ? "" : NearbyProtocol.cleanName(new String(name, StandardCharsets.UTF_8))));
                changed.run();
            }
        }
        resolve();
    }

    private void accept(ServerSocket listening) {
        while (!listening.isClosed()) {
            Socket socket = null;
            try {
                socket = listening.accept();
                if (!NearbyProtocol.isLocal(socket.getInetAddress())) {
                    socket.close();
                    continue;
                }
                incoming.accept(link(socket));
            } catch (IOException closedOrBroken) {
                NearbyLink.close(socket);
            }
        }
    }

    NearbyLink connect(Route route) throws IOException {
        Socket socket = new Socket();
        try {
            // A Wi-Fi without internet is not the default network: say which way to go.
            Network network = route.network != null ? route.network : wifi(route.address);
            if (network != null) network.bindSocket(socket);
            socket.connect(new InetSocketAddress(route.address, route.port), 5000);
            return link(socket);
        } catch (IOException | RuntimeException failed) {
            NearbyLink.close(socket);
            throw new IOException("Not reachable", failed);
        }
    }

    private static NearbyLink link(Socket socket) throws IOException {
        socket.setSoTimeout(10000);
        return new NearbyLink(socket, socket.getInputStream(), socket.getOutputStream(),
                socket.getInetAddress().getHostAddress(), null);
    }

    /** The Wi-Fi the address is on. None for a phone's own hotspot, which needs no binding. */
    @SuppressWarnings("deprecation")
    private Network wifi(InetAddress address) {
        ConnectivityManager networks = context.getSystemService(ConnectivityManager.class);
        for (Network network : networks.getAllNetworks()) {
            NetworkCapabilities capabilities = networks.getNetworkCapabilities(network);
            LinkProperties properties = networks.getLinkProperties(network);
            if (capabilities == null || properties == null
                    || !capabilities.hasTransport(NetworkCapabilities.TRANSPORT_WIFI)) continue;
            for (RouteInfo route : properties.getRoutes()) {
                if (!route.isDefaultRoute() && route.matches(address)) return network;
            }
        }
        return null;
    }
}
