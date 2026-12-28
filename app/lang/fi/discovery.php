<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Älä anna muiden löytää minua puhelinnumerolla',
            'description' => 'Oletuksena päällä: numeroita ei voi vahvistaa täällä, koska tekstiviestejä ei lähetetä. Poista käytöstä, jotta sinut löytää koko numerolla. Kahden tilin ilmoittama numero ei löydä kumpaakaan.',
        ],
        'hide_email' => [
            'label' => 'Älä anna muiden löytää minua sähköpostiosoitteella',
            'description' => 'Kun päällä, koko osoitteesi haku ei löydä sinua. Nimi ja käyttäjänimi toimivat edelleen. Kirjautuminen ja salasanan nollaus eivät muutu.',
        ],
    ],
    'phone' => [
        'label' => 'Puhelinnumero',
        'hint' => 'Vapaaehtoinen. Aloita +-merkillä ja maakoodilla (:code). Muut eivät näe sitä. Poista tallentamalla tyhjä kenttä.',
        'format' => 'Anna koko numero alkaen +-merkillä ja maakoodilla.',
        'too_many' => 'Olet vaihtanut numeroa liian usein. Yritä huomenna.',
        'save' => 'Tallenna numero',
        'saved' => 'Puhelinnumero tallennettu.',
        'removed' => 'Puhelinnumero poistettu.',
    ],
];
