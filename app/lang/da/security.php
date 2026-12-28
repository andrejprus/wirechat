<?php

return [
    'hint' => 'Du skal bruge din egen adgangskode for at ændre e-mailadressen eller nulstille totrinsgodkendelsen.',
    'email_changed' => [
        'subject' => 'E-mailadressen på din konto er ændret',
        'line' => 'En administrator har ændret e-mailadressen på din konto og logget den ud overalt. Kontakt support, hvis du ikke havde ventet det.',
    ],
    'two_factor_reset' => [
        'subject' => 'Totrinsgodkendelsen er nulstillet',
        'line' => 'En administrator har nulstillet totrinsgodkendelsen på din konto og logget den ud overalt. Hvis du ikke havde ventet det, så skift adgangskode og kontakt support.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Gentagne forkerte totrinskoder',
        'line' => 'Din adgangskode blev indtastet, efterfulgt af mange forkerte totrinskoder. Hvis det ikke var dig, så skift adgangskode nu.',
    ],
    'sign_in_locked' => [
        'subject' => 'Login på din konto er midlertidigt spærret',
        'line' => 'Der er indtastet mange forkerte adgangskoder til din konto fra forskellige steder, så login fra nye enheder er sat på pause i nogle minutter. Enheder, du har brugt før, er ikke berørt. Hvis det ikke var dig, så skift din adgangskode.',
    ],
    'password_changed' => [
        'subject' => 'Din adgangskode er blevet ændret',
        'line' => 'Adgangskoden til din konto er blevet ændret. Hvis det ikke var dig, så vælg straks en ny, og kontakt support.',
    ],
    'two_factor_enabled' => [
        'subject' => 'Totrinslogin er slået til',
        'line' => 'Totrinslogin er nu slået til på din konto. Hvis det ikke var dig, så kontakt support.',
    ],
    'two_factor_disabled' => [
        'subject' => 'Totrinslogin er slået fra',
        'line' => 'Totrinslogin er nu slået fra på din konto. Hvis det ikke var dig, så skift din adgangskode og kontakt support.',
    ],
];
