<?php

return [
    'hint' => 'Sähköpostin vaihtaminen tai kaksivaiheisen kirjautumisen nollaaminen vaatii oman salasanasi.',
    'email_changed' => [
        'subject' => 'Tilisi sähköpostiosoite vaihdettiin',
        'line' => 'Ylläpitäjä vaihtoi tilisi sähköpostiosoitteen ja kirjasi tilin ulos kaikkialta. Jos et odottanut tätä, ota yhteyttä tukeen.',
    ],
    'two_factor_reset' => [
        'subject' => 'Kaksivaiheinen kirjautuminen nollattiin',
        'line' => 'Ylläpitäjä nollasi tilisi kaksivaiheisen kirjautumisen ja kirjasi tilin ulos kaikkialta. Jos et odottanut tätä, vaihda salasanasi ja ota yhteyttä tukeen.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Toistuvia vääriä vahvistuskoodeja',
        'line' => 'Salasanasi annettiin, minkä jälkeen syötettiin monta väärää vahvistuskoodia. Jos se et ollut sinä, vaihda salasanasi heti.',
    ],
    'sign_in_locked' => [
        'subject' => 'Kirjautuminen tilillesi on tilapäisesti lukittu',
        'line' => 'Tilillesi on annettu monta väärää salasanaa eri paikoista, joten kirjautuminen uusilta laitteilta on keskeytetty muutamaksi minuutiksi. Aiemmin käyttämiisi laitteisiin tämä ei vaikuta. Jos se et ollut sinä, vaihda salasanasi.',
    ],
    'password_changed' => [
        'subject' => 'Salasanasi vaihdettiin',
        'line' => 'Tilisi salasana vaihdettiin. Jos se et ollut sinä, aseta heti uusi salasana ja ota yhteyttä tukeen.',
    ],
    'two_factor_enabled' => [
        'subject' => 'Kaksivaiheinen kirjautuminen otettiin käyttöön',
        'line' => 'Tilisi kaksivaiheinen kirjautuminen on nyt käytössä. Jos se et ollut sinä, ota yhteyttä tukeen.',
    ],
    'two_factor_disabled' => [
        'subject' => 'Kaksivaiheinen kirjautuminen poistettiin käytöstä',
        'line' => 'Tilisi kaksivaiheinen kirjautuminen on nyt pois käytöstä. Jos se et ollut sinä, vaihda salasanasi ja ota yhteyttä tukeen.',
    ],
];
