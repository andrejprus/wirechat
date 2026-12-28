<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Ne pas permettre de me trouver par mon numéro de téléphone',
            'description' => 'Activé par défaut : les numéros ne peuvent pas être vérifiés ici, aucun SMS n’étant envoyé. Désactivez pour être trouvé par votre numéro complet. Un numéro indiqué par deux comptes n’en trouve aucun.',
        ],
        'hide_email' => [
            'label' => 'Ne pas permettre de me trouver par mon adresse e-mail',
            'description' => 'Si activé, la recherche de votre adresse complète ne vous trouve pas. Le nom et le nom d’utilisateur fonctionnent toujours. La connexion et la réinitialisation du mot de passe ne changent pas.',
        ],
    ],
    'phone' => [
        'label' => 'Numéro de téléphone',
        'hint' => 'Facultatif. Commencez par + et l’indicatif du pays (:code). Les autres ne le voient jamais. Enregistrez un champ vide pour le supprimer.',
        'format' => 'Saisissez le numéro complet, en commençant par + et l’indicatif du pays.',
        'too_many' => 'Vous avez changé de numéro trop souvent. Réessayez demain.',
        'save' => 'Enregistrer le numéro',
        'saved' => 'Numéro de téléphone enregistré.',
        'removed' => 'Numéro de téléphone supprimé.',
    ],
];
