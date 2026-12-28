package io.wirechat.mobile;

import android.Manifest;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.AlertDialog;
import android.bluetooth.BluetoothAdapter;
import android.content.ActivityNotFoundException;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Insets;
import android.location.LocationManager;
import android.os.Build;
import android.os.Bundle;
import android.text.format.DateUtils;
import android.util.TypedValue;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowInsets;
import android.view.WindowManager;
import android.view.inputmethod.EditorInfo;
import android.view.inputmethod.InputMethodManager;
import android.widget.BaseAdapter;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ListView;
import android.widget.Switch;
import android.widget.TextView;
import android.widget.Toast;
import android.window.OnBackInvokedDispatcher;

import java.util.ArrayList;
import java.util.List;

/** The phones nearby and the chats with them. Needs neither the server nor an account. */
public final class NearbyActivity extends Activity {
    static final String CONTACT = "contact";
    private static final int NETWORK = 200;
    private static final int RADIO = 201;
    private static final int ENABLE = 202;
    private static final int DISCOVERABLE = 203;

    private final Runnable changed = this::render;
    private Nearby nearby;
    private AppLock lock;
    private AlertDialog dialog;
    private List<Nearby.Entry> entries = new ArrayList<>();
    private List<NearbyStore.Message> messages = new ArrayList<>();
    /** The chat on screen, or null for the list. */
    private String current;
    private boolean showCode;
    private boolean resumed;
    private boolean askedNetwork;
    private boolean connecting;
    private boolean denied;
    /** What the Bluetooth permissions were asked for. */
    private Runnable afterRadio;

    private View phones;
    private LinearLayout rows;
    private ListView list;
    private String language;
    private View header;
    private EditText name;
    private Switch radio;

