<?php

return [
    'hint' => 'Az e-mail-cím módosításához vagy a kétlépcsős bejelentkezés visszaállításához a saját jelszava szükséges.',
    'email_changed' => [
        'subject' => 'Fiókja e-mail-címe megváltozott',
        'line' => 'Egy adminisztrátor módosította fiókja e-mail-címét, és mindenhol kijelentkeztette. Ha erre nem számított, forduljon az ügyfélszolgálathoz.',
    ],
    'two_factor_reset' => [
        'subject' => 'A kétlépcsős bejelentkezést visszaállították',
        'line' => 'Egy adminisztrátor visszaállította fiókja kétlépcsős bejelentkezését, és mindenhol kijelentkeztette. Ha erre nem számított, változtasson jelszót, és forduljon az ügyfélszolgálathoz.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Ismételten hibás ellenőrző kódok',
        'line' => 'Megadták a jelszavát, majd sok hibás ellenőrző kódot. Ha nem Ön volt, azonnal változtasson jelszót.',
    ],
];
