<?php

return [
    /**-------------------------
     * Chats
     *------------------------*/
    'labels' => [
        'draft' => 'Brouillon',
        'heading' => 'Discussions',
        'no_conversations_yet' => 'Aucune discussion pour le moment',
        'no_conversations_found' => 'Aucune discussion trouvée.',
        'you' => 'Vous',
        'attachment' => 'Pièce jointe',
        'now' => 'Maintenant',
        'load_more' => 'Charger plus',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Rechercher des discussions',
            'placeholder' => 'Rechercher',
        ],
    ],

    'requests' => [
        'heading' => 'Demandes de message',
        'actions' => [
            'open' => [
                'label' => 'Demandes',
            ],
            'close' => [
                'label' => 'Fermer les demandes',
            ],
        ],
        'labels' => [
            'description' => 'Consultez les demandes reçues et suivez celles que vous avez envoyées.',
            'incoming' => 'Reçues',
            'outgoing' => 'Envoyées',
            'pending' => 'En attente',
            'no_message' => 'Aucun message pour le moment',
            'empty_state' => 'Vous n’avez aucune demande de message active pour le moment.',
            'incoming_empty_state' => 'Vous n’avez aucune demande de message reçue pour le moment.',
            'outgoing_empty_state' => 'Vous n’avez envoyé aucune demande de message active pour le moment.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Rechercher dans les paramètres',
            'empty' => 'Aucun paramètre trouvé',
            'clear' => 'Effacer la recherche',
        ],
        'edit_profile' => 'Modifier le profil',
        'appearance' => [
            'heading' => 'Apparence',
            'system' => 'Système',
            'light' => 'Clair',
            'dark' => 'Sombre',
        ],
        'heading' => 'Paramètres',
        'actions' => [
            'open' => [
                'label' => 'Paramètres',
            ],
            'close' => [
                'label' => 'Fermer les paramètres',
            ],
            'back' => [
                'label' => 'Retour',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Général',
            'profile' => [
                'description' => 'Votre profil dans :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Notifications',
                'description' => 'Messages, groupes, aperçus, son',
            ],
            'security_privacy' => [
                'label' => 'Sécurité et confidentialité',
                'description' => 'Groupes, confirmations de lecture',
            ],
        ],
        'notifications' => [
            'heading' => 'Notifications',
            'description' => 'Choisissez comment :app vous informe des nouvelles activités.',
            'options' => [
                'enabled' => [
                    'label' => 'Autoriser les notifications',
                    'description' => 'Afficher des notifications pour les nouveaux messages.',
                ],
                'messages' => [
                    'label' => 'Messages',
                    'description' => 'Recevoir une notification pour les nouveaux messages directs.',
                ],
                'groups' => [
                    'label' => 'Groupes',
                    'description' => 'Recevoir une notification pour les nouvelles activités de groupe.',
                ],
                'sound' => [
                    'label' => 'Son',
                    'description' => 'Émettre un son et vibrer pour les nouvelles notifications.',
                ],
            ],
            'allow_browser' => 'Autoriser les notifications dans ce navigateur',
            'blocked_browser' => 'Les notifications sont bloquées. Autorisez-les pour ce site dans les réglages du navigateur.',
            'install_to_notify' => 'Pour recevoir des notifications, ajoutez l’application à l’écran d’accueil et ouvrez-la depuis celui-ci.',
            'content' => [
                'label' => 'Contenu des notifications',
                'description' => 'S’applique aussi à l’écran verrouillé.',
                'name_text' => 'Nom et message',
                'name' => 'Nom seulement',
                'count' => 'Nombre de messages seulement',
                'generic' => 'Seulement « Nouveau message »',
                'hidden' => 'Masquer sur l’écran verrouillé',
                'hidden_hint' => 'L’application Android ne les affiche pas sur l’écran verrouillé ; un navigateur mobile n’en affiche aucune.',
                'new_messages' => 'Nouveaux messages : :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nouveau message',
                'private_body' => ':sender vous a envoyé un message',
                'group_body' => ':sender a envoyé un message',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Sécurité et confidentialité',
            'description' => 'Gérez la façon dont les autres utilisateurs peuvent interagir avec vous.',
            'options' => [
                'groups' => [
                    'label' => 'Groupes',
                    'description' => 'Choisissez qui peut vous ajouter à des groupes.',
                ],
            ],
            'groups' => [
                'heading' => 'Groupes',
                'options' => [
                    'add_me' => [
                        'label' => 'Autoriser les autres à m’ajouter à des groupes',
                        'description' => 'Si cette option est désactivée, personne ne peut vous trouver dans la recherche d’ajout aux groupes ni vous ajouter à des groupes sur :app.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Photos',
                'refused' => 'La position n’a pas pu être retirée de cette photo, elle n’a donc pas été envoyée.',
                'options' => [
                    'location' => [
                        'label' => 'Retirer la position des photos',
                        'description' => 'Si l’option est activée, le lieu de prise de vue et les informations de l’appareil sont retirés avant l’envoi. Sinon, vos photos sont envoyées telles quelles, sans être réduites et avec le lieu de prise de vue.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Confirmations de lecture',
                'options' => [
                    'share' => [
                        'label' => 'Partager l’heure de ma dernière lecture',
                        'description' => 'Si cette option est désactivée, l’heure à laquelle vous avez lu une discussion pour la dernière fois n’est pas incluse dans les données envoyées aux autres personnes sur :app. Vos propres compteurs de messages non lus ne changent pas.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Nouveau Groupe',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Réponse attendue',
        'mark' => 'Demander une réponse',
        'unmark' => 'Retirer la demande de réponse',
        'owed' => 'Attend votre réponse',
    ],
];
