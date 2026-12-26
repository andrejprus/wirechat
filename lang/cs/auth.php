<?php

return [
    'login' => [
        'title' => 'Přihlásit se',
        'submit' => 'Přihlásit se',
        'remember' => 'Zapamatovat si mě',
        'forgot' => 'Zapomněli jste heslo?',
        'no_account' => 'Ještě nemáte účet?',
    ],
    'register' => [
        'title' => 'Vytvořit účet',
        'submit' => 'Vytvořit účet',
        'have_account' => 'Už máte účet?',
    ],
    'forgot' => [
        'title' => 'Zapomněli jste heslo?',
        'intro' => 'Zadejte e-mailovou adresu a my vám pošleme odkaz pro nastavení nového hesla.',
        'submit' => 'Poslat odkaz pro obnovení hesla',
        'sent' => 'Pokud je k této adrese přiřazen účet, poslali jsme na ni odkaz pro obnovení hesla.',
    ],
    'reset' => [
        'title' => 'Nastavit nové heslo',
        'submit' => 'Uložit heslo',
        'done' => 'Heslo bylo změněno. Teď se můžete přihlásit.',
        'again' => 'Požádat o nový odkaz',
    ],
    'verify' => [
        'title' => 'Ověřte svůj e-mail',
        'intro' => 'Potřebujeme ověřit, že adresa :email patří vám. Klikněte na odkaz v e-mailu, který jsme vám poslali. Otevřou se vaše chaty.',
        'resend' => 'Poslat odkaz znovu',
        'sent' => 'Na vaši e-mailovou adresu jsme poslali ověřovací odkaz.',
        'mail' => [
            'subject' => 'Ověřte svou e-mailovou adresu',
            'intro' => 'Kliknutím na tlačítko potvrďte svou e-mailovou adresu a začněte chatovat.',
            'action' => 'Ověřit e-mail',
            'expires' => 'Platnost odkazu vyprší za :count min.',
            'ignore' => 'Pokud jste si účet nevytvářeli, můžete tento e-mail ignorovat.',
        ],
    ],
    'language' => 'Jazyk',
    'back' => 'Zpět k přihlášení',
    'show_password' => 'Zobrazit heslo',
    'logout' => 'Odhlásit se',
    'fields' => [
        'name' => 'Jméno',
        'email' => 'E-mail',
        'password' => 'Heslo',
        'new_password' => 'Nové heslo',
        'password_confirmation' => 'Potvrzení hesla',
    ],
    'errors' => [
        'failed' => 'Nesprávný e-mail nebo heslo.',
        'throttle' => 'Příliš mnoho pokusů. Zkuste to znovu za :seconds s.',
        'reset' => 'Odkaz pro obnovení hesla je neplatný nebo již vypršel.',
    ],
    'validation' => [
        'required' => 'Vyplňte pole „:attribute“.',
        'string' => 'Pole „:attribute“ musí obsahovat text.',
        'email' => 'Zadejte platnou e-mailovou adresu.',
        'max' => [
            'string' => 'Maximální počet znaků v poli „:attribute“ je :max.',
        ],
        'min' => [
            'string' => 'Minimální počet znaků v poli „:attribute“ je :min.',
        ],
        'confirmed' => 'Hesla se neshodují.',
        'unique' => 'Hodnota v poli „:attribute“ je již zaregistrovaná.',
    ],
    'attributes' => [
        'name' => 'jméno',
        'email' => 'e-mailová adresa',
        'password' => 'heslo',
        'token' => 'odkaz pro obnovení hesla',
    ],
    'mail' => [
        'subject' => 'Obnovení hesla',
        'greeting' => 'Dobrý den, :name,',
        'intro' => 'obdrželi jsme žádost o obnovení hesla k vašemu účtu.',
        'action' => 'Obnovit heslo',
        'expires' => 'Tento jednorázový odkaz vyprší za :count min.',
        'ignore' => 'Pokud jste o obnovení hesla nežádali, můžete tento e-mail ignorovat.',
    ],
];
