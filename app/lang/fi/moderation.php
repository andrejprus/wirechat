<?php

return [
    'nav' => [
        'appeals' => 'Valitukset',
        'journal' => 'Loki',
        'signins' => 'Kirjautumiset',
    ],
    'filters' => [
        'all' => 'Kaikki',
        'from' => 'Alkaen',
        'to' => 'Asti',
        'export' => 'Vie CSV',
        'journal_search' => 'Hae henkilön, kohteen tai IP-osoitteen mukaan',
        'signins_search' => 'Hae sähköpostin tai IP-osoitteen mukaan',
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
        'user_edited' => 'Tiliä muokattu',
        'user_verified' => 'Ylläpitäjä vahvisti sähköpostin',
        'reset_sent' => 'Palautuslinkki lähetetty',
        'verification_sent' => 'Vahvistusviesti lähetetty',
        'user_restricted' => 'Käyttäjää rajoitettu',
        'user_unrestricted' => 'Käyttäjän rajoitus kumottu',
        'group_blocked' => 'Ryhmää rajoitettu',
        'group_unblocked' => 'Ryhmän rajoitus kumottu',
        'appeal_decided' => 'Valitus ratkaistu',
        'user_blocked' => 'Käyttäjä estetty',
        'user_unblocked' => 'Käyttäjän esto poistettu',
        'group_deleted' => 'Ryhmä poistettu',
    ],
    'signins' => [
        'success' => 'Kirjautuminen onnistui',
        'failed' => 'Epäonnistunut yritys',
    ],
];
