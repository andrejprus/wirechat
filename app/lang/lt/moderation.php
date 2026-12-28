<?php

return [
    'nav' => [
        'appeals' => 'Apeliacijos',
        'journal' => 'Žurnalas',
        'signins' => 'Prisijungimai',
    ],
    'filters' => [
        'all' => 'Visi',
        'from' => 'Nuo',
        'to' => 'Iki',
        'export' => 'Eksportuoti CSV',
        'journal_search' => 'Ieškoti pagal asmenį, objektą ar IP',
        'signins_search' => 'Ieškoti pagal el. paštą ar IP',
    ],
    'columns' => [
        'number' => 'Numeris',
        'time' => 'Laikas',
        'actor' => 'Kas',
        'action' => 'Veiksmas',
        'subject' => 'Objektas',
        'number_of_subject' => 'Objekto numeris',
        'reason' => 'Priežastis',
        'before' => 'Buvo',
        'after' => 'Tapo',
        'ip' => 'IP adresas',
        'device' => 'Įrenginys',
        'result' => 'Rezultatas',
    ],
    'actions' => [
        'user_edited' => 'Paskyra pakeista',
        'user_verified' => 'El. paštą patvirtino administratorius',
        'reset_sent' => 'Išsiųsta slaptažodžio atkūrimo nuoroda',
        'verification_sent' => 'Išsiųstas patvirtinimo laiškas',
        'user_restricted' => 'Naudotojas apribotas',
        'user_unrestricted' => 'Naudotojo apribojimas panaikintas',
        'group_blocked' => 'Grupė apribota',
        'group_unblocked' => 'Grupės apribojimas panaikintas',
        'appeal_decided' => 'Priimtas sprendimas dėl apeliacijos',
        'user_blocked' => 'Naudotojas užblokuotas',
        'user_unblocked' => 'Naudotojas atblokuotas',
        'group_deleted' => 'Grupė ištrinta',
    ],
    'signins' => [
        'success' => 'Sėkmingas prisijungimas',
        'failed' => 'Nesėkmingas bandymas',
    ],
];
