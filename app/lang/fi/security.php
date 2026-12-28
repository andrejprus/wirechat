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
];
