<?php

return [
    'nav' => [
        'appeals' => 'Fellebbezések',
        'journal' => 'Napló',
        'signins' => 'Bejelentkezések',
    ],
    'filters' => [
        'all' => 'Mind',
        'from' => 'Ettől',
        'to' => 'Eddig',
        'export' => 'CSV exportálása',
        'journal_search' => 'Keresés személy, objektum vagy IP szerint',
        'signins_search' => 'Keresés e-mail vagy IP szerint',
    ],
    'columns' => [
        'number' => 'Sorszám',
        'time' => 'Időpont',
        'actor' => 'Ki',
        'action' => 'Művelet',
        'subject' => 'Objektum',
        'number_of_subject' => 'Objektum száma',
        'reason' => 'Ok',
        'before' => 'Előtte',
        'after' => 'Utána',
        'ip' => 'IP-cím',
        'device' => 'Eszköz',
        'result' => 'Eredmény',
    ],
    'actions' => [
        'user_edited' => 'Fiók módosítva',
        'user_verified' => 'Az e-mailt adminisztrátor erősítette meg',
        'reset_sent' => 'Jelszó-visszaállító link elküldve',
        'verification_sent' => 'Megerősítő e-mail elküldve',
        'user_restricted' => 'Felhasználó korlátozva',
        'user_unrestricted' => 'Felhasználói korlátozás feloldva',
        'group_blocked' => 'Csoport korlátozva',
        'group_unblocked' => 'Csoportkorlátozás feloldva',
        'appeal_decided' => 'Fellebbezés elbírálva',
        'user_blocked' => 'Felhasználó letiltva',
        'user_unblocked' => 'Felhasználó tiltása feloldva',
        'group_deleted' => 'Csoport törölve',
    ],
    'signins' => [
        'success' => 'Sikeres bejelentkezés',
        'failed' => 'Sikertelen próbálkozás',
    ],
];
