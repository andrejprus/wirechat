package io.wirechat.mobile;

import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;
import android.security.keystore.KeyGenParameterSpec;
import android.security.keystore.KeyPermanentlyInvalidatedException;
import android.security.keystore.KeyProperties;
import android.util.Base64;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.security.GeneralSecurityException;
import java.security.KeyStore;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.List;

import javax.crypto.AEADBadTagException;
import javax.crypto.Cipher;
import javax.crypto.KeyGenerator;
import javax.crypto.SecretKey;
import javax.crypto.spec.GCMParameterSpec;
import javax.crypto.spec.SecretKeySpec;

/**
 * The nearby chats, on this phone only, in SQLite. Names, keys and texts are
 * encrypted with a data key that only the phone's AndroidKeyStore can unwrap.
 */
final class NearbyStore extends SQLiteOpenHelper {
    static final int SENDING = 0;
    static final int SENT = 1;
    static final int DELIVERED = 2;
    static final int FAILED = 3;
    static final int INCOMING = 4;
    private static final String WRAPPING = "wirechat-nearby-store";
    private static final int MESSAGES_KEPT = 500;
    static final int CONTACTS_KEPT = 200;

    /** A phone that was accepted or blocked; until then it lives in memory only. */
    static final class Contact {
        String id;
        byte[] key;
        String name = "";
        boolean accepted;
        /** Whether the other side said it has accepted this phone. */
        boolean theirs;
        boolean blocked;
        /** Another key appeared under this id. */
        boolean changed;
        /** The Bluetooth address it was last talked to at. */
        String bluetooth;
        /** Who sent a request that the user has not picked; never stored. */
        String from;

        Contact copy() {
            Contact copy = new Contact();
            copy.id = id;
            copy.key = key;
            copy.name = name;
            copy.accepted = accepted;
            copy.theirs = theirs;
            copy.blocked = blocked;
            copy.changed = changed;
            copy.bluetooth = bluetooth;
            return copy;
        }

        boolean has(byte[] other) {
            return Arrays.equals(key, other);
        }
    }

    static final class Message {
        String id;
        boolean outgoing;
        String text;
        long at;
        int state;
    }

    private SecretKey data;

    NearbyStore(Context context) {
        super(context, "nearby.db", null, 1);
    }

    @Override public void onConfigure(SQLiteDatabase db) {
        // Deleted chats are overwritten, not only unlinked.
        try (Cursor pragma = db.rawQuery("PRAGMA secure_delete = ON", null)) {
            // A query runs only once its cursor is read.
            pragma.moveToFirst();
        }
    }

    @Override public void onCreate(SQLiteDatabase db) {
        db.execSQL("CREATE TABLE secret (id INTEGER PRIMARY KEY, data BLOB NOT NULL)");
        db.execSQL("CREATE TABLE contacts (id TEXT PRIMARY KEY, data BLOB NOT NULL)");
        db.execSQL("CREATE TABLE messages (n INTEGER PRIMARY KEY AUTOINCREMENT, contact TEXT NOT NULL,"
                + " id TEXT NOT NULL, outgoing INTEGER NOT NULL, data BLOB NOT NULL, UNIQUE (contact, id, outgoing))");
    }

    @Override public void onUpgrade(SQLiteDatabase db, int from, int to) {
    }

    synchronized List<Contact> contacts() {
        List<Contact> contacts = new ArrayList<>();
        try (Cursor rows = getReadableDatabase().rawQuery("SELECT id, data FROM contacts", null)) {
            while (rows.moveToNext()) {
                Contact contact = contact(rows.getString(0), rows.getBlob(1));
                if (contact != null) contacts.add(contact);
            }
        }
        return contacts;
    }

    synchronized Contact contact(String id) {
        try (Cursor rows = getReadableDatabase().rawQuery("SELECT data FROM contacts WHERE id = ?",
                new String[]{id})) {
            return rows.moveToFirst() ? contact(id, rows.getBlob(0)) : null;
        }
    }

