package io.wirechat.mobile;

import android.content.Context;
import android.content.SharedPreferences;
import android.content.res.Configuration;
import android.content.res.Resources;

import java.util.Locale;

/**
 * The language of the app, apart from the phone's. A choice made here wins;
 * without one the account's web language is followed, and without that the
 * phone's.
 */
final class Language {
    static final String SYSTEM = "system";
    private static final String CHOICE = "language";
    private static final String ACCOUNT = "account_language";

    /** The languages of the site and of the app, each named in itself. */
    static final String[][] ALL = {
            {"id", "🇮🇩 Bahasa Indonesia"},
            {"cs", "🇨🇿 Čeština"},
            {"da", "🇩🇰 Dansk"},
            {"de", "🇩🇪 Deutsch"},
            {"en", "🇬🇧 English"},
            {"es", "🇪🇸 Español"},
            {"fr", "🇫🇷 Français"},
            {"it", "🇮🇹 Italiano"},
            {"lv", "🇱🇻 Latviešu"},
            {"lt", "🇱🇹 Lietuvių"},
            {"hu", "🇭🇺 Magyar"},
            {"nl", "🇳🇱 Nederlands"},
            {"pl", "🇵🇱 Polski"},
            {"pt", "🇵🇹 Português"},
            {"ro", "🇷🇴 Română"},
            {"sk", "🇸🇰 Slovenčina"},
            {"fi", "🇫🇮 Suomi"},
            {"sv", "🇸🇪 Svenska"},
            {"vi", "🇻🇳 Tiếng Việt"},
            {"tr", "🇹🇷 Türkçe"},
            {"ru", "🇷🇺 Русский"},
            {"uk", "🇺🇦 Українська"},
            {"hi", "🇮🇳 हिन्दी"},
            {"zh", "🇨🇳 简体中文"},
            {"ja", "🇯🇵 日本語"},
            {"ko", "🇰🇷 한국어"}
    };

    private Language() {
    }

    private static SharedPreferences preferences(Context context) {
        return context.getSharedPreferences("wirechat", Context.MODE_PRIVATE);
    }

    /** A language, {@link #SYSTEM}, or null when nothing was picked in the app. */
    static String choice(Context context) {
        return preferences(context).getString(CHOICE, null);
    }

    /** Null goes back to following the account. */
    static void choose(Context context, String choice) {
        preferences(context).edit().putString(CHOICE, choice).apply();
        apply(context);
    }

    /** The language the signed-in account chose on the site, or empty. */
    static String account(Context context) {
        return preferences(context).getString(ACCOUNT, "");
    }

    static void account(Context context, String language) {
        String known = supported(language) ? language : "";
        if (known.equals(account(context))) return;
        preferences(context).edit().putString(ACCOUNT, known).apply();
        if (choice(context) == null) apply(context);
    }

    /** The language in use, or empty for the phone's own. */
    static String current(Context context) {
        String choice = choice(context);
        if (choice == null) return account(context);
        return SYSTEM.equals(choice) ? "" : choice;
    }

    /** The context whose texts are in the language in use. */
    static Context wrap(Context base) {
        String language = current(base);
        Locale locale = language.isEmpty() ? phone() : Locale.forLanguageTag(language);
        // Dates and times follow as well.
        Locale.setDefault(locale);
        if (language.isEmpty()) return base;
        // Only the locale is overridden: size, orientation and night mode stay live.
        Configuration override = new Configuration();
        override.setLocale(locale);
        return base.createConfigurationContext(override);
    }

    /** What the site is asked to show inside this app, or null to leave that to the account. */
    static String forSite(Context context) {
        String choice = choice(context);
        if (choice == null) return null;
        if (!SYSTEM.equals(choice)) return choice;
        String phone = phone().getLanguage();
        // Java calls Indonesian by its old code.
        if ("in".equals(phone)) phone = "id";
        return supported(phone) ? phone : null;
    }

    private static Locale phone() {
        return Resources.getSystem().getConfiguration().getLocales().get(0);
    }

    private static boolean supported(String language) {
        for (String[] one : ALL) {
            if (one[0].equals(language)) return true;
        }
        return false;
    }

    /** Renames what the system shows on the app's behalf. Screens redraw when they are next shown. */
    static void apply(Context context) {
        Context application = context.getApplicationContext();
        Notifier.channels(application);
        Shortcuts.publish(application);
        MessageService.relabel();
    }
}
