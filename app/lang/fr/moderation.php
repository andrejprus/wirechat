<?php

return [
    'nav' => [
        'appeals' => 'Recours',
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
        'user_edited' => 'Compte modifié',
        'user_verified' => 'E-mail confirmé par un administrateur',
        'reset_sent' => 'Lien de réinitialisation envoyé',
        'verification_sent' => 'E-mail de confirmation envoyé',
        'user_restricted' => 'Utilisateur restreint',
        'user_unrestricted' => 'Restriction de l’utilisateur levée',
        'group_blocked' => 'Groupe restreint',
        'group_unblocked' => 'Restriction du groupe levée',
        'appeal_decided' => 'Recours tranché',
        'user_blocked' => 'Utilisateur bloqué',
        'user_unblocked' => 'Utilisateur débloqué',
        'group_deleted' => 'Groupe supprimé',
    ],
    'signins' => [
        'success' => 'Connexion réussie',
        'failed' => 'Tentative échouée',
    ],
];
