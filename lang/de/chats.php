<?php

return [

    /**-------------------------
     * Chats
     *------------------------*/
    'labels' => [
        'draft' => 'Entwurf',
        'heading' => 'Chats',
        'no_conversations_yet' => 'Noch keine Konversationen',
        'no_conversations_found' => 'Keine Konversationen gefunden.',
        'you' => 'Du',
        'attachment' => 'Anhang',
        'now' => 'Jetzt',
        'load_more' => 'Mehr laden',

    ],

    'inputs' => [
        'search' => [
            'label' => 'Konversationen suchen',
            'placeholder' => 'Suchen',
        ],
    ],

    'requests' => [
        'heading' => 'Nachrichtenanfragen',
        'actions' => [
            'open' => [
                'label' => 'Anfragen',
            ],
            'close' => [
                'label' => 'Anfragen schliessen',
            ],
        ],
        'labels' => [
            'description' => 'Prüfe eingehende Anfragen und behalte gesendete Anfragen im Blick.',
            'incoming' => 'Eingehend',
            'outgoing' => 'Gesendet',
            'pending' => 'Ausstehend',
            'no_message' => 'Noch keine Nachricht',
            'empty_state' => 'Du hast aktuell keine aktiven Nachrichtenanfragen.',
            'incoming_empty_state' => 'Du hast aktuell keine eingehenden Nachrichtenanfragen.',
            'outgoing_empty_state' => 'Du hast aktuell keine aktiven gesendeten Nachrichtenanfragen.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Einstellungen durchsuchen',
            'empty' => 'Keine Einstellungen gefunden',
            'clear' => 'Suche löschen',
        ],
        'edit_profile' => 'Profil bearbeiten',
        'appearance' => [
            'heading' => 'Darstellung',
            'system' => 'System',
            'light' => 'Hell',
            'dark' => 'Dunkel',
        ],
        'heading' => 'Einstellungen',
        'actions' => [
            'open' => [
                'label' => 'Einstellungen',
            ],
            'close' => [
                'label' => 'Einstellungen schließen',
            ],
            'back' => [
                'label' => 'Zurück',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Allgemein',
            'profile' => [
                'description' => 'Dein Profil in :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Benachrichtigungen',
                'description' => 'Nachrichten, Gruppen, Vorschauen, Ton',
            ],
            'security_privacy' => [
                'label' => 'Sicherheit & Datenschutz',
                'description' => 'Gruppen, Lesebestätigungen',
            ],
        ],
        'notifications' => [
            'heading' => 'Benachrichtigungen',
            'description' => 'Lege fest, wie :app dich über neue Aktivitäten benachrichtigen soll.',
            'options' => [
                'enabled' => [
                    'label' => 'Benachrichtigungen erlauben',
                    'description' => 'Benachrichtigungen für neue Nachrichten anzeigen.',
                ],
                'messages' => [
                    'label' => 'Nachrichten',
                    'description' => 'Benachrichtigen, wenn neue Direktnachrichten eingehen.',
                ],
                'groups' => [
                    'label' => 'Gruppen',
                    'description' => 'Benachrichtigen, wenn Gruppen neue Aktivitäten haben.',
                ],
                'sound' => [
                    'label' => 'Ton',
                    'description' => 'Bei neuen Benachrichtigungen Ton abspielen und vibrieren.',
                ],
            ],
            'allow_browser' => 'Benachrichtigungen in diesem Browser erlauben',
            'blocked_browser' => 'Benachrichtigungen sind blockiert. Erlaube sie für diese Website in den Browsereinstellungen.',
            'install_to_notify' => 'Füge die App zum Home-Bildschirm hinzu und öffne sie dort, um Benachrichtigungen zu erhalten.',
            'content' => [
                'label' => 'Inhalt der Benachrichtigungen',
                'description' => 'Gilt auch auf dem Sperrbildschirm.',
                'name_text' => 'Name und Nachricht',
                'name' => 'Nur Name',
                'count' => 'Nur Anzahl der Nachrichten',
                'generic' => 'Nur „Neue Nachricht“',
                'hidden' => 'Auf dem Sperrbildschirm ausblenden',
                'hidden_hint' => 'Die Android-App zeigt sie nicht auf dem Sperrbildschirm; ein Handy-Browser zeigt keine.',
                'new_messages' => 'Neue Nachrichten: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Neue Nachricht',
                'private_body' => ':sender hat dir eine Nachricht gesendet',
                'group_body' => ':sender hat eine Nachricht gesendet',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Sicherheit & Datenschutz',
            'description' => 'Lege fest, wie andere mit dir interagieren können.',
            'options' => [
                'groups' => [
                    'label' => 'Gruppen',
                    'description' => 'Lege fest, wer dich zu Gruppen hinzufügen kann.',
                ],
            ],
            'groups' => [
                'heading' => 'Gruppen',
                'options' => [
                    'add_me' => [
                        'label' => 'Anderen erlauben, mich zu Gruppen hinzuzufügen',
                        'description' => 'Wenn dies deaktiviert ist, kann man dich in :app nicht über die Gruppensuche finden oder zu Gruppen hinzufügen.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Fotos',
                'refused' => 'Der Standort konnte nicht aus diesem Foto entfernt werden, daher wurde es nicht gesendet.',
                'options' => [
                    'location' => [
                        'label' => 'Standort aus Fotos entfernen',
                        'description' => 'Ist dies aktiviert, werden Aufnahmeort und Kameradaten vor dem Senden entfernt. Ist es deaktiviert, werden deine Fotos unverändert gesendet, nicht verkleinert und mit dem Aufnahmeort.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Lesebestätigungen',
                'options' => [
                    'share' => [
                        'label' => 'Zeitpunkt des letzten Lesens teilen',
                        'description' => 'Wenn dies deaktiviert ist, wird der Zeitpunkt, zu dem du einen Chat zuletzt gelesen hast, nicht in den Daten an andere Personen in :app mitgesendet. Deine eigenen Ungelesen-Zähler bleiben unverändert.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Neue Gruppe',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Antwort nötig',
        'mark' => 'Antwort anfordern',
        'unmark' => 'Antwortmarkierung entfernen',
        'owed' => 'Wartet auf deine Antwort',
    ],
];
