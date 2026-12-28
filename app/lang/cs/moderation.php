<?php

return [
    'nav' => [
        'appeals' => 'Odvolání',
        'journal' => 'Protokol',
        'signins' => 'Přihlášení',
    ],
    'filters' => [
        'all' => 'Vše',
        'from' => 'Od',
        'to' => 'Do',
        'export' => 'Exportovat CSV',
        'journal_search' => 'Hledat podle osoby, objektu nebo IP',
        'signins_search' => 'Hledat podle e-mailu nebo IP',
    ],
    'columns' => [
        'number' => 'Číslo',
        'time' => 'Čas',
        'actor' => 'Kdo',
        'action' => 'Akce',
        'subject' => 'Objekt',
        'number_of_subject' => 'Číslo objektu',
        'reason' => 'Důvod',
        'before' => 'Před',
        'after' => 'Po',
        'ip' => 'IP adresa',
        'device' => 'Zařízení',
        'result' => 'Výsledek',
    ],
    'actions' => [
        'user_edited' => 'Účet upraven',
        'user_verified' => 'E-mail potvrzen správcem',
        'reset_sent' => 'Odeslán odkaz pro obnovení hesla',
        'verification_sent' => 'Odeslán potvrzovací e-mail',
        'user_restricted' => 'Uživatel omezen',
        'user_unrestricted' => 'Omezení uživatele zrušeno',
        'group_blocked' => 'Skupina omezena',
        'group_unblocked' => 'Omezení skupiny zrušeno',
        'appeal_decided' => 'Rozhodnuto o odvolání',
        'user_blocked' => 'Uživatel zablokován',
        'user_unblocked' => 'Uživatel odblokován',
        'group_deleted' => 'Skupina smazána',
    ],
    'signins' => [
        'success' => 'Úspěšné přihlášení',
        'failed' => 'Neúspěšný pokus',
    ],
];
