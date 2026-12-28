<?php

return [
    'labels' => [
        'draft' => 'Bozza',
        'heading' => 'Chat',
        'no_conversations_yet' => 'Non ci sono ancora conversazioni. Inizia una nuova chat quando vuoi.',
        'no_conversations_found' => 'Nessuna conversazione trovata.',
        'you' => 'Tu',
        'attachment' => 'Allegato',
        'now' => 'Ora',
        'load_more' => 'Carica altro',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Cerca conversazioni',
            'placeholder' => 'Cerca',
        ],
    ],

    'requests' => [
        'heading' => 'Richieste di messaggi',
        'actions' => [
            'open' => [
                'label' => 'Richieste',
            ],
            'close' => [
                'label' => 'Chiudi richieste',
            ],
        ],
        'labels' => [
            'description' => 'Controlla le richieste ricevute e segui lo stato di quelle che hai inviato.',
            'incoming' => 'Ricevute',
            'outgoing' => 'Inviate',
            'pending' => 'In sospeso',
            'no_message' => 'Ancora nessun messaggio',
            'empty_state' => 'Non hai richieste di messaggi attive.',
            'incoming_empty_state' => 'Non hai richieste di messaggi in arrivo.',
            'outgoing_empty_state' => 'Non hai richieste inviate in attesa di risposta.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Cerca nelle impostazioni',
            'empty' => 'Nessuna impostazione trovata',
            'clear' => 'Cancella ricerca',
        ],
        'edit_profile' => 'Modifica profilo',
        'appearance' => [
            'heading' => 'Aspetto',
            'system' => 'Sistema',
            'light' => 'Chiaro',
            'dark' => 'Scuro',
        ],
        'heading' => 'Impostazioni',
        'actions' => [
            'open' => [
                'label' => 'Impostazioni',
            ],
            'close' => [
                'label' => 'Chiudi impostazioni',
            ],
            'back' => [
                'label' => 'Indietro',
            ],
        ],
        'labels' => [
            'profile' => 'Profilo',
        ],
        'general' => [
            'heading' => 'Generali',
            'profile' => [
                'description' => 'Il tuo profilo su :app.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Elenco chat',
                'description' => 'Chat senza risposta, archiviazione automatica',
            ],
            'notifications' => [
                'label' => 'Notifiche',
                'description' => 'Messaggi, gruppi, anteprime e suoni',
            ],
            'security_privacy' => [
                'label' => 'Sicurezza e privacy',
                'description' => 'Gruppi e conferme di lettura',
            ],
        ],
        'chat_list' => [
            'heading' => 'Elenco chat',
            'waiting' => [
                'label' => 'Riporta in alto le chat senza risposta',
                'description' => 'Una chat torna in alto quando l’ultimo messaggio non è tuo e non rispondi da questo tempo. I gruppi solo se ti menzionano, citano o chiedono risposta.',
                'off' => 'No',
                '1h' => 'Dopo 1 ora',
                '4h' => 'Dopo 4 ore',
                '24h' => 'Dopo 24 ore',
                '3d' => 'Dopo 3 giorni',
            ],
            'archive' => [
                'label' => 'Archivia le chat inattive',
                'description' => 'Le chat senza nuovi messaggi passano in archivio. Restano quelle non lette o senza risposta, le bozze e quelle con messaggi salvati.',
                'off' => 'No',
                '7d' => 'Dopo 7 giorni',
                '30d' => 'Dopo 30 giorni',
                '3m' => 'Dopo 3 mesi',
                '6m' => 'Dopo 6 mesi',
            ],
        ],
        'notifications' => [
            'heading' => 'Notifiche',
            'description' => 'Scegli come :app ti avvisa delle nuove attività.',
            'options' => [
                'enabled' => [
                    'label' => 'Consenti notifiche',
                    'description' => 'Mostra notifiche per i nuovi messaggi.',
                ],
                'messages' => [
                    'label' => 'Messaggi',
                    'description' => 'Avvisami quando ricevo nuovi messaggi diretti.',
                ],
                'groups' => [
                    'label' => 'Gruppi',
                    'description' => 'Avvisami quando ci sono novità nei gruppi.',
                ],
                'sound' => [
                    'label' => 'Suono',
                    'description' => 'Riproduci un suono e attiva la vibrazione per le nuove notifiche.',
                ],
            ],
            'allow_browser' => 'Consenti le notifiche in questo browser',
            'blocked_browser' => 'Le notifiche sono bloccate. Consentile per questo sito nelle impostazioni del browser.',
            'install_to_notify' => 'Per ricevere le notifiche, aggiungi l’app alla schermata Home e aprila da lì.',
            'content' => [
                'label' => 'Cosa mostrano le notifiche',
                'description' => 'Vale anche sulla schermata di blocco.',
                'name_text' => 'Nome e messaggio',
                'name' => 'Solo il nome',
                'count' => 'Solo il numero di messaggi',
                'generic' => 'Solo «Nuovo messaggio»',
                'hidden' => 'Nascondi sulla schermata di blocco',
                'hidden_hint' => 'L’app Android non le mostra sulla schermata di blocco; il browser del telefono non ne mostra.',
                'new_messages' => 'Nuovi messaggi: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nuovo messaggio',
                'private_body' => ':sender ti ha inviato un messaggio',
                'group_body' => ':sender ha inviato un messaggio',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Sicurezza e privacy',
            'description' => 'Regola le impostazioni della privacy per decidere come gli altri utenti possono interagire con te.',
            'options' => [
                'groups' => [
                    'label' => 'Gruppi',
                    'description' => 'Scegli chi può aggiungerti ai gruppi.',
                ],
            ],
            'groups' => [
                'heading' => 'Gruppi',
                'options' => [
                    'add_me' => [
                        'label' => 'Consenti agli altri di aggiungermi ai gruppi',
                        'description' => 'Se disattivi questa opzione, gli altri non potranno trovarti quando cercano persone da aggiungere a un gruppo né aggiungerti ai gruppi su :app.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Conferme di lettura',
                'options' => [
                    'share' => [
                        'label' => 'Condividi l’orario della mia ultima lettura',
                        'description' => 'Se disattivi questa opzione, :app non comunicherà agli altri quando hai letto una chat per l’ultima volta. Il conteggio dei tuoi messaggi non letti non cambierà.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Indicatore di scrittura',
                'options' => [
                    'share' => [
                        'label' => 'Mostra quando scrivo',
                        'description' => 'Se disattivato, gli altri non vedono che stai scrivendo, registrando o caricando. Tu continui a vederlo quando lo fanno loro.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Nuovo gruppo',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Serve risposta',
        'mark' => 'Chiedi una risposta',
        'unmark' => 'Rimuovi richiesta di risposta',
        'owed' => 'Aspetta la tua risposta',
    ],

    'waiting' => [
        'marker' => 'In attesa di una tua risposta',
    ],
];
