<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Ne találhassanak meg a telefonszámom alapján',
            'description' => 'Alapértelmezetten bekapcsolva: a számok itt nem ellenőrizhetők, mert nem küldünk SMS-t. Kapcsolja ki, hogy a teljes száma alapján megtalálják. A két fióknál is megadott szám egyiket sem találja meg.',
        ],
        'hide_email' => [
            'label' => 'Ne találhassanak meg az e-mail-címem alapján',
            'description' => 'Bekapcsolva a teljes címére keresve nem találják meg. A név és a felhasználónév továbbra is működik. A bejelentkezés és a jelszó-visszaállítás nem változik.',
        ],
    ],
    'phone' => [
        'label' => 'Telefonszám',
        'hint' => 'Nem kötelező. Kezdje + jellel és az országhívóval (:code). Mások sosem látják. Törléshez mentse üresen a mezőt.',
        'format' => 'Adja meg a teljes számot + jellel és országhívóval.',
        'too_many' => 'Túl sokszor módosította a számát. Próbálja holnap.',
        'save' => 'Szám mentése',
        'saved' => 'Telefonszám mentve.',
        'removed' => 'Telefonszám törölve.',
    ],
];
