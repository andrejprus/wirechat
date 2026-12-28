<?php

return [
    'nav' => [
        'appeals' => 'Överklaganden',
        'journal' => 'Logg',
        'signins' => 'Inloggningar',
    ],
    'filters' => [
        'all' => 'Alla',
        'from' => 'Från',
        'to' => 'Till',
        'export' => 'Exportera CSV',
        'journal_search' => 'Sök på person, objekt eller IP',
        'signins_search' => 'Sök på e-post eller IP',
    ],
    'columns' => [
        'number' => 'Nummer',
        'time' => 'Tid',
        'actor' => 'Vem',
        'action' => 'Åtgärd',
        'subject' => 'Objekt',
        'number_of_subject' => 'Objektnummer',
        'reason' => 'Orsak',
        'before' => 'Före',
        'after' => 'Efter',
        'ip' => 'IP-adress',
        'device' => 'Enhet',
        'result' => 'Resultat',
    ],
    'actions' => [
        'user_edited' => 'Konto redigerat',
        'user_verified' => 'E-post bekräftad av en administratör',
        'reset_sent' => 'Återställningslänk skickad',
        'verification_sent' => 'Bekräftelsemejl skickat',
        'user_restricted' => 'Användare begränsad',
        'user_unrestricted' => 'Användarbegränsning hävd',
        'group_blocked' => 'Grupp begränsad',
        'group_unblocked' => 'Gruppbegränsning hävd',
        'appeal_decided' => 'Överklagande avgjort',
        'user_blocked' => 'Användare blockerad',
        'user_unblocked' => 'Användare avblockerad',
        'group_deleted' => 'Grupp borttagen',
    ],
    'signins' => [
        'success' => 'Inloggad',
        'failed' => 'Misslyckat försök',
    ],
];
