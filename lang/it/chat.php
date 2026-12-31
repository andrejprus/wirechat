<?php

return [

    'labels' => [
        'tampered' => 'Impossibile mostrare questo messaggio: non ha superato il controllo di sicurezza.',
        'self_read_only' => 'Messaggi salvati è un archivio: inoltra qui i messaggi da conservare.',
        'writing_unavailable' => 'In questa vista non si può ancora scrivere.',
        'only_admins_can_send' => 'Solo gli amministratori possono inviare messaggi',
        'video_unsupported' => 'Il tuo browser non supporta i video HTML5.',
        'validation_error' => 'Errore di convalida: :error',
        'upload_failed' => 'Impossibile caricare il file.',
        'this_app' => 'questa app',
        'edited' => 'modificato',
        'message_actions' => 'Azioni sul messaggio',
        'you_replied_to_yourself' => 'Hai risposto a un tuo messaggio',
        'participant_replied_to_you' => ':sender ti ha risposto',
        'participant_replied_to_themself' => ':sender ha risposto a un proprio messaggio',
        'participant_replied_other_participant' => ':sender ha risposto a :receiver',
        'you' => 'Tu',
        'user' => 'Utente',
        'replying_to' => 'In risposta a :participant',
        'replying_to_yourself' => 'In risposta a un tuo messaggio',
        'attachment' => 'Allegato',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Messaggio',
            'placeholder' => 'Messaggio',
        ],
        'media' => [
            'label' => 'Contenuti multimediali',
            'placeholder' => 'Contenuti multimediali',
        ],
        'files' => [
            'label' => 'File',
            'placeholder' => 'File',
        ],
    ],

    'message_groups' => [
        'today' => 'Oggi',
        'yesterday' => 'Ieri',
    ],

    'date_formats' => [
        'date' => 'd/m/Y',
        'date_time' => 'd/m/Y H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Categorie',
        'emojiUnsupportedMessage' => 'Il tuo browser non supporta le emoji a colori.',
        'favoritesLabel' => 'Preferiti',
        'loadingMessage' => 'Caricamento…',
        'networkErrorMessage' => 'Impossibile caricare le emoji.',
        'regionLabel' => 'Selettore di emoji',
        'searchDescription' => 'Quando compaiono i risultati, usa le frecce su e giù per spostarti e premi Invio per scegliere.',
        'searchLabel' => 'Cerca',
        'searchResultsLabel' => 'Risultati della ricerca',
        'skinToneDescription' => 'Con il menu aperto, usa le frecce su e giù per spostarti e premi Invio per scegliere.',
        'skinToneLabel' => 'Scegli una tonalità della pelle (attuale: {skinTone})',
        'skinTonesLabel' => 'Tonalità della pelle',
        'skinTones' => [
            'Predefinita',
            'Chiara',
            'Medio-chiara',
            'Media',
            'Medio-scura',
            'Scura',
        ],
        'categories' => [
            'custom' => 'Personalizzate',
            'smileys-emotion' => 'Faccine ed emoticon',
            'people-body' => 'Persone e corpo',
            'animals-nature' => 'Animali e natura',
            'food-drink' => 'Cibi e bevande',
            'travel-places' => 'Viaggi e luoghi',
            'activities' => 'Attività',
            'objects' => 'Oggetti',
            'symbols' => 'Simboli',
            'flags' => 'Bandiere',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Copia',
            'success_message' => 'Messaggio copiato',
            'prompt' => 'Copia messaggio',
        ],
        'download_attachment' => [
            'label' => 'Scarica',
        ],
        'edit_message' => [
            'label' => 'Modifica',
            'heading' => 'Modifica messaggio',
            'save' => 'Salva',
            'cancel' => 'Annulla',
        ],
        'react' => [
            'label' => 'Reagisci con :emoji',
        ],
        'open_group_info' => [
            'label' => 'Info sul gruppo',
        ],
        'open_chat_info' => [
            'label' => 'Info sulla chat',
        ],
        'close_chat' => [
            'label' => 'Chiudi chat',
        ],
        'clear_chat' => [
            'label' => 'Cancella cronologia della chat',
            'confirmation_message' => 'Vuoi cancellare la cronologia della chat? Verrà cancellata solo per te. Gli altri partecipanti continueranno a vedere i messaggi.',
        ],
        'delete_chat' => [
            'label' => 'Elimina chat',
            'confirmation_message' => 'Vuoi eliminare questa chat? Verrà eliminata solo per te. Gli altri partecipanti continueranno a vederla.',
        ],
        'delete_for_everyone' => [
            'label' => 'Elimina per tutti',
            'confirmation_message' => 'Vuoi continuare?',
        ],
        'delete_for_me' => [
            'label' => 'Elimina per me',
            'confirmation_message' => 'Vuoi continuare?',
        ],
        'delete_message' => [
            'label' => 'Elimina',
            'heading' => 'Eliminare il messaggio?',
            'heading_many' => 'Eliminare i messaggi selezionati?',
            'also_for' => 'Elimina anche per :name',
            'cancel' => 'Annulla',
            'confirm' => 'Elimina',
            'deleted_quote' => 'Messaggio eliminato',
        ],
        'forward' => [
            'label' => 'Inoltra',
            'select' => 'Seleziona',
            'from' => 'Inoltrato da',
            'heading' => 'Inoltra messaggi (:count)',
            'search' => 'Cerca chat e persone',
            'saved' => 'Messaggi salvati',
            'hide_name' => 'Nascondi il nome del mittente',
            'hide_captions' => 'Nascondi le didascalie',
            'comment' => 'Aggiungi un commento',
            'send' => 'Invia',
            'sent' => 'Inoltrato. Chat: :count',
            'file_failed' => 'Non inoltrato: questo server non è riuscito a elaborare uno dei file.',
            'cancel' => 'Annulla',
            'selected' => 'Selezionati:',
        ],
        'quote' => [
            'label' => 'Cita',
            'heading' => 'Seleziona la parte da citare',
            'confirm' => 'Cita selezione',
            'cancel' => 'Annulla',
            'jump' => 'Mostra il messaggio citato',
        ],
        'reply' => [
            'label' => 'Rispondi',
        ],
        'exit_group' => [
            'label' => 'Abbandona gruppo',
            'confirmation_message' => 'Vuoi abbandonare questo gruppo?',
        ],
        'upload_file' => [
            'label' => 'File',
        ],
        'upload_media' => [
            'label' => 'Foto e video',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Non puoi abbandonare una chat privata o una chat con te stesso.',
        'owner_cannot_exit_conversation' => 'Il proprietario non può abbandonare la conversazione.',
        'rate_limit' => 'Troppi tentativi. Attendi prima di riprovare.',
        'conversation_not_found' => 'Conversazione non trovata.',
        'conversation_id_required' => 'È necessario l’ID della conversazione.',
        'invalid_conversation_input' => 'I dati della conversazione non sono validi.',
        'replies_unavailable' => 'Non è possibile inviare messaggi in questa conversazione.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'L’allegato resterà nascosto finché non accetterai la richiesta.',
            'heading' => 'Richiesta di messaggio',
            'description' => 'Apri la conversazione e accetta la richiesta per poter rispondere.',
            'outgoing_notice' => 'Questa richiesta di messaggio è ancora in sospeso. Il destinatario può leggere la conversazione prima di partecipare.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Accetta',
            ],
            'dismiss' => [
                'label' => 'Rifiuta',
            ],
        ],
        'messages' => [
            'accepted' => 'Richiesta di messaggio accettata.',
            'dismissed' => 'Richiesta di messaggio rifiutata.',
            'accept_required' => 'Accetta questa richiesta prima di inviare messaggi.',
            'unavailable' => 'Al momento non puoi inviare una richiesta di messaggio a questa persona.',
            'pending_limit' => 'Limite di messaggi prima che la richiesta venga accettata: :limit. Messaggi rimasti: :remaining.',
            'some_not_sent' => 'Destinatari non raggiunti: :count. Al momento non è possibile inviare loro una richiesta di messaggio.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Info sulla chat',
        ],
        'actions' => [
            'message' => ['label' => 'Messaggio'],
            'search' => ['label' => 'Cerca'],
            'more' => ['label' => 'Altro'],
            'delete_chat' => [
                'label' => 'Elimina chat',
                'confirmation_message' => 'Vuoi eliminare questa chat? Verrà eliminata solo per te. Gli altri partecipanti continueranno a vederla.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Sono consentite solo le chat private e le chat con te stesso.',
        ],
    ],

    'group' => [
        'verified' => 'Gruppo verificato',
        'announcement' => 'Annuncio',
        'invite_message' => [
            'labels' => [
                'type' => 'Invito alla chat di gruppo',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Vedi gruppo',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Info sul gruppo',
            ],
            'labels' => [
                'members' => 'Membri',
                'add_description' => 'Aggiungi una descrizione del gruppo',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Nome del gruppo',
                    'placeholder' => 'Inserisci un nome',
                ],
                'description' => [
                    'label' => 'Descrizione',
                    'placeholder' => 'Facoltativa',
                ],
                'photo' => [
                    'label' => 'Foto',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Vuoi eliminare la foto?',
                ],
                'delete_group' => [
                    'label' => 'Elimina gruppo',
                    'confirmation_message' => 'Vuoi eliminare questo gruppo?',
                    'helper_text' => 'Per eliminare il gruppo devi prima rimuovere tutti i membri.',
                ],
                'add_members' => [
                    'label' => 'Aggiungi membri',
                ],
                'group_permissions' => [
                    'label' => 'Autorizzazioni del gruppo',
                ],
                'invite_via_link' => [
                    'label' => 'Invita con il link del gruppo',
                ],
                'exit_group' => [
                    'label' => 'Abbandona gruppo',
                    'confirmation_message' => 'Vuoi abbandonare questo gruppo?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Non hai l’autorizzazione per modificare questo gruppo.',
                'invalid_conversation_type_error' => 'Sono consentite solo le chat di gruppo.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Membri',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cerca',
                    'placeholder' => 'Cerca membri',
                ],
            ],
            'labels' => [
                'members' => 'Membri',
                'owner' => 'Proprietario',
                'admin' => 'Amministratore',
                'no_members_found' => 'Nessun membro trovato',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Scrivi a te stesso',
                ],
                'send_message_to_member' => [
                    'label' => 'Scrivi a :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Revoca ruolo di amministratore',
                    'confirmation_message' => 'Vuoi revocare il ruolo di amministratore a :member?',
                ],
                'make_admin' => [
                    'label' => 'Nomina amministratore',
                    'confirmation_message' => 'Vuoi nominare :member amministratore?',
                ],
                'remove_from_group' => [
                    'label' => 'Rimuovi',
                    'confirmation_message' => 'Vuoi rimuovere :member da questo gruppo?',
                ],
                'block_member' => [
                    'label' => 'Blocca membro',
                    'confirmation_message' => 'Vuoi bloccare :member in questo gruppo?',
                ],
                'ban_member' => [
                    'label' => 'Blocca membro',
                    'confirmation_message' => 'Vuoi bloccare :member in questo gruppo?',
                ],
                'past_members' => [
                    'label' => 'Ex membri',
                ],
                'blocked_members' => [
                    'label' => 'Membri bloccati',
                ],
                'banned_members' => [
                    'label' => 'Membri bloccati',
                ],
                'load_more' => [
                    'label' => 'Carica altro',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Sono consentite solo le chat di gruppo.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Aggiungi membri',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cerca',
                    'placeholder' => 'Cerca',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Salva',
                ],
                'invite_via_link' => [
                    'label' => 'Invita al gruppo tramite link',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Sono consentite solo le chat di gruppo.',
                'members_limit_error' => 'Numero massimo di membri: :count',
                'member_already_exists' => 'Fa già parte del gruppo',
                'member_blocked' => 'Bloccato in questo gruppo',
                'group_add_privacy_denied' => 'Le impostazioni di privacy di :member non consentono di aggiungere questa persona ai gruppi.',
                'group_add_contacts_only' => 'Non puoi aggiungere :member perché non avete ancora una chat.',
                'group_add_contacts_only_invite' => 'Non puoi aggiungere :member perché non avete ancora una chat. Invia a questa persona il link di invito al gruppo.',
                'contacts_only_hint' => 'Puoi aggiungere solo le persone con cui hai già una chat.',
                'contacts_only_hint_invite' => 'Puoi aggiungere solo le persone con cui hai già una chat. Le altre possono unirsi tramite il link di invito.',
                'contacts_only_hint_after_create' => 'Puoi aggiungere solo le persone con cui hai già una chat. Crea il gruppo e poi condividi il link di invito con le altre.',
                'contacts_only_label' => 'Non è ancora tra le tue chat',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Autorizzazioni',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cerca',
                    'placeholder' => 'Cerca',
                ],
            ],
            'labels' => [
                'members_can' => 'I membri possono',
                'admins_can' => 'Gli amministratori possono',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Modificare le informazioni del gruppo',
                    'helper_text' => 'Sono inclusi il nome, l’icona e la descrizione.',
                ],
                'send_messages' => [
                    'label' => 'Inviare messaggi',
                ],
                'add_other_members' => [
                    'label' => 'Aggiungere altri membri',
                ],
                'invite_others_via_link' => [
                    'label' => 'Invitare altre persone tramite link',
                    'helper_text' => 'Consenti ai membri di copiare e inviare il link di invito principale del gruppo.',
                ],
                'admin_approval' => [
                    'label' => 'Approvare i nuovi membri',
                    'helper_text' => 'Richiedi l’approvazione degli amministratori per chi si unisce tramite un link di invito.',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Link di invito',
            ],
            'labels' => [
                'description' => 'Chiunque abbia un account potrà aprire uno di questi link e unirsi al gruppo in base alle impostazioni di accesso.',
                'primary_link' => 'Link principale',
                'admin_approval_enabled' => 'Per unirsi a questo gruppo è necessaria l’approvazione di un amministratore.',
                'admin_approval_disabled' => 'Per unirsi a questo gruppo non è necessaria l’approvazione di un amministratore.',
                'primary_link_usage_empty' => 'Nessuno si è ancora unito al gruppo',
                'primary_link_usage_limited' => 'Utilizzi: :usages / :limit',
                'primary_link_usage_total' => 'Ingressi finora: :usages',
                'group_access' => 'Accesso al gruppo',
                'group_access_requires_approval' => 'Chi apre questi link deve ottenere l’approvazione di un amministratore per unirsi al gruppo.',
                'group_access_open' => 'Chi apre questi link può unirsi subito al gruppo.',
                'join_requests' => 'Richieste di accesso',
                'join_requests_helper' => 'Controlla chi ha chiesto di unirsi al gruppo.',
                'additional_links' => 'Link aggiuntivi',
                'additional_links_helper' => 'Crea altri link di invito, ciascuno con una scadenza e un limite di utilizzo propri.',
                'additional_link_usage_limited' => 'Utilizzi: :usages / :limit',
                'additional_link_usage_total' => 'Utilizzi: :usages',
                'additional_link_expires' => 'Scade :time',
                'additional_link_never_expires' => 'Non scade mai',
                'additional_links_empty' => 'Non ci sono ancora altri link. Creane uno per una campagna a tempo, un invito temporaneo o per accogliere nuovi membri in privato.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Autorizzazioni del gruppo',
                ],
                'send_via_chat' => [
                    'label' => 'Invia link in chat',
                ],
                'copy_link' => [
                    'label' => 'Copia link',
                ],
                'reset_link' => [
                    'label' => 'Reimposta link',
                ],
                'create_new_link' => [
                    'label' => 'Crea nuovo link',
                ],
                'load_more' => [
                    'label' => 'Carica altro',
                ],
            ],
            'messages' => [
                'copied_success' => 'Link di invito copiato.',
                'copy_prompt' => 'Copia questo link',
                'reset_success' => 'Link di invito al gruppo reimpostato.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nuovo link di invito',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Nome del link (facoltativo)',
                        'helper_text' => 'Solo gli amministratori possono vedere questo nome.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Validità del link',
                    ],
                    'usage' => [
                        'label' => 'Limite di ingressi',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 ora',
                        '1_day' => '1 giorno',
                        '1_week' => '1 settimana',
                        'never' => 'Mai',
                    ],
                    'usage' => [
                        'unlimited' => 'Illimitato',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Valgono sempre le impostazioni di accesso del gruppo. Nei gruppi pubblici si entra subito. Nei gruppi privati o con approvazione viene inviata una richiesta di accesso.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Crea link',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Link di invito creato.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Link di invito',
                ],
                'labels' => [
                    'link' => 'Link',
                    'created_by' => 'Link creato da',
                    'unknown' => 'Sconosciuto',
                    'uses' => 'Utilizzi',
                    'limit' => 'Limite',
                    'unlimited' => 'Illimitato',
                    'expires' => 'Scadenza',
                    'never' => 'Mai',
                    'keep_current' => 'Mantieni: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Modifica link',
                    ],
                    'save' => [
                        'label' => 'Salva modifiche',
                    ],
                    'copy_link' => [
                        'label' => 'Copia link',
                    ],
                    'share_link' => [
                        'label' => 'Condividi link',
                    ],
                    'revoke' => [
                        'label' => 'Revoca link',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Link di invito aggiornato.',
                    'limit_too_low' => 'Scegli un limite superiore agli utilizzi fatti finora (:count).',
                    'copied_success' => 'Link di invito copiato.',
                    'copy_prompt' => 'Copia questo link',
                    'revoke_confirmation' => 'Vuoi revocare questo link di invito?',
                    'revoked_success' => 'Link di invito revocato.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Invia link di invito',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Cerca utenti',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Invia',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Unisciti a :group con questo link di invito: :url',
                    'unavailable_left' => ':member ha lasciato il gruppo e deve aprire personalmente il link di invito per rientrare.',
                    'unavailable_removed' => 'Non puoi inviare il link di invito a :member dopo la rimozione dal gruppo.',
                    'unavailable_blocked' => 'Non puoi inviare il link di invito a :member perché questa persona è bloccata nel gruppo.',
                    'sent_success' => 'Link di invito inviato a :count chat.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Hai ricevuto un invito a un gruppo',
                    'group_fallback' => 'Gruppo',
                    'invite_title' => 'Invito alla chat di gruppo',
                    'members_count' => 'Membri: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Annulla',
                    ],
                    'continue' => [
                        'label' => 'Continua',
                    ],
                    'join_group' => [
                        'label' => 'Unisciti al gruppo',
                    ],
                    'request_to_join' => [
                        'label' => 'Richiedi accesso',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Hai ricevuto un invito a unirti a questo gruppo su :app.',
                    'join_directly' => 'Puoi unirti subito al gruppo tramite questo link di invito.',
                    'request_required' => 'Gli amministratori devono approvare i nuovi membri prima che entrino nel gruppo.',
                    'request_pending' => 'La tua richiesta di accesso è in attesa di approvazione da parte degli amministratori.',
                    'request_submitted' => 'La tua richiesta di accesso è stata inviata agli amministratori del gruppo.',
                    'join_blocked' => 'Al momento non puoi unirti al gruppo con questo link di invito.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Richieste di accesso',
                ],
                'labels' => [
                    'description' => 'Esamina e gestisci le richieste di accesso al gruppo ricevute tramite un link di invito.',
                    'review' => 'Esamina',
                    'summary' => 'richiesta di accesso|richieste di accesso',
                    'unknown_user' => 'Utente sconosciuto',
                    'requested_at' => 'Richiesta inviata :time',
                    'via_invite_link' => 'tramite link di invito',
                    'empty_state' => 'Non ci sono richieste di accesso in sospeso.',
                    'count' => ':count richiesta di accesso|:count richieste di accesso',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Aggiungi al gruppo',
                    ],
                    'approve_all' => [
                        'label' => 'Accetta tutte',
                        'confirmation_message' => 'Vuoi accettare tutte le richieste di accesso in sospeso?',
                    ],
                    'dismiss' => [
                        'label' => 'Rifiuta',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Chiudi l’avviso delle richieste di accesso',
                    ],
                    'dismiss_all' => [
                        'label' => 'Rifiuta tutte',
                        'confirmation_message' => 'Vuoi rifiutare tutte le richieste di accesso in sospeso?',
                    ],
                    'load_more' => [
                        'label' => 'Carica altro',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Richieste non approvate: :count. Il gruppo è al completo o il link di invito non è più attivo.',
                    'invite_inactive' => 'Il link di invito non è più attivo, quindi non è possibile approvare la richiesta.',
                    'approved_success' => 'Richiesta di accesso approvata.',
                    'approved_all_success' => ':count richiesta di accesso approvata.|:count richieste di accesso approvate.',
                    'dismissed_success' => 'Richiesta di accesso rifiutata.',
                    'dismissed_all_success' => ':count richiesta di accesso rifiutata.|:count richieste di accesso rifiutate.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Unisciti al gruppo',
                ],
                'labels' => [
                    'default_group_name' => 'Gruppo',
                    'members_count' => ':count membro|:count membri',
                    'more_members' => ':count altro membro|:count altri membri',
                    'already_member' => 'Fai già parte di questo gruppo.',
                    'join_blocked' => 'Al momento non puoi unirti al gruppo con questo invito.',
                    'pending_review' => 'La tua richiesta di accesso è già in attesa di verifica da parte degli amministratori.',
                    'requires_approval' => 'I nuovi membri devono ottenere l’approvazione di un amministratore per entrare nel gruppo.',
                    'open_access' => 'Puoi unirti subito al gruppo.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Annulla',
                    ],
                    'open_group' => [
                        'label' => 'Apri gruppo',
                    ],
                    'request_pending' => [
                        'label' => 'Richiesta in sospeso',
                    ],
                    'request_to_join' => [
                        'label' => 'Richiedi accesso',
                    ],
                    'join_group' => [
                        'label' => 'Unisciti al gruppo',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Questo link di invito non è più attivo.',
                    'join_blocked' => 'Al momento non puoi unirti al gruppo con questo invito.',
                    'pending_request' => 'La tua richiesta di accesso è già in sospeso.',
                    'request_sent' => 'La tua richiesta di accesso è stata inviata agli amministratori.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Ex membri',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Cerca ex membri',
                ],
            ],
            'labels' => [
                'no_results' => 'Nessun ex membro trovato',
                'reason_left' => 'Ha lasciato il gruppo',
                'reason_removed' => 'Rimosso da un amministratore',
                'reason_blocked' => 'Bloccato da un amministratore',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Membri bloccati',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Cerca membri bloccati',
                ],
            ],
            'labels' => [
                'no_results' => 'Nessun membro bloccato trovato',
                'helper' => 'I membri bloccati non possono rientrare nel gruppo finché non vengono sbloccati.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Sblocca',
                    'confirmation_message' => 'Vuoi sbloccare :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member può rientrare nel gruppo tramite un link di invito.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Membri bloccati',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Cerca membri bloccati',
                ],
            ],
            'labels' => [
                'no_results' => 'Nessun membro bloccato trovato',
                'helper' => 'I membri bloccati non possono rientrare nel gruppo finché non vengono sbloccati.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Sblocca',
                    'confirmation_message' => 'Vuoi sbloccare :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member può rientrare nel gruppo tramite un link di invito.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'Caricamento…',
        'unread_count' => 'Numero di messaggi non letti',
        'unread_dot' => 'Ci sono messaggi non letti',
        'disappearing' => 'Messaggi effimeri',
        'close' => 'Chiudi',
        'back' => 'Indietro',
        'message' => 'Messaggio',
        'chat_options' => 'Opzioni della chat',
        'more_options' => 'Altre opzioni',
        'new_chat' => 'Nuova chat',
        'home' => 'Pagina iniziale',
        'emoji' => 'Scegli emoji',
        'attach' => 'Allega',
        'send' => 'Invia',
        'send_like' => 'Invia un «Mi piace»',
        'remove_upload' => 'Rimuovi :file',
        'cancel_reply' => 'Annulla risposta',
        'play' => 'Riproduci',
        'pause' => 'Metti in pausa',
        'mute' => 'Disattiva audio',
        'download' => 'Scarica :file',
        'add_media' => 'Aggiungi foto e video',
        'add_files' => 'Aggiungi file',
        'group_photo' => 'Foto del gruppo',
        'delete_photo' => 'Elimina foto',
        'edit_group_name' => 'Modifica nome del gruppo',
        'save_group_name' => 'Salva nome del gruppo',
        'edit_description' => 'Modifica descrizione',
        'save_description' => 'Salva descrizione',
        'link_options' => 'Opzioni del link',
        'link_name' => 'Nome del link',
        'remove_member' => 'Rimuovi :member',
        'member_actions' => 'Azioni per :member',
        'search_conversations' => 'Cerca conversazioni',
    ],

    'recording' => [
        'delete_question' => 'Eliminare questa registrazione?',
        'keep' => 'Mantieni',
        'voice_message' => 'Messaggio vocale',
        'video_message' => 'Videomessaggio',
        'record_voice' => 'Registra un messaggio vocale',
        'record_video' => 'Registra un videomessaggio',
        'recorder' => 'Registratore',
        'starting' => 'Consenti l’accesso per continuare…',
        'recording' => 'Registrazione in corso',
        'paused' => 'In pausa',
        'sending' => 'Invio…',
        'start' => 'Avvia registrazione',
        'pause' => 'Pausa',
        'resume' => 'Riprendi',
        'stop' => 'Ferma',
        'retake' => 'Registra di nuovo',
        'delete' => 'Elimina',
        'send' => 'Invia',
        'preview' => 'Ascolta o guarda prima di inviare',
        'live_preview' => 'Anteprima della fotocamera',
        'camera_label' => 'Fotocamera',
        'microphone_label' => 'Microfono',
        'camera' => 'Fotocamera :number',
        'microphone' => 'Microfono :number',
        'seek' => 'Scorri',
        'fullscreen' => 'Schermo intero',
        'audio_unsupported' => 'Il browser non può riprodurre questo audio.',
        'denied' => 'L’accesso a fotocamera o microfono è stato negato. Consentilo nelle impostazioni del browser.',
        'no_device' => 'Nessuna fotocamera o microfono disponibile.',
        'unsupported' => 'Il browser non supporta la registrazione.',
        'insecure' => 'La registrazione richiede una connessione sicura (HTTPS).',
        'failed' => 'Impossibile inviare la registrazione. Riprova.',
        'too_large' => 'Il video supera i :size MB.',
        'too_long' => 'Il video dura più di :seconds secondi.',
        'unavailable' => 'Questo server non può ricevere messaggi vocali o video.',
    ],

    'drop' => [
        'here' => 'Rilascia qui i file per allegarli',
        'busy' => 'Attendi la fine del caricamento in corso.',
        'unavailable' => 'Qui non puoi allegare file.',
    ],
    'important' => [
        'mark' => 'Segna come importante',
        'unmark' => 'Rimuovi contrassegno',
        'badge' => 'Importante',
        'title' => 'Messaggi importanti',
        'empty' => 'Qui compaiono i messaggi che segni come importanti. Solo tu puoi vederli.',
        'more' => 'Mostra altri',
    ],

    'pins' => [
        'title' => 'Messaggio fissato',
        'pin' => 'Fissa',
        'unpin' => 'Rimuovi',
        'all' => 'Messaggi fissati',
        'close' => 'Chiudi',
        'unpin_all' => 'Rimuovi tutti',
        'heading' => 'Fissare questo messaggio?',
        'also_for' => 'Fissa anche per :name',
        'cancel' => 'Annulla',
        'you_pinned' => 'Hai fissato un messaggio',
        'pinned_by' => ':name ha fissato un messaggio',
        'line' => 'Messaggio fissato',
    ],

    'reactions' => [
        'more' => 'Altre reazioni',
        'title' => 'Reazioni',
        'quick' => 'Reazione con doppio tocco',
        'change' => 'Cambia',
        'choose' => 'Scegli la reazione con doppio tocco',
        'off' => 'Disattivata',
        'close' => 'Chiudi',
    ],

    'read_info' => [
        'today' => 'Letto: oggi alle :time',
        'yesterday' => 'Letto: ieri alle :time',
        'on' => 'Letto: :date alle :time',
        'read' => 'Letto',
        'seen_by' => 'Visto da: :count',
    ],

    'search' => [
        'title' => 'Cerca messaggi',
        'placeholder' => 'Cerca',
        'close' => 'Chiudi',
        'older' => 'Risultato precedente',
        'newer' => 'Risultato successivo',
        'counter' => ':current di :total',
        'none' => 'Nessun risultato',
        'from' => 'Da',
        'members' => 'Cerca membri',
        'anyone' => 'Tutti',
        'calendar' => 'Vai alla data',
        'previous_month' => 'Mese precedente',
        'next_month' => 'Mese successivo',
        'list' => 'Mostra come elenco',
        'more' => 'Carica altri',
        'all' => 'Tutto',
        'media' => 'Media',
        'files' => 'File',
        'links' => 'Link',
        'music' => 'Musica',
        'voice' => 'Vocali',
        'shared' => 'Media condivisi',
        'date' => 'Data',
        'show_in_chat' => 'Mostra nella chat',
        'download' => 'Scarica',
        'file_name' => 'Cerca per nome file',
        'hint' => 'Scrivi per cercare nei messaggi',
    ],

    'calendar' => [
        'choose_month' => 'Scegli mese e anno',
        'previous_year' => 'Anno precedente',
        'next_year' => 'Anno successivo',
        'clear' => 'Cancella data',
    ],

    'chat_menu' => [
        'no_reply' => 'Non serve rispondere',
        'open' => 'Apri',
        'read' => 'Segna come letto',
        'unread' => 'Segna come non letto',
        'info' => 'Info',
        'cancel' => 'Annulla',
    ],

    'mute' => [
        'mute' => 'Disattiva notifiche',
        'unmute' => 'Riattiva notifiche',
        'muted' => 'Silenziata',
        'mentions' => 'Le menzioni che ti riguardano avvisano comunque.',
        'hour' => 'Per 1 ora',
        'hours' => 'Per 8 ore',
        'week' => 'Per 1 settimana',
        'forever' => 'Finché non le riattivo',
    ],

    'history' => [
        'unread' => 'Messaggi non letti',
        'first_unread' => 'Primo messaggio non letto',
        'latest' => 'Vai ai messaggi più recenti',
        'latest_new' => 'Vai ai messaggi più recenti (nuovi: :count)',
    ],

    'reorder' => [
        'earlier' => 'Sposta :file prima',
        'later' => 'Sposta :file dopo',
        'moved' => ':file spostato in posizione :position di :total',
    ],

    'next_unread' => [
        'pull' => 'Trascina in alto per la prossima chat non letta',
        'release' => 'Rilascia per aprire la prossima chat',
        'none' => 'Nessun\'altra chat non letta',
    ],

    'mentions' => [
        'label' => 'Menziona un membro',
    ],
];
