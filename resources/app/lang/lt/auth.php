<?php

return [
    'login' => [
        'title' => 'Prisijungti',
        'submit' => 'Prisijungti',
        'remember' => 'Prisiminti mane',
        'forgot' => 'Pamiršote slaptažodį?',
        'no_account' => 'Dar neturite paskyros?',
    ],
    'register' => [
        'title' => 'Sukurti paskyrą',
        'submit' => 'Sukurti paskyrą',
        'have_account' => 'Jau turite paskyrą?',
    ],
    'forgot' => [
        'title' => 'Pamiršote slaptažodį?',
        'intro' => 'Įveskite savo el. pašto adresą ir atsiųsime nuorodą naujam slaptažodžiui nustatyti.',
        'submit' => 'Siųsti atkūrimo nuorodą',
        'sent' => 'Jei paskyra su šiuo adresu yra, išsiuntėme į jį slaptažodžio atkūrimo nuorodą.',
    ],
    'reset' => [
        'title' => 'Nustatykite naują slaptažodį',
        'submit' => 'Įrašyti slaptažodį',
        'done' => 'Jūsų slaptažodis pakeistas. Dabar galite prisijungti.',
        'again' => 'Prašyti naujos nuorodos',
    ],
    'verify' => [
        'title' => 'Patvirtinkite el. pašto adresą',
        'intro' => 'Turime įsitikinti, kad adresas :email priklauso jums. Atverkite nuorodą laiške, kurį jums išsiuntėme, – ji nuves į jūsų pokalbius.',
        'resend' => 'Siųsti nuorodą dar kartą',
        'sent' => 'Patvirtinimo nuoroda išsiųsta jūsų el. pašto adresu.',
        'mail' => [
            'subject' => 'Patvirtinkite el. pašto adresą',
            'intro' => 'Spustelėkite mygtuką, kad patvirtintumėte el. pašto adresą ir pradėtumėte bendrauti.',
            'action' => 'Patvirtinti adresą',
            'expires' => 'Nuorodos galiojimo laikas minutėmis: :count.',
            'ignore' => 'Jei paskyros nekūrėte, į šį laišką nekreipkite dėmesio.',
        ],
    ],
    'language' => 'Kalba',
    'back' => 'Grįžti į prisijungimą',
    'show_password' => 'Rodyti slaptažodį',
    'logout' => 'Atsijungti',
    'fields' => [
        'name' => 'Vardas',
        'email' => 'El. paštas',
        'password' => 'Slaptažodis',
        'new_password' => 'Naujas slaptažodis',
        'password_confirmation' => 'Patvirtinkite slaptažodį',
    ],
    'errors' => [
        'failed' => 'Neteisingas el. paštas arba slaptažodis.',
        'throttle' => 'Per daug bandymų. Bandykite dar kartą po :seconds sek.',
        'reset' => 'Ši atkūrimo nuoroda netinkama arba nebegalioja.',
    ],
    'validation' => [
        'required' => 'Užpildykite lauką „:attribute“.',
        'string' => 'Lauko „:attribute“ reikšmė turi būti tekstas.',
        'email' => 'Įveskite tinkamą el. pašto adresą.',
        'max' => [
            'string' => 'Didžiausias simbolių skaičius lauke „:attribute“: :max.',
        ],
        'min' => [
            'string' => 'Mažiausias simbolių skaičius lauke „:attribute“: :min.',
        ],
        'confirmed' => 'Slaptažodžiai nesutampa.',
        'unique' => 'Tokia lauko „:attribute“ reikšmė jau užregistruota.',
    ],
    'attributes' => [
        'name' => 'vardas',
        'email' => 'el. pašto adresas',
        'password' => 'slaptažodis',
        'token' => 'atkūrimo nuoroda',
    ],
    'mail' => [
        'subject' => 'Slaptažodžio atkūrimas',
        'greeting' => 'Sveiki, :name!',
        'intro' => 'Gavote šį laišką, nes buvo paprašyta atkurti jūsų paskyros slaptažodį.',
        'action' => 'Atkurti slaptažodį',
        'expires' => 'Ši nuoroda veikia vieną kartą. Galiojimo laikas minutėmis: :count.',
        'ignore' => 'Jei slaptažodžio atkurti neprašėte, šį laišką galite ignoruoti.',
    ],
];
