<?php

return [
    'nav' => [
        'appeals' => 'Ricorsi',
        'journal' => 'Registro',
        'signins' => 'Accessi',
    ],
    'filters' => [
        'all' => 'Tutti',
        'from' => 'Dal',
        'to' => 'Al',
        'export' => 'Esporta CSV',
        'journal_search' => 'Cerca per persona, oggetto o IP',
        'signins_search' => 'Cerca per email o IP',
    ],
    'columns' => [
        'number' => 'Numero',
        'time' => 'Ora',
        'actor' => 'Chi',
        'action' => 'Azione',
        'subject' => 'Oggetto',
        'number_of_subject' => 'Numero dell’oggetto',
        'reason' => 'Motivo',
        'before' => 'Prima',
        'after' => 'Dopo',
        'ip' => 'Indirizzo IP',
        'device' => 'Dispositivo',
        'result' => 'Esito',
    ],
    'actions' => [
        'user_edited' => 'Account modificato',
        'user_verified' => 'Email confermata da un amministratore',
        'reset_sent' => 'Link di reimpostazione inviato',
        'verification_sent' => 'Email di conferma inviata',
        'user_restricted' => 'Utente limitato',
        'user_unrestricted' => 'Limitazione dell’utente revocata',
        'group_blocked' => 'Gruppo limitato',
        'group_unblocked' => 'Limitazione del gruppo revocata',
        'appeal_decided' => 'Ricorso deciso',
        'user_blocked' => 'Utente bloccato',
        'user_unblocked' => 'Utente sbloccato',
        'group_deleted' => 'Gruppo eliminato',
    ],
    'signins' => [
        'success' => 'Accesso riuscito',
        'failed' => 'Tentativo fallito',
    ],
];