    @Override protected void attachBaseContext(Context base) {
        super.attachBaseContext(Language.wrap(base));
    }

    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        getWindow().addFlags(WindowManager.LayoutParams.FLAG_SECURE);
        setContentView(R.layout.nearby);
        language = Language.current(this);
        findViewById(R.id.language).setOnClickListener(v -> startActivity(new Intent(this, LanguageActivity.class)));
        nearby = Nearby.get(this);
        lock = new AppLock(this, getSharedPreferences("wirechat", MODE_PRIVATE), this::apply);
        if (Build.VERSION.SDK_INT >= 30) {
            getWindow().setDecorFitsSystemWindows(false);
            findViewById(R.id.root).setOnApplyWindowInsetsListener((v, insets) -> {
                Insets safe = insets.getInsets(WindowInsets.Type.systemBars()
                        | WindowInsets.Type.displayCutout() | WindowInsets.Type.ime());
                v.setPadding(safe.left, safe.top, safe.right, safe.bottom);
                return WindowInsets.CONSUMED;
            });
        }
        if (Build.VERSION.SDK_INT >= 33) {
            getOnBackInvokedDispatcher().registerOnBackInvokedCallback(
                    OnBackInvokedDispatcher.PRIORITY_DEFAULT, this::back);
        }
        phones = findViewById(R.id.phones);
        rows = findViewById(R.id.rows);
        header = findViewById(R.id.header);
        list = findViewById(R.id.messages);
        list.setAdapter(new Messages());
        list.setOnItemClickListener((parent, view, position, id) -> {
            if (current != null && position < messages.size() && messages.get(position).outgoing) {
                nearby.retry(current, messages.get(position).id);
            }
        });
        name = header.findViewById(R.id.name);
        name.setText(nearby.name());
        name.setOnEditorActionListener((v, action, event) -> {
            if (action != EditorInfo.IME_ACTION_DONE) return false;
            save();
            return true;
        });
        header.findViewById(R.id.save).setOnClickListener(v -> save());
        radio = header.findViewById(R.id.bluetooth);
        radio.setOnClickListener(v -> {
            if (radio.isChecked()) withRadio(() -> nearby.useBluetooth(true));
            else {
                nearby.useBluetooth(false);
                render();
            }
        });
        header.findViewById(R.id.visible).setOnClickListener(v -> withRadio(() ->
                system(new Intent(BluetoothAdapter.ACTION_REQUEST_DISCOVERABLE)
                        .putExtra(BluetoothAdapter.EXTRA_DISCOVERABLE_DURATION, 120), DISCOVERABLE)));
        header.findViewById(R.id.search).setOnClickListener(v -> withRadio(() -> {
            NearbyBluetooth bluetooth = nearby.bluetooth();
            if (bluetooth != null) bluetooth.search();
        }));
        findViewById(R.id.back).setOnClickListener(v -> back());
        findViewById(R.id.accept).setOnClickListener(v -> {
            Object key = v.getTag();
            if (current != null && key != null) nearby.accept(current, (byte[]) key);
        });
        findViewById(R.id.send).setOnClickListener(v -> {
            EditText input = findViewById(R.id.text);
            String text = input.getText().toString().trim();
            if (current == null || text.isEmpty()) return;
            nearby.send(current, text);
            input.setText("");
        });
        findViewById(R.id.show_code).setOnClickListener(v -> {
            showCode = !showCode;
            render();
        });
        findViewById(R.id.block).setOnClickListener(v -> {
            if (current == null) return;
            String id = current;
            NearbyStore.Contact contact = nearby.contact(id);
            if (contact == null) return;
            if (contact.blocked) nearby.unblock(id);
            else confirm(R.string.nearby_block_confirm, R.string.nearby_block, () -> nearby.block(id));
        });
        findViewById(R.id.delete).setOnClickListener(v -> {
            String id = current;
            if (id != null) confirm(R.string.nearby_delete_confirm, R.string.nearby_delete, () -> nearby.delete(id));
        });
        if (state != null) current = state.getString(CONTACT);
        else handle(getIntent());
    }

    @Override protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        handle(intent);
        render();
    }

    private void handle(Intent intent) {
        String id = intent.getStringExtra(CONTACT);
        if (id != null && id.matches("[0-9a-f]{32}")) {
            current = id;
            showCode = false;
        }
    }

    @Override protected void onSaveInstanceState(Bundle state) {
        super.onSaveInstanceState(state);
        state.putString(CONTACT, current);
    }

    @Override protected void onStart() {
        super.onStart();
        lock.start();
    }

    @Override protected void onResume() {
        super.onResume();
        if (!language.equals(Language.current(this))) {
            recreate();
            return;
        }
        resumed = true;
        apply();
        lock.resume(lock.locked());
    }

    @Override protected void onPause() {
        resumed = false;
        nearby.read(null);
        super.onPause();
    }

    @Override protected void onStop() {
        if (dialog != null) dialog.dismiss();
        lock.stop();
        if (!isChangingConfigurations()) nearby.leave(changed);
        super.onStop();
    }

    @Override protected void onDestroy() {
        lock.destroy();
        // Closed by the user: nothing stays on the air.
        if (isFinishing()) nearby.close(changed);
        super.onDestroy();
    }

    /** Shows the screen or the lock in front of it. Nothing goes on the air before the lock is open. */
    private void apply() {
        boolean covered = lock.locked();
        lock.cover(covered);
        ViewGroup content = findViewById(R.id.content);
        AppLock.hide(content, covered, ViewGroup.FOCUS_BEFORE_DESCENDANTS);
        content.setVisibility(covered ? View.INVISIBLE : View.VISIBLE);
        if (covered) {
            if (dialog != null) dialog.dismiss();
            nearby.read(null);
            return;
        }
        nearby.open(changed);
        // Only Android 17 and newer can answer no here.
        if (!nearby.name().isEmpty() && !nearby.localNetworkAllowed() && !askedNetwork) {
            askedNetwork = true;
            requestPermissions(new String[]{Manifest.permission.ACCESS_LOCAL_NETWORK}, NETWORK);
        }
        render();
    }

    private void save() {
        nearby.rename(name.getText().toString());
        name.setText(nearby.name());
        name.clearFocus();
        getSystemService(InputMethodManager.class).hideSoftInputFromWindow(name.getWindowToken(), 0);
        apply();
    }

    /** Runs the action once Bluetooth may be used and is on; each step asks with the system's own dialog. */
    private void withRadio(Runnable action) {
        BluetoothAdapter adapter = NearbyBluetooth.adapter(this);
        if (adapter == null) return;
        if (nearby.name().isEmpty()) {
            Toast.makeText(this, R.string.nearby_need_name, Toast.LENGTH_LONG).show();
            render();
            return;
        }
        afterRadio = action;
        if (!NearbyBluetooth.permitted(this)) {
            requestPermissions(NearbyBluetooth.permissions(), RADIO);
        } else if (!adapter.isEnabled()) {
            system(new Intent(BluetoothAdapter.ACTION_REQUEST_ENABLE), ENABLE);
        } else {
            nearby.useBluetooth(true);
            afterRadio = null;
            action.run();
            render();
        }
    }

    private void system(Intent intent, int code) {
        try {
            startActivityForResult(intent, code);
        } catch (ActivityNotFoundException | SecurityException unavailable) {
            Toast.makeText(this, R.string.nearby_bt_unsupported, Toast.LENGTH_LONG).show();
        }
    }

    @Override public void onRequestPermissionsResult(int code, String[] permissions, int[] grants) {
        super.onRequestPermissionsResult(code, permissions, grants);
        if (code == RADIO) {
            denied = !NearbyBluetooth.permitted(this);
            Runnable action = afterRadio;
            if (!denied && action != null) withRadio(action);
        }
        nearby.refresh();
        render();
    }

    @Override protected void onActivityResult(int code, int result, Intent data) {
        super.onActivityResult(code, result, data);
        if (code == AppLock.CONFIRM) {
            lock.onResult(result);
            return;
        }
        Runnable action = afterRadio;
        if (code == ENABLE && result == RESULT_OK && action != null) withRadio(action);
        if (code == ENABLE || code == DISCOVERABLE) {
            nearby.refresh();
            render();
        }
    }

    @SuppressLint("GestureBackNavigation")
    @SuppressWarnings("deprecation")
    @Override public void onBackPressed() {
        back();
    }

    private void back() {
        if (lock.locked()) moveTaskToBack(true);
        else if (current != null) {
            current = null;
            nearby.read(null);
            render();
        } else finish();
    }

    private void open(Nearby.Entry entry) {
        if (entry.id != null && nearby.contact(entry.id) != null) {
            show(entry.id);
            if (!entry.blocked) nearby.hello(entry.id, null, null);
            return;
        }
        if (connecting) return;
        connecting = true;
        render();
        nearby.hello(entry.id, entry.bluetooth, id -> {
            connecting = false;
            if (isDestroyed()) return;
            if (id == null) Toast.makeText(this, R.string.nearby_unreachable, Toast.LENGTH_LONG).show();
            else if (resumed && current == null) show(id);
            render();
        });
    }

    private void show(String id) {
        current = id;
        showCode = false;
        getSystemService(InputMethodManager.class).hideSoftInputFromWindow(name.getWindowToken(), 0);
        render();
    }

    private void confirm(int question, int action, Runnable confirmed) {
        dialog = new AlertDialog.Builder(this)
                .setMessage(question)
                .setPositiveButton(action, (d, which) -> confirmed.run())
                .setNegativeButton(android.R.string.cancel, null)
                .create();
        // A dialog is a window of its own, kept out of screenshots as well.
        dialog.getWindow().addFlags(WindowManager.LayoutParams.FLAG_SECURE);
        dialog.show();
    }

    private void render() {
        if (isDestroyed() || lock.locked()) return;
        NearbyStore.Contact contact = current == null ? null : nearby.contact(current);
        if (contact == null) current = null;
        phones.setVisibility(contact == null ? View.VISIBLE : View.GONE);
        findViewById(R.id.chat).setVisibility(contact == null ? View.GONE : View.VISIBLE);
        TextView title = findViewById(R.id.title);
        title.setText(contact == null ? getString(R.string.nearby) : shown(contact.name));
        if (contact == null) renderList();
        else renderChat(contact);
    }

    private String shown(String given) {
        return given.isEmpty() ? getString(R.string.app_name) : given;
    }

    private void renderList() {
        entries = nearby.entries();
        renderRows();
        BluetoothAdapter adapter = NearbyBluetooth.adapter(this);
        NearbyBluetooth bluetooth = nearby.bluetooth();
        boolean wanted = nearby.usesBluetooth() && NearbyBluetooth.permitted(this);
        radio.setEnabled(adapter != null);
        radio.setChecked(adapter != null && wanted);
        header.findViewById(R.id.bluetooth_actions).setVisibility(adapter != null && wanted
                ? View.VISIBLE : View.GONE);
        header.findViewById(R.id.search).setEnabled(bluetooth == null || !bluetooth.searching());
        int note = 0;
        if (adapter == null) note = R.string.nearby_bt_unsupported;
        else if (denied && !wanted) note = R.string.nearby_bt_denied;
        else if (wanted && !adapter.isEnabled()) note = R.string.nearby_bt_off;
        else if (wanted && locationOff()) note = R.string.nearby_bt_location;
        else if (wanted) note = R.string.nearby_bt_help;
        text(header.findViewById(R.id.bluetooth_note), note);
        int status = 0;
        if (connecting) status = R.string.connecting;
        else if (nearby.name().isEmpty()) status = R.string.nearby_need_name;
        else if (!nearby.localNetworkAllowed()) status = R.string.error_network;
        else if (nearby.lanFailed()) status = R.string.nearby_unavailable;
        else if (entries.isEmpty()) status = R.string.nearby_searching;
        text(header.findViewById(R.id.status), status);
    }

    /** Before Android 12 a search finds nothing while the location is switched off. */
    private boolean locationOff() {
        return Build.VERSION.SDK_INT >= 28 && Build.VERSION.SDK_INT < 31
                && !getSystemService(LocationManager.class).isLocationEnabled();
    }

    private static void text(TextView view, int text) {
        view.setVisibility(text == 0 ? View.GONE : View.VISIBLE);
        // Set only when it changes, so that a screen reader does not repeat it.
        if (text != 0 && !view.getText().toString().equals(view.getContext().getString(text))) view.setText(text);
    }

    private void renderChat(NearbyStore.Contact contact) {
        boolean both = contact.accepted && contact.theirs && !contact.blocked;
        boolean compare = !contact.blocked && (!both || showCode);
        int notice = 0;
        if (contact.changed) notice = R.string.nearby_changed;
        else if (contact.blocked) notice = R.string.nearby_blocked;
        else if (contact.accepted && !contact.theirs) notice = R.string.nearby_waiting;
        text(findViewById(R.id.notice), notice);
        findViewById(R.id.compare).setVisibility(compare ? View.VISIBLE : View.GONE);
        list.setVisibility(compare ? View.GONE : contact.accepted ? View.VISIBLE : View.INVISIBLE);
        ((TextView) findViewById(R.id.code)).setText(NearbyProtocol.safetyCode(
                nearby.ownIdentity().publicKey(), contact.key));
        View accept = findViewById(R.id.accept);
        accept.setVisibility(contact.accepted ? View.GONE : View.VISIBLE);
        accept.setTag(contact.key);
        findViewById(R.id.composer).setVisibility(both && !compare ? View.VISIBLE : View.GONE);
        findViewById(R.id.show_code).setVisibility(both ? View.VISIBLE : View.GONE);
        ((Button) findViewById(R.id.block)).setText(contact.blocked ? R.string.nearby_unblock : R.string.nearby_block);
        messages = contact.accepted ? nearby.store.messages(contact.id) : new ArrayList<>();
        ((BaseAdapter) list.getAdapter()).notifyDataSetChanged();
        if (resumed) nearby.read(contact.accepted && !compare ? contact.id : null);
    }

    /** Rows are kept and refilled, so that a screen reader does not lose its place. */
    private void renderRows() {
        while (rows.getChildCount() > entries.size()) rows.removeViewAt(rows.getChildCount() - 1);
        while (rows.getChildCount() < entries.size()) {
            LinearLayout row = new LinearLayout(this);
            row.setOrientation(LinearLayout.VERTICAL);
            row.setGravity(Gravity.CENTER_VERTICAL);
            row.setMinimumHeight(dp(64));
            row.setPadding(dp(16), dp(8), dp(16), dp(8));
            TypedValue ripple = new TypedValue();
            getTheme().resolveAttribute(android.R.attr.selectableItemBackground, ripple, true);
            row.setBackgroundResource(ripple.resourceId);
            row.addView(line(17, R.color.ink));
            row.addView(line(14, R.color.note));
            row.setOnClickListener(v -> {
                int index = rows.indexOfChild(v);
                if (index >= 0 && index < entries.size()) open(entries.get(index));
            });
            rows.addView(row);
        }
        for (int i = 0; i < entries.size(); i++) {
            Nearby.Entry entry = entries.get(i);
            LinearLayout row = (LinearLayout) rows.getChildAt(i);
            ((TextView) row.getChildAt(0)).setText(shown(entry.name));
            String status = getString(entry.blocked ? R.string.nearby_blocked
                    : entry.request ? R.string.nearby_request
                    : entry.reachable ? R.string.nearby_available : R.string.nearby_offline);
            if (entry.id == null) status += " · " + getString(R.string.nearby_bluetooth);
            ((TextView) row.getChildAt(1)).setText(status);
        }
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    private TextView line(int size, int color) {
        TextView line = new TextView(this);
        line.setTextSize(size);
        line.setTextColor(getColor(color));
        return line;
    }

    private final class Messages extends BaseAdapter {
        @Override public int getCount() {
            return messages.size();
        }

        @Override public Object getItem(int position) {
            return messages.get(position);
        }

        @Override public long getItemId(int position) {
            return position;
        }

        @Override public View getView(int position, View reused, ViewGroup parent) {
            LinearLayout row = (LinearLayout) reused;
            if (row == null) {
                row = new LinearLayout(NearbyActivity.this);
                row.setOrientation(LinearLayout.VERTICAL);
                row.setPadding(dp(12), dp(4), dp(12), dp(4));
                TextView bubble = line(16, R.color.ink);
                bubble.setPadding(dp(14), dp(9), dp(14), dp(9));
                bubble.setTextDirection(View.TEXT_DIRECTION_FIRST_STRONG);
                row.addView(bubble, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT,
                        ViewGroup.LayoutParams.WRAP_CONTENT));
                row.addView(line(12, R.color.note));
            }
            NearbyStore.Message message = messages.get(position);
            row.setGravity(message.outgoing ? Gravity.END : Gravity.START);
            TextView bubble = (TextView) row.getChildAt(0);
            bubble.setMaxWidth(getResources().getDisplayMetrics().widthPixels * 4 / 5);
            bubble.setBackgroundResource(message.outgoing ? R.drawable.bubble_out : R.drawable.bubble_in);
            bubble.setTextColor(getColor(message.outgoing ? R.color.button_text : R.color.ink));
            bubble.setText(message.text);
            String note = DateUtils.formatDateTime(NearbyActivity.this, message.at, DateUtils.isToday(message.at)
                    ? DateUtils.FORMAT_SHOW_TIME : DateUtils.FORMAT_SHOW_TIME | DateUtils.FORMAT_SHOW_DATE);
            if (message.outgoing) {
                note += " · " + getString(message.state == NearbyStore.DELIVERED ? R.string.nearby_delivered
                        : message.state == NearbyStore.SENT ? R.string.nearby_sent
                        : message.state == NearbyStore.FAILED ? R.string.nearby_failed : R.string.nearby_sending);
            }
            TextView under = (TextView) row.getChildAt(1);
            under.setText(note);
            under.setTextColor(getColor(message.state == NearbyStore.FAILED ? R.color.warning : R.color.note));
            // One item for a screen reader, which says whose it is.
            row.setContentDescription((message.outgoing ? getString(R.string.you) : ((TextView)
                    findViewById(R.id.title)).getText()) + ": " + message.text + ". " + note);
            return row;
        }
    }
}
