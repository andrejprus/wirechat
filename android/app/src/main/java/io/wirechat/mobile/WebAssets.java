package io.wirechat.mobile;

import android.content.Context;

import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStreamReader;
import java.nio.charset.StandardCharsets;
import java.util.stream.Collectors;

final class WebAssets {
    private WebAssets() {}

    static String read(Context context, String asset) {
        try (BufferedReader input = new BufferedReader(new InputStreamReader(
                context.getAssets().open(asset), StandardCharsets.UTF_8))) {
            return input.lines().collect(Collectors.joining("\n"));
        } catch (IOException missing) {
            throw new IllegalStateException("Missing packaged WebView asset", missing);
        }
    }

    static String login(Context context) {
        return read(context, "login.js") + "(" + JSONObject.quote(context.getString(R.string.error_connect))
                + "," + JSONObject.quote(context.getString(R.string.session_expired))
                + "," + JSONObject.quote(context.getString(R.string.error_server)) + ");";
    }
}
