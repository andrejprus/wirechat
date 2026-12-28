<?php

return [
    'nav' => [
        'journal' => 'Loki',
        'signins' => 'Kirjautumiset',
    ],
    'filters' => [
        'all' => 'Kaikki',
        'from' => 'Alkaen',
        'to' => 'Asti',
        'export' => 'Vie CSV',
        'journal_search' => 'Hae henkilön, kohteen tai IP:n mukaan',
        'signins_search' => 'Hae sähköpostin tai IP:n mukaan',
    ],
    'columns' => [
        'number' => 'Numero',
        'time' => 'Aika',
        'actor' => 'Kuka',
        'action' => 'Toimi',
        'subject' => 'Kohde',
        'number_of_subject' => 'Kohteen numero',
        'reason' => 'Syy',
        'before' => 'Ennen',
        'after' => 'Jälkeen',
        'ip' => 'IP-osoite',
        'device' => 'Laite',
        'result' => 'Tulos',
    ],
    'actions' => [
        'user_blocked' => 'Käyttäjä estetty',
        'user_unblocked' => 'Käyttäjän esto poistettu',
        'group_deleted' => 'Ryhmä poistettu',
    ],
    'signins' => [
        'success' => 'Kirjautuminen onnistui',
        'failed' => 'Epäonnistunut yritys',
    ],
];
