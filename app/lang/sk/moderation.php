<?php

return [
    'nav' => [
        'appeals' => 'Odvolania',
        'journal' => 'Protokol',
        'signins' => 'Prihlásenia',
    ],
    'filters' => [
        'all' => 'Všetko',
        'from' => 'Od',
        'to' => 'Do',
        'export' => 'Exportovať CSV',
        'journal_search' => 'Hľadať podľa osoby, objektu alebo IP',
        'signins_search' => 'Hľadať podľa e-mailu alebo IP',
    ],
    'columns' => [
        'number' => 'Číslo',
        'time' => 'Čas',
        'actor' => 'Kto',
        'action' => 'Akcia',
        'subject' => 'Objekt',
        'number_of_subject' => 'Číslo objektu',
        'reason' => 'Dôvod',
        'before' => 'Pred',
        'after' => 'Po',
        'ip' => 'IP adresa',
        'device' => 'Zariadenie',
        'result' => 'Výsledok',
    ],
    'actions' => [
        'user_edited' => 'Účet upravený',
        'user_verified' => 'E-mail potvrdený správcom',
        'reset_sent' => 'Odoslaný odkaz na obnovenie hesla',
        'verification_sent' => 'Odoslaný potvrdzovací e-mail',
        'user_restricted' => 'Používateľ obmedzený',
        'user_unrestricted' => 'Obmedzenie používateľa zrušené',
        'group_blocked' => 'Skupina obmedzená',
        'group_unblocked' => 'Obmedzenie skupiny zrušené',
        'appeal_decided' => 'Rozhodnuté o odvolaní',
        'user_blocked' => 'Používateľ zablokovaný',
        'user_unblocked' => 'Používateľ odblokovaný',
        'group_deleted' => 'Skupina odstránená',
    ],
    'signins' => [
        'success' => 'Úspešné prihlásenie',
        'failed' => 'Neúspešný pokus',
    ],
];
