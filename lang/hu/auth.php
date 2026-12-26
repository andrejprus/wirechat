<?php

return [
    'login' => [
        'title' => 'Bejelentkezés',
        'submit' => 'Bejelentkezés',
        'remember' => 'Maradjak bejelentkezve',
        'forgot' => 'Elfelejtetted a jelszavad?',
        'no_account' => 'Még nincs fiókod?',
    ],
    'register' => [
        'title' => 'Fiók létrehozása',
        'submit' => 'Fiók létrehozása',
        'have_account' => 'Van már fiókod?',
    ],
    'forgot' => [
        'title' => 'Elfelejtetted a jelszavad?',
        'intro' => 'Add meg az e-mail-címed, és elküldjük az új jelszó beállításához szükséges hivatkozást.',
        'submit' => 'Visszaállítási link küldése',
        'sent' => 'Ha ehhez az e-mail-címhez tartozik fiók, elküldtük rá a jelszó visszaállításához szükséges hivatkozást.',
    ],
    'reset' => [
        'title' => 'Új jelszó beállítása',
        'submit' => 'Jelszó mentése',
        'done' => 'A jelszavad megváltozott. Most már bejelentkezhetsz.',
        'again' => 'Új hivatkozás kérése',
    ],
    'verify' => [
        'title' => 'Erősítsd meg az e-mail-címed',
        'intro' => 'Ellenőriznünk kell, hogy a következő e-mail-cím a tiéd-e: :email. Az elküldött levélben lévő hivatkozásra kattintva megnyílnak a beszélgetéseid.',
        'resend' => 'Hivatkozás újbóli küldése',
        'sent' => 'Elküldtük a megerősítő hivatkozást az e-mail-címedre.',
        'mail' => [
            'subject' => 'Erősítsd meg az e-mail-címed',
            'intro' => 'Kattints a gombra az e-mail-címed megerősítéséhez, és már kezdhetsz is csevegni.',
            'action' => 'E-mail-cím megerősítése',
            'expires' => 'A hivatkozás :count perc múlva lejár.',
            'ignore' => 'Ha nem te hoztad létre a fiókot, hagyd figyelmen kívül ezt a levelet.',
        ],
    ],
    'language' => 'Nyelv',
    'back' => 'Vissza a bejelentkezéshez',
    'show_password' => 'Jelszó megjelenítése',
    'logout' => 'Kijelentkezés',
    'fields' => [
        'name' => 'Név',
        'email' => 'E-mail-cím',
        'password' => 'Jelszó',
        'new_password' => 'Új jelszó',
        'password_confirmation' => 'Jelszó megerősítése',
    ],
    'errors' => [
        'failed' => 'Hibás e-mail-cím vagy jelszó.',
        'throttle' => 'Túl sok próbálkozás. Próbáld újra :seconds másodperc múlva.',
        'reset' => 'A jelszó-visszaállítási hivatkozás érvénytelen vagy lejárt.',
    ],
    'validation' => [
        'required' => '„:attribute” – töltsd ki ezt a mezőt.',
        'string' => '„:attribute” – szöveget kell megadnod.',
        'email' => 'Adj meg érvényes e-mail-címet.',
        'max' => [
            'string' => '„:attribute” – legfeljebb :max karaktert adhatsz meg.',
        ],
        'min' => [
            'string' => '„:attribute” – legalább :min karaktert kell megadnod.',
        ],
        'confirmed' => 'A két jelszó nem egyezik.',
        'unique' => '„:attribute” – ez az érték már foglalt.',
    ],
    'attributes' => [
        'name' => 'név',
        'email' => 'e-mail-cím',
        'password' => 'jelszó',
        'token' => 'jelszó-visszaállítási hivatkozás',
    ],
    'mail' => [
        'subject' => 'Jelszó visszaállítása',
        'greeting' => 'Szia, :name!',
        'intro' => 'Kérés érkezett a fiókodhoz tartozó jelszó visszaállítására.',
        'action' => 'Jelszó visszaállítása',
        'expires' => 'A hivatkozás :count perc múlva lejár, és csak egyszer használható.',
        'ignore' => 'Ha nem te kérted a jelszó visszaállítását, hagyd figyelmen kívül ezt a levelet.',
    ],
];
