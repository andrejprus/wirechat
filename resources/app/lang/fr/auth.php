<?php

return [
    'login' => [
        'title' => 'Connexion',
        'submit' => 'Se connecter',
        'remember' => 'Se souvenir de moi',
        'forgot' => 'Mot de passe oublié ?',
        'no_account' => 'Pas encore de compte ?',
    ],
    'register' => [
        'title' => 'Créer un compte',
        'submit' => 'Créer le compte',
        'have_account' => 'Déjà inscrit ?',
    ],
    'forgot' => [
        'title' => 'Mot de passe oublié ?',
        'intro' => 'Saisissez votre adresse e-mail et nous vous enverrons un lien pour définir un nouveau mot de passe.',
        'submit' => 'Envoyer le lien',
        'sent' => 'Si un compte existe pour cette adresse, nous y avons envoyé un lien de réinitialisation.',
    ],
    'reset' => [
        'title' => 'Nouveau mot de passe',
        'submit' => 'Enregistrer',
        'done' => 'Votre mot de passe a été modifié. Vous pouvez vous connecter.',
        'again' => 'Demander un nouveau lien',
    ],
    'verify' => [
        'title' => 'Vérifiez votre adresse e-mail',
        'intro' => 'Nous devons vérifier que :email est bien à vous. Ouvrez le lien contenu dans l’e-mail que nous vous avons envoyé ; il mène à vos discussions.',
        'resend' => 'Renvoyer le lien',
        'sent' => 'Un lien de vérification a été envoyé à votre adresse e-mail.',
        'mail' => [
            'subject' => 'Vérifiez votre adresse e-mail',
            'intro' => 'Cliquez sur le bouton pour confirmer votre adresse e-mail et commencer à discuter.',
            'action' => 'Vérifier l’adresse',
            'expires' => 'Ce lien expire dans :count minutes.',
            'ignore' => 'Si vous n’avez pas créé de compte, vous pouvez ignorer cet e-mail.',
        ],
    ],
    'language' => 'Langue',
    'back' => 'Retour à la connexion',
    'show_password' => 'Afficher le mot de passe',
    'logout' => 'Se déconnecter',
    'fields' => [
        'name' => 'Nom',
        'email' => 'E-mail',
        'password' => 'Mot de passe',
        'new_password' => 'Nouveau mot de passe',
        'password_confirmation' => 'Confirmer le mot de passe',
    ],
    'errors' => [
        'failed' => 'E-mail ou mot de passe incorrect.',
        'throttle' => 'Trop de tentatives. Réessayez dans :seconds secondes.',
        'reset' => 'Ce lien n’est pas valide ou a expiré.',
    ],
    'validation' => [
        'required' => 'Veuillez renseigner le champ « :attribute ».',
        'string' => 'Le champ « :attribute » doit être un texte.',
        'email' => 'Saisissez une adresse e-mail valide.',
        'max' => [
            'string' => 'Le champ « :attribute » ne doit pas dépasser :max caractères.',
        ],
        'min' => [
            'string' => 'Le champ « :attribute » doit contenir au moins :min caractères.',
        ],
        'confirmed' => 'Les mots de passe ne correspondent pas.',
        'unique' => 'Cette valeur (« :attribute ») est déjà enregistrée.',
    ],
    'attributes' => [
        'name' => 'nom',
        'email' => 'adresse e-mail',
        'password' => 'mot de passe',
        'token' => 'lien',
    ],
    'mail' => [
        'subject' => 'Réinitialisation du mot de passe',
        'greeting' => 'Bonjour :name,',
        'intro' => 'Vous recevez cet e-mail parce qu’un nouveau mot de passe a été demandé pour votre compte.',
        'action' => 'Réinitialiser le mot de passe',
        'expires' => 'Ce lien expire dans :count minutes et ne fonctionne qu’une fois.',
        'ignore' => 'Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.',
    ],
];
