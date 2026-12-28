package io.wirechat.mobile;

import android.app.Activity;
import android.content.Context;
import android.graphics.Insets;
import android.os.Build;
import android.os.Bundle;
import android.view.View;
import android.view.WindowInsets;
import android.widget.LinearLayout;
import android.widget.RadioButton;
import android.widget.RadioGroup;

/** Picks the app's language: the account's, the phone's, or one of the list. */
public final class LanguageActivity extends Activity {
    @Override protected void attachBaseContext(Context base) {
        super.attachBaseContext(Language.wrap(base));
    }

    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        setContentView(R.layout.language);
        if (Build.VERSION.SDK_INT >= 30) {
            getWindow().setDecorFitsSystemWindows(false);
            findViewById(R.id.root).setOnApplyWindowInsetsListener((v, insets) -> {
                Insets safe = insets.getInsets(WindowInsets.Type.systemBars() | WindowInsets.Type.displayCutout());
                v.setPadding(safe.left, safe.top, safe.right, safe.bottom);
                return WindowInsets.CONSUMED;
            });
        }
        findViewById(R.id.back).setOnClickListener(v -> finish());
        RadioGroup list = findViewById(R.id.languages);
        String choice = Language.choice(this);
        String account = Language.account(this);
        if (!account.isEmpty()) {
            String name = account;
            for (String[] language : Language.ALL) {
                if (language[0].equals(account)) name = language[1];
            }
            add(list, getString(R.string.language_account) + " (" + name + ")", null, choice == null);
        }
        add(list, getString(R.string.language_system), Language.SYSTEM,
                Language.SYSTEM.equals(choice) || (choice == null && account.isEmpty()));
        for (String[] language : Language.ALL) {
            add(list, language[1], language[0], language[0].equals(choice));
        }
    }

    private void add(RadioGroup list, String label, String choice, boolean chosen) {
        RadioButton button = new RadioButton(this);
        button.setId(View.generateViewId());
        button.setText(label);
        button.setTextSize(17);
        button.setTextColor(getColor(R.color.ink));
        button.setMinimumHeight(Math.round(52 * getResources().getDisplayMetrics().density));
        list.addView(button, LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
        if (chosen) list.check(button.getId());
        button.setOnClickListener(v -> {
            if (!chosen) Language.choose(this, choice);
            finish();
        });
    }
}