    private Contact contact(String id, byte[] sealed) {
        try {
            JSONObject json = open(sealed, "contact|" + id);
            Contact contact = new Contact();
            contact.id = id;
            contact.key = Base64.decode(json.getString("key"), Base64.NO_WRAP);
            contact.name = json.getString("name");
            contact.accepted = json.getBoolean("accepted");
            contact.theirs = json.getBoolean("theirs");
            contact.blocked = json.getBoolean("blocked");
            contact.changed = json.getBoolean("changed");
            contact.bluetooth = json.has("bluetooth") ? json.getString("bluetooth") : null;
            return contact;
        } catch (GeneralSecurityException | JSONException | IOException | RuntimeException unreadable) {
            return null;
        }
    }

    synchronized void save(Contact contact) {
        try {
            JSONObject json = new JSONObject()
                    .put("key", Base64.encodeToString(contact.key, Base64.NO_WRAP))
                    .put("name", contact.name)
                    .put("accepted", contact.accepted)
                    .put("theirs", contact.theirs)
                    .put("blocked", contact.blocked)
                    .put("changed", contact.changed)
                    .putOpt("bluetooth", contact.bluetooth);
            ContentValues values = new ContentValues();
            values.put("id", contact.id);
            values.put("data", seal(json, "contact|" + contact.id));
            getWritableDatabase().insertWithOnConflict("contacts", null, values, SQLiteDatabase.CONFLICT_REPLACE);
        } catch (GeneralSecurityException | JSONException | IOException failed) {
            throw new IllegalStateException("Could not keep a contact", failed);
        }
    }

    synchronized void delete(String id) {
        SQLiteDatabase db = getWritableDatabase();
        db.delete("contacts", "id = ?", new String[]{id});
        db.delete("messages", "contact = ?", new String[]{id});
    }

    synchronized List<Message> messages(String contact) {
        List<Message> messages = new ArrayList<>();
        try (Cursor rows = getReadableDatabase().rawQuery(
                "SELECT id, outgoing, data FROM messages WHERE contact = ? ORDER BY n", new String[]{contact})) {
            while (rows.moveToNext()) {
                Message message = message(contact, rows.getString(0), rows.getInt(1) == 1, rows.getBlob(2));
                if (message != null) messages.add(message);
            }
        }
        return messages;
    }

    synchronized Message message(String contact, String id, boolean outgoing) {
        try (Cursor rows = getReadableDatabase().rawQuery(
                "SELECT data FROM messages WHERE contact = ? AND id = ? AND outgoing = ?",
                new String[]{contact, id, outgoing ? "1" : "0"})) {
            return rows.moveToFirst() ? message(contact, id, outgoing, rows.getBlob(0)) : null;
        }
    }

    private Message message(String contact, String id, boolean outgoing, byte[] sealed) {
        try {
            JSONObject json = open(sealed, aad(contact, id, outgoing));
            Message message = new Message();
            message.id = id;
            message.outgoing = outgoing;
            message.text = json.getString("text");
            message.at = json.getLong("at");
            message.state = json.getInt("state");
            return message;
        } catch (GeneralSecurityException | JSONException | IOException | RuntimeException unreadable) {
            return null;
        }
    }

    private static String aad(String contact, String id, boolean outgoing) {
        return "message|" + contact + "|" + id + "|" + outgoing;
    }

    /** Adds a message, or changes the one with the same id. */
    synchronized void save(String contact, Message message) {
        try {
            JSONObject json = new JSONObject().put("text", message.text).put("at", message.at)
                    .put("state", message.state);
            ContentValues values = new ContentValues();
            values.put("data", seal(json, aad(contact, message.id, message.outgoing)));
            SQLiteDatabase db = getWritableDatabase();
            String[] which = {contact, message.id, message.outgoing ? "1" : "0"};
            if (db.update("messages", values, "contact = ? AND id = ? AND outgoing = ?", which) > 0) return;
            values.put("contact", contact);
            values.put("id", message.id);
            values.put("outgoing", message.outgoing ? 1 : 0);
            db.insertOrThrow("messages", null, values);
            db.execSQL("DELETE FROM messages WHERE contact = ? AND n NOT IN"
                    + " (SELECT n FROM messages WHERE contact = ? ORDER BY n DESC LIMIT " + MESSAGES_KEPT + ")",
                    new Object[]{contact, contact});
        } catch (GeneralSecurityException | JSONException | IOException failed) {
            throw new IllegalStateException("Could not keep a message", failed);
        }
    }

