<?php

return [
    // new-chat component
    'chat' => [
        'labels' => [
            'heading' => 'Nouvelle discussion',
            'you' => 'Vous',
        ],

        'inputs' => [
            'search' => [
                'label' => 'Rechercher des discussions',
                'placeholder' => 'Rechercher',
            ],
        ],

        'tabs' => [
            'label' => 'Résultats de recherche',
            'groups' => 'Groupes',
        ],

        'groups' => [
            'hint' => 'Saisissez un nom pour trouver un groupe.',
            'none_found' => 'Aucun groupe trouvé',
            'public' => 'Public',
            'full' => 'Ce groupe est complet.',
            'unavailable' => 'Ce groupe n’est plus disponible.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Nouveau groupe',
            ],
        ],
    ],

    // new-group component
    'group' => [
        'labels' => [
            'heading' => 'Nouveau groupe', // Assuming 'New Chat' here was a copy-paste error and should be 'New Group'
            'add_members' => 'Ajouter des membres',
        ],

        'inputs' => [
            'name' => [
                'label' => 'Nom du groupe',
                'placeholder' => 'Entrer le nom',
            ],
            'description' => [
                'label' => 'Description',
                'placeholder' => 'Facultatif',
            ],
            'search' => [
                'label' => 'Rechercher',
                'placeholder' => 'Rechercher',
            ],
            'photo' => [
                'label' => 'Photo',
            ],
        ],

        'actions' => [
            'cancel' => [
                'label' => 'Annuler',
            ],
            'next' => [
                'label' => 'Suivant',
            ],
            'create' => [
                'label' => 'Créer',
            ],
        ],

        'messages' => [
            'members_limit_error' => 'Le nombre de membres ne peut pas dépasser :count',
        ],
    ],
];
