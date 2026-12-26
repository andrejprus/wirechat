<?php

return [
    'login' => [
        'title' => 'Prihlásiť sa',
        'submit' => 'Prihlásiť sa',
        'remember' => 'Zapamätať si ma',
        'forgot' => 'Zabudli ste heslo?',
        'no_account' => 'Ešte nemáte účet?',
    ],
    'register' => [
        'title' => 'Vytvoriť účet',
        'submit' => 'Vytvoriť účet',
        'have_account' => 'Už máte účet?',
    ],
    'forgot' => [
        'title' => 'Zabudli ste heslo?',
        'intro' => 'Zadajte svoju e-mailovú adresu a pošleme vám odkaz na nastavenie nového hesla.',
        'submit' => 'Poslať odkaz na obnovenie hesla',
        'sent' => 'Ak k tejto adrese existuje účet, poslali sme na ňu odkaz na obnovenie hesla.',
    ],
    'reset' => [
        'title' => 'Nastaviť nové heslo',
        'submit' => 'Uložiť heslo',
        'done' => 'Heslo sa zmenilo. Teraz sa môžete prihlásiť.',
        'again' => 'Požiadať o nový odkaz',
    ],
    'verify' => [
        'title' => 'Overte svoj e-mail',
        'intro' => 'Potrebujeme overiť, či adresa :email patrí vám. Kliknite na odkaz v e-maile, ktorý sme vám poslali. Otvoria sa vaše čety.',
        'resend' => 'Poslať odkaz znova',
        'sent' => 'Na vašu e-mailovú adresu sme poslali overovací odkaz.',
        'mail' => [
            'subject' => 'Overte svoju e-mailovú adresu',
            'intro' => 'Kliknutím na tlačidlo potvrďte svoju e-mailovú adresu a začnite četovať.',
            'action' => 'Overiť e-mail',
            'expires' => 'Platnosť odkazu vyprší o :count min.',
            'ignore' => 'Ak ste si účet nevytvárali, môžete tento e-mail ignorovať.',
        ],
    ],
    'language' => 'Jazyk',
    'back' => 'Späť na prihlásenie',
    'show_password' => 'Zobraziť heslo',
    'logout' => 'Odhlásiť sa',
    'fields' => [
        'name' => 'Meno',
        'email' => 'E-mail',
        'password' => 'Heslo',
        'new_password' => 'Nové heslo',
        'password_confirmation' => 'Potvrdenie hesla',
    ],
    'errors' => [
        'failed' => 'Nesprávny e-mail alebo heslo.',
        'throttle' => 'Príliš veľa pokusov. Skúste to znova o :seconds s.',
        'reset' => 'Odkaz na obnovenie hesla je neplatný alebo jeho platnosť vypršala.',
    ],
    'validation' => [
        'required' => 'Vyplňte pole „:attribute“.',
        'string' => 'Pole „:attribute“ musí obsahovať text.',
        'email' => 'Zadajte platnú e-mailovú adresu.',
        'max' => [
            'string' => 'Maximálny počet znakov v poli „:attribute“ je :max.',
        ],
        'min' => [
            'string' => 'Minimálny počet znakov v poli „:attribute“ je :min.',
        ],
        'confirmed' => 'Heslá sa nezhodujú.',
        'unique' => 'Hodnota v poli „:attribute“ je už zaregistrovaná.',
    ],
    'attributes' => [
        'name' => 'meno',
        'email' => 'e-mailová adresa',
        'password' => 'heslo',
        'token' => 'odkaz na obnovenie hesla',
    ],
    'mail' => [
        'subject' => 'Obnovenie hesla',
        'greeting' => 'Dobrý deň, :name!',
        'intro' => 'Dostali sme žiadosť o obnovenie hesla k vášmu účtu.',
        'action' => 'Obnoviť heslo',
        'expires' => 'Platnosť tohto jednorazového odkazu vyprší o :count min.',
        'ignore' => 'Ak ste o obnovenie hesla nežiadali, môžete tento e-mail ignorovať.',
    ],
];
