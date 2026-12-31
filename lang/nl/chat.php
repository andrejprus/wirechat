<?php

return [

    'labels' => [
        'tampered' => 'Dit bericht kan niet worden getoond: het is niet door de beveiligingscontrole gekomen.',
        'self_read_only' => 'Opgeslagen berichten is een opslagplek: stuur berichten hierheen door om ze te bewaren.',
        'writing_unavailable' => 'In deze weergave kun je nog niet schrijven.',
        'only_admins_can_send' => 'Alleen beheerders kunnen berichten sturen',
        'video_unsupported' => 'Je browser ondersteunt geen HTML5-video.',
        'validation_error' => 'Validatiefout: :error',
        'upload_failed' => 'Het uploaden van het bestand is mislukt.',
        'this_app' => 'deze app',
        'edited' => 'bewerkt',
        'message_actions' => 'Berichtopties',
        'you_replied_to_yourself' => 'Je hebt op je eigen bericht gereageerd',
        'participant_replied_to_you' => ':sender heeft je geantwoord',
        'participant_replied_to_themself' => ':sender heeft op een eigen bericht gereageerd',
        'participant_replied_other_participant' => ':sender heeft :receiver geantwoord',
        'you' => 'Jij',
        'user' => 'Gebruiker',
        'replying_to' => 'Antwoord aan :participant',
        'replying_to_yourself' => 'Antwoord op je eigen bericht',
        'attachment' => 'Bijlage',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Bericht',
            'placeholder' => 'Typ een bericht',
        ],
        'media' => [
            'label' => 'Media',
            'placeholder' => 'Media',
        ],
        'files' => [
            'label' => 'Bestanden',
            'placeholder' => 'Bestanden',
        ],
    ],

    'message_groups' => [
        'today' => 'Vandaag',
        'yesterday' => 'Gisteren',
    ],

    'date_formats' => [
        'date' => 'd-m-Y',
        'date_time' => 'd-m-Y H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Categorieën',
        'emojiUnsupportedMessage' => 'Je browser ondersteunt geen emoji’s in kleur.',
        'favoritesLabel' => 'Favorieten',
        'loadingMessage' => 'Laden…',
        'networkErrorMessage' => 'De emoji’s konden niet worden geladen.',
        'regionLabel' => 'Emojikiezer',
        'searchDescription' => 'Gebruik de pijltjestoetsen omhoog en omlaag om door de zoekresultaten te gaan. Druk op Enter om te kiezen.',
        'searchLabel' => 'Zoeken',
        'searchResultsLabel' => 'Zoekresultaten',
        'skinToneDescription' => 'Gebruik in het geopende menu de pijltjestoetsen omhoog en omlaag om te navigeren. Druk op Enter om te kiezen.',
        'skinToneLabel' => 'Kies een huidskleur (nu: {skinTone})',
        'skinTonesLabel' => 'Huidskleuren',
        'skinTones' => [
            'Standaard',
            'Licht',
            'Lichtgetint',
            'Gemiddeld',
            'Donkergetint',
            'Donker',
        ],
        'categories' => [
            'custom' => 'Aangepast',
            'smileys-emotion' => 'Smileys en emoticons',
            'people-body' => 'Mensen en lichaam',
            'animals-nature' => 'Dieren en natuur',
            'food-drink' => 'Eten en drinken',
            'travel-places' => 'Reizen en plaatsen',
            'activities' => 'Activiteiten',
            'objects' => 'Voorwerpen',
            'symbols' => 'Symbolen',
            'flags' => 'Vlaggen',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Kopiëren',
            'success_message' => 'Bericht gekopieerd',
            'prompt' => 'Bericht kopiëren',
        ],
        'download_attachment' => [
            'label' => 'Downloaden',
        ],
        'edit_message' => [
            'label' => 'Bewerken',
            'heading' => 'Bericht bewerken',
            'save' => 'Opslaan',
            'cancel' => 'Annuleren',
        ],
        'react' => [
            'label' => 'Reageren met :emoji',
        ],
        'open_group_info' => [
            'label' => 'Groepsinfo',
        ],
        'open_chat_info' => [
            'label' => 'Chatinfo',
        ],
        'close_chat' => [
            'label' => 'Chat sluiten',
        ],
        'clear_chat' => [
            'label' => 'Chatgeschiedenis wissen',
            'confirmation_message' => 'Wil je de chatgeschiedenis wissen? Alleen jouw geschiedenis wordt gewist. De andere deelnemers blijven de berichten zien.',
        ],
        'delete_chat' => [
            'label' => 'Chat verwijderen',
            'confirmation_message' => 'Wil je deze chat verwijderen? De chat verdwijnt alleen bij jou. De andere deelnemers kunnen de chat nog steeds zien.',
        ],
        'delete_for_everyone' => [
            'label' => 'Voor iedereen verwijderen',
            'confirmation_message' => 'Weet je het zeker?',
        ],
        'delete_for_me' => [
            'label' => 'Voor mij verwijderen',
            'confirmation_message' => 'Weet je het zeker?',
        ],
        'delete_message' => [
            'label' => 'Verwijderen',
            'heading' => 'Bericht verwijderen?',
            'heading_many' => 'Geselecteerde berichten verwijderen?',
            'also_for' => 'Ook verwijderen voor :name',
            'cancel' => 'Annuleren',
            'confirm' => 'Verwijderen',
            'deleted_quote' => 'Bericht verwijderd',
        ],
        'forward' => [
            'label' => 'Doorsturen',
            'select' => 'Selecteren',
            'from' => 'Doorgestuurd van',
            'heading' => 'Berichten doorsturen (:count)',
            'search' => 'Chats en mensen zoeken',
            'saved' => 'Opgeslagen berichten',
            'hide_name' => 'Naam van afzender verbergen',
            'hide_captions' => 'Bijschriften verbergen',
            'comment' => 'Opmerking toevoegen',
            'send' => 'Versturen',
            'sent' => 'Doorgestuurd. Chats: :count',
            'file_failed' => 'Niet doorgestuurd: deze server kon een van de bestanden niet verwerken.',
            'cancel' => 'Annuleren',
            'selected' => 'Geselecteerd:',
        ],
        'quote' => [
            'label' => 'Citeren',
            'heading' => 'Selecteer het deel om te citeren',
            'confirm' => 'Selectie citeren',
            'cancel' => 'Annuleren',
            'jump' => 'Geciteerd bericht tonen',
        ],
        'reply' => [
            'label' => 'Beantwoorden',
        ],
        'exit_group' => [
            'label' => 'Groep verlaten',
            'confirmation_message' => 'Wil je deze groep verlaten?',
        ],
        'upload_file' => [
            'label' => 'Bestand',
        ],
        'upload_media' => [
            'label' => 'Foto’s en video’s',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Je kunt een privéchat of een chat met jezelf niet verlaten.',
        'owner_cannot_exit_conversation' => 'De eigenaar kan het gesprek niet verlaten.',
        'rate_limit' => 'Te veel pogingen. Wacht even en probeer het opnieuw.',
        'conversation_not_found' => 'Gesprek niet gevonden.',
        'conversation_id_required' => 'Een gespreks-ID is verplicht.',
        'invalid_conversation_input' => 'De gespreksgegevens zijn ongeldig.',
        'replies_unavailable' => 'Je kunt in dit gesprek geen berichten sturen.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'De bijlage blijft verborgen tot je het verzoek accepteert.',
            'heading' => 'Berichtverzoek',
            'description' => 'Open het gesprek en accepteer het verzoek om te kunnen antwoorden.',
            'outgoing_notice' => 'Dit berichtverzoek staat nog open. De ontvanger kan het gesprek al lezen zonder deel te nemen.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Accepteren',
            ],
            'dismiss' => [
                'label' => 'Weigeren',
            ],
        ],
        'messages' => [
            'accepted' => 'Berichtverzoek geaccepteerd.',
            'dismissed' => 'Berichtverzoek geweigerd.',
            'accept_required' => 'Accepteer dit berichtverzoek voordat je berichten stuurt.',
            'unavailable' => 'Je kunt deze persoon nu geen berichtverzoek sturen.',
            'pending_limit' => 'Berichtenlimiet tot het verzoek is geaccepteerd: :limit. Nog beschikbaar: :remaining.',
            'some_not_sent' => 'Niet-bereikte ontvangers: :count. Je kunt ze nu geen berichtverzoek sturen.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Chatinfo',
        ],
        'actions' => [
            'message' => ['label' => 'Bericht'],
            'search' => ['label' => 'Zoeken'],
            'more' => ['label' => 'Meer'],
            'delete_chat' => [
                'label' => 'Chat verwijderen',
                'confirmation_message' => 'Wil je deze chat verwijderen? De chat verdwijnt alleen bij jou. De andere deelnemers kunnen de chat nog steeds zien.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Alleen privéchats en chats met jezelf zijn toegestaan.',
        ],
    ],

    'group' => [
        'verified' => 'Geverifieerde groep',
        'announcement' => 'Aankondiging',
        'invite_message' => [
            'labels' => [
                'type' => 'Uitnodiging voor groepschat',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Groep bekijken',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Groepsinfo',
            ],
            'labels' => [
                'members' => 'Leden',
                'add_description' => 'Groepsbeschrijving toevoegen',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Groepsnaam',
                    'placeholder' => 'Vul een naam in',
                ],
                'description' => [
                    'label' => 'Beschrijving',
                    'placeholder' => 'Optioneel',
                ],
                'photo' => [
                    'label' => 'Foto',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Wil je de foto verwijderen?',
                ],
                'delete_group' => [
                    'label' => 'Groep verwijderen',
                    'confirmation_message' => 'Wil je deze groep verwijderen?',
                    'helper_text' => 'Verwijder alle leden voordat je de groep verwijdert.',
                ],
                'add_members' => [
                    'label' => 'Leden toevoegen',
                ],
                'group_permissions' => [
                    'label' => 'Groepsrechten',
                ],
                'invite_via_link' => [
                    'label' => 'Uitnodigen via groepslink',
                ],
                'exit_group' => [
                    'label' => 'Groep verlaten',
                    'confirmation_message' => 'Wil je deze groep verlaten?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Je hebt geen toestemming om deze groep te bewerken.',
                'invalid_conversation_type_error' => 'Alleen groepschats zijn toegestaan.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Leden',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Zoeken',
                    'placeholder' => 'Leden zoeken',
                ],
            ],
            'labels' => [
                'members' => 'Leden',
                'owner' => 'Eigenaar',
                'admin' => 'Beheerder',
                'no_members_found' => 'Geen leden gevonden',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Jezelf een bericht sturen',
                ],
                'send_message_to_member' => [
                    'label' => 'Een bericht sturen naar :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Beheerdersrechten intrekken',
                    'confirmation_message' => 'Wil je de beheerdersrechten van :member intrekken?',
                ],
                'make_admin' => [
                    'label' => 'Beheerder maken',
                    'confirmation_message' => 'Wil je :member beheerder maken?',
                ],
                'remove_from_group' => [
                    'label' => 'Verwijderen',
                    'confirmation_message' => 'Wil je :member uit deze groep verwijderen?',
                ],
                'block_member' => [
                    'label' => 'Lid verbannen',
                    'confirmation_message' => 'Wil je :member uit deze groep verbannen?',
                ],
                'ban_member' => [
                    'label' => 'Lid verbannen',
                    'confirmation_message' => 'Wil je :member uit deze groep verbannen?',
                ],
                'past_members' => [
                    'label' => 'Voormalige leden',
                ],
                'blocked_members' => [
                    'label' => 'Verbannen leden',
                ],
                'banned_members' => [
                    'label' => 'Verbannen leden',
                ],
                'load_more' => [
                    'label' => 'Meer laden',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Alleen groepschats zijn toegestaan.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Leden toevoegen',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Zoeken',
                    'placeholder' => 'Zoeken',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Opslaan',
                ],
                'invite_via_link' => [
                    'label' => 'Via een link uitnodigen voor de groep',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Alleen groepschats zijn toegestaan.',
                'members_limit_error' => 'Maximumaantal leden: :count',
                'member_already_exists' => 'Al toegevoegd aan de groep',
                'member_blocked' => 'Verbannen uit deze groep',
                'group_add_privacy_denied' => 'Door de privacyinstellingen van :member kun je deze persoon niet aan groepen toevoegen.',
                'group_add_contacts_only' => 'Je kunt :member niet toevoegen omdat jullie nog geen chat hebben.',
                'group_add_contacts_only_invite' => 'Je kunt :member niet toevoegen omdat jullie nog geen chat hebben. Stuur de uitnodigingslink voor de groep.',
                'contacts_only_hint' => 'Je kunt alleen mensen toevoegen met wie je al chat.',
                'contacts_only_hint_invite' => 'Je kunt alleen mensen toevoegen met wie je al chat. Anderen kunnen lid worden via de uitnodigingslink.',
                'contacts_only_hint_after_create' => 'Je kunt alleen mensen toevoegen met wie je al chat. Maak de groep aan en deel daarna de uitnodigingslink met anderen.',
                'contacts_only_label' => 'Nog niet in je chats',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Rechten',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Zoeken',
                    'placeholder' => 'Zoeken',
                ],
            ],
            'labels' => [
                'members_can' => 'Leden kunnen',
                'admins_can' => 'Beheerders kunnen',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Groepsinfo bewerken',
                    'helper_text' => 'Dit omvat de naam, het pictogram en de beschrijving.',
                ],
                'send_messages' => [
                    'label' => 'Berichten sturen',
                ],
                'add_other_members' => [
                    'label' => 'Andere leden toevoegen',
                ],
                'invite_others_via_link' => [
                    'label' => 'Anderen uitnodigen via een link',
                    'helper_text' => 'Sta leden toe de primaire uitnodigingslink van de groep te kopiëren en te versturen.',
                ],
                'admin_approval' => [
                    'label' => 'Nieuwe leden goedkeuren',
                    'helper_text' => 'Laat een beheerder nieuwe leden goedkeuren als ze via een uitnodigingslink lid willen worden.',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Uitnodigingslinks',
            ],
            'labels' => [
                'description' => 'Iedereen met een account kan een van deze links openen en lid worden van je groep volgens je toegangsinstellingen.',
                'primary_link' => 'Primaire link',
                'admin_approval_enabled' => 'Om lid te worden van deze groep is goedkeuring van een beheerder nodig.',
                'admin_approval_disabled' => 'Om lid te worden van deze groep is geen goedkeuring van een beheerder nodig.',
                'primary_link_usage_empty' => 'Er is nog niemand lid geworden',
                'primary_link_usage_limited' => 'Gebruikt: :usages / :limit',
                'primary_link_usage_total' => 'Nieuwe leden tot nu toe: :usages',
                'group_access' => 'Toegang tot de groep',
                'group_access_requires_approval' => 'Wie deze links opent, heeft goedkeuring van een beheerder nodig om lid te worden.',
                'group_access_open' => 'Wie deze links opent, kan meteen lid worden.',
                'join_requests' => 'Lidmaatschapsverzoeken',
                'join_requests_helper' => 'Bekijk wie er lid wil worden van deze groep.',
                'additional_links' => 'Extra links',
                'additional_links_helper' => 'Maak extra uitnodigingslinks met elk een eigen vervaldatum en gebruikslimiet.',
                'additional_link_usage_limited' => 'Gebruikt: :usages / :limit',
                'additional_link_usage_total' => 'Aantal keren gebruikt: :usages',
                'additional_link_expires' => 'Verloopt :time',
                'additional_link_never_expires' => 'Verloopt nooit',
                'additional_links_empty' => 'Er zijn nog geen extra links. Maak er een voor een korte campagne, een tijdelijke uitnodiging of om nieuwe leden privé toe te laten.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Groepsrechten',
                ],
                'send_via_chat' => [
                    'label' => 'Link via chat versturen',
                ],
                'copy_link' => [
                    'label' => 'Link kopiëren',
                ],
                'reset_link' => [
                    'label' => 'Link opnieuw instellen',
                ],
                'create_new_link' => [
                    'label' => 'Nieuwe link maken',
                ],
                'load_more' => [
                    'label' => 'Meer laden',
                ],
            ],
            'messages' => [
                'copied_success' => 'Uitnodigingslink gekopieerd.',
                'copy_prompt' => 'Kopieer deze link',
                'reset_success' => 'De uitnodigingslink voor de groep is opnieuw ingesteld.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nieuwe uitnodigingslink',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Naam van de link (optioneel)',
                        'helper_text' => 'Alleen beheerders kunnen deze naam zien.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Geldigheidsduur van de link',
                    ],
                    'usage' => [
                        'label' => 'Maximumaantal nieuwe leden',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 uur',
                        '1_day' => '1 dag',
                        '1_week' => '1 week',
                        'never' => 'Nooit',
                    ],
                    'usage' => [
                        'unlimited' => 'Onbeperkt',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'De toegangsinstellingen van je groep blijven gelden. Bij openbare groepen kan iedereen meteen lid worden. Bij privégroepen of groepen waarvoor goedkeuring nodig is, wordt een lidmaatschapsverzoek verstuurd.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Link maken',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Uitnodigingslink aangemaakt.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Uitnodigingslink',
                ],
                'labels' => [
                    'link' => 'Link',
                    'created_by' => 'Link gemaakt door',
                    'unknown' => 'Onbekend',
                    'uses' => 'Gebruik',
                    'limit' => 'Limiet',
                    'unlimited' => 'Onbeperkt',
                    'expires' => 'Verloopt',
                    'never' => 'Nooit',
                    'keep_current' => 'Huidige behouden: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Link bewerken',
                    ],
                    'save' => [
                        'label' => 'Wijzigingen opslaan',
                    ],
                    'copy_link' => [
                        'label' => 'Link kopiëren',
                    ],
                    'share_link' => [
                        'label' => 'Link delen',
                    ],
                    'revoke' => [
                        'label' => 'Link intrekken',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Uitnodigingslink bijgewerkt.',
                    'limit_too_low' => 'Kies een limiet die hoger is dan het aantal keer gebruik tot nu toe (:count).',
                    'copied_success' => 'Uitnodigingslink gekopieerd.',
                    'copy_prompt' => 'Kopieer deze link',
                    'revoke_confirmation' => 'Wil je deze uitnodigingslink intrekken?',
                    'revoked_success' => 'Uitnodigingslink ingetrokken.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Uitnodigingslink versturen',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Gebruikers zoeken',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Versturen',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Word lid van :group via deze uitnodigingslink: :url',
                    'unavailable_left' => ':member heeft de groep verlaten en moet zelf de uitnodigingslink openen om opnieuw lid te worden.',
                    'unavailable_removed' => ':member is uit de groep verwijderd en kan geen uitnodigingslink ontvangen.',
                    'unavailable_blocked' => ':member is uit de groep verbannen en kan geen uitnodigingslink ontvangen.',
                    'sent_success' => 'Aantal chats waarin de uitnodigingslink is verstuurd: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Je bent uitgenodigd voor een groep',
                    'group_fallback' => 'Groep',
                    'invite_title' => 'Uitnodiging voor groepschat',
                    'members_count' => 'Leden: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Annuleren',
                    ],
                    'continue' => [
                        'label' => 'Doorgaan',
                    ],
                    'join_group' => [
                        'label' => 'Lid worden',
                    ],
                    'request_to_join' => [
                        'label' => 'Lidmaatschap aanvragen',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Je bent uitgenodigd om lid te worden van deze groep in :app.',
                    'join_directly' => 'Via deze uitnodigingslink kun je meteen lid worden van de groep.',
                    'request_required' => 'Een beheerder moet je verzoek goedkeuren voordat je lid kunt worden.',
                    'request_pending' => 'Je lidmaatschapsverzoek wacht op goedkeuring van een beheerder.',
                    'request_submitted' => 'Je lidmaatschapsverzoek is naar de groepsbeheerders gestuurd.',
                    'join_blocked' => 'Je kunt nu geen lid worden van deze groep via deze uitnodigingslink.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Lidmaatschapsverzoeken',
                ],
                'labels' => [
                    'description' => 'Bekijk en behandel de lidmaatschapsverzoeken die via een uitnodigingslink zijn binnengekomen.',
                    'review' => 'Bekijk',
                    'summary' => 'lidmaatschapsverzoek|lidmaatschapsverzoeken',
                    'unknown_user' => 'Onbekende gebruiker',
                    'requested_at' => 'Aangevraagd :time',
                    'via_invite_link' => 'via een uitnodigingslink',
                    'empty_state' => 'Er zijn geen openstaande lidmaatschapsverzoeken.',
                    'count' => ':count lidmaatschapsverzoek|:count lidmaatschapsverzoeken',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Toevoegen aan groep',
                    ],
                    'approve_all' => [
                        'label' => 'Alles accepteren',
                        'confirmation_message' => 'Wil je alle openstaande lidmaatschapsverzoeken accepteren?',
                    ],
                    'dismiss' => [
                        'label' => 'Afwijzen',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Melding over lidmaatschapsverzoeken sluiten',
                    ],
                    'dismiss_all' => [
                        'label' => 'Alles afwijzen',
                        'confirmation_message' => 'Wil je alle openstaande lidmaatschapsverzoeken afwijzen?',
                    ],
                    'load_more' => [
                        'label' => 'Meer laden',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Niet goedgekeurd: :count. De groep is vol of de uitnodigingslink is niet meer actief.',
                    'invite_inactive' => 'De uitnodigingslink is niet meer actief. Het verzoek kan daarom niet worden goedgekeurd.',
                    'approved_success' => 'Lidmaatschapsverzoek goedgekeurd.',
                    'approved_all_success' => ':count lidmaatschapsverzoek goedgekeurd.|:count lidmaatschapsverzoeken goedgekeurd.',
                    'dismissed_success' => 'Lidmaatschapsverzoek afgewezen.',
                    'dismissed_all_success' => ':count lidmaatschapsverzoek afgewezen.|:count lidmaatschapsverzoeken afgewezen.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Lid worden',
                ],
                'labels' => [
                    'default_group_name' => 'Groep',
                    'members_count' => ':count lid|:count leden',
                    'more_members' => 'Nog :count lid|Nog :count leden',
                    'already_member' => 'Je bent al lid van deze groep.',
                    'join_blocked' => 'Met deze uitnodiging kun je nu geen lid worden van deze groep.',
                    'pending_review' => 'Je lidmaatschapsverzoek wacht al op beoordeling door een beheerder.',
                    'requires_approval' => 'Om lid te worden van deze groep heb je goedkeuring van een beheerder nodig.',
                    'open_access' => 'Je kunt meteen lid worden van deze groep.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Annuleren',
                    ],
                    'open_group' => [
                        'label' => 'Groep openen',
                    ],
                    'request_pending' => [
                        'label' => 'Verzoek in behandeling',
                    ],
                    'request_to_join' => [
                        'label' => 'Lidmaatschap aanvragen',
                    ],
                    'join_group' => [
                        'label' => 'Lid worden',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Deze uitnodigingslink is niet meer actief.',
                    'join_blocked' => 'Met deze uitnodiging kun je nu geen lid worden van deze groep.',
                    'pending_request' => 'Je lidmaatschapsverzoek is al in behandeling.',
                    'request_sent' => 'Je lidmaatschapsverzoek is naar de beheerders gestuurd.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Voormalige leden',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Voormalige leden zoeken',
                ],
            ],
            'labels' => [
                'no_results' => 'Geen voormalige leden gevonden',
                'reason_left' => 'Heeft de groep verlaten',
                'reason_removed' => 'Verwijderd door een beheerder',
                'reason_blocked' => 'Verbannen door een beheerder',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Verbannen leden',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Verbannen leden zoeken',
                ],
            ],
            'labels' => [
                'no_results' => 'Geen verbannen leden gevonden',
                'helper' => 'Verbannen leden kunnen pas weer lid worden als de verbanning is opgeheven.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Verbanning opheffen',
                    'confirmation_message' => 'Wil je de verbanning van :member opheffen?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member kan via een uitnodigingslink weer lid worden van de groep.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Verbannen leden',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Verbannen leden zoeken',
                ],
            ],
            'labels' => [
                'no_results' => 'Geen verbannen leden gevonden',
                'helper' => 'Verbannen leden kunnen pas weer lid worden als de verbanning is opgeheven.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Verbanning opheffen',
                    'confirmation_message' => 'Wil je de verbanning van :member opheffen?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member kan via een uitnodigingslink weer lid worden van de groep.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'Laden…',
        'unread_count' => 'Aantal ongelezen berichten',
        'unread_dot' => 'Ongelezen berichten',
        'disappearing' => 'Verdwijnende berichten',
        'close' => 'Sluiten',
        'back' => 'Terug',
        'message' => 'Bericht',
        'chat_options' => 'Chatopties',
        'more_options' => 'Meer opties',
        'new_chat' => 'Nieuwe chat',
        'home' => 'Startpagina',
        'emoji' => 'Emoji kiezen',
        'attach' => 'Bijvoegen',
        'send' => 'Versturen',
        'send_like' => 'Een like sturen',
        'remove_upload' => ':file verwijderen',
        'cancel_reply' => 'Antwoord annuleren',
        'play' => 'Afspelen',
        'pause' => 'Pauzeren',
        'mute' => 'Dempen',
        'download' => ':file downloaden',
        'add_media' => 'Foto’s en video’s toevoegen',
        'add_files' => 'Bestanden toevoegen',
        'group_photo' => 'Groepsfoto',
        'delete_photo' => 'Foto verwijderen',
        'edit_group_name' => 'Groepsnaam bewerken',
        'save_group_name' => 'Groepsnaam opslaan',
        'edit_description' => 'Beschrijving bewerken',
        'save_description' => 'Beschrijving opslaan',
        'link_options' => 'Linkopties',
        'link_name' => 'Naam van de link',
        'remove_member' => ':member verwijderen',
        'member_actions' => 'Acties voor :member',
        'search_conversations' => 'Gesprekken zoeken',
    ],

    'recording' => [
        'delete_question' => 'Deze opname verwijderen?',
        'keep' => 'Behouden',
        'voice_message' => 'Spraakbericht',
        'video_message' => 'Videobericht',
        'record_voice' => 'Spraakbericht opnemen',
        'record_video' => 'Videobericht opnemen',
        'recorder' => 'Recorder',
        'starting' => 'Geef toegang om door te gaan…',
        'recording' => 'Opname loopt',
        'paused' => 'Gepauzeerd',
        'sending' => 'Verzenden…',
        'start' => 'Opname starten',
        'pause' => 'Pauzeren',
        'resume' => 'Hervatten',
        'stop' => 'Stoppen',
        'retake' => 'Opnieuw opnemen',
        'delete' => 'Verwijderen',
        'send' => 'Verzenden',
        'preview' => 'Beluister of bekijk vóór het verzenden',
        'live_preview' => 'Camerabeeld',
        'camera_label' => 'Camera',
        'microphone_label' => 'Microfoon',
        'camera' => 'Camera :number',
        'microphone' => 'Microfoon :number',
        'seek' => 'Spoelen',
        'fullscreen' => 'Volledig scherm',
        'audio_unsupported' => 'Je browser kan deze audio niet afspelen.',
        'denied' => 'Toegang tot camera of microfoon is geweigerd. Sta dit toe in je browserinstellingen.',
        'no_device' => 'Geen camera of microfoon beschikbaar.',
        'unsupported' => 'Je browser ondersteunt geen opnames.',
        'insecure' => 'Voor opnemen is een beveiligde verbinding (HTTPS) nodig.',
        'failed' => 'De opname kon niet worden verzonden. Probeer opnieuw.',
        'too_large' => 'De video is groter dan :size MB.',
        'too_long' => 'De video is langer dan :seconds seconden.',
        'unavailable' => 'Deze server kan geen spraak- of videoberichten ontvangen.',
    ],

    'drop' => [
        'here' => 'Sleep bestanden hierheen om ze bij te voegen',
        'busy' => 'Wacht tot de huidige upload klaar is.',
        'unavailable' => 'Je kunt hier geen bestanden bijvoegen.',
    ],
    'important' => [
        'mark' => 'Markeren als belangrijk',
        'unmark' => 'Markering verwijderen',
        'badge' => 'Belangrijk',
        'title' => 'Belangrijke berichten',
        'empty' => 'Berichten die je als belangrijk markeert, verschijnen hier. Alleen jij kunt ze zien.',
        'more' => 'Meer tonen',
    ],

    'pins' => [
        'title' => 'Vastgezet bericht',
        'pin' => 'Vastzetten',
        'unpin' => 'Losmaken',
        'all' => 'Vastgezette berichten',
        'close' => 'Sluiten',
        'unpin_all' => 'Alles losmaken',
        'heading' => 'Dit bericht vastzetten?',
        'also_for' => 'Ook vastzetten voor :name',
        'cancel' => 'Annuleren',
        'you_pinned' => 'Je hebt een bericht vastgezet',
        'pinned_by' => ':name heeft een bericht vastgezet',
        'line' => 'Bericht vastgezet',
    ],

    'reactions' => [
        'more' => 'Meer reacties',
        'title' => 'Reacties',
        'quick' => 'Reactie bij dubbeltikken',
        'change' => 'Wijzigen',
        'choose' => 'Kies je reactie bij dubbeltikken',
        'off' => 'Uit',
        'close' => 'Sluiten',
    ],

    'read_info' => [
        'today' => 'Gelezen: vandaag om :time',
        'yesterday' => 'Gelezen: gisteren om :time',
        'on' => 'Gelezen: :date om :time',
        'read' => 'Gelezen',
        'seen_by' => 'Gezien door: :count',
    ],

    'search' => [
        'title' => 'Berichten zoeken',
        'placeholder' => 'Zoeken',
        'close' => 'Sluiten',
        'older' => 'Ouder resultaat',
        'newer' => 'Nieuwer resultaat',
        'counter' => ':current van :total',
        'none' => 'Niets gevonden',
        'from' => 'Van',
        'members' => 'Leden zoeken',
        'anyone' => 'Iedereen',
        'calendar' => 'Ga naar datum',
        'previous_month' => 'Vorige maand',
        'next_month' => 'Volgende maand',
        'list' => 'Als lijst tonen',
        'more' => 'Meer laden',
        'all' => 'Alles',
        'media' => 'Media',
        'files' => 'Bestanden',
        'links' => 'Links',
        'music' => 'Muziek',
        'voice' => 'Spraak',
        'shared' => 'Gedeelde media',
        'date' => 'Datum',
        'show_in_chat' => 'Toon in chat',
        'download' => 'Downloaden',
        'file_name' => 'Zoek op bestandsnaam',
        'hint' => 'Typ om je berichten te doorzoeken',
    ],

    'calendar' => [
        'choose_month' => 'Maand en jaar kiezen',
        'previous_year' => 'Vorig jaar',
        'next_year' => 'Volgend jaar',
        'clear' => 'Datum wissen',
    ],

    'chat_menu' => [
        'no_reply' => 'Geen antwoord nodig',
        'open' => 'Openen',
        'read' => 'Markeren als gelezen',
        'unread' => 'Markeren als ongelezen',
        'info' => 'Info',
        'cancel' => 'Annuleren',
    ],

    'mute' => [
        'mute' => 'Meldingen dempen',
        'unmute' => 'Meldingen inschakelen',
        'muted' => 'Gedempt',
        'mentions' => 'Vermeldingen van jou geven nog steeds een melding.',
        'hour' => '1 uur',
        'hours' => '8 uur',
        'week' => '1 week',
        'forever' => 'Totdat ik ze aanzet',
    ],

    'history' => [
        'unread' => 'Ongelezen berichten',
        'first_unread' => 'Eerste ongelezen bericht',
        'latest' => 'Naar de nieuwste berichten',
        'latest_new' => 'Naar de nieuwste berichten (:count nieuw)',
    ],

    'reorder' => [
        'earlier' => ':file naar voren',
        'later' => ':file naar achteren',
        'moved' => ':file staat nu op plaats :position van :total',
    ],

    'next_unread' => [
        'pull' => 'Trek omhoog voor de volgende ongelezen chat',
        'release' => 'Laat los om de volgende chat te openen',
        'none' => 'Geen andere ongelezen chats',
    ],

    'mentions' => [
        'label' => 'Lid vermelden',
    ],
];
