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
    'sign_in_locked' => [
        'subject' => 'A fiókjába való bejelentkezés ideiglenesen zárolva van',
        'line' => 'A fiókjához különböző helyekről sok hibás jelszót adtak meg, ezért az új eszközökről történő bejelentkezés néhány percre szünetel. A korábban használt eszközöket ez nem érinti. Ha nem Ön volt, változtassa meg a jelszavát.',
    ],
    'password_changed' => [
        'subject' => 'Megváltozott a jelszavad',
        'line' => 'A fiókod jelszava megváltozott. Ha nem te voltál, azonnal állíts be újat, és fordulj az ügyfélszolgálathoz.',
    ],
    'two_factor_enabled' => [
        'subject' => 'Bekapcsolták a kétlépcsős bejelentkezést',
        'line' => 'A fiókodban mostantól be van kapcsolva a kétlépcsős bejelentkezés. Ha nem te voltál, fordulj az ügyfélszolgálathoz.',
    ],
    'two_factor_disabled' => [
        'subject' => 'Kikapcsolták a kétlépcsős bejelentkezést',
        'line' => 'A fiókodban mostantól ki van kapcsolva a kétlépcsős bejelentkezés. Ha nem te voltál, változtasd meg a jelszavad, és fordulj az ügyfélszolgálathoz.',
    ],
];
