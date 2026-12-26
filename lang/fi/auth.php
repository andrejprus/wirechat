<?php

return [
    'login' => [
        'title' => 'Kirjaudu sisään',
        'submit' => 'Kirjaudu sisään',
        'remember' => 'Pidä minut kirjautuneena',
        'forgot' => 'Unohditko salasanasi?',
        'no_account' => 'Eikö sinulla ole vielä tiliä?',
    ],
    'register' => [
        'title' => 'Luo tili',
        'submit' => 'Luo tili',
        'have_account' => 'Onko sinulla jo tili?',
    ],
    'forgot' => [
        'title' => 'Unohditko salasanasi?',
        'intro' => 'Anna sähköpostiosoitteesi, niin lähetämme sinulle linkin uuden salasanan asettamista varten.',
        'submit' => 'Lähetä palautuslinkki',
        'sent' => 'Jos tähän osoitteeseen on liitetty tili, olemme lähettäneet siihen salasanan palautuslinkin.',
    ],
    'reset' => [
        'title' => 'Aseta uusi salasana',
        'submit' => 'Tallenna salasana',
        'done' => 'Salasanasi on vaihdettu. Voit nyt kirjautua sisään.',
        'again' => 'Pyydä uusi linkki',
    ],
    'verify' => [
        'title' => 'Vahvista sähköpostiosoitteesi',
        'intro' => 'Meidän on varmistettava, että :email on sähköpostiosoitteesi. Avaa lähettämämme sähköpostin linkki, niin pääset keskusteluihisi.',
        'resend' => 'Lähetä linkki uudelleen',
        'sent' => 'Lähetimme vahvistuslinkin sähköpostiisi.',
        'mail' => [
            'subject' => 'Vahvista sähköpostiosoitteesi',
            'intro' => 'Vahvista sähköpostiosoitteesi alla olevalla painikkeella, niin voit aloittaa keskustelun.',
            'action' => 'Vahvista sähköpostiosoite',
            'expires' => 'Linkki vanhenee :count minuutin kuluttua.',
            'ignore' => 'Jos et luonut tiliä, voit jättää tämän viestin huomiotta.',
        ],
    ],
    'language' => 'Kieli',
    'back' => 'Takaisin kirjautumiseen',
    'show_password' => 'Näytä salasana',
    'logout' => 'Kirjaudu ulos',
    'fields' => [
        'name' => 'Nimi',
        'email' => 'Sähköpostiosoite',
        'password' => 'Salasana',
        'new_password' => 'Uusi salasana',
        'password_confirmation' => 'Vahvista salasana',
    ],
    'errors' => [
        'failed' => 'Sähköpostiosoite tai salasana on väärä.',
        'throttle' => 'Liian monta yritystä. Yritä uudelleen :seconds sekunnin kuluttua.',
        'reset' => 'Palautuslinkki on virheellinen tai vanhentunut.',
    ],
    'validation' => [
        'required' => 'Täytä kenttä ”:attribute”.',
        'string' => 'Kentän ”:attribute” arvon on oltava tekstiä.',
        'email' => 'Anna kelvollinen sähköpostiosoite.',
        'max' => [
            'string' => 'Kentässä ”:attribute” saa olla enintään :max merkkiä.',
        ],
        'min' => [
            'string' => 'Kentässä ”:attribute” on oltava vähintään :min merkkiä.',
        ],
        'confirmed' => 'Salasanat eivät täsmää.',
        'unique' => 'Antamasi :attribute on jo käytössä.',
    ],
    'attributes' => [
        'name' => 'nimi',
        'email' => 'sähköpostiosoite',
        'password' => 'salasana',
        'token' => 'palautuslinkki',
    ],
    'mail' => [
        'subject' => 'Vaihda salasanasi',
        'greeting' => 'Hei :name!',
        'intro' => 'Sait tämän viestin, koska tilisi salasanan palauttamista on pyydetty.',
        'action' => 'Vaihda salasana',
        'expires' => 'Linkki vanhenee :count minuutin kuluttua, ja sitä voi käyttää vain kerran.',
        'ignore' => 'Jos et pyytänyt salasanan palauttamista, voit jättää tämän viestin huomiotta.',
    ],
];
