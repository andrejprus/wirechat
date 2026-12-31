<?php

return [

    'labels' => [
        'tampered' => 'Det här meddelandet kan inte visas: det klarade inte säkerhetskontrollen.',
        'self_read_only' => 'Sparade meddelanden är en förvaring: vidarebefordra meddelanden hit för att behålla dem.',
        'writing_unavailable' => 'Det går ännu inte att skriva i den här vyn.',
        'only_admins_can_send' => 'Bara administratörer kan skicka meddelanden',
        'video_unsupported' => 'Din webbläsare har inte stöd för HTML5-video.',
        'validation_error' => 'Valideringsfel: :error',
        'upload_failed' => 'Det gick inte att ladda upp filen.',
        'this_app' => 'den här appen',
        'edited' => 'redigerat',
        'message_actions' => 'Meddelandealternativ',
        'you_replied_to_yourself' => 'Du svarade på ditt eget meddelande',
        'participant_replied_to_you' => ':sender svarade dig',
        'participant_replied_to_themself' => ':sender svarade på sitt eget meddelande',
        'participant_replied_other_participant' => ':sender svarade :receiver',
        'you' => 'Du',
        'user' => 'Användare',
        'replying_to' => 'Svar till :participant',
        'replying_to_yourself' => 'Svar på ditt eget meddelande',
        'attachment' => 'Bilaga',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Meddelande',
            'placeholder' => 'Meddelande',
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
        'date' => 'Y-m-d',
        'date_time' => 'Y-m-d H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Kategorier',
        'emojiUnsupportedMessage' => 'Din webbläsare har inte stöd för emojier i färg.',
        'favoritesLabel' => 'Favoriter',
        'loadingMessage' => 'Läser in…',
        'networkErrorMessage' => 'Det gick inte att läsa in emojierna.',
        'regionLabel' => 'Emojiväljare',
        'searchDescription' => 'När sökresultaten visas kan du bläddra med uppåt- och nedåtpilarna och välja med Enter.',
        'searchLabel' => 'Sök',
        'searchResultsLabel' => 'Sökresultat',
        'skinToneDescription' => 'När menyn är öppen kan du bläddra med uppåt- och nedåtpilarna och välja med Enter.',
        'skinToneLabel' => 'Välj hudton (nuvarande: {skinTone})',
        'skinTonesLabel' => 'Hudtoner',
        'skinTones' => [
            'Standard',
            'Ljus',
            'Mellanljus',
            'Mellan',
            'Mellanmörk',
            'Mörk',
        ],
        'categories' => [
            'custom' => 'Anpassade',
            'smileys-emotion' => 'Smileys och känslor',
            'people-body' => 'Människor och kropp',
            'animals-nature' => 'Djur och natur',
            'food-drink' => 'Mat och dryck',
            'travel-places' => 'Resor och platser',
            'activities' => 'Aktiviteter',
            'objects' => 'Föremål',
            'symbols' => 'Symboler',
            'flags' => 'Flaggor',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Kopiera',
            'success_message' => 'Meddelandet har kopierats',
            'prompt' => 'Kopiera meddelande',
        ],
        'download_attachment' => [
            'label' => 'Ladda ned',
        ],
        'edit_message' => [
            'label' => 'Redigera',
            'heading' => 'Redigera meddelande',
            'save' => 'Spara',
            'cancel' => 'Avbryt',
        ],
        'react' => [
            'label' => 'Reagera med :emoji',
        ],
        'open_group_info' => [
            'label' => 'Gruppinfo',
        ],
        'open_chat_info' => [
            'label' => 'Chattinfo',
        ],
        'close_chat' => [
            'label' => 'Stäng chatten',
        ],
        'clear_chat' => [
            'label' => 'Rensa chatthistorik',
            'confirmation_message' => 'Vill du rensa chatthistoriken? Den rensas bara för dig. Övriga deltagare ser fortfarande meddelandena.',
        ],
        'delete_chat' => [
            'label' => 'Ta bort chatten',
            'confirmation_message' => 'Vill du ta bort den här chatten? Den tas bara bort för dig. Övriga deltagare ser den fortfarande.',
        ],
        'delete_for_everyone' => [
            'label' => 'Ta bort för alla',
            'confirmation_message' => 'Är du säker?',
        ],
        'delete_for_me' => [
            'label' => 'Ta bort för mig',
            'confirmation_message' => 'Är du säker?',
        ],
        'delete_message' => [
            'label' => 'Radera',
            'heading' => 'Radera meddelandet?',
            'heading_many' => 'Ta bort de markerade meddelandena?',
            'also_for' => 'Radera även för :name',
            'cancel' => 'Avbryt',
            'confirm' => 'Radera',
            'deleted_quote' => 'Meddelandet har raderats',
        ],
        'forward' => [
            'label' => 'Vidarebefordra',
            'select' => 'Markera',
            'from' => 'Vidarebefordrat från',
            'heading' => 'Vidarebefordra meddelanden (:count)',
            'search' => 'Sök chattar och personer',
            'saved' => 'Sparade meddelanden',
            'hide_name' => 'Dölj avsändarens namn',
            'hide_captions' => 'Dölj bildtexter',
            'comment' => 'Lägg till en kommentar',
            'send' => 'Skicka',
            'sent' => 'Vidarebefordrat. Chattar: :count',
            'file_failed' => 'Inte vidarebefordrat: den här servern kunde inte bearbeta en av filerna.',
            'cancel' => 'Avbryt',
            'selected' => 'Markerade:',
        ],
        'quote' => [
            'label' => 'Citera',
            'heading' => 'Markera delen du vill citera',
            'confirm' => 'Citera markeringen',
            'cancel' => 'Avbryt',
            'jump' => 'Visa det citerade meddelandet',
        ],
        'reply' => [
            'label' => 'Svara',
        ],
        'exit_group' => [
            'label' => 'Lämna gruppen',
            'confirmation_message' => 'Vill du lämna den här gruppen?',
        ],
        'upload_file' => [
            'label' => 'Fil',
        ],
        'upload_media' => [
            'label' => 'Bilder och videor',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Du kan inte lämna en privat chatt eller en chatt med dig själv.',
        'owner_cannot_exit_conversation' => 'Ägaren kan inte lämna konversationen.',
        'rate_limit' => 'För många försök. Vänta en stund och försök igen.',
        'conversation_not_found' => 'Konversationen hittades inte.',
        'conversation_id_required' => 'Ett konversations-id krävs.',
        'invalid_conversation_input' => 'Ogiltiga uppgifter om konversationen.',
        'replies_unavailable' => 'Det går inte att skicka meddelanden i den här konversationen.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Bilagan är dold tills du godkänner förfrågan.',
            'heading' => 'Meddelandeförfrågan',
            'description' => 'Öppna konversationen och godkänn förfrågan för att kunna svara.',
            'outgoing_notice' => 'Den här meddelandeförfrågan väntar på svar. Mottagaren kan läsa konversationen innan hen går med.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Godkänn',
            ],
            'dismiss' => [
                'label' => 'Avvisa',
            ],
        ],
        'messages' => [
            'accepted' => 'Meddelandeförfrågan har godkänts.',
            'dismissed' => 'Meddelandeförfrågan har avvisats.',
            'accept_required' => 'Godkänn meddelandeförfrågan innan du skickar meddelanden.',
            'unavailable' => 'Du kan inte skicka en meddelandeförfrågan till den här personen just nu.',
            'pending_limit' => 'Meddelandegräns innan förfrågan godkänts: :limit. Meddelanden kvar: :remaining.',
            'some_not_sent' => 'Antal mottagare som inte nåddes: :count. Det går inte att skicka en meddelandeförfrågan just nu.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Chattinfo',
        ],
        'actions' => [
            'message' => ['label' => 'Meddelande'],
            'search' => ['label' => 'Sök'],
            'more' => ['label' => 'Mer'],
            'delete_chat' => [
                'label' => 'Ta bort chatten',
                'confirmation_message' => 'Vill du ta bort den här chatten? Den tas bara bort för dig. Övriga deltagare ser den fortfarande.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Bara privata chattar och chattar med dig själv är tillåtna.',
        ],
    ],

    'group' => [
        'verified' => 'Verifierad grupp',
        'announcement' => 'Meddelande',
        'invite_message' => [
            'labels' => [
                'type' => 'Inbjudan till gruppchatt',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Visa grupp',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Gruppinfo',
            ],
            'labels' => [
                'members' => 'Medlemmar',
                'add_description' => 'Lägg till en gruppbeskrivning',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Gruppnamn',
                    'placeholder' => 'Ange ett namn',
                ],
                'description' => [
                    'label' => 'Beskrivning',
                    'placeholder' => 'Valfritt',
                ],
                'photo' => [
                    'label' => 'Bild',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Vill du ta bort bilden?',
                ],
                'delete_group' => [
                    'label' => 'Ta bort gruppen',
                    'confirmation_message' => 'Vill du ta bort den här gruppen?',
                    'helper_text' => 'Ta bort alla medlemmar innan du tar bort gruppen.',
                ],
                'add_members' => [
                    'label' => 'Lägg till medlemmar',
                ],
                'group_permissions' => [
                    'label' => 'Gruppbehörigheter',
                ],
                'invite_via_link' => [
                    'label' => 'Bjud in via grupplänk',
                ],
                'exit_group' => [
                    'label' => 'Lämna gruppen',
                    'confirmation_message' => 'Vill du lämna den här gruppen?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Du har inte behörighet att redigera den här gruppen.',
                'invalid_conversation_type_error' => 'Bara gruppchattar är tillåtna.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Medlemmar',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Sök',
                    'placeholder' => 'Sök medlemmar',
                ],
            ],
            'labels' => [
                'members' => 'Medlemmar',
                'owner' => 'Ägare',
                'admin' => 'Administratör',
                'no_members_found' => 'Inga medlemmar hittades',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Skicka meddelande till dig själv',
                ],
                'send_message_to_member' => [
                    'label' => 'Skicka meddelande till :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Ta bort som administratör',
                    'confirmation_message' => 'Vill du ta bort :member som administratör?',
                ],
                'make_admin' => [
                    'label' => 'Gör till administratör',
                    'confirmation_message' => 'Vill du göra :member till administratör?',
                ],
                'remove_from_group' => [
                    'label' => 'Ta bort',
                    'confirmation_message' => 'Vill du ta bort :member från den här gruppen?',
                ],
                'block_member' => [
                    'label' => 'Stäng av medlem',
                    'confirmation_message' => 'Vill du stänga av :member från den här gruppen?',
                ],
                'ban_member' => [
                    'label' => 'Stäng av medlem',
                    'confirmation_message' => 'Vill du stänga av :member från den här gruppen?',
                ],
                'past_members' => [
                    'label' => 'Tidigare medlemmar',
                ],
                'blocked_members' => [
                    'label' => 'Avstängda medlemmar',
                ],
                'banned_members' => [
                    'label' => 'Avstängda medlemmar',
                ],
                'load_more' => [
                    'label' => 'Läs in fler',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Bara gruppchattar är tillåtna.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Lägg till medlemmar',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Sök',
                    'placeholder' => 'Sök',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Spara',
                ],
                'invite_via_link' => [
                    'label' => 'Bjud in till gruppen via länk',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Bara gruppchattar är tillåtna.',
                'members_limit_error' => 'Max antal medlemmar: :count',
                'member_already_exists' => 'Redan med i gruppen',
                'member_blocked' => 'Avstängd från den här gruppen',
                'group_add_privacy_denied' => ':member tillåter inte att andra lägger till hen i grupper.',
                'group_add_contacts_only' => 'Du kan inte lägga till :member eftersom ni inte har någon chatt än.',
                'group_add_contacts_only_invite' => 'Du kan inte lägga till :member eftersom ni inte har någon chatt än. Skicka gruppens inbjudningslänk i stället.',
                'contacts_only_hint' => 'Du kan bara lägga till personer som du redan chattar med.',
                'contacts_only_hint_invite' => 'Du kan bara lägga till personer som du redan chattar med. Andra kan gå med via inbjudningslänken.',
                'contacts_only_hint_after_create' => 'Du kan bara lägga till personer som du redan chattar med. Skapa gruppen och dela sedan inbjudningslänken med andra.',
                'contacts_only_label' => 'Finns inte i dina chattar än',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Behörigheter',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Sök',
                    'placeholder' => 'Sök',
                ],
            ],
            'labels' => [
                'members_can' => 'Medlemmar kan',
                'admins_can' => 'Administratörer kan',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Redigera gruppinfo',
                    'helper_text' => 'Detta omfattar namn, ikon och beskrivning.',
                ],
                'send_messages' => [
                    'label' => 'Skicka meddelanden',
                ],
                'add_other_members' => [
                    'label' => 'Lägga till andra medlemmar',
                ],
                'invite_others_via_link' => [
                    'label' => 'Bjuda in andra via länk',
                    'helper_text' => 'Låt medlemmar kopiera och skicka gruppens huvudlänk för inbjudningar.',
                ],
                'admin_approval' => [
                    'label' => 'Godkänna nya medlemmar',
                    'helper_text' => 'Kräv att en administratör godkänner personer som går med via en inbjudningslänk.',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Inbjudningslänkar',
            ],
            'labels' => [
                'description' => 'Alla med ett konto kan öppna en av länkarna och gå med i gruppen enligt dina åtkomstinställningar.',
                'primary_link' => 'Huvudlänk',
                'admin_approval_enabled' => 'En administratör måste godkänna nya medlemmar i den här gruppen.',
                'admin_approval_disabled' => 'Nya medlemmar kan gå med i gruppen utan godkännande från en administratör.',
                'primary_link_usage_empty' => 'Ingen har gått med än',
                'primary_link_usage_limited' => 'Användningar: :usages / :limit',
                'primary_link_usage_total' => 'Antal som gått med: :usages',
                'group_access' => 'Åtkomst till gruppen',
                'group_access_requires_approval' => 'Den som öppnar länkarna behöver godkännande från en administratör för att gå med.',
                'group_access_open' => 'Den som öppnar länkarna kan gå med direkt.',
                'join_requests' => 'Medlemsansökningar',
                'join_requests_helper' => 'Se vilka som har ansökt om medlemskap i gruppen.',
                'additional_links' => 'Fler länkar',
                'additional_links_helper' => 'Skapa fler inbjudningslänkar med egna giltighetstider och användningsgränser.',
                'additional_link_usage_limited' => 'Användningar: :usages / :limit',
                'additional_link_usage_total' => 'Användningar: :usages',
                'additional_link_expires' => 'Går ut :time',
                'additional_link_never_expires' => 'Går aldrig ut',
                'additional_links_empty' => 'Det finns inga extra länkar än. Skapa en för en tidsbegränsad kampanj, en tillfällig inbjudan eller för att bjuda in nya medlemmar privat.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Gruppbehörigheter',
                ],
                'send_via_chat' => [
                    'label' => 'Skicka länk via chatt',
                ],
                'copy_link' => [
                    'label' => 'Kopiera länk',
                ],
                'reset_link' => [
                    'label' => 'Återställ länk',
                ],
                'create_new_link' => [
                    'label' => 'Skapa ny länk',
                ],
                'load_more' => [
                    'label' => 'Läs in fler',
                ],
            ],
            'messages' => [
                'copied_success' => 'Inbjudningslänken har kopierats.',
                'copy_prompt' => 'Kopiera den här länken',
                'reset_success' => 'Gruppens inbjudningslänk har återställts.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Ny inbjudningslänk',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Länknamn (valfritt)',
                        'helper_text' => 'Bara administratörer kan se det här namnet.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Länkens giltighetstid',
                    ],
                    'usage' => [
                        'label' => 'Max antal nya medlemmar',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 timme',
                        '1_day' => '1 dag',
                        '1_week' => '1 vecka',
                        'never' => 'Aldrig',
                    ],
                    'usage' => [
                        'unlimited' => 'Obegränsat',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Gruppens åtkomstinställningar gäller fortfarande. I offentliga grupper går det att gå med direkt. I privata grupper och grupper som kräver godkännande skickas en medlemsansökan.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Skapa länk',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Inbjudningslänken har skapats.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Inbjudningslänk',
                ],
                'labels' => [
                    'link' => 'Länk',
                    'created_by' => 'Länk skapad av',
                    'unknown' => 'Okänd',
                    'uses' => 'Användningar',
                    'limit' => 'Gräns',
                    'unlimited' => 'Obegränsat',
                    'expires' => 'Går ut',
                    'never' => 'Aldrig',
                    'keep_current' => 'Behåll nuvarande: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Redigera länken',
                    ],
                    'save' => [
                        'label' => 'Spara ändringar',
                    ],
                    'copy_link' => [
                        'label' => 'Kopiera länk',
                    ],
                    'share_link' => [
                        'label' => 'Dela länk',
                    ],
                    'revoke' => [
                        'label' => 'Återkalla länk',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Inbjudningslänken har uppdaterats.',
                    'limit_too_low' => 'Välj en gräns som är högre än antalet användningar hittills (:count).',
                    'copied_success' => 'Inbjudningslänken har kopierats.',
                    'copy_prompt' => 'Kopiera den här länken',
                    'revoke_confirmation' => 'Vill du återkalla den här inbjudningslänken?',
                    'revoked_success' => 'Inbjudningslänken har återkallats.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Skicka inbjudningslänk',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Sök användare',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Skicka',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Gå med i :group via den här inbjudningslänken: :url',
                    'unavailable_left' => ':member har lämnat gruppen och måste själv öppna inbjudningslänken för att gå med igen.',
                    'unavailable_removed' => ':member har tagits bort från gruppen och kan inte få någon inbjudningslänk.',
                    'unavailable_blocked' => ':member är avstängd från gruppen och kan inte få någon inbjudningslänk.',
                    'sent_success' => 'Antal chattar som fått inbjudningslänken: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Du har fått en inbjudan till en grupp',
                    'group_fallback' => 'Grupp',
                    'invite_title' => 'Inbjudan till gruppchatt',
                    'members_count' => 'Medlemmar: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Avbryt',
                    ],
                    'continue' => [
                        'label' => 'Fortsätt',
                    ],
                    'join_group' => [
                        'label' => 'Gå med i gruppen',
                    ],
                    'request_to_join' => [
                        'label' => 'Ansök om medlemskap',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Du har blivit inbjuden att gå med i den här gruppen i :app.',
                    'join_directly' => 'Du kan gå med i gruppen direkt via den här inbjudningslänken.',
                    'request_required' => 'Administratörerna måste godkänna nya medlemmar innan de kan gå med i gruppen.',
                    'request_pending' => 'Din medlemsansökan väntar på godkännande från en administratör.',
                    'request_submitted' => 'Din medlemsansökan har skickats till gruppens administratörer.',
                    'join_blocked' => 'Du kan inte gå med i gruppen via den här inbjudningslänken just nu.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Medlemsansökningar',
                ],
                'labels' => [
                    'description' => 'Granska och hantera alla medlemsansökningar som kommit in via en inbjudningslänk.',
                    'review' => 'Granska',
                    'summary' => 'medlemsansökan|medlemsansökningar',
                    'unknown_user' => 'Okänd användare',
                    'requested_at' => 'Ansökan skickad :time',
                    'via_invite_link' => 'via inbjudningslänk',
                    'empty_state' => 'Det finns inga väntande medlemsansökningar.',
                    'count' => ':count medlemsansökan|:count medlemsansökningar',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Lägg till i gruppen',
                    ],
                    'approve_all' => [
                        'label' => 'Godkänn alla',
                        'confirmation_message' => 'Vill du godkänna alla väntande medlemsansökningar?',
                    ],
                    'dismiss' => [
                        'label' => 'Avslå',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Stäng meddelandet om medlemsansökningar',
                    ],
                    'dismiss_all' => [
                        'label' => 'Avslå alla',
                        'confirmation_message' => 'Vill du avslå alla väntande medlemsansökningar?',
                    ],
                    'load_more' => [
                        'label' => 'Läs in fler',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Inte godkända: :count. Gruppen är full eller så är inbjudningslänken inte längre aktiv.',
                    'invite_inactive' => 'Inbjudningslänken är inte längre aktiv, så ansökan kan inte godkännas.',
                    'approved_success' => 'Medlemsansökan har godkänts.',
                    'approved_all_success' => ':count medlemsansökan har godkänts.|:count medlemsansökningar har godkänts.',
                    'dismissed_success' => 'Medlemsansökan har avslagits.',
                    'dismissed_all_success' => ':count medlemsansökan har avslagits.|:count medlemsansökningar har avslagits.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Gå med i gruppen',
                ],
                'labels' => [
                    'default_group_name' => 'Grupp',
                    'members_count' => ':count medlem|:count medlemmar',
                    'more_members' => 'Ytterligare :count medlem|Ytterligare :count medlemmar',
                    'already_member' => 'Du är redan medlem i den här gruppen.',
                    'join_blocked' => 'Du kan inte gå med i gruppen med den här inbjudan just nu.',
                    'pending_review' => 'Din medlemsansökan väntar redan på granskning av en administratör.',
                    'requires_approval' => 'Nya medlemmar behöver godkännande från en administratör för att gå med i gruppen.',
                    'open_access' => 'Du kan gå med i gruppen direkt.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Avbryt',
                    ],
                    'open_group' => [
                        'label' => 'Öppna gruppen',
                    ],
                    'request_pending' => [
                        'label' => 'Ansökan väntar på svar',
                    ],
                    'request_to_join' => [
                        'label' => 'Ansök om medlemskap',
                    ],
                    'join_group' => [
                        'label' => 'Gå med i gruppen',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Den här inbjudningslänken är inte längre aktiv.',
                    'join_blocked' => 'Du kan inte gå med i gruppen med den här inbjudan just nu.',
                    'pending_request' => 'Din medlemsansökan väntar redan på svar.',
                    'request_sent' => 'Din medlemsansökan har skickats till administratörerna.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Tidigare medlemmar',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Sök bland tidigare medlemmar',
                ],
            ],
            'labels' => [
                'no_results' => 'Inga tidigare medlemmar hittades',
                'reason_left' => 'Lämnade gruppen',
                'reason_removed' => 'Borttagen av en administratör',
                'reason_blocked' => 'Avstängd av en administratör',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Avstängda medlemmar',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Sök bland avstängda medlemmar',
                ],
            ],
            'labels' => [
                'no_results' => 'Inga avstängda medlemmar hittades',
                'helper' => 'Avstängda medlemmar kan inte gå med igen förrän avstängningen har hävts.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Häv avstängning',
                    'confirmation_message' => 'Vill du häva avstängningen för :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member kan gå med i gruppen igen via en inbjudningslänk.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Avstängda medlemmar',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Sök bland avstängda medlemmar',
                ],
            ],
            'labels' => [
                'no_results' => 'Inga avstängda medlemmar hittades',
                'helper' => 'Avstängda medlemmar kan inte gå med igen förrän avstängningen har hävts.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Häv avstängning',
                    'confirmation_message' => 'Vill du häva avstängningen för :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member kan gå med i gruppen igen via en inbjudningslänk.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'Läser in…',
        'unread_count' => 'Antal olästa meddelanden',
        'unread_dot' => 'Olästa meddelanden',
        'disappearing' => 'Försvinnande meddelanden',
        'close' => 'Stäng',
        'back' => 'Tillbaka',
        'message' => 'Meddelande',
        'chat_options' => 'Chattalternativ',
        'more_options' => 'Fler alternativ',
        'new_chat' => 'Ny chatt',
        'home' => 'Hem',
        'emoji' => 'Välj emoji',
        'attach' => 'Bifoga',
        'send' => 'Skicka',
        'send_like' => 'Skicka en gilla-markering',
        'remove_upload' => 'Ta bort :file',
        'cancel_reply' => 'Avbryt svar',
        'play' => 'Spela upp',
        'pause' => 'Pausa',
        'mute' => 'Stäng av ljudet',
        'download' => 'Ladda ned :file',
        'add_media' => 'Lägg till bilder och videor',
        'add_files' => 'Lägg till filer',
        'group_photo' => 'Gruppbild',
        'delete_photo' => 'Ta bort bild',
        'edit_group_name' => 'Redigera gruppnamn',
        'save_group_name' => 'Spara gruppnamn',
        'edit_description' => 'Redigera beskrivning',
        'save_description' => 'Spara beskrivning',
        'link_options' => 'Länkalternativ',
        'link_name' => 'Länknamn',
        'remove_member' => 'Ta bort :member',
        'member_actions' => 'Åtgärder för :member',
        'search_conversations' => 'Sök i konversationer',
    ],

    'recording' => [
        'delete_question' => 'Ta bort den här inspelningen?',
        'keep' => 'Behåll',
        'voice_message' => 'Röstmeddelande',
        'video_message' => 'Videomeddelande',
        'record_voice' => 'Spela in ett röstmeddelande',
        'record_video' => 'Spela in ett videomeddelande',
        'recorder' => 'Inspelare',
        'starting' => 'Ge åtkomst för att fortsätta…',
        'recording' => 'Spelar in',
        'paused' => 'Pausad',
        'sending' => 'Skickar…',
        'start' => 'Starta inspelning',
        'pause' => 'Pausa',
        'resume' => 'Fortsätt',
        'stop' => 'Stoppa',
        'retake' => 'Spela in igen',
        'delete' => 'Ta bort',
        'send' => 'Skicka',
        'preview' => 'Lyssna eller titta innan du skickar',
        'live_preview' => 'Kameravisning',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofon',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofon :number',
        'seek' => 'Spola',
        'fullscreen' => 'Helskärm',
        'audio_unsupported' => 'Din webbläsare kan inte spela upp ljudet.',
        'denied' => 'Åtkomst till kameran eller mikrofonen nekades. Tillåt den i webbläsarens inställningar.',
        'no_device' => 'Ingen kamera eller mikrofon är tillgänglig.',
        'unsupported' => 'Din webbläsare stöder inte inspelning.',
        'insecure' => 'Inspelning kräver en säker anslutning (HTTPS).',
        'failed' => 'Inspelningen kunde inte skickas. Försök igen.',
        'too_large' => 'Videon är större än :size MB.',
        'too_long' => 'Videon är längre än :seconds sekunder.',
        'unavailable' => 'Den här servern kan inte ta emot röst- eller videomeddelanden.',
    ],

    'drop' => [
        'here' => 'Släpp filer här för att bifoga dem',
        'busy' => 'Vänta tills pågående uppladdning är klar.',
        'unavailable' => 'Du kan inte bifoga filer här.',
    ],
    'important' => [
        'mark' => 'Markera som viktigt',
        'unmark' => 'Ta bort markering',
        'badge' => 'Viktigt',
        'title' => 'Viktiga meddelanden',
        'empty' => 'Meddelanden du markerar som viktiga visas här. Bara du kan se dem.',
        'more' => 'Visa fler',
    ],

    'pins' => [
        'title' => 'Fäst meddelande',
        'pin' => 'Fäst',
        'unpin' => 'Lossa',
        'all' => 'Fästa meddelanden',
        'close' => 'Stäng',
        'unpin_all' => 'Lossa alla',
        'heading' => 'Fästa det här meddelandet?',
        'also_for' => 'Fäst även för :name',
        'cancel' => 'Avbryt',
        'you_pinned' => 'Du fäste ett meddelande',
        'pinned_by' => ':name fäste ett meddelande',
        'line' => 'Fäste ett meddelande',
    ],

    'reactions' => [
        'more' => 'Fler reaktioner',
        'title' => 'Reaktioner',
        'quick' => 'Reaktion vid dubbeltryck',
        'change' => 'Ändra',
        'choose' => 'Välj din reaktion vid dubbeltryck',
        'off' => 'Av',
        'close' => 'Stäng',
    ],

    'read_info' => [
        'today' => 'Läst: idag kl. :time',
        'yesterday' => 'Läst: igår kl. :time',
        'on' => 'Läst: :date kl. :time',
        'read' => 'Läst',
        'seen_by' => 'Sedd av: :count',
    ],

    'search' => [
        'title' => 'Sök meddelanden',
        'placeholder' => 'Sök',
        'close' => 'Stäng',
        'older' => 'Äldre träff',
        'newer' => 'Nyare träff',
        'counter' => ':current av :total',
        'none' => 'Inget hittades',
        'from' => 'Från',
        'members' => 'Sök medlemmar',
        'anyone' => 'Alla',
        'calendar' => 'Gå till datum',
        'previous_month' => 'Föregående månad',
        'next_month' => 'Nästa månad',
        'list' => 'Visa som lista',
        'more' => 'Läs in fler',
        'all' => 'Alla',
        'media' => 'Media',
        'files' => 'Filer',
        'links' => 'Länkar',
        'music' => 'Musik',
        'voice' => 'Röst',
        'shared' => 'Delade medier',
        'date' => 'Datum',
        'show_in_chat' => 'Visa i chatten',
        'download' => 'Hämta',
        'file_name' => 'Sök på filnamn',
        'hint' => 'Skriv för att söka i dina meddelanden',
    ],

    'calendar' => [
        'choose_month' => 'Välj månad och år',
        'previous_year' => 'Föregående år',
        'next_year' => 'Nästa år',
        'clear' => 'Rensa datum',
    ],

    'chat_menu' => [
        'no_reply' => 'Inget svar behövs',
        'open' => 'Öppna',
        'read' => 'Markera som läst',
        'unread' => 'Markera som oläst',
        'info' => 'Info',
        'cancel' => 'Avbryt',
    ],

    'mute' => [
        'mute' => 'Stäng av aviseringar',
        'unmute' => 'Slå på aviseringar',
        'muted' => 'Tystad',
        'mentions' => 'Omnämnanden av dig aviseras ändå.',
        'hour' => 'I 1 timme',
        'hours' => 'I 8 timmar',
        'week' => 'I 1 vecka',
        'forever' => 'Tills jag slår på dem',
    ],

    'history' => [
        'unread' => 'Olästa meddelanden',
        'first_unread' => 'Första olästa meddelandet',
        'latest' => 'Gå till de senaste meddelandena',
        'latest_new' => 'Gå till de senaste meddelandena (:count nya)',
    ],

    'reorder' => [
        'earlier' => 'Flytta :file tidigare',
        'later' => 'Flytta :file senare',
        'moved' => ':file har flyttats till plats :position av :total',
    ],

    'next_unread' => [
        'pull' => 'Dra uppåt för nästa olästa chatt',
        'release' => 'Släpp för att öppna nästa chatt',
        'none' => 'Inga fler olästa chattar',
    ],

    'mentions' => [
        'label' => 'Nämn en medlem',
    ],
];
