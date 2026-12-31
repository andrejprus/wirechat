<?php

return [

    /**-------------------------
     * Chat
     *------------------------*/
    'labels' => [
        'tampered' => 'Impossible d’afficher ce message : il a échoué au contrôle de sécurité.',
        'self_read_only' => 'Les messages enregistrés servent de stockage : transférez-y les messages à conserver.',
        'writing_unavailable' => 'Il n’est pas encore possible d’écrire dans cette vue.',
        'only_admins_can_send' => 'Seuls les administrateurs peuvent envoyer des messages',
        'video_unsupported' => 'Votre navigateur ne prend pas en charge la vidéo HTML5',
        'validation_error' => 'Erreur de validation : :error',
        'upload_failed' => 'Le fichier n’a pas pu être téléversé.',
        'this_app' => 'cette application',
        'edited' => 'modifié',
        'message_actions' => 'Actions du message',
        'you_replied_to_yourself' => 'Vous vous êtes répondu',
        'participant_replied_to_you' => ':sender vous a répondu',
        'participant_replied_to_themself' => ':sender s\'est répondu à lui-même',
        'participant_replied_other_participant' => ':sender a répondu à :receiver',
        'you' => 'Vous',
        'user' => 'Utilisateur',
        'replying_to' => 'Répondre à :participant',
        'replying_to_yourself' => 'Vous répondre',
        'attachment' => 'Pièce jointe',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Message',
            'placeholder' => 'Message',
        ],
        'media' => [
            'label' => 'Média',
            'placeholder' => 'Média',
        ],
        'files' => [
            'label' => 'Fichiers',
            'placeholder' => 'Fichiers',
        ],
    ],

    'message_groups' => [
        'today' => "Aujourd'hui",
        'yesterday' => 'Hier',
    ],

    // PHP date() formats of dates the server writes out.
    'date_formats' => [
        'date' => 'd/m/Y',
        'date_time' => 'd/m/Y H:i',
    ],

    // Interface of the emoji picker.
    'emoji_picker' => [
        'categoriesLabel' => 'Catégories',
        'emojiUnsupportedMessage' => 'Votre navigateur ne supporte pas les emojis en couleur.',
        'favoritesLabel' => 'Favoris',
        'loadingMessage' => 'Chargement en cours…',
        'networkErrorMessage' => 'Impossible de charger les emojis.',
        'regionLabel' => 'Choisir un emoji',
        'searchDescription' => 'Lorsque les résultats sont affichés, utilisez les flèches haut/bas pour naviguer et la touche entrée pour sélectionner.',
        'searchLabel' => 'Rechercher',
        'searchResultsLabel' => 'Résultats',
        'skinToneDescription' => 'Quand disponible, utilisez les flèches haut/bas pour naviguer et la touche entrée pour sélectionner.',
        'skinToneLabel' => 'Choisir une couleur de peau (actuellement {skinTone})',
        'skinTonesLabel' => 'Couleurs de peau',
        'skinTones' => [
            'Par défaut',
            'Clair',
            'Moyennement clair',
            'Moyen',
            'Moyennement sombre',
            'Sombre',
        ],
        'categories' => [
            'custom' => 'Personnalisé',
            'smileys-emotion' => 'Émoticônes et émotions',
            'people-body' => 'Personnes et corps',
            'animals-nature' => 'Animaux et nature',
            'food-drink' => 'Nourriture et boissons',
            'travel-places' => 'Voyages et lieux',
            'activities' => 'Activités',
            'objects' => 'Objets',
            'symbols' => 'Symboles',
            'flags' => 'Drapeaux',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Copier',
            'success_message' => 'Message copié',
            'prompt' => 'Copier le message',
        ],
        'download_attachment' => [
            'label' => 'Télécharger',
        ],
        'edit_message' => [
            'label' => 'Modifier',
            'heading' => 'Modifier le message',
            'save' => 'Enregistrer',
            'cancel' => 'Annuler',
        ],
        'react' => [
            'label' => 'Réagir avec :emoji',
        ],
        'open_group_info' => [
            'label' => 'Infos du groupe',
        ],
        'open_chat_info' => [
            'label' => 'Infos du chat',
        ],
        'close_chat' => [
            'label' => 'Fermer le chat',
        ],
        'clear_chat' => [
            'label' => "Effacer l'historique du chat",
            'confirmation_message' => "Êtes-vous sûr de vouloir effacer votre historique de chat? Cela n'effacera que votre chat et n'affectera pas les autres participants.",
        ],
        'delete_chat' => [
            'label' => 'Supprimer le chat',
            'confirmation_message' => 'Êtes-vous sûr de vouloir supprimer ce chat? Cela ne supprimera le chat que de votre côté et ne le supprimera pas pour les autres participants.',
        ],
        'delete_for_everyone' => [
            'label' => 'Supprimer pour tout le monde',
            'confirmation_message' => 'Êtes-vous sûr?',
        ],
        'delete_for_me' => [
            'label' => 'Supprimer pour moi',
            'confirmation_message' => 'Êtes-vous sûr?',
        ],
        'delete_message' => [
            'label' => 'Supprimer',
            'heading' => 'Supprimer le message ?',
            'heading_many' => 'Supprimer les messages sélectionnés ?',
            'also_for' => 'Supprimer aussi pour :name',
            'cancel' => 'Annuler',
            'confirm' => 'Supprimer',
            'deleted_quote' => 'Message supprimé',
        ],
        'forward' => [
            'label' => 'Transférer',
            'select' => 'Sélectionner',
            'from' => 'Transféré de',
            'heading' => 'Transférer des messages (:count)',
            'search' => 'Rechercher des discussions et des personnes',
            'saved' => 'Messages enregistrés',
            'hide_name' => 'Masquer le nom de l’expéditeur',
            'hide_captions' => 'Masquer les légendes',
            'comment' => 'Ajouter un commentaire',
            'send' => 'Envoyer',
            'sent' => 'Transféré. Discussions : :count',
            'file_failed' => 'Non transféré : ce serveur n’a pas pu traiter l’un des fichiers.',
            'cancel' => 'Annuler',
            'selected' => 'Sélectionnés :',
        ],
        'quote' => [
            'label' => 'Citer',
            'heading' => 'Sélectionnez le passage à citer',
            'confirm' => 'Citer la sélection',
            'cancel' => 'Annuler',
            'jump' => 'Voir le message cité',
        ],
        'reply' => [
            'label' => 'Répondre',
        ],
        'exit_group' => [
            'label' => 'Quitter le groupe',
            'confirmation_message' => 'Êtes-vous sûr de vouloir quitter ce groupe?',
        ],
        'upload_file' => [
            'label' => 'Fichier',
        ],
        'upload_media' => [
            'label' => 'Photos et vidéos',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Impossible de quitter une conversation avec soi-même ou une conversation privée',
        'owner_cannot_exit_conversation' => 'Le propriétaire ne peut pas quitter la conversation',
        'rate_limit' => 'Trop de tentatives! Veuillez ralentir',
        'conversation_not_found' => 'Conversation introuvable.',
        'conversation_id_required' => 'Un identifiant de conversation est requis',
        'invalid_conversation_input' => 'Entrée de conversation non valide.',
        'replies_unavailable' => 'La messagerie n’est pas disponible dans cette conversation.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'La pièce jointe reste masquée tant que vous n’avez pas accepté cette demande.',
            'heading' => 'Demande de message',
            'description' => 'Ouvrez la conversation et acceptez-la avant de pouvoir répondre.',
            'outgoing_notice' => 'Cette demande de message est toujours en attente. Le destinataire peut consulter le fil avant de le rejoindre.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Accepter',
            ],
            'dismiss' => [
                'label' => 'Refuser',
            ],
        ],
        'messages' => [
            'accepted' => 'Demande de message acceptée.',
            'dismissed' => 'Demande de message refusée.',
            'accept_required' => 'Acceptez cette demande de message avant d’envoyer des messages.',
            'unavailable' => 'Vous ne pouvez pas envoyer de demande de message à cette personne pour le moment.',
            'pending_limit' => 'Seuls :limit messages peuvent être envoyés avant l’acceptation de la demande. Vous pouvez encore en envoyer :remaining.',
            'some_not_sent' => 'Non envoyé à :count destinataire(s) : une demande de message n’est pas possible pour le moment.',
        ],
    ],

    /**-------------------------
     * Info Component
     *------------------------*/
    'info' => [
        'heading' => [
            'label' => 'Infos du chat',
        ],
        'actions' => [
            'message' => ['label' => 'Message'],
            'search' => ['label' => 'Rechercher'],
            'more' => ['label' => 'Plus'],
            'delete_chat' => [
                'label' => 'Supprimer le chat',
                'confirmation_message' => 'Êtes-vous sûr de vouloir supprimer ce chat? Cela ne supprimera le chat que de votre côté et ne le supprimera pas pour les autres participants.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Seules les conversations privées et avec soi-même sont autorisées',
        ],
    ],

    /**-------------------------
     * Group Folder
     *------------------------*/
    'group' => [
        'verified' => 'Groupe vérifié',
        'announcement' => 'Annonce',
        'invite_message' => [
            'labels' => [
                'type' => 'Invitation au groupe',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Voir le groupe',
                ],
            ],
        ],
        // Group info component
        'info' => [
            'heading' => [
                'label' => 'Infos du groupe',
            ],
            'labels' => [
                'members' => 'Membres',
                'add_description' => 'Ajouter une description de groupe',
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
                'photo' => [
                    'label' => 'Photo',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Voulez-vous vraiment supprimer la photo ?',
                ],
                'delete_group' => [
                    'label' => 'Supprimer le groupe',
                    'confirmation_message' => 'Êtes-vous sûr de vouloir supprimer ce groupe?',
                    'helper_text' => 'Avant de pouvoir supprimer le groupe, vous devez retirer tous les membres du groupe.',
                ],
                'add_members' => [
                    'label' => 'Ajouter des membres',
                ],
                'group_permissions' => [
                    'label' => 'Permissions du groupe',
                ],
                'invite_via_link' => [
                    'label' => 'Inviter via un lien du groupe',
                ],
                'exit_group' => [
                    'label' => 'Quitter le groupe',
                    'confirmation_message' => 'Êtes-vous sûr de vouloir quitter le groupe?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Vous n’êtes pas autorisé à modifier ce groupe.',
                'invalid_conversation_type_error' => 'Seules les conversations de groupe sont autorisées',
            ],
        ],
        // Members component
        'members' => [
            'heading' => [
                'label' => 'Membres',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Rechercher',
                    'placeholder' => 'Rechercher des membres',
                ],
            ],
            'labels' => [
                'members' => 'Membres',
                'owner' => 'Propriétaire',
                'admin' => 'Admin',
                'no_members_found' => 'Aucun membre trouvé',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Vous envoyer un message',
                ],
                'send_message_to_member' => [
                    'label' => 'Envoyer un message à :member',
                ],
                'dismiss_admin' => [
                    'label' => "Révoquer le statut d'administrateur",
                    'confirmation_message' => "Êtes-vous sûr de vouloir révoquer le statut d'administrateur de :member?",
                ],
                'make_admin' => [
                    'label' => 'Nommer administrateur',
                    'confirmation_message' => 'Êtes-vous sûr de vouloir nommer :member administrateur?',
                ],
                'remove_from_group' => [
                    'label' => 'Retirer',
                    'confirmation_message' => 'Êtes-vous sûr de vouloir retirer :member de ce groupe?',
                ],
                'block_member' => [
                    'label' => 'Bannir le membre',
                    'confirmation_message' => 'Voulez-vous vraiment bannir :member de ce groupe?',
                ],
                'ban_member' => [
                    'label' => 'Bannir le membre',
                    'confirmation_message' => 'Voulez-vous vraiment bannir :member de ce groupe?',
                ],
                'past_members' => [
                    'label' => 'Anciens membres',
                ],
                'blocked_members' => [
                    'label' => 'Membres bannis',
                ],
                'banned_members' => [
                    'label' => 'Membres bannis',
                ],
                'load_more' => [
                    'label' => 'Charger plus',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Seules les conversations de groupe sont autorisées',
            ],
        ],
        // add-Members component
        'add_members' => [
            'heading' => [
                'label' => 'Ajouter des membres',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Rechercher',
                    'placeholder' => 'Rechercher',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Enregistrer',
                ],
                'invite_via_link' => [
                    'label' => 'Inviter dans le groupe via un lien',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Seules les conversations de groupe sont autorisées',
                'members_limit_error' => 'Le nombre de membres ne peut pas dépasser :count',
                'member_already_exists' => 'Déjà ajouté au groupe',
                'member_blocked' => 'Banni de ce groupe',
                'group_add_privacy_denied' => ':member n’autorise pas les autres à l’ajouter à des groupes.',
                'group_add_contacts_only' => ':member ne fait pas encore partie de vos discussions, vous ne pouvez donc pas l’ajouter.',
                'group_add_contacts_only_invite' => ':member ne fait pas encore partie de vos discussions, vous ne pouvez donc pas l’ajouter. Envoyez-lui plutôt le lien d’invitation du groupe.',
                'contacts_only_hint' => 'Vous ne pouvez ajouter que des personnes avec qui vous discutez déjà.',
                'contacts_only_hint_invite' => 'Vous ne pouvez ajouter que des personnes avec qui vous discutez déjà. Les autres peuvent rejoindre avec le lien d’invitation.',
                'contacts_only_hint_after_create' => 'Vous ne pouvez ajouter que des personnes avec qui vous discutez déjà. Créez le groupe, puis partagez son lien d’invitation.',
                'contacts_only_label' => 'Pas encore dans vos discussions',
            ],
        ],
        // permissions component
        'permissions' => [
            'heading' => [
                'label' => 'Permissions',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Rechercher',
                    'placeholder' => 'Rechercher',
                ],
            ],
            'labels' => [
                'members_can' => 'Les membres peuvent',
                'admins_can' => 'Les administrateurs peuvent',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Modifier les informations du groupe',
                    'helper_text' => "Cela inclut le nom, l'icône et la description",
                ],
                'send_messages' => [
                    'label' => 'Envoyer des messages',
                ],
                'add_other_members' => [
                    'label' => "Ajouter d'autres membres",
                ],
                'invite_others_via_link' => [
                    'label' => 'Inviter via un lien',
                    'helper_text' => "Autoriser les membres à copier et envoyer le lien d'invitation principal du groupe",
                ],
                'admin_approval' => [
                    'label' => 'Approuver les nouveaux membres',
                    'helper_text' => "Exiger l'approbation d'un administrateur pour les personnes qui rejoignent via un lien d'invitation",
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => "Liens d'invitation",
            ],
            'labels' => [
                'description' => "Toute personne disposant d'un compte pourra ouvrir l'un de ces liens et rejoindre votre groupe selon vos paramètres d'accès.",
                'primary_link' => 'Lien principal',
                'admin_approval_enabled' => 'Les membres doivent être approuvés par les administrateurs pour rejoindre ce groupe.',
                'admin_approval_disabled' => "Les membres n'ont pas besoin de l'approbation des administrateurs pour rejoindre ce groupe.",
                'primary_link_usage_empty' => "Personne n'a encore rejoint",
                'primary_link_usage_limited' => ':usages / :limit utilisations',
                'primary_link_usage_total' => ':usages adhésions jusqu’à présent',
                'group_access' => 'Accès au groupe',
                'group_access_requires_approval' => "Les personnes qui ouvrent ces liens devront obtenir l'approbation d'un administrateur avant de rejoindre le groupe.",
                'group_access_open' => 'Les personnes qui ouvrent ces liens peuvent rejoindre immédiatement le groupe.',
                'join_requests' => "Demandes d'adhésion",
                'join_requests_helper' => 'Examinez les personnes qui ont demandé à rejoindre ce groupe.',
                'additional_links' => 'Liens supplémentaires',
                'additional_links_helper' => "Créez des liens d'invitation supplémentaires avec leur propre expiration et leurs propres limites d'utilisation.",
                'additional_link_usage_limited' => ':usages / :limit utilisations',
                'additional_link_usage_total' => ':usages utilisations',
                'additional_link_expires' => 'Expire :time',
                'additional_link_never_expires' => "N'expire jamais",
                'additional_links_empty' => "Aucun lien supplémentaire pour le moment. Créez-en un pour une campagne limitée, une invitation temporaire ou un parcours d'intégration privé.",
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Permissions du groupe',
                ],
                'send_via_chat' => [
                    'label' => 'Envoyer le lien via le chat',
                ],
                'copy_link' => [
                    'label' => 'Copier le lien',
                ],
                'reset_link' => [
                    'label' => 'Réinitialiser le lien',
                ],
                'create_new_link' => [
                    'label' => 'Créer un nouveau lien',
                ],
                'load_more' => [
                    'label' => 'Charger plus',
                ],
            ],
            'messages' => [
                'copied_success' => "Lien d'invitation copié.",
                'copy_prompt' => 'Copier ce lien',
                'reset_success' => "Lien d'invitation du groupe réinitialisé.",
            ],
            'create' => [
                'heading' => [
                    'label' => "Nouveau lien d'invitation",
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Nom du lien (facultatif)',
                        'helper_text' => 'Seuls les administrateurs verront ce nom.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Durée de validité du lien',
                    ],
                    'usage' => [
                        'label' => 'Limite de participants',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 heure',
                        '1_day' => '1 jour',
                        '1_week' => '1 semaine',
                        'never' => 'Sans expiration',
                    ],
                    'usage' => [
                        'unlimited' => 'Illimité',
                    ],
                ],
                'labels' => [
                    'approval_notice' => "L'approbation suit toujours les paramètres d'accès du groupe. Dans un groupe public, les personnes peuvent rejoindre immédiatement le groupe ; dans un groupe privé ou avec validation, une demande d'adhésion est créée.",
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Créer le lien',
                    ],
                ],
                'messages' => [
                    'created_success' => "Lien d'invitation créé.",
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => "Lien d'invitation",
                ],
                'labels' => [
                    'link' => 'Lien',
                    'created_by' => 'Lien créé par',
                    'unknown' => 'Inconnu',
                    'uses' => 'Utilisations',
                    'limit' => 'Limite',
                    'unlimited' => 'Illimité',
                    'expires' => 'Expiration',
                    'never' => 'Jamais',
                    'keep_current' => 'Conserver : :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Modifier le lien',
                    ],
                    'save' => [
                        'label' => 'Enregistrer les modifications',
                    ],
                    'copy_link' => [
                        'label' => 'Copier le lien',
                    ],
                    'share_link' => [
                        'label' => 'Partager le lien',
                    ],
                    'revoke' => [
                        'label' => 'Révoquer le lien',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Lien d’invitation mis à jour.',
                    'limit_too_low' => 'Choisissez une limite supérieure au nombre d’utilisations à ce jour (:count).',
                    'copied_success' => "Lien d'invitation copié.",
                    'copy_prompt' => 'Copier ce lien',
                    'revoke_confirmation' => "Voulez-vous vraiment révoquer ce lien d'invitation ?",
                    'revoked_success' => "Lien d'invitation révoqué.",
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => "Envoyer le lien d'invitation",
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Rechercher des utilisateurs',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Envoyer',
                    ],
                ],
                'messages' => [
                    'invite_message' => "Rejoignez :group via ce lien d'invitation : :url",
                    'unavailable_left' => ':member a quitté ce groupe et doit ouvrir lui-même le lien d\'invitation pour revenir.',
                    'unavailable_removed' => ':member a été retiré de ce groupe et ne peut pas recevoir de lien d\'invitation de groupe.',
                    'unavailable_blocked' => ':member est banni de ce groupe et ne peut pas recevoir de lien d\'invitation de groupe.',
                    'sent_success' => "Lien d'invitation envoyé à :count discussions.",
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Vous avez été invité à rejoindre un groupe',
                    'group_fallback' => 'Groupe',
                    'invite_title' => 'Invitation au chat de groupe',
                    'members_count' => 'Membres :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Annuler',
                    ],
                    'continue' => [
                        'label' => 'Continuer',
                    ],
                    'join_group' => [
                        'label' => 'Rejoindre le groupe',
                    ],
                    'request_to_join' => [
                        'label' => 'Demander à rejoindre',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Vous avez été invité à rejoindre ce groupe sur :app.',
                    'join_directly' => "Vous pouvez rejoindre ce groupe immédiatement via ce lien d'invitation.",
                    'request_required' => "Les administrateurs doivent approuver les nouveaux membres avant qu'ils puissent rejoindre ce groupe.",
                    'request_pending' => "Votre demande d'adhésion est en attente de l'approbation d'un administrateur.",
                    'request_submitted' => "Votre demande d'adhésion a été envoyée aux administrateurs du groupe.",
                    'join_blocked' => "Vous ne pouvez pas rejoindre ce groupe avec ce lien d'invitation pour le moment.",
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => "Demandes d'adhésion",
                ],
                'labels' => [
                    'description' => "Examinez et gérez toutes les personnes qui ont demandé à rejoindre ce groupe via un lien d'invitation.",
                    'review' => 'Vérifier',
                    'summary' => '{1} demande d’adhésion|[2,*] demandes d’adhésion',
                    'unknown_user' => 'Utilisateur inconnu',
                    'requested_at' => 'Demandée :time',
                    'via_invite_link' => "via le lien d'invitation",
                    'empty_state' => "Il n'y a aucune demande d'adhésion en attente pour le moment.",
                    'count' => '{1} :count demande d’adhésion|[2,*] :count demandes d’adhésion',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Ajouter au groupe',
                    ],
                    'approve_all' => [
                        'label' => 'Tout accepter',
                        'confirmation_message' => 'Voulez-vous vraiment accepter toutes les demandes d’adhésion en attente ?',
                    ],
                    'dismiss' => [
                        'label' => 'Ignorer',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Masquer la bannière des demandes d’adhésion',
                    ],
                    'dismiss_all' => [
                        'label' => 'Tout refuser',
                        'confirmation_message' => 'Voulez-vous vraiment refuser toutes les demandes d’adhésion en attente ?',
                    ],
                    'load_more' => [
                        'label' => 'Charger plus',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Non approuvées : :count. Le groupe est complet ou le lien d’invitation n’est plus actif.',
                    'invite_inactive' => 'Ce lien d’invitation n’est plus actif, la demande ne peut donc pas être approuvée.',
                    'approved_success' => "Demande d'adhésion approuvée.",
                    'approved_all_success' => '{1} :count demande d’adhésion approuvée.|[2,*] :count demandes d’adhésion approuvées.',
                    'dismissed_success' => "Demande d'adhésion ignorée.",
                    'dismissed_all_success' => '{1} :count demande d’adhésion refusée.|[2,*] :count demandes d’adhésion refusées.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Rejoindre le groupe',
                ],
                'labels' => [
                    'default_group_name' => 'Groupe',
                    'members_count' => '{1} :count membre|[2,*] :count membres',
                    'more_members' => '{1} :count membre supplémentaire|[2,*] :count membres supplémentaires',
                    'already_member' => 'Vous faites déjà partie de ce groupe.',
                    'join_blocked' => 'Vous ne pouvez pas rejoindre ce groupe avec ce lien d’invitation pour le moment.',
                    'pending_review' => 'Votre demande est déjà en attente de validation par un administrateur.',
                    'requires_approval' => 'Les nouveaux membres doivent être approuvés par un administrateur avant de rejoindre ce groupe.',
                    'open_access' => 'Vous pouvez rejoindre ce groupe immédiatement.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Annuler',
                    ],
                    'open_group' => [
                        'label' => 'Ouvrir le groupe',
                    ],
                    'request_pending' => [
                        'label' => 'Demande en attente',
                    ],
                    'request_to_join' => [
                        'label' => 'Demander à rejoindre',
                    ],
                    'join_group' => [
                        'label' => 'Rejoindre le groupe',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Ce lien d’invitation n’est plus actif.',
                    'join_blocked' => 'Vous ne pouvez pas rejoindre ce groupe avec ce lien d’invitation pour le moment.',
                    'pending_request' => 'Votre demande est déjà en attente.',
                    'request_sent' => 'Votre demande a été envoyée aux administrateurs.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Anciens membres',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Rechercher les anciens membres',
                ],
            ],
            'labels' => [
                'no_results' => 'Aucun ancien membre trouvé',
                'reason_left' => 'A quitté le groupe',
                'reason_removed' => 'Retiré par un administrateur',
                'reason_blocked' => 'Banni par un administrateur',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Membres bannis',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Rechercher les membres bannis',
                ],
            ],
            'labels' => [
                'no_results' => 'Aucun membre banni trouvé',
                'helper' => 'Les membres bannis ne peuvent pas revenir tant que le bannissement n\'est pas levé.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Lever le bannissement',
                    'confirmation_message' => 'Voulez-vous vraiment lever le bannissement pour :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member peut à nouveau rejoindre avec un lien d\'invitation de groupe.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Membres bannis',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Rechercher les membres bannis',
                ],
            ],
            'labels' => [
                'no_results' => 'Aucun membre banni trouvé',
                'helper' => 'Les membres bannis ne peuvent pas revenir tant que le bannissement n\'est pas levé.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Lever le bannissement',
                    'confirmation_message' => 'Voulez-vous vraiment lever le bannissement pour :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member peut à nouveau rejoindre avec un lien d\'invitation de groupe.',
            ],
        ],
    ],

    /**-------------------------
     * Accessible names of controls without visible text
     *------------------------*/
    'accessibility' => [
        'loading' => 'Chargement en cours…',
        'unread_count' => 'nombre de messages non lus',
        'unread_dot' => 'non lu',
        'disappearing' => 'messages éphémères',
        'close' => 'Fermer',
        'back' => 'Retour',
        'message' => 'Message',
        'chat_options' => 'Options de la discussion',
        'more_options' => 'Plus d’options',
        'new_chat' => 'Nouvelle discussion',
        'home' => 'Accueil',
        'emoji' => 'Émoji',
        'attach' => 'Joindre',
        'send' => 'Envoyer',
        'send_like' => 'Envoyer un j’aime',
        'remove_upload' => 'Retirer :file',
        'cancel_reply' => 'Annuler la réponse',
        'play' => 'Lire',
        'pause' => 'Mettre en pause',
        'mute' => 'Couper le son',
        'download' => 'Télécharger :file',
        'add_media' => 'Ajouter des photos et des vidéos',
        'add_files' => 'Ajouter des fichiers',
        'group_photo' => 'Photo du groupe',
        'delete_photo' => 'Supprimer la photo',
        'edit_group_name' => 'Modifier le nom du groupe',
        'save_group_name' => 'Enregistrer le nom du groupe',
        'edit_description' => 'Modifier la description',
        'save_description' => 'Enregistrer la description',
        'link_options' => 'Options du lien',
        'link_name' => 'Nom du lien',
        'remove_member' => 'Retirer :member',
        'member_actions' => 'Actions pour :member',
        'search_conversations' => 'Rechercher des conversations',
    ],

    'recording' => [
        'delete_question' => 'Supprimer cet enregistrement ?',
        'keep' => 'Conserver',
        'voice_message' => 'Message vocal',
        'video_message' => 'Message vidéo',
        'record_voice' => 'Enregistrer un message vocal',
        'record_video' => 'Enregistrer un message vidéo',
        'recorder' => 'Enregistreur',
        'starting' => 'Autorisez l’accès pour continuer…',
        'recording' => 'Enregistrement',
        'paused' => 'En pause',
        'sending' => 'Envoi…',
        'start' => 'Démarrer l’enregistrement',
        'pause' => 'Pause',
        'resume' => 'Reprendre',
        'stop' => 'Arrêter',
        'retake' => 'Réenregistrer',
        'delete' => 'Supprimer',
        'send' => 'Envoyer',
        'preview' => 'Écoutez ou regardez avant d’envoyer',
        'live_preview' => 'Aperçu de la caméra',
        'camera_label' => 'Caméra',
        'microphone_label' => 'Microphone',
        'camera' => 'Caméra :number',
        'microphone' => 'Microphone :number',
        'seek' => 'Position de lecture',
        'fullscreen' => 'Plein écran',
        'audio_unsupported' => 'Votre navigateur ne peut pas lire cet audio.',
        'denied' => 'L’accès à la caméra ou au microphone a été refusé. Autorisez-le dans les réglages du navigateur.',
        'no_device' => 'Aucune caméra ni aucun microphone disponible.',
        'unsupported' => 'Votre navigateur ne permet pas l’enregistrement.',
        'insecure' => 'L’enregistrement nécessite une connexion sécurisée (HTTPS).',
        'failed' => 'L’enregistrement n’a pas pu être envoyé. Réessayez.',
        'too_large' => 'La vidéo dépasse :size Mo.',
        'too_long' => 'La vidéo dépasse :seconds secondes.',
        'unavailable' => 'Ce serveur ne peut pas recevoir de messages vocaux ou vidéo.',
    ],

    'drop' => [
        'here' => 'Déposez les fichiers ici pour les joindre',
        'busy' => 'Attendez la fin de l’envoi en cours.',
        'unavailable' => 'Vous ne pouvez pas joindre de fichiers ici.',
    ],
    'important' => [
        'mark' => 'Marquer comme important',
        'unmark' => 'Retirer la marque',
        'badge' => 'Important',
        'title' => 'Messages importants',
        'empty' => 'Les messages que vous marquez comme importants apparaissent ici. Vous seul les voyez.',
        'more' => 'Afficher plus',
    ],

    'pins' => [
        'title' => 'Message épinglé',
        'pin' => 'Épingler',
        'unpin' => 'Détacher',
        'all' => 'Messages épinglés',
        'close' => 'Fermer',
        'unpin_all' => 'Tout détacher',
        'heading' => 'Épingler ce message ?',
        'also_for' => 'Épingler aussi pour :name',
        'cancel' => 'Annuler',
        'you_pinned' => 'Vous avez épinglé un message',
        'pinned_by' => ':name a épinglé un message',
        'line' => 'Message épinglé',
    ],

    'reactions' => [
        'more' => 'Plus de réactions',
        'title' => 'Réactions',
        'quick' => 'Réaction par double appui',
        'change' => 'Modifier',
        'choose' => 'Choisissez votre réaction par double appui',
        'off' => 'Désactivée',
        'close' => 'Fermer',
    ],

    'read_info' => [
        'today' => 'Lu : aujourd’hui à :time',
        'yesterday' => 'Lu : hier à :time',
        'on' => 'Lu : :date à :time',
        'read' => 'Lu',
        'seen_by' => 'Vu par : :count',
    ],

    'search' => [
        'title' => 'Rechercher des messages',
        'placeholder' => 'Rechercher',
        'close' => 'Fermer',
        'older' => 'Résultat précédent',
        'newer' => 'Résultat suivant',
        'counter' => ':current sur :total',
        'none' => 'Aucun résultat',
        'from' => 'De',
        'members' => 'Rechercher des membres',
        'anyone' => 'Tout le monde',
        'calendar' => 'Aller à la date',
        'previous_month' => 'Mois précédent',
        'next_month' => 'Mois suivant',
        'list' => 'Afficher en liste',
        'more' => 'Charger plus',
        'all' => 'Tout',
        'media' => 'Médias',
        'files' => 'Fichiers',
        'links' => 'Liens',
        'music' => 'Musique',
        'voice' => 'Vocaux',
        'shared' => 'Médias partagés',
        'date' => 'Date',
        'show_in_chat' => 'Voir dans la discussion',
        'download' => 'Télécharger',
        'file_name' => 'Rechercher par nom de fichier',
        'hint' => 'Saisissez pour chercher dans vos messages',
    ],

    'calendar' => [
        'choose_month' => 'Choisir le mois et l’année',
        'previous_year' => 'Année précédente',
        'next_year' => 'Année suivante',
        'clear' => 'Effacer la date',
    ],

    'chat_menu' => [
        'no_reply' => 'Pas besoin de répondre',
        'open' => 'Ouvrir',
        'read' => 'Marquer comme lu',
        'unread' => 'Marquer comme non lu',
        'info' => 'Infos',
        'cancel' => 'Annuler',
    ],

    'mute' => [
        'mute' => 'Désactiver les notifications',
        'unmute' => 'Réactiver les notifications',
        'muted' => 'Notifications désactivées',
        'mentions' => 'Les mentions vous notifient toujours.',
        'hour' => 'Pendant 1 heure',
        'hours' => 'Pendant 8 heures',
        'week' => 'Pendant 1 semaine',
        'forever' => 'Jusqu\'à réactivation',
    ],

    'history' => [
        'unread' => 'Messages non lus',
        'first_unread' => 'Premier message non lu',
        'latest' => 'Aller aux derniers messages',
        'latest_new' => 'Aller aux derniers messages (nouveaux : :count)',
    ],

    'reorder' => [
        'earlier' => 'Avancer :file',
        'later' => 'Reculer :file',
        'moved' => ':file déplacé en position :position sur :total',
    ],

    'next_unread' => [
        'pull' => 'Tirez vers le haut pour la discussion non lue suivante',
        'release' => 'Relâchez pour ouvrir la discussion suivante',
        'none' => 'Aucune autre discussion non lue',
    ],

    'mentions' => [
        'label' => 'Mentionner un membre',
    ],
];
