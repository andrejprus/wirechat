<?php

return [
    'nav' => [
        'journal' => 'Journal',
        'signins' => 'Connexions',
    ],
    'filters' => [
        'all' => 'Tous',
        'from' => 'Du',
        'to' => 'Au',
        'export' => 'Exporter en CSV',
        'journal_search' => 'Rechercher par personne, objet ou IP',
        'signins_search' => 'Rechercher par e-mail ou IP',
    ],
    'columns' => [
        'number' => 'Numéro',
        'time' => 'Heure',
        'actor' => 'Qui',
        'action' => 'Action',
        'subject' => 'Objet',
        'number_of_subject' => 'Numéro de l’objet',
        'reason' => 'Motif',
        'before' => 'Avant',
        'after' => 'Après',
        'ip' => 'Adresse IP',
        'device' => 'Appareil',
        'result' => 'Résultat',
    ],
    'actions' => [
        'user_blocked' => 'Utilisateur bloqué',
        'user_unblocked' => 'Utilisateur débloqué',
        'group_deleted' => 'Groupe supprimé',
    ],
    'signins' => [
        'success' => 'Connexion réussie',
        'failed' => 'Tentative échouée',
    ],
];
