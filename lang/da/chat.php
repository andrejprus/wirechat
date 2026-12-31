<?php

return [

    'labels' => [
        'tampered' => 'Denne besked kan ikke vises: den bestod ikke sikkerhedstjekket.',
        'self_read_only' => 'Gemte beskeder er til opbevaring: videresend beskeder hertil for at beholde dem.',
        'writing_unavailable' => 'Du kan endnu ikke skrive i denne visning.',
        'only_admins_can_send' => 'Kun administratorer kan sende beskeder',
        'video_unsupported' => 'Din browser understøtter ikke HTML5-video.',
        'validation_error' => 'Valideringsfejl: :error',
        'upload_failed' => 'Filen kunne ikke uploades.',
        'this_app' => 'denne app',
        'edited' => 'redigeret',
        'message_actions' => 'Muligheder for beskeden',
        'you_replied_to_yourself' => 'Du svarede på din egen besked',
        'participant_replied_to_you' => ':sender svarede dig',
        'participant_replied_to_themself' => ':sender svarede på sin egen besked',
        'participant_replied_other_participant' => ':sender svarede :receiver',
        'you' => 'Du',
        'user' => 'Bruger',
        'replying_to' => 'Svar til :participant',
        'replying_to_yourself' => 'Svar på din egen besked',
        'attachment' => 'Vedhæftet fil',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Besked',
            'placeholder' => 'Skriv en besked',
        ],
        'media' => [
            'label' => 'Medier',
            'placeholder' => 'Medier',
        ],
        'files' => [
            'label' => 'Filer',
            'placeholder' => 'Filer',
        ],
    ],

    'message_groups' => [
        'today' => 'I dag',
        'yesterday' => 'I går',
    ],

    'date_formats' => [
        'date' => 'd.m.Y',
        'date_time' => 'd.m.Y H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Kategorier',
        'emojiUnsupportedMessage' => 'Din browser understøtter ikke emojis i farver.',
        'favoritesLabel' => 'Favoritter',
        'loadingMessage' => 'Indlæser…',
        'networkErrorMessage' => 'Emojis kunne ikke indlæses.',
        'regionLabel' => 'Emojivælger',
        'searchDescription' => 'Når søgeresultaterne vises, kan du gå op og ned med piletasterne og vælge med Enter.',
        'searchLabel' => 'Søg',
        'searchResultsLabel' => 'Søgeresultater',
        'skinToneDescription' => 'Når menuen er åben, kan du gå op og ned med piletasterne og vælge med Enter.',
        'skinToneLabel' => 'Vælg hudfarve (nuværende: {skinTone})',
        'skinTonesLabel' => 'Hudfarver',
        'skinTones' => [
            'Standard',
            'Lys',
            'Mellemlys',
            'Mellem',
            'Mellemmørk',
            'Mørk',
        ],
        'categories' => [
            'custom' => 'Brugerdefinerede',
            'smileys-emotion' => 'Smileyer og humørikoner',
            'people-body' => 'Mennesker og krop',
            'animals-nature' => 'Dyr og natur',
            'food-drink' => 'Mad og drikke',
            'travel-places' => 'Rejser og steder',
            'activities' => 'Aktiviteter',
            'objects' => 'Genstande',
            'symbols' => 'Symboler',
            'flags' => 'Flag',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Kopiér',
            'success_message' => 'Besked kopieret',
            'prompt' => 'Kopiér besked',
        ],
        'download_attachment' => [
            'label' => 'Hent',
        ],
        'edit_message' => [
            'label' => 'Rediger',
            'heading' => 'Rediger besked',
            'save' => 'Gem',
            'cancel' => 'Annuller',
        ],
        'react' => [
            'label' => 'Reager med :emoji',
        ],
        'open_group_info' => [
            'label' => 'Gruppeinfo',
        ],
        'open_chat_info' => [
            'label' => 'Chatinfo',
        ],
        'close_chat' => [
            'label' => 'Luk chat',
        ],
        'clear_chat' => [
            'label' => 'Ryd chathistorik',
            'confirmation_message' => 'Vil du rydde chathistorikken? Den ryddes kun for dig. De andre deltagere kan stadig se beskederne.',
        ],
        'delete_chat' => [
            'label' => 'Slet chat',
            'confirmation_message' => 'Vil du slette denne chat? Den slettes kun for dig. De andre deltagere kan stadig se den.',
        ],
        'delete_for_everyone' => [
            'label' => 'Slet for alle',
            'confirmation_message' => 'Er du sikker?',
        ],
        'delete_for_me' => [
            'label' => 'Slet for mig',
            'confirmation_message' => 'Er du sikker?',
        ],
        'delete_message' => [
            'label' => 'Slet',
            'heading' => 'Slet beskeden?',
            'heading_many' => 'Slet de valgte beskeder?',
            'also_for' => 'Slet også for :name',
            'cancel' => 'Annuller',
            'confirm' => 'Slet',
            'deleted_quote' => 'Beskeden er slettet',
        ],
        'forward' => [
            'label' => 'Videresend',
            'select' => 'Vælg',
            'from' => 'Videresendt fra',
            'heading' => 'Videresend beskeder (:count)',
            'search' => 'Søg i chats og personer',
            'saved' => 'Gemte beskeder',
            'hide_name' => 'Skjul afsenderens navn',
            'hide_captions' => 'Skjul billedtekster',
            'comment' => 'Tilføj en kommentar',
            'send' => 'Send',
            'sent' => 'Videresendt. Chats: :count',
            'file_failed' => 'Ikke videresendt: denne server kunne ikke behandle en af filerne.',
            'cancel' => 'Annuller',
            'selected' => 'Valgt:',
        ],
        'quote' => [
            'label' => 'Citer',
            'heading' => 'Markér den del, du vil citere',
            'confirm' => 'Citer det markerede',
            'cancel' => 'Annuller',
            'jump' => 'Vis den citerede besked',
        ],
        'reply' => [
            'label' => 'Svar',
        ],
        'exit_group' => [
            'label' => 'Forlad gruppe',
            'confirmation_message' => 'Vil du forlade denne gruppe?',
        ],
        'upload_file' => [
            'label' => 'Fil',
        ],
        'upload_media' => [
            'label' => 'Billeder og videoer',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Du kan ikke forlade en privat chat eller en chat med dig selv.',
        'owner_cannot_exit_conversation' => 'Ejeren kan ikke forlade samtalen.',
        'rate_limit' => 'For mange forsøg. Vent lidt, og prøv igen.',
        'conversation_not_found' => 'Samtalen blev ikke fundet.',
        'conversation_id_required' => 'Et samtale-id er påkrævet.',
        'invalid_conversation_input' => 'Oplysningerne om samtalen er ugyldige.',
        'replies_unavailable' => 'Du kan ikke sende beskeder i denne samtale.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Den vedhæftede fil er skjult, indtil du accepterer anmodningen.',
            'heading' => 'Beskedanmodning',
            'description' => 'Åbn samtalen, og accepter anmodningen for at kunne svare.',
            'outgoing_notice' => 'Denne beskedanmodning afventer stadig svar. Modtageren kan læse samtalen, før vedkommende deltager.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Accepter',
            ],
            'dismiss' => [
                'label' => 'Afvis',
            ],
        ],
        'messages' => [
            'accepted' => 'Beskedanmodningen er accepteret.',
            'dismissed' => 'Beskedanmodningen er afvist.',
            'accept_required' => 'Accepter beskedanmodningen, før du sender beskeder.',
            'unavailable' => 'Du kan ikke sende en beskedanmodning til denne person lige nu.',
            'pending_limit' => 'Beskedgrænse, indtil anmodningen er accepteret: :limit. Beskeder tilbage: :remaining.',
            'some_not_sent' => 'Antal modtagere, der ikke fik beskeden: :count. Det er ikke muligt at sende en beskedanmodning lige nu.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Chatinfo',
        ],
        'actions' => [
            'message' => ['label' => 'Besked'],
            'search' => ['label' => 'Søg'],
            'more' => ['label' => 'Mere'],
            'delete_chat' => [
                'label' => 'Slet chat',
                'confirmation_message' => 'Vil du slette denne chat? Den slettes kun for dig. De andre deltagere kan stadig se den.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Kun private chats og chats med dig selv er tilladt.',
        ],
    ],

    'group' => [
        'verified' => 'Verificeret gruppe',
        'announcement' => 'Meddelelse',
        'invite_message' => [
            'labels' => [
                'type' => 'Invitation til gruppechat',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Vis gruppe',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Gruppeinfo',
            ],
            'labels' => [
                'members' => 'Medlemmer',
                'add_description' => 'Tilføj en gruppebeskrivelse',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Gruppenavn',
                    'placeholder' => 'Indtast et navn',
                ],
                'description' => [
                    'label' => 'Beskrivelse',
                    'placeholder' => 'Valgfrit',
                ],
                'photo' => [
                    'label' => 'Billede',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Vil du slette billedet?',
                ],
                'delete_group' => [
                    'label' => 'Slet gruppe',
                    'confirmation_message' => 'Vil du slette denne gruppe?',
                    'helper_text' => 'Fjern alle medlemmer, før du sletter gruppen.',
                ],
                'add_members' => [
                    'label' => 'Tilføj medlemmer',
                ],
                'group_permissions' => [
                    'label' => 'Gruppetilladelser',
                ],
                'invite_via_link' => [
                    'label' => 'Inviter via gruppelink',
                ],
                'exit_group' => [
                    'label' => 'Forlad gruppe',
                    'confirmation_message' => 'Vil du forlade denne gruppe?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Du har ikke tilladelse til at redigere denne gruppe.',
                'invalid_conversation_type_error' => 'Kun gruppechats er tilladt.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Medlemmer',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Søg',
                    'placeholder' => 'Søg efter medlemmer',
                ],
            ],
            'labels' => [
                'members' => 'Medlemmer',
                'owner' => 'Ejer',
                'admin' => 'Administrator',
                'no_members_found' => 'Ingen medlemmer fundet',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Send en besked til dig selv',
                ],
                'send_message_to_member' => [
                    'label' => 'Send en besked til :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Fjern som administrator',
                    'confirmation_message' => 'Vil du fjerne :member som administrator?',
                ],
                'make_admin' => [
                    'label' => 'Gør til administrator',
                    'confirmation_message' => 'Vil du gøre :member til administrator?',
                ],
                'remove_from_group' => [
                    'label' => 'Fjern',
                    'confirmation_message' => 'Vil du fjerne :member fra denne gruppe?',
                ],
                'block_member' => [
                    'label' => 'Udeluk medlem',
                    'confirmation_message' => 'Vil du udelukke :member fra denne gruppe?',
                ],
                'ban_member' => [
                    'label' => 'Udeluk medlem',
                    'confirmation_message' => 'Vil du udelukke :member fra denne gruppe?',
                ],
                'past_members' => [
                    'label' => 'Tidligere medlemmer',
                ],
                'blocked_members' => [
                    'label' => 'Udelukkede medlemmer',
                ],
                'banned_members' => [
                    'label' => 'Udelukkede medlemmer',
                ],
                'load_more' => [
                    'label' => 'Indlæs flere',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Kun gruppechats er tilladt.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Tilføj medlemmer',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Søg',
                    'placeholder' => 'Søg',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Gem',
                ],
                'invite_via_link' => [
                    'label' => 'Inviter til gruppen via link',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Kun gruppechats er tilladt.',
                'members_limit_error' => 'Maksimalt antal medlemmer: :count',
                'member_already_exists' => 'Allerede medlem af gruppen',
                'member_blocked' => 'Udelukket fra denne gruppe',
                'group_add_privacy_denied' => ':member tillader ikke, at andre føjer vedkommende til grupper.',
                'group_add_contacts_only' => 'Du kan ikke tilføje :member, da I endnu ikke har en chat sammen.',
                'group_add_contacts_only_invite' => 'Du kan ikke tilføje :member, da I endnu ikke har en chat sammen. Send gruppens invitationslink i stedet.',
                'contacts_only_hint' => 'Du kan kun tilføje personer, du allerede chatter med.',
                'contacts_only_hint_invite' => 'Du kan kun tilføje personer, du allerede chatter med. Andre kan blive medlemmer via invitationslinket.',
                'contacts_only_hint_after_create' => 'Du kan kun tilføje personer, du allerede chatter med. Opret gruppen, og del derefter invitationslinket med andre.',
                'contacts_only_label' => 'Ikke i dine chats endnu',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Tilladelser',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Søg',
                    'placeholder' => 'Søg',
                ],
            ],
            'labels' => [
                'members_can' => 'Medlemmer kan',
                'admins_can' => 'Administratorer kan',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Redigere gruppeinfo',
                    'helper_text' => 'Det omfatter navn, ikon og beskrivelse.',
                ],
                'send_messages' => [
                    'label' => 'Sende beskeder',
                ],
                'add_other_members' => [
                    'label' => 'Tilføje andre medlemmer',
                ],
                'invite_others_via_link' => [
                    'label' => 'Invitere andre via link',
                    'helper_text' => 'Lad medlemmer kopiere og sende gruppens primære invitationslink.',
                ],
                'admin_approval' => [
                    'label' => 'Godkende nye medlemmer',
                    'helper_text' => 'Kræv, at en administrator godkender personer, der tilmelder sig via et invitationslink.',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Invitationslinks',
            ],
            'labels' => [
                'description' => 'Alle med en konto kan åbne et af disse links. Dine adgangsindstillinger afgør, hvordan de bliver medlem af gruppen.',
                'primary_link' => 'Primært link',
                'admin_approval_enabled' => 'Nye medlemmer af denne gruppe skal godkendes af en administrator.',
                'admin_approval_disabled' => 'Nye medlemmer af denne gruppe behøver ikke godkendelse fra en administrator.',
                'primary_link_usage_empty' => 'Ingen er blevet medlem endnu',
                'primary_link_usage_limited' => 'Brugt: :usages / :limit',
                'primary_link_usage_total' => 'Nye medlemmer indtil nu: :usages',
                'group_access' => 'Adgang til gruppen',
                'group_access_requires_approval' => 'Personer, der åbner disse links, skal godkendes af en administrator, før de kan blive medlemmer.',
                'group_access_open' => 'Personer, der åbner disse links, kan blive medlemmer med det samme.',
                'join_requests' => 'Medlemsanmodninger',
                'join_requests_helper' => 'Se, hvem der har bedt om at blive medlem af gruppen.',
                'additional_links' => 'Ekstra links',
                'additional_links_helper' => 'Opret flere invitationslinks med hver sin udløbsdato og grænse for, hvor mange gange linket kan bruges.',
                'additional_link_usage_limited' => 'Brugt: :usages / :limit',
                'additional_link_usage_total' => 'Antal gange brugt: :usages',
                'additional_link_expires' => 'Udløber :time',
                'additional_link_never_expires' => 'Udløber aldrig',
                'additional_links_empty' => 'Der er ingen ekstra links endnu. Opret et til en tidsbegrænset kampagne, en midlertidig invitation eller til at invitere nye medlemmer privat.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Gruppetilladelser',
                ],
                'send_via_chat' => [
                    'label' => 'Send link via chat',
                ],
                'copy_link' => [
                    'label' => 'Kopiér link',
                ],
                'reset_link' => [
                    'label' => 'Nulstil link',
                ],
                'create_new_link' => [
                    'label' => 'Opret nyt link',
                ],
                'load_more' => [
                    'label' => 'Indlæs flere',
                ],
            ],
            'messages' => [
                'copied_success' => 'Invitationslinket er kopieret.',
                'copy_prompt' => 'Kopiér dette link',
                'reset_success' => 'Gruppens invitationslink er nulstillet.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nyt invitationslink',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Navn på link (valgfrit)',
                        'helper_text' => 'Kun administratorer kan se dette navn.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Linkets gyldighed',
                    ],
                    'usage' => [
                        'label' => 'Maks. antal nye medlemmer',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 time',
                        '1_day' => '1 dag',
                        '1_week' => '1 uge',
                        'never' => 'Aldrig',
                    ],
                    'usage' => [
                        'unlimited' => 'Ubegrænset',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Gruppens adgangsindstillinger gælder stadig. I offentlige grupper kan man blive medlem med det samme. I private grupper og grupper, der kræver godkendelse, sendes en medlemsanmodning.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Opret link',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Invitationslinket er oprettet.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Invitationslink',
                ],
                'labels' => [
                    'link' => 'Link',
                    'created_by' => 'Link oprettet af',
                    'unknown' => 'Ukendt',
                    'uses' => 'Antal gange brugt',
                    'limit' => 'Grænse',
                    'unlimited' => 'Ubegrænset',
                    'expires' => 'Udløber',
                    'never' => 'Aldrig',
                    'keep_current' => 'Behold nuværende: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Redigér link',
                    ],
                    'save' => [
                        'label' => 'Gem ændringer',
                    ],
                    'copy_link' => [
                        'label' => 'Kopiér link',
                    ],
                    'share_link' => [
                        'label' => 'Del link',
                    ],
                    'revoke' => [
                        'label' => 'Tilbagekald link',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Invitationslinket er opdateret.',
                    'limit_too_low' => 'Vælg en grænse, der er højere end antallet af anvendelser indtil nu (:count).',
                    'copied_success' => 'Invitationslinket er kopieret.',
                    'copy_prompt' => 'Kopiér dette link',
                    'revoke_confirmation' => 'Vil du tilbagekalde dette invitationslink?',
                    'revoked_success' => 'Invitationslinket er tilbagekaldt.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Send invitationslink',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Søg efter brugere',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Send',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Bliv medlem af :group via dette invitationslink: :url',
                    'unavailable_left' => ':member har forladt gruppen og skal selv åbne invitationslinket for at blive medlem igen.',
                    'unavailable_removed' => ':member er fjernet fra gruppen og kan ikke modtage et invitationslink.',
                    'unavailable_blocked' => ':member er udelukket fra gruppen og kan ikke modtage et invitationslink.',
                    'sent_success' => 'Antal chats, der har fået invitationslinket: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Du er inviteret til en gruppe',
                    'group_fallback' => 'Gruppe',
                    'invite_title' => 'Invitation til gruppechat',
                    'members_count' => 'Medlemmer: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Annuller',
                    ],
                    'continue' => [
                        'label' => 'Fortsæt',
                    ],
                    'join_group' => [
                        'label' => 'Bliv medlem',
                    ],
                    'request_to_join' => [
                        'label' => 'Anmod om medlemskab',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Du er inviteret til at blive medlem af denne gruppe i :app.',
                    'join_directly' => 'Med dette invitationslink kan du blive medlem af gruppen med det samme.',
                    'request_required' => 'Administratorerne skal godkende nye medlemmer, før de kan blive en del af gruppen.',
                    'request_pending' => 'Din medlemsanmodning afventer godkendelse fra en administrator.',
                    'request_submitted' => 'Din medlemsanmodning er sendt til gruppens administratorer.',
                    'join_blocked' => 'Du kan ikke blive medlem af gruppen via dette invitationslink lige nu.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Medlemsanmodninger',
                ],
                'labels' => [
                    'description' => 'Gennemgå og håndter medlemsanmodninger, der er kommet via et invitationslink.',
                    'review' => 'Gennemgå',
                    'summary' => 'medlemsanmodning|medlemsanmodninger',
                    'unknown_user' => 'Ukendt bruger',
                    'requested_at' => 'Anmodning sendt :time',
                    'via_invite_link' => 'via invitationslink',
                    'empty_state' => 'Der er ingen afventende medlemsanmodninger.',
                    'count' => ':count medlemsanmodning|:count medlemsanmodninger',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Føj til gruppen',
                    ],
                    'approve_all' => [
                        'label' => 'Accepter alle',
                        'confirmation_message' => 'Vil du acceptere alle afventende medlemsanmodninger?',
                    ],
                    'dismiss' => [
                        'label' => 'Afvis',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Luk meddelelsen om medlemsanmodninger',
                    ],
                    'dismiss_all' => [
                        'label' => 'Afvis alle',
                        'confirmation_message' => 'Vil du afvise alle afventende medlemsanmodninger?',
                    ],
                    'load_more' => [
                        'label' => 'Indlæs flere',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Ikke godkendt: :count. Gruppen er fuld, eller invitationslinket er ikke længere aktivt.',
                    'invite_inactive' => 'Invitationslinket er ikke længere aktivt, så anmodningen kan ikke godkendes.',
                    'approved_success' => 'Medlemsanmodningen er godkendt.',
                    'approved_all_success' => ':count medlemsanmodning godkendt.|:count medlemsanmodninger godkendt.',
                    'dismissed_success' => 'Medlemsanmodningen er afvist.',
                    'dismissed_all_success' => ':count medlemsanmodning afvist.|:count medlemsanmodninger afvist.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Bliv medlem',
                ],
                'labels' => [
                    'default_group_name' => 'Gruppe',
                    'members_count' => ':count medlem|:count medlemmer',
                    'more_members' => 'Yderligere :count medlem|Yderligere :count medlemmer',
                    'already_member' => 'Du er allerede medlem af denne gruppe.',
                    'join_blocked' => 'Du kan ikke blive medlem af gruppen med denne invitation lige nu.',
                    'pending_review' => 'Din medlemsanmodning venter allerede på at blive gennemgået af en administrator.',
                    'requires_approval' => 'Nye medlemmer skal godkendes af en administrator, før de kan blive en del af gruppen.',
                    'open_access' => 'Du kan blive medlem af gruppen med det samme.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Annuller',
                    ],
                    'open_group' => [
                        'label' => 'Åbn gruppe',
                    ],
                    'request_pending' => [
                        'label' => 'Afventer svar',
                    ],
                    'request_to_join' => [
                        'label' => 'Anmod om medlemskab',
                    ],
                    'join_group' => [
                        'label' => 'Bliv medlem',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Dette invitationslink er ikke længere aktivt.',
                    'join_blocked' => 'Du kan ikke blive medlem af gruppen med denne invitation lige nu.',
                    'pending_request' => 'Din medlemsanmodning afventer allerede svar.',
                    'request_sent' => 'Din medlemsanmodning er sendt til administratorerne.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Tidligere medlemmer',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Søg efter tidligere medlemmer',
                ],
            ],
            'labels' => [
                'no_results' => 'Ingen tidligere medlemmer fundet',
                'reason_left' => 'Forlod gruppen',
                'reason_removed' => 'Fjernet af en administrator',
                'reason_blocked' => 'Udelukket af en administrator',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Udelukkede medlemmer',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Søg efter udelukkede medlemmer',
                ],
            ],
            'labels' => [
                'no_results' => 'Ingen udelukkede medlemmer fundet',
                'helper' => 'Udelukkede medlemmer kan først komme med i gruppen igen, når udelukkelsen ophæves.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Ophæv udelukkelse',
                    'confirmation_message' => 'Vil du ophæve udelukkelsen af :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member kan igen blive medlem af gruppen via et invitationslink.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Udelukkede medlemmer',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Søg efter udelukkede medlemmer',
                ],
            ],
            'labels' => [
                'no_results' => 'Ingen udelukkede medlemmer fundet',
                'helper' => 'Udelukkede medlemmer kan først komme med i gruppen igen, når udelukkelsen ophæves.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Ophæv udelukkelse',
                    'confirmation_message' => 'Vil du ophæve udelukkelsen af :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member kan igen blive medlem af gruppen via et invitationslink.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'Indlæser…',
        'unread_count' => 'Antal ulæste beskeder',
        'unread_dot' => 'Ulæste beskeder',
        'disappearing' => 'Forsvindende beskeder',
        'close' => 'Luk',
        'back' => 'Tilbage',
        'message' => 'Besked',
        'chat_options' => 'Chatindstillinger',
        'more_options' => 'Flere muligheder',
        'new_chat' => 'Ny chat',
        'home' => 'Startside',
        'emoji' => 'Vælg emoji',
        'attach' => 'Vedhæft',
        'send' => 'Send',
        'send_like' => 'Send et like',
        'remove_upload' => 'Fjern :file',
        'cancel_reply' => 'Annuller svar',
        'play' => 'Afspil',
        'pause' => 'Pause',
        'mute' => 'Slå lyden fra',
        'download' => 'Hent :file',
        'add_media' => 'Tilføj billeder og videoer',
        'add_files' => 'Tilføj filer',
        'group_photo' => 'Gruppebillede',
        'delete_photo' => 'Slet billede',
        'edit_group_name' => 'Rediger gruppenavn',
        'save_group_name' => 'Gem gruppenavn',
        'edit_description' => 'Rediger beskrivelse',
        'save_description' => 'Gem beskrivelse',
        'link_options' => 'Linkindstillinger',
        'link_name' => 'Navn på link',
        'remove_member' => 'Fjern :member',
        'member_actions' => 'Handlinger for :member',
        'search_conversations' => 'Søg i samtaler',
    ],

    'recording' => [
        'delete_question' => 'Slet denne optagelse?',
        'keep' => 'Behold',
        'voice_message' => 'Talebesked',
        'video_message' => 'Videobesked',
        'record_voice' => 'Optag en talebesked',
        'record_video' => 'Optag en videobesked',
        'recorder' => 'Optager',
        'starting' => 'Giv adgang for at fortsætte…',
        'recording' => 'Optager',
        'paused' => 'Sat på pause',
        'sending' => 'Sender…',
        'start' => 'Start optagelse',
        'pause' => 'Pause',
        'resume' => 'Fortsæt',
        'stop' => 'Stop',
        'retake' => 'Optag igen',
        'delete' => 'Slet',
        'send' => 'Send',
        'preview' => 'Lyt eller se før afsendelse',
        'live_preview' => 'Kameravisning',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofon',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofon :number',
        'seek' => 'Spol',
        'fullscreen' => 'Fuld skærm',
        'audio_unsupported' => 'Din browser kan ikke afspille denne lyd.',
        'denied' => 'Adgang til kamera eller mikrofon blev afvist. Tillad det i browserens indstillinger.',
        'no_device' => 'Intet kamera eller ingen mikrofon er tilgængelig.',
        'unsupported' => 'Din browser understøtter ikke optagelse.',
        'insecure' => 'Optagelse kræver en sikker forbindelse (HTTPS).',
        'failed' => 'Optagelsen kunne ikke sendes. Prøv igen.',
        'too_large' => 'Videoen er større end :size MB.',
        'too_long' => 'Videoen er længere end :seconds sekunder.',
        'unavailable' => 'Denne server kan ikke modtage tale- eller videobeskeder.',
    ],

    'drop' => [
        'here' => 'Slip filer her for at vedhæfte dem',
        'busy' => 'Vent, til den aktuelle upload er færdig.',
        'unavailable' => 'Du kan ikke vedhæfte filer her.',
    ],
    'important' => [
        'mark' => 'Markér som vigtig',
        'unmark' => 'Fjern markering',
        'badge' => 'Vigtig',
        'title' => 'Vigtige beskeder',
        'empty' => 'Beskeder, du markerer som vigtige, vises her. Kun du kan se dem.',
        'more' => 'Vis flere',
    ],

    'pins' => [
        'title' => 'Fastgjort besked',
        'pin' => 'Fastgør',
        'unpin' => 'Frigør',
        'all' => 'Fastgjorte beskeder',
        'close' => 'Luk',
        'unpin_all' => 'Frigør alle',
        'heading' => 'Fastgør denne besked?',
        'also_for' => 'Fastgør også for :name',
        'cancel' => 'Annuller',
        'you_pinned' => 'Du fastgjorde en besked',
        'pinned_by' => ':name fastgjorde en besked',
        'line' => 'Fastgjorde en besked',
    ],

    'reactions' => [
        'more' => 'Flere reaktioner',
        'title' => 'Reaktioner',
        'quick' => 'Reaktion ved dobbelttryk',
        'change' => 'Skift',
        'choose' => 'Vælg din reaktion ved dobbelttryk',
        'off' => 'Fra',
        'close' => 'Luk',
    ],

    'read_info' => [
        'today' => 'Læst: i dag kl. :time',
        'yesterday' => 'Læst: i går kl. :time',
        'on' => 'Læst: :date kl. :time',
        'read' => 'Læst',
        'seen_by' => 'Set af: :count',
    ],

    'search' => [
        'title' => 'Søg i beskeder',
        'placeholder' => 'Søg',
        'close' => 'Luk',
        'older' => 'Ældre resultat',
        'newer' => 'Nyere resultat',
        'counter' => ':current af :total',
        'none' => 'Intet fundet',
        'from' => 'Fra',
        'members' => 'Søg efter medlemmer',
        'anyone' => 'Alle',
        'calendar' => 'Gå til dato',
        'previous_month' => 'Forrige måned',
        'next_month' => 'Næste måned',
        'list' => 'Vis som liste',
        'more' => 'Indlæs flere',
        'all' => 'Alle',
        'media' => 'Medier',
        'files' => 'Filer',
        'links' => 'Links',
        'music' => 'Musik',
        'voice' => 'Tale',
        'shared' => 'Delte medier',
        'date' => 'Dato',
        'show_in_chat' => 'Vis i chatten',
        'download' => 'Hent',
        'file_name' => 'Søg på filnavn',
        'hint' => 'Skriv for at søge i dine beskeder',
    ],

    'calendar' => [
        'choose_month' => 'Vælg måned og år',
        'previous_year' => 'Forrige år',
        'next_year' => 'Næste år',
        'clear' => 'Ryd dato',
    ],

    'chat_menu' => [
        'no_reply' => 'Intet svar nødvendigt',
        'open' => 'Åbn',
        'read' => 'Markér som læst',
        'unread' => 'Markér som ulæst',
        'info' => 'Info',
        'cancel' => 'Annuller',
    ],

    'mute' => [
        'mute' => 'Slå notifikationer fra',
        'unmute' => 'Slå notifikationer til',
        'muted' => 'Notifikationer er slået fra',
        'mentions' => 'Omtaler af dig giver stadig besked.',
        'hour' => 'I 1 time',
        'hours' => 'I 8 timer',
        'week' => 'I 1 uge',
        'forever' => 'Indtil jeg slår dem til',
    ],

    'history' => [
        'unread' => 'Ulæste beskeder',
        'first_unread' => 'Første ulæste besked',
        'latest' => 'Gå til de nyeste beskeder',
        'latest_new' => 'Gå til de nyeste beskeder (:count nye)',
    ],

    'reorder' => [
        'earlier' => 'Flyt :file tidligere',
        'later' => 'Flyt :file senere',
        'moved' => ':file er flyttet til plads :position af :total',
    ],

    'next_unread' => [
        'pull' => 'Træk op for næste ulæste chat',
        'release' => 'Slip for at åbne næste chat',
        'none' => 'Ingen andre ulæste chats',
    ],

    'mentions' => [
        'label' => 'Nævn et medlem',
    ],
];
