<?php

return [
    'nav' => [
        'appeals' => 'Einsprüche',
        'journal' => 'Protokoll',
        'signins' => 'Anmeldungen',
    ],
    'filters' => [
        'all' => 'Alle',
        'from' => 'Von',
        'to' => 'Bis',
        'export' => 'CSV exportieren',
        'journal_search' => 'Nach Person, Objekt oder IP suchen',
        'signins_search' => 'Nach E-Mail oder IP suchen',
    ],
    'columns' => [
        'number' => 'Nummer',
        'time' => 'Zeit',
        'actor' => 'Wer',
        'action' => 'Aktion',
        'subject' => 'Objekt',
        'number_of_subject' => 'Objektnummer',
        'reason' => 'Grund',
        'before' => 'Vorher',
        'after' => 'Nachher',
        'ip' => 'IP-Adresse',
        'device' => 'Gerät',
        'result' => 'Ergebnis',
    ],
    'actions' => [
        'user_edited' => 'Konto bearbeitet',
        'user_verified' => 'E-Mail von einem Administrator bestätigt',
        'reset_sent' => 'Link zum Zurücksetzen gesendet',
        'verification_sent' => 'Bestätigungsmail gesendet',
        'user_restricted' => 'Benutzer eingeschränkt',
        'user_unrestricted' => 'Benutzereinschränkung aufgehoben',
        'group_blocked' => 'Gruppe eingeschränkt',
        'group_unblocked' => 'Gruppeneinschränkung aufgehoben',
        'appeal_decided' => 'Über Einspruch entschieden',
        'user_blocked' => 'Benutzer gesperrt',
        'user_unblocked' => 'Benutzer entsperrt',
        'group_deleted' => 'Gruppe gelöscht',
    ],
    'signins' => [
        'success' => 'Angemeldet',
        'failed' => 'Fehlgeschlagener Versuch',
    ],
];