    /** What an ended process was still sending did not arrive, as far as anyone knows. */
    synchronized void failUnsent() {
        for (Contact contact : contacts()) {
            for (Message message : messages(contact.id)) {
                if (message.state != SENDING && message.state != SENT) continue;
                message.state = FAILED;
                save(contact.id, message);
            }
        }
    }

    private byte[] seal(JSONObject json, String bound) throws GeneralSecurityException, IOException {
        Cipher cipher = Cipher.getInstance("AES/GCM/NoPadding");
        cipher.init(Cipher.ENCRYPT_MODE, dataKey());
        cipher.updateAAD(bound.getBytes(StandardCharsets.UTF_8));
        return join(cipher.getIV(), cipher.doFinal(json.toString().getBytes(StandardCharsets.UTF_8)));
    }

    private JSONObject open(byte[] sealed, String bound)
            throws GeneralSecurityException, IOException, JSONException {
        Cipher cipher = Cipher.getInstance("AES/GCM/NoPadding");
        cipher.init(Cipher.DECRYPT_MODE, dataKey(), new GCMParameterSpec(128, sealed, 0, 12));
        cipher.updateAAD(bound.getBytes(StandardCharsets.UTF_8));
        return new JSONObject(new String(cipher.doFinal(sealed, 12, sealed.length - 12), StandardCharsets.UTF_8));
    }

    private static byte[] join(byte[] first, byte[] second) {
        byte[] all = Arrays.copyOf(first, first.length + second.length);
        System.arraycopy(second, 0, all, first.length, second.length);
        return all;
    }

    private SecretKey dataKey() throws GeneralSecurityException, IOException {
        if (data != null) return data;
        KeyStore store = KeyStore.getInstance("AndroidKeyStore");
        store.load(null);
        SecretKey wrapping = (SecretKey) store.getKey(WRAPPING, null);
        if (wrapping == null) {
            KeyGenerator generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, "AndroidKeyStore");
            generator.init(new KeyGenParameterSpec.Builder(WRAPPING,
                    KeyProperties.PURPOSE_ENCRYPT | KeyProperties.PURPOSE_DECRYPT)
                    .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
                    .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
                    .setKeySize(256)
                    .build());
            wrapping = generator.generateKey();
        }
        SQLiteDatabase db = getWritableDatabase();
        Cipher cipher = Cipher.getInstance("AES/GCM/NoPadding");
        try (Cursor row = db.rawQuery("SELECT data FROM secret WHERE id = 1", null)) {
            if (row.moveToFirst()) {
                byte[] wrapped = row.getBlob(0);
                try {
                    cipher.init(Cipher.DECRYPT_MODE, wrapping, new GCMParameterSpec(128, wrapped, 0, 12));
                    data = new SecretKeySpec(cipher.doFinal(wrapped, 12, wrapped.length - 12), "AES");
                    return data;
                } catch (AEADBadTagException | KeyPermanentlyInvalidatedException lost) {
                    // The phone's key is gone: what was encrypted with it cannot be read again.
                    // Any other failure may pass, and must not cost the history.
                    db.delete("secret", null, null);
                    db.delete("contacts", null, null);
                    db.delete("messages", null, null);
                }
            }
        }
        byte[] fresh = NearbyProtocol.random(32);
        cipher.init(Cipher.ENCRYPT_MODE, wrapping);
        ContentValues values = new ContentValues();
        values.put("id", 1);
        values.put("data", join(cipher.getIV(), cipher.doFinal(fresh)));
        db.insertOrThrow("secret", null, values);
        data = new SecretKeySpec(fresh, "AES");
        return data;
    }
}
