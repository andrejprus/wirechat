package io.wirechat.mobile;

import android.app.Activity;
import android.content.Intent;
import android.os.Bundle;

/** Takes the app-lock shortcut, which has no screen of its own, on to the main screen. */
public final class LockShortcutActivity extends Activity {
    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        AppLock.requestToggle();
        startActivity(new Intent(this, MainActivity.class).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK));
        finish();
    }
}
