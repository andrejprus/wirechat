<?php

return [

    /**-------------------------
     * Chat
     *------------------------*/
    'labels' => [
        'tampered' => 'Diese Nachricht kann nicht angezeigt werden: Sie hat die Sicherheitsprüfung nicht bestanden.',
        'self_read_only' => 'Gespeicherte Nachrichten dient nur als Ablage: Leite Nachrichten hierher weiter, um sie zu behalten.',
        'writing_unavailable' => 'In dieser Ansicht kann noch nicht geschrieben werden.',
        'only_admins_can_send' => 'Nur Admins können Nachrichten senden',
        'video_unsupported' => 'Dein Browser unterstützt kein HTML5-Video',
        'validation_error' => 'Validierungsfehler: :error',
        'upload_failed' => 'Die Datei konnte nicht hochgeladen werden.',
        'this_app' => 'diese App',
        'edited' => 'bearbeitet',
        'message_actions' => 'Nachrichtenaktionen',

        'you_replied_to_yourself' => 'Du hast dir selbst geantwortet',
        'participant_replied_to_you' => ':Sender hat dir geantwortet',
        'participant_replied_to_themself' => ':Sender hat sich selbst geantwortet',
        'participant_replied_other_participant' => ':Sender hat an :Receiver geantwortet',
        'you' => 'Du',
        'user' => 'Benutzer',
        'replying_to' => 'Antwort an :Participant',
        'replying_to_yourself' => 'Antwort an dich selbst',
        'attachment' => 'Anhang',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Nachricht',
            'placeholder' => 'Nachricht',
        ],
        'media' => [
            'label' => 'Medien',
            'placeholder' => 'Medien',
        ],
        'files' => [
            'label' => 'Dateien',
            'placeholder' => 'Dateien',
        ],
    ],

    'message_groups' => [
        'today' => 'Heute',
        'yesterday' => 'Gestern',

    ],

    // PHP date() formats of dates the server writes out.
    'date_formats' => [
        'date' => 'd.m.Y',
        'date_time' => 'd.m.Y H:i',
    ],

    // Interface of the emoji picker.
    'emoji_picker' => [
        'categoriesLabel' => 'Kategorien',
        'emojiUnsupportedMessage' => 'Dein Browser unterstützt keine farbigen Emojis.',
        'favoritesLabel' => 'Favoriten',
        'loadingMessage' => 'Wird geladen…',
        'networkErrorMessage' => 'Konnte Emoji nicht laden.',
        'regionLabel' => 'Emoji auswählen',
        'searchDescription' => 'Wenn Suchergebnisse verfügbar sind, wähle sie mit Pfeil rauf und runter, dann Eingabetaste, aus.',
        'searchLabel' => 'Suchen',
        'searchResultsLabel' => 'Suchergebnisse',
        'skinToneDescription' => 'Wenn angezeigt, nutze Pfeiltasten rauf und runter zum Auswählen, Eingabe zum Akzeptieren.',
        'skinToneLabel' => 'Wähle einen Hautton (aktuell {skinTone})',
        'skinTonesLabel' => 'Hauttöne',
        'skinTones' => [
            'Standard',
            'Hell',
            'Mittel-hell',
            'Mittel',
            'Mittel-dunkel',
            'Dunkel',
        ],
        'categories' => [
            'custom' => 'Benutzerdefiniert',
            'smileys-emotion' => 'Smileys und Emoticons',
            'people-body' => 'Menschen und Körper',
            'animals-nature' => 'Tiere und Natur',
            'food-drink' => 'Essen und Trinken',
            'travel-places' => 'Reisen und Orte',
            'activities' => 'Aktivitäten',
            'objects' => 'Objekte',
            'symbols' => 'Symbole',
            'flags' => 'Flaggen',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Kopieren',
            'success_message' => 'Nachricht kopiert',
            'prompt' => 'Nachricht kopieren',
        ],
        'download_attachment' => [
            'label' => 'Herunterladen',
        ],
        'edit_message' => [
            'label' => 'Bearbeiten',
            'heading' => 'Nachricht bearbeiten',
            'save' => 'Speichern',
            'cancel' => 'Abbrechen',
        ],
        'react' => [
            'label' => 'Mit :emoji reagieren',
        ],
        'open_group_info' => [
            'label' => 'Gruppeninfo',
        ],
        'open_chat_info' => [
            'label' => 'Chatinfo',
        ],
        'close_chat' => [
            'label' => 'Chat schließen',
        ],
        'clear_chat' => [
            'label' => 'Chatverlauf löschen',
            'confirmation_message' => 'Möchtest du deinen Chatverlauf wirklich löschen? Dies löscht nur deinen Chat und hat keine Auswirkungen auf andere Teilnehmer.',
        ],
        'delete_chat' => [
            'label' => 'Chat löschen',
            'confirmation_message' => 'Möchtest du diesen Chat wirklich löschen? Dadurch wird der Chat nur bei dir entfernt, nicht aber für andere Teilnehmer.',
        ],

        'delete_for_everyone' => [
            'label' => 'Für alle löschen',
            'confirmation_message' => 'Bist du sicher?',
        ],
        'delete_for_me' => [
            'label' => 'Für mich löschen',
            'confirmation_message' => 'Bist du sicher?',
        ],
        'delete_message' => [
            'label' => 'Löschen',
            'heading' => 'Nachricht löschen?',
            'heading_many' => 'Ausgewählte Nachrichten löschen?',
            'also_for' => 'Auch für :name löschen',
            'cancel' => 'Abbrechen',
            'confirm' => 'Löschen',
            'deleted_quote' => 'Nachricht gelöscht',
        ],
        'forward' => [
            'label' => 'Weiterleiten',
            'select' => 'Auswählen',
            'from' => 'Weitergeleitet von',
            'heading' => 'Nachrichten weiterleiten (:count)',
            'search' => 'Chats und Personen suchen',
            'saved' => 'Gespeicherte Nachrichten',
            'hide_name' => 'Absendernamen ausblenden',
            'hide_captions' => 'Bildunterschriften ausblenden',
            'comment' => 'Kommentar hinzufügen',
            'send' => 'Senden',
            'sent' => 'Weitergeleitet. Chats: :count',
            'file_failed' => 'Nicht weitergeleitet: Dieser Server konnte eine der Dateien nicht verarbeiten.',
            'cancel' => 'Abbrechen',
            'selected' => 'Ausgewählt:',
        ],
        'quote' => [
            'label' => 'Zitieren',
            'heading' => 'Teil zum Zitieren markieren',
            'confirm' => 'Auswahl zitieren',
            'cancel' => 'Abbrechen',
            'jump' => 'Zitierte Nachricht anzeigen',
        ],
        'reply' => [
            'label' => 'Antworten',
        ],

        'exit_group' => [
            'label' => 'Gruppe verlassen',
            'confirmation_message' => 'Möchtest du diese Gruppe wirklich verlassen?',
        ],
        'upload_file' => [
            'label' => 'Datei',
        ],
        'upload_media' => [
            'label' => 'Fotos & Videos',
        ],
    ],

    'messages' => [

        'cannot_exit_self_or_private_conversation' => 'Selbst- oder private Konversation kann nicht beendet werden.',
        'owner_cannot_exit_conversation' => 'Der Besitzer kann die Konversation nicht beenden.',
        'rate_limit' => 'Zu viele Versuche! Bitte langsamer werden.',
        'conversation_not_found' => 'Konversation nicht gefunden.',
        'conversation_id_required' => 'Eine Konversations-ID ist erforderlich.',
        'invalid_conversation_input' => 'Ungültige Konversationseingabe.',
        'replies_unavailable' => 'Nachrichten sind in dieser Unterhaltung nicht verfügbar.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Der Anhang bleibt verborgen, bis du diese Anfrage annimmst.',
            'heading' => 'Nachrichtenanfrage',
            'description' => 'Öffne die Konversation und akzeptiere sie, bevor du antworten kannst.',
            'outgoing_notice' => 'Diese Nachrichtenanfrage ist noch ausstehend. Der Empfänger kann den Verlauf prüfen, bevor er beitritt.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Akzeptieren',
            ],
            'dismiss' => [
                'label' => 'Ablehnen',
            ],
        ],
        'messages' => [
            'accepted' => 'Nachrichtenanfrage akzeptiert.',
            'dismissed' => 'Nachrichtenanfrage abgelehnt.',
            'accept_required' => 'Akzeptiere diese Nachrichtenanfrage, bevor du Nachrichten sendest.',
            'unavailable' => 'Du kannst dieser Person gerade keine Nachrichtenanfrage senden.',
            'pending_limit' => 'Bis zur Annahme der Anfrage sind nur :limit Nachrichten möglich. Du kannst noch :remaining senden.',
            'some_not_sent' => 'An :count Empfänger nicht gesendet: Eine Nachrichtenanfrage ist gerade nicht möglich.',
        ],
    ],

    /**-------------------------
     * Info Component
     *------------------------*/

    'info' => [
        'heading' => [
            'label' => 'Chatinfo',
        ],
        'actions' => [
            'message' => ['label' => 'Nachricht'],
            'search' => ['label' => 'Suchen'],
            'more' => ['label' => 'Mehr'],
            'delete_chat' => [
                'label' => 'Chat löschen',
                'confirmation_message' => 'Möchtest du diesen Chat wirklich löschen? Dadurch wird der Chat nur bei dir entfernt und nicht für andere Teilnehmer gelöscht.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Nur private und persönliche Gespräche sind erlaubt',
        ],

    ],

    /**-------------------------
     * Group Folder
     *------------------------*/

    'group' => [
        'verified' => 'Verifizierte Gruppe',
        'announcement' => 'Ankündigung',

        'invite_message' => [
            'labels' => [
                'type' => 'Einladung zum Gruppenchat',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Gruppe ansehen',
                ],
            ],
        ],

        // Gruppeninfo-Komponente
        'info' => [
            'heading' => [
                'label' => 'Gruppeninfo',
            ],
            'labels' => [
                'members' => 'Mitglieder',
                'add_description' => 'Gruppenbeschreibung hinzufügen',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Gruppenname',
                    'placeholder' => 'Name eingeben',
                ],
                'description' => [
                    'label' => 'Beschreibung',
                    'placeholder' => 'Optional',
                ],
                'photo' => [
                    'label' => 'Foto',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Möchtest du das Foto wirklich löschen?',
                ],
                'delete_group' => [
                    'label' => 'Gruppe löschen',
                    'confirmation_message' => 'Möchtest du diese Gruppe wirklich löschen?',
                    'helper_text' => 'Bevor du die Gruppe löschen kannst, musst du alle Gruppenmitglieder entfernen.',
                ],
                'add_members' => [
                    'label' => 'Mitglieder hinzufügen',
                ],
                'group_permissions' => [
                    'label' => 'Gruppenberechtigungen',
                ],
                'invite_via_link' => [
                    'label' => 'Per Link zur Gruppe einladen',
                ],
                'exit_group' => [
                    'label' => 'Gruppe verlassen',
                    'confirmation_message' => 'Möchtest du die Gruppe wirklich verlassen?',

                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Du darfst diese Gruppe nicht bearbeiten.',
                'invalid_conversation_type_error' => 'Nur Gruppenkonversationen erlaubt',
            ],
        ],
        // Members component
        'members' => [
            'heading' => [
                'label' => 'Mitglieder',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Suchen',
                    'placeholder' => 'Mitglieder suchen',
                ],
            ],
            'labels' => [
                'members' => 'Mitglieder',
                'owner' => 'Eigentümer',
                'admin' => 'Administrator',
                'no_members_found' => 'Keine Mitglieder gefunden',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Sich selbst eine Nachricht senden',

                ],
                'send_message_to_member' => [
                    'label' => 'Nachricht an :member',

                ],
                'dismiss_admin' => [
                    'label' => 'Als Administrator entlassen',
                    'confirmation_message' => 'Möchtest du :member wirklich als Administrator entlassen?',
                ],
                'make_admin' => [
                    'label' => 'Zum Administrator machen',
                    'confirmation_message' => 'Möchtest du :member wirklich zum Administrator machen?',
                ],
                'remove_from_group' => [
                    'label' => 'Entfernen',
                    'confirmation_message' => 'Möchtest du :member wirklich aus dieser Gruppe entfernen?',
                ],
                'block_member' => [
                    'label' => 'Mitglied sperren',
                    'confirmation_message' => 'Möchtest du :member wirklich für diese Gruppe sperren?',
                ],
                'ban_member' => [
                    'label' => 'Mitglied sperren',
                    'confirmation_message' => 'Möchtest du :member wirklich für diese Gruppe sperren?',
                ],
                'past_members' => [
                    'label' => 'Ehemalige Mitglieder',
                ],
                'blocked_members' => [
                    'label' => 'Gesperrte Mitglieder',
                ],
                'banned_members' => [
                    'label' => 'Gesperrte Mitglieder',
                ],
                'load_more' => [
                    'label' => 'Mehr laden',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Nur Gruppenkonversationen erlaubt',
            ],
        ],
        // add-Members component
        'add_members' => [
            'heading' => [
                'label' => 'Mitglieder hinzufügen',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Suchen',
                    'placeholder' => 'Suchen',
                ],
            ],
            'labels' => [

            ],
            'actions' => [
                'save' => [
                    'label' => 'Speichern',

                ],
                'invite_via_link' => [
                    'label' => 'Per Link zur Gruppe einladen',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Nur Gruppenkonversationen erlaubt',
                'members_limit_error' => 'Mitgliederzahl darf :count nicht überschreiten',
                'member_already_exists' => 'Bereits zur Gruppe hinzugefügt',
                'member_blocked' => 'Aus dieser Gruppe verbannt',
                'group_add_privacy_denied' => ':member erlaubt es anderen nicht, die eigene Person zu Gruppen hinzuzufügen.',
                'group_add_contacts_only' => ':member ist noch nicht in deinen Chats und kann deshalb nicht hinzugefügt werden.',
                'group_add_contacts_only_invite' => ':member ist noch nicht in deinen Chats und kann deshalb nicht hinzugefügt werden. Sende stattdessen den Einladungslink der Gruppe.',
                'contacts_only_hint' => 'Du kannst nur Personen hinzufügen, mit denen du bereits chattest.',
                'contacts_only_hint_invite' => 'Du kannst nur Personen hinzufügen, mit denen du bereits chattest. Andere können über den Einladungslink beitreten.',
                'contacts_only_hint_after_create' => 'Du kannst nur Personen hinzufügen, mit denen du bereits chattest. Erstelle die Gruppe und teile dann ihren Einladungslink mit anderen.',
                'contacts_only_label' => 'Noch nicht in deinen Chats',
            ],
        ],
        // permissions component
        'permissions' => [
            'heading' => [
                'label' => 'Berechtigungen',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Suchen',
                    'placeholder' => 'Suchen',
                ],
            ],
            'labels' => [
                'members_can' => 'Mitglieder können',
                'admins_can' => 'Administratoren können',

            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Gruppeninformationen bearbeiten',
                    'helper_text' => 'Dies umfasst Name, Symbol und Beschreibung',
                ],
                'send_messages' => [
                    'label' => 'Nachrichten senden',
                ],
                'add_other_members' => [
                    'label' => 'Weitere Mitglieder hinzufügen',
                ],
                'invite_others_via_link' => [
                    'label' => 'Andere per Link einladen',
                    'helper_text' => 'Mitglieder dürfen den primären Gruppeneinladungslink kopieren und senden',
                ],
                'admin_approval' => [
                    'label' => 'Neue Mitglieder bestätigen',
                    'helper_text' => 'Administratoren müssen Personen bestätigen, die über einen Einladungslink beitreten',
                ],

            ],
            'messages' => [
            ],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Einladungslinks',
            ],
            'labels' => [
                'description' => 'Jede Person mit einem Konto kann einen dieser Links öffnen und deiner Gruppe entsprechend deiner Zugriffseinstellungen beitreten.',
                'primary_link' => 'Primärer Link',
                'admin_approval_enabled' => 'Mitglieder benötigen die Bestätigung eines Administrators, um dieser Gruppe beizutreten.',
                'admin_approval_disabled' => 'Mitglieder benötigen keine Administrator-Bestätigung, um dieser Gruppe beizutreten.',
                'primary_link_usage_empty' => 'Noch niemand ist beigetreten',
                'primary_link_usage_limited' => ':usages / :limit Nutzungen',
                'primary_link_usage_total' => ':usages Beitritte bisher',
                'group_access' => 'Gruppenzugriff',
                'group_access_requires_approval' => 'Personen, die diese Links öffnen, benötigen vor dem Beitritt die Bestätigung eines Administrators.',
                'group_access_open' => 'Personen, die diese Links öffnen, können sofort beitreten.',
                'join_requests' => 'Beitrittsanfragen',
                'join_requests_helper' => 'Überprüfe, wer den Beitritt zu dieser Gruppe angefragt hat.',
                'additional_links' => 'Zusätzliche Links',
                'additional_links_helper' => 'Erstelle zusätzliche Einladungslinks mit eigener Ablaufzeit und Nutzungslimits.',
                'additional_link_usage_limited' => ':usages / :limit Nutzungen',
                'additional_link_usage_total' => ':usages Nutzungen',
                'additional_link_expires' => 'Läuft :time ab',
                'additional_link_never_expires' => 'Läuft nie ab',
                'additional_links_empty' => 'Noch keine zusätzlichen Links. Erstelle einen für eine begrenzte Kampagne, eine temporäre Einladung oder einen privaten Onboarding-Ablauf.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Gruppenberechtigungen',
                ],
                'send_via_chat' => [
                    'label' => 'Link per Chat senden',
                ],
                'copy_link' => [
                    'label' => 'Link kopieren',
                ],
                'reset_link' => [
                    'label' => 'Link zurücksetzen',
                ],
                'create_new_link' => [
                    'label' => 'Neuen Link erstellen',
                ],
                'load_more' => [
                    'label' => 'Mehr laden',
                ],
            ],
            'messages' => [
                'copied_success' => 'Einladungslink kopiert.',
                'copy_prompt' => 'Diesen Link kopieren',
                'reset_success' => 'Gruppen-Einladungslink zurückgesetzt.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Neuer Einladungslink',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Linkname (optional)',
                        'helper_text' => 'Diesen Namen sehen nur Administratoren.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Gültigkeitsdauer des Links',
                    ],
                    'usage' => [
                        'label' => 'Teilnahmelimit',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 Stunde',
                        '1_day' => '1 Tag',
                        '1_week' => '1 Woche',
                        'never' => 'Unbegrenzt',
                    ],
                    'usage' => [
                        'unlimited' => 'Unbegrenzt',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Die Freigabe richtet sich weiterhin nach den Zugriffseinstellungen der Gruppe. In öffentlichen Gruppen können Personen sofort beitreten; in privaten Gruppen oder Gruppen mit Freigabepflicht wird zuerst eine Beitrittsanfrage erstellt.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Link erstellen',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Einladungslink erstellt.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Einladungslink',
                ],
                'labels' => [
                    'link' => 'Link',
                    'created_by' => 'Link erstellt von',
                    'unknown' => 'Unbekannt',
                    'uses' => 'Nutzungen',
                    'limit' => 'Limit',
                    'unlimited' => 'Unbegrenzt',
                    'expires' => 'Läuft ab',
                    'never' => 'Nie',
                    'keep_current' => 'Beibehalten: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Link bearbeiten',
                    ],
                    'save' => [
                        'label' => 'Änderungen speichern',
                    ],
                    'copy_link' => [
                        'label' => 'Link kopieren',
                    ],
                    'share_link' => [
                        'label' => 'Link teilen',
                    ],
                    'revoke' => [
                        'label' => 'Link widerrufen',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Einladungslink aktualisiert.',
                    'limit_too_low' => 'Wähle ein Limit über der bisherigen Anzahl der Nutzungen (:count).',
                    'copied_success' => 'Einladungslink kopiert.',
                    'copy_prompt' => 'Diesen Link kopieren',
                    'revoke_confirmation' => 'Möchtest du diesen Einladungslink wirklich widerrufen?',
                    'revoked_success' => 'Einladungslink widerrufen.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Einladungslink senden',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Benutzer suchen',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Senden',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Tritt :group über diesen Einladungslink bei: :url',
                    'unavailable_left' => ':member hat die Gruppe verlassen und muss den Einladungslink selbst öffnen, um wieder beizutreten.',
                    'unavailable_removed' => ':member wurde aus dieser Gruppe entfernt und kann keinen Gruppeneinladungslink erhalten.',
                    'unavailable_blocked' => ':member ist aus dieser Gruppe verbannt und kann keinen Gruppeneinladungslink erhalten.',
                    'sent_success' => 'Einladungslink an :count Chats gesendet.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Du wurdest eingeladen, einer Gruppe beizutreten',
                    'group_fallback' => 'Gruppe',
                    'invite_title' => 'Gruppenchat-Einladung',
                    'members_count' => 'Mitglieder :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Abbrechen',
                    ],
                    'continue' => [
                        'label' => 'Weiter',
                    ],
                    'join_group' => [
                        'label' => 'Gruppe beitreten',
                    ],
                    'request_to_join' => [
                        'label' => 'Beitritt anfragen',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Du wurdest eingeladen, dieser Gruppe auf :app beizutreten.',
                    'join_directly' => 'Du kannst dieser Gruppe sofort über diesen Einladungslink beitreten.',
                    'request_required' => 'Administratoren müssen neue Mitglieder bestätigen, bevor sie dieser Gruppe beitreten können.',
                    'request_pending' => 'Deine Beitrittsanfrage wartet auf die Bestätigung eines Administrators.',
                    'request_submitted' => 'Deine Beitrittsanfrage wurde an die Gruppenadministratoren gesendet.',
                    'join_blocked' => 'Du kannst dieser Gruppe mit diesem Einladungslink derzeit nicht beitreten.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Beitrittsanfragen',
                ],
                'labels' => [
                    'description' => 'Überprüfe und bearbeite alle Personen, die über einen Einladungslink den Beitritt zu dieser Gruppe angefragt haben.',
                    'review' => 'Prüfen',
                    'summary' => '{1} Beitrittsanfrage|[2,*] Beitrittsanfragen',
                    'unknown_user' => 'Unbekannter Benutzer',
                    'requested_at' => 'Angefragt: :time',
                    'via_invite_link' => 'über einen Einladungslink',
                    'empty_state' => 'Zurzeit gibt es keine ausstehenden Beitrittsanfragen.',
                    'count' => '{1} :count Beitrittsanfrage|[2,*] :count Beitrittsanfragen',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Zur Gruppe hinzufügen',
                    ],
                    'approve_all' => [
                        'label' => 'Alle Annehmen',
                        'confirmation_message' => 'Möchtest du wirklich alle ausstehenden Beitrittsanfragen annehmen?',
                    ],
                    'dismiss' => [
                        'label' => 'Ablehnen',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Hinweis zu Beitrittsanfragen ausblenden',
                    ],
                    'dismiss_all' => [
                        'label' => 'Alle Ablehnen',
                        'confirmation_message' => 'Möchtest du wirklich alle ausstehenden Beitrittsanfragen ablehnen?',
                    ],
                    'load_more' => [
                        'label' => 'Mehr Laden',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Nicht angenommen: :count. Die Gruppe ist voll oder der Einladungslink ist nicht mehr aktiv.',
                    'invite_inactive' => 'Dieser Einladungslink ist nicht mehr aktiv, daher kann die Anfrage nicht angenommen werden.',
                    'approved_success' => 'Beitrittsanfrage genehmigt.',
                    'approved_all_success' => '{1} :count Beitrittsanfrage genehmigt.|[2,*] :count Beitrittsanfragen genehmigt.',
                    'dismissed_success' => 'Beitrittsanfrage abgelehnt.',
                    'dismissed_all_success' => '{1} :count Beitrittsanfrage abgelehnt.|[2,*] :count Beitrittsanfragen abgelehnt.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Gruppe beitreten',
                ],
                'labels' => [
                    'default_group_name' => 'Gruppe',
                    'members_count' => '{1} :count Mitglied|[2,*] :count Mitglieder',
                    'more_members' => '{1} :count weiteres Mitglied|[2,*] :count weitere Mitglieder',
                    'already_member' => 'Du bist bereits Mitglied dieser Gruppe.',
                    'join_blocked' => 'Du kannst dieser Gruppe mit diesem Einladungslink derzeit nicht beitreten.',
                    'pending_review' => 'Deine Beitrittsanfrage wartet bereits auf die Prüfung durch einen Admin.',
                    'requires_approval' => 'Neue Mitglieder brauchen die Freigabe eines Admins, bevor sie dieser Gruppe beitreten können.',
                    'open_access' => 'Du kannst dieser Gruppe sofort beitreten.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Abbrechen',
                    ],
                    'open_group' => [
                        'label' => 'Gruppe öffnen',
                    ],
                    'request_pending' => [
                        'label' => 'Anfrage ausstehend',
                    ],
                    'request_to_join' => [
                        'label' => 'Beitritt anfragen',
                    ],
                    'join_group' => [
                        'label' => 'Gruppe beitreten',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Dieser Einladungslink ist nicht mehr aktiv.',
                    'join_blocked' => 'Du kannst dieser Gruppe mit diesem Einladungslink derzeit nicht beitreten.',
                    'pending_request' => 'Deine Beitrittsanfrage ist bereits ausstehend.',
                    'request_sent' => 'Deine Beitrittsanfrage wurde an die Admins gesendet.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Ehemalige Mitglieder',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Ehemalige Mitglieder suchen',
                ],
            ],
            'labels' => [
                'no_results' => 'Keine ehemaligen Mitglieder gefunden',
                'reason_left' => 'Gruppe verlassen',
                'reason_removed' => 'Von einem Administrator entfernt',
                'reason_blocked' => 'Von einem Administrator gebannt',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Gesperrte Mitglieder',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Gesperrte Mitglieder suchen',
                ],
            ],
            'labels' => [
                'no_results' => 'Keine gesperrten Mitglieder gefunden',
                'helper' => 'Gesperrte Mitglieder können nicht erneut beitreten, bis die Sperre aufgehoben wird.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Sperre aufheben',
                    'confirmation_message' => 'Möchtest du die Sperre für :member wirklich aufheben?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member kann mit einem Gruppeneinladungslink wieder beitreten.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Gesperrte Mitglieder',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Gesperrte Mitglieder suchen',
                ],
            ],
            'labels' => [
                'no_results' => 'Keine gesperrten Mitglieder gefunden',
                'helper' => 'Gesperrte Mitglieder können nicht erneut beitreten, bis die Sperre aufgehoben wird.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Sperre aufheben',
                    'confirmation_message' => 'Möchtest du die Sperre für :member wirklich aufheben?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member kann mit einem Gruppeneinladungslink wieder beitreten.',
            ],
        ],

    ],

    /**-------------------------
     * Accessible names of controls without visible text
     *------------------------*/
    'accessibility' => [
        'loading' => 'Wird geladen…',
        'unread_count' => 'Anzahl ungelesener Nachrichten',
        'unread_dot' => 'ungelesen',
        'disappearing' => 'selbstlöschende Nachrichten',
        'close' => 'Schließen',
        'back' => 'Zurück',
        'message' => 'Nachricht',
        'chat_options' => 'Chat-Optionen',
        'more_options' => 'Weitere Optionen',
        'new_chat' => 'Neuer Chat',
        'home' => 'Startseite',
        'emoji' => 'Emoji',
        'attach' => 'Anhängen',
        'send' => 'Senden',
        'send_like' => 'Like senden',
        'remove_upload' => ':file entfernen',
        'cancel_reply' => 'Antwort abbrechen',
        'play' => 'Abspielen',
        'pause' => 'Pausieren',
        'mute' => 'Stummschalten',
        'download' => ':file herunterladen',
        'add_media' => 'Fotos und Videos hinzufügen',
        'add_files' => 'Dateien hinzufügen',
        'group_photo' => 'Gruppenbild',
        'delete_photo' => 'Foto löschen',
        'edit_group_name' => 'Gruppennamen bearbeiten',
        'save_group_name' => 'Gruppennamen speichern',
        'edit_description' => 'Beschreibung bearbeiten',
        'save_description' => 'Beschreibung speichern',
        'link_options' => 'Link-Optionen',
        'link_name' => 'Linkname',
        'remove_member' => ':member entfernen',
        'member_actions' => 'Aktionen für :member',
        'search_conversations' => 'Unterhaltungen suchen',
    ],

    'recording' => [
        'delete_question' => 'Diese Aufnahme löschen?',
        'keep' => 'Behalten',
        'voice_message' => 'Sprachnachricht',
        'video_message' => 'Videonachricht',
        'record_voice' => 'Sprachnachricht aufnehmen',
        'record_video' => 'Videonachricht aufnehmen',
        'recorder' => 'Rekorder',
        'starting' => 'Zugriff erlauben, um fortzufahren…',
        'recording' => 'Aufnahme läuft',
        'paused' => 'Pausiert',
        'sending' => 'Wird gesendet…',
        'start' => 'Aufnahme starten',
        'pause' => 'Pause',
        'resume' => 'Fortsetzen',
        'stop' => 'Stopp',
        'retake' => 'Neu aufnehmen',
        'delete' => 'Löschen',
        'send' => 'Senden',
        'preview' => 'Vor dem Senden anhören oder ansehen',
        'live_preview' => 'Kameravorschau',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofon',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofon :number',
        'seek' => 'Spulen',
        'fullscreen' => 'Vollbild',
        'audio_unsupported' => 'Dein Browser kann diese Audiodatei nicht abspielen.',
        'denied' => 'Der Zugriff auf Kamera oder Mikrofon wurde verweigert. Erlaube ihn in den Browsereinstellungen.',
        'no_device' => 'Keine Kamera oder kein Mikrofon verfügbar.',
        'unsupported' => 'Dein Browser unterstützt keine Aufnahmen.',
        'insecure' => 'Aufnahmen benötigen eine sichere Verbindung (HTTPS).',
        'failed' => 'Die Aufnahme konnte nicht gesendet werden. Versuche es erneut.',
        'too_large' => 'Das Video ist größer als :size MB.',
        'too_long' => 'Das Video ist länger als :seconds Sekunden.',
        'unavailable' => 'Dieser Server kann keine Sprach- oder Videonachrichten annehmen.',
    ],

    'drop' => [
        'here' => 'Dateien hier ablegen, um sie anzuhängen',
        'busy' => 'Warte, bis der laufende Upload abgeschlossen ist.',
        'unavailable' => 'Hier können keine Dateien angehängt werden.',
    ],
    'important' => [
        'mark' => 'Als wichtig markieren',
        'unmark' => 'Markierung entfernen',
        'badge' => 'Wichtig',
        'title' => 'Wichtige Nachrichten',
        'empty' => 'Nachrichten, die du als wichtig markierst, erscheinen hier. Nur du siehst sie.',
        'more' => 'Mehr anzeigen',
    ],

    'pins' => [
        'title' => 'Angeheftete Nachricht',
        'pin' => 'Anheften',
        'unpin' => 'Lösen',
        'all' => 'Angeheftete Nachrichten',
        'close' => 'Schließen',
        'unpin_all' => 'Alle lösen',
        'heading' => 'Diese Nachricht anheften?',
        'also_for' => 'Auch für :name anheften',
        'cancel' => 'Abbrechen',
        'you_pinned' => 'Du hast eine Nachricht angeheftet',
        'pinned_by' => ':name hat eine Nachricht angeheftet',
        'line' => 'Nachricht angeheftet',
    ],

    'reactions' => [
        'more' => 'Weitere Reaktionen',
        'title' => 'Reaktionen',
        'quick' => 'Reaktion bei Doppeltippen',
        'change' => 'Ändern',
        'choose' => 'Reaktion für Doppeltippen wählen',
        'off' => 'Aus',
        'close' => 'Schließen',
    ],

    'read_info' => [
        'today' => 'Gelesen: heute um :time',
        'yesterday' => 'Gelesen: gestern um :time',
        'on' => 'Gelesen: :date um :time',
        'read' => 'Gelesen',
        'seen_by' => 'Gesehen von: :count',
    ],

    'search' => [
        'title' => 'Nachrichten durchsuchen',
        'placeholder' => 'Suchen',
        'close' => 'Schließen',
        'older' => 'Älterer Treffer',
        'newer' => 'Neuerer Treffer',
        'counter' => ':current von :total',
        'none' => 'Nichts gefunden',
        'from' => 'Von',
        'members' => 'Mitglieder suchen',
        'anyone' => 'Alle',
        'calendar' => 'Zum Datum',
        'previous_month' => 'Voriger Monat',
        'next_month' => 'Nächster Monat',
        'list' => 'Als Liste anzeigen',
        'more' => 'Mehr laden',
        'all' => 'Alle',
        'media' => 'Medien',
        'files' => 'Dateien',
        'links' => 'Links',
        'music' => 'Musik',
        'voice' => 'Sprache',
        'shared' => 'Geteilte Medien',
        'date' => 'Datum',
        'show_in_chat' => 'Im Chat anzeigen',
        'download' => 'Herunterladen',
        'file_name' => 'Nach Dateinamen suchen',
        'hint' => 'Tippen, um Nachrichten zu durchsuchen',
    ],

    'calendar' => [
        'choose_month' => 'Monat und Jahr wählen',
        'previous_year' => 'Voriges Jahr',
        'next_year' => 'Nächstes Jahr',
        'clear' => 'Datum löschen',
    ],

    'chat_menu' => [
        'no_reply' => 'Keine Antwort nötig',
        'open' => 'Öffnen',
        'read' => 'Als gelesen markieren',
        'unread' => 'Als ungelesen markieren',
        'info' => 'Info',
        'cancel' => 'Abbrechen',
    ],

    'mute' => [
        'mute' => 'Benachrichtigungen stummschalten',
        'unmute' => 'Benachrichtigungen einschalten',
        'muted' => 'Stummgeschaltet',
        'mentions' => 'Erwähnungen von dir werden weiterhin gemeldet.',
        'hour' => 'Für 1 Stunde',
        'hours' => 'Für 8 Stunden',
        'week' => 'Für 1 Woche',
        'forever' => 'Bis ich sie wieder einschalte',
    ],

    'history' => [
        'unread' => 'Ungelesene Nachrichten',
        'first_unread' => 'Erste ungelesene Nachricht',
        'latest' => 'Zu den neuesten Nachrichten',
        'latest_new' => 'Zu den neuesten Nachrichten (:count neu)',
    ],

    'reorder' => [
        'earlier' => ':file nach vorne schieben',
        'later' => ':file nach hinten schieben',
        'moved' => ':file ist jetzt an Position :position von :total',
    ],

    'next_unread' => [
        'pull' => 'Für den nächsten ungelesenen Chat nach oben ziehen',
        'release' => 'Loslassen, um den nächsten Chat zu öffnen',
        'none' => 'Keine weiteren ungelesenen Chats',
    ],

    'mentions' => [
        'label' => 'Mitglied erwähnen',
    ],
];
