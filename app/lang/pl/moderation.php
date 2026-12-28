<?php

return [
    'nav' => [
        'appeals' => 'Odwołania',
        'journal' => 'Dziennik',
        'signins' => 'Logowania',
    ],
    'filters' => [
        'all' => 'Wszystkie',
        'from' => 'Od',
        'to' => 'Do',
        'export' => 'Eksportuj CSV',
        'journal_search' => 'Szukaj po osobie, obiekcie lub IP',
        'signins_search' => 'Szukaj po e-mailu lub IP',
    ],
    'columns' => [
        'number' => 'Numer',
        'time' => 'Czas',
        'actor' => 'Kto',
        'action' => 'Działanie',
        'subject' => 'Obiekt',
        'number_of_subject' => 'Numer obiektu',
        'reason' => 'Powód',
        'before' => 'Było',
        'after' => 'Jest',
        'ip' => 'Adres IP',
        'device' => 'Urządzenie',
        'result' => 'Wynik',
    ],
    'actions' => [
        'user_edited' => 'Konto zmienione',
        'user_verified' => 'E-mail potwierdzony przez administratora',
        'reset_sent' => 'Wysłano link do resetu hasła',
        'verification_sent' => 'Wysłano e-mail potwierdzający',
        'user_restricted' => 'Użytkownik ograniczony',
        'user_unrestricted' => 'Zdjęto ograniczenie użytkownika',
        'group_blocked' => 'Grupa ograniczona',
        'group_unblocked' => 'Zdjęto ograniczenie grupy',
        'appeal_decided' => 'Rozpatrzono odwołanie',
        'user_blocked' => 'Użytkownik zablokowany',
        'user_unblocked' => 'Użytkownik odblokowany',
        'group_deleted' => 'Grupa usunięta',
    ],
    'signins' => [
        'success' => 'Udane logowanie',
        'failed' => 'Nieudana próba',
    ],
];
