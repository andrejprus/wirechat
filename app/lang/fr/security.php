<?php

return [
    'hint' => 'Modifier l’adresse e-mail ou réinitialiser la connexion à deux facteurs exige votre propre mot de passe.',
    'email_changed' => [
        'subject' => 'L’adresse e-mail de votre compte a été modifiée',
        'line' => 'Un administrateur a modifié l’adresse e-mail de votre compte et l’a déconnecté partout. Si vous ne vous y attendiez pas, contactez l’assistance.',
    ],
    'two_factor_reset' => [
        'subject' => 'La connexion à deux facteurs a été réinitialisée',
        'line' => 'Un administrateur a réinitialisé la connexion à deux facteurs de votre compte et l’a déconnecté partout. Si vous ne vous y attendiez pas, changez votre mot de passe et contactez l’assistance.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Codes à deux facteurs erronés à répétition',
        'line' => 'Votre mot de passe a été saisi, suivi de nombreux codes à deux facteurs erronés. Si ce n’était pas vous, changez votre mot de passe maintenant.',
    ],
    'sign_in_locked' => [
        'subject' => 'La connexion à votre compte est temporairement bloquée',
        'line' => 'De nombreux mots de passe erronés ont été saisis pour votre compte depuis différents endroits : la connexion depuis de nouveaux appareils est suspendue quelques minutes. Les appareils déjà utilisés ne sont pas concernés. Si ce n’était pas vous, changez votre mot de passe.',
    ],
    'password_changed' => [
        'subject' => 'Votre mot de passe a été modifié',
        'line' => 'Le mot de passe de votre compte a été modifié. Si ce n’était pas vous, définissez-en un nouveau immédiatement et contactez l’assistance.',
    ],
    'two_factor_enabled' => [
        'subject' => 'La connexion à deux facteurs a été activée',
        'line' => 'La connexion à deux facteurs est maintenant activée sur votre compte. Si ce n’était pas vous, contactez l’assistance.',
    ],
    'two_factor_disabled' => [
        'subject' => 'La connexion à deux facteurs a été désactivée',
        'line' => 'La connexion à deux facteurs est maintenant désactivée sur votre compte. Si ce n’était pas vous, changez votre mot de passe et contactez l’assistance.',
    ],
];
