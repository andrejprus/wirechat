<?php

return [
    'login' => [
        'title' => 'Anmelden',
        'submit' => 'Anmelden',
        'remember' => 'Angemeldet bleiben',
        'forgot' => 'Passwort vergessen?',
        'no_account' => 'Noch kein Konto?',
    ],
    'register' => [
        'title' => 'Konto erstellen',
        'submit' => 'Konto erstellen',
        'have_account' => 'Schon registriert?',
    ],
    'forgot' => [
        'title' => 'Passwort vergessen?',
        'intro' => 'Gib deine E-Mail-Adresse ein. Wir senden dir einen Link, um ein neues Passwort festzulegen.',
        'submit' => 'Link senden',
        'sent' => 'Falls zu dieser Adresse ein Konto existiert, haben wir einen Link zum Zurücksetzen dorthin gesendet.',
    ],
    'reset' => [
        'title' => 'Neues Passwort festlegen',
        'submit' => 'Passwort speichern',
        'done' => 'Dein Passwort wurde geändert. Du kannst dich jetzt anmelden.',
        'again' => 'Neuen Link anfordern',
    ],
    'verify' => [
        'title' => 'E-Mail-Adresse bestätigen',
        'intro' => 'Wir müssen prüfen, ob :email Ihnen gehört. Öffnen Sie den Link in der E-Mail, die wir Ihnen geschickt haben; er führt zu Ihren Chats.',
        'resend' => 'Link erneut senden',
        'sent' => 'Wir haben einen Bestätigungslink an Ihre E-Mail-Adresse gesendet.',
        'mail' => [
            'subject' => 'Bestätigen Sie Ihre E-Mail-Adresse',
            'intro' => 'Klicken Sie auf die Schaltfläche, um Ihre E-Mail-Adresse zu bestätigen und loszuchatten.',
            'action' => 'E-Mail bestätigen',
            'expires' => 'Dieser Link läuft in :count Minuten ab.',
            'ignore' => 'Wenn Sie kein Konto erstellt haben, können Sie diese E-Mail ignorieren.',
        ],
    ],
    'language' => 'Sprache',
    'back' => 'Zurück zur Anmeldung',
    'show_password' => 'Passwort anzeigen',
    'logout' => 'Abmelden',
    'fields' => [
        'name' => 'Name',
        'email' => 'E-Mail',
        'password' => 'Passwort',
        'new_password' => 'Neues Passwort',
        'password_confirmation' => 'Passwort bestätigen',
    ],
    'errors' => [
        'failed' => 'E-Mail oder Passwort ist falsch.',
        'throttle' => 'Zu viele Versuche. Bitte in :seconds Sekunden erneut versuchen.',
        'reset' => 'Dieser Link ist ungültig oder abgelaufen.',
    ],
    'validation' => [
        'required' => 'Bitte das Feld „:attribute“ ausfüllen.',
        'string' => 'Das Feld „:attribute“ muss Text sein.',
        'email' => 'Bitte eine gültige E-Mail-Adresse eingeben.',
        'max' => [
            'string' => 'Das Feld „:attribute“ darf höchstens :max Zeichen lang sein.',
        ],
        'min' => [
            'string' => 'Das Feld „:attribute“ muss mindestens :min Zeichen lang sein.',
        ],
        'confirmed' => 'Die Passwörter stimmen nicht überein.',
        'unique' => 'Diese Angabe („:attribute“) ist bereits registriert.',
    ],
    'attributes' => [
        'name' => 'Name',
        'email' => 'E-Mail',
        'password' => 'Passwort',
        'token' => 'Link',
    ],
    'mail' => [
        'subject' => 'Passwort zurücksetzen',
        'greeting' => 'Hallo :name,',
        'intro' => 'Du erhältst diese E-Mail, weil für dein Konto ein neues Passwort angefordert wurde.',
        'action' => 'Passwort zurücksetzen',
        'expires' => 'Der Link ist :count Minuten gültig und funktioniert einmal.',
        'ignore' => 'Wenn du das nicht angefordert hast, kannst du diese E-Mail ignorieren.',
    ],
];
