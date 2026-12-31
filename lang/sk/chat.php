<?php

return [

    'labels' => [
        'tampered' => 'Túto správu nemožno zobraziť: neprešla bezpečnostnou kontrolou.',
        'self_read_only' => 'Uložené správy slúžia na ukladanie: preposielajte sem správy, ktoré chcete uchovať.',
        'writing_unavailable' => 'V tomto zobrazení zatiaľ nemožno písať.',
        'only_admins_can_send' => 'Správy môžu posielať iba správcovia',
        'video_unsupported' => 'Váš prehliadač nepodporuje prehrávanie videa HTML5.',
        'validation_error' => 'Chyba pri overovaní údajov: :error',
        'upload_failed' => 'Súbor sa nepodarilo nahrať.',
        'this_app' => 'táto aplikácia',
        'edited' => 'upravené',
        'message_actions' => 'Možnosti správy',
        'you_replied_to_yourself' => 'Odpovedali ste na vlastnú správu',
        'participant_replied_to_you' => ':sender vám odpovedá',
        'participant_replied_to_themself' => ':sender odpovedá na vlastnú správu',
        'participant_replied_other_participant' => ':sender odpovedá na správu od používateľa :receiver',
        'you' => 'Vy',
        'user' => 'Používateľ',
        'replying_to' => 'Odpovedáte na správu od používateľa :participant',
        'replying_to_yourself' => 'Odpovedáte na vlastnú správu',
        'attachment' => 'Príloha',
    ],
    'inputs' => [
        'message' => [
            'label' => 'Správa',
            'placeholder' => 'Napíšte správu',
        ],
        'media' => [
            'label' => 'Médiá',
            'placeholder' => 'Médiá',
        ],
        'files' => [
            'label' => 'Súbory',
            'placeholder' => 'Súbory',
        ],
    ],
    'message_groups' => [
        'today' => 'Dnes',
        'yesterday' => 'Včera',
    ],
    'date_formats' => [
        'date' => 'j. n. Y',
        'date_time' => 'j. n. Y H:i',
    ],
    'emoji_picker' => [
        'categoriesLabel' => 'Kategórie',
        'emojiUnsupportedMessage' => 'Váš prehliadač nepodporuje farebné emoji.',
        'favoritesLabel' => 'Obľúbené',
        'loadingMessage' => 'Načítava sa…',
        'networkErrorMessage' => 'Emoji sa nepodarilo načítať.',
        'regionLabel' => 'Výber emoji',
        'searchDescription' => 'Keď sa zobrazia výsledky vyhľadávania, vyberte položku šípkami nahor a nadol a výber potvrďte klávesom Enter.',
        'searchLabel' => 'Hľadať',
        'searchResultsLabel' => 'Výsledky vyhľadávania',
        'skinToneDescription' => 'Po rozbalení vyberte položku šípkami nahor a nadol a výber potvrďte klávesom Enter.',
        'skinToneLabel' => 'Vyberte odtieň pokožky (teraz {skinTone})',
        'skinTonesLabel' => 'Odtiene pokožky',
        'skinTones' => [
            'Predvolený',
            'Svetlý',
            'Stredne svetlý',
            'Stredný',
            'Stredne tmavý',
            'Tmavý',
        ],
        'categories' => [
            'custom' => 'Vlastné',
            'smileys-emotion' => 'Smajlíky a emotikony',
            'people-body' => 'Ľudia a telo',
            'animals-nature' => 'Zvieratá a príroda',
            'food-drink' => 'Jedlo a nápoje',
            'travel-places' => 'Cestovanie a miesta',
            'activities' => 'Aktivity',
            'objects' => 'Predmety',
            'symbols' => 'Symboly',
            'flags' => 'Vlajky',
        ],
    ],
    'actions' => [
        'copy_message' => [
            'label' => 'Kopírovať',
            'success_message' => 'Správa sa skopírovala',
            'prompt' => 'Kopírovať správu',
        ],
        'download_attachment' => [
            'label' => 'Stiahnuť',
        ],
        'edit_message' => [
            'label' => 'Upraviť',
            'heading' => 'Upraviť správu',
            'save' => 'Uložiť',
            'cancel' => 'Zrušiť',
        ],
        'react' => [
            'label' => 'Reagovať pomocou :emoji',
        ],
        'open_group_info' => [
            'label' => 'Informácie o skupine',
        ],
        'open_chat_info' => [
            'label' => 'Informácie o čete',
        ],
        'close_chat' => [
            'label' => 'Zavrieť čet',
        ],
        'clear_chat' => [
            'label' => 'Vymazať históriu četu',
            'confirmation_message' => 'Naozaj chcete vymazať históriu četu? Vymaže sa iba u vás. Ostatným účastníkom zostane zachovaná.',
        ],
        'delete_chat' => [
            'label' => 'Odstrániť čet',
            'confirmation_message' => 'Naozaj chcete odstrániť tento čet? Odstráni sa iba u vás. Ostatným účastníkom zostane zachovaný.',
        ],
        'delete_for_everyone' => [
            'label' => 'Odstrániť všetkým',
            'confirmation_message' => 'Naozaj?',
        ],
        'delete_for_me' => [
            'label' => 'Odstrániť u mňa',
            'confirmation_message' => 'Naozaj?',
        ],
        'delete_message' => [
            'label' => 'Odstrániť',
            'heading' => 'Odstrániť správu?',
            'heading_many' => 'Odstrániť vybrané správy?',
            'also_for' => 'Odstrániť aj pre používateľa :name',
            'cancel' => 'Zrušiť',
            'confirm' => 'Odstrániť',
            'deleted_quote' => 'Správa bola odstránená',
        ],
        'forward' => [
            'label' => 'Preposlať',
            'select' => 'Vybrať',
            'from' => 'Preposlané od',
            'heading' => 'Preposlať správy (:count)',
            'search' => 'Hľadať čety a ľudí',
            'saved' => 'Uložené správy',
            'hide_name' => 'Skryť meno odosielateľa',
            'hide_captions' => 'Skryť popisy',
            'comment' => 'Pridať komentár',
            'send' => 'Odoslať',
            'sent' => 'Preposlané. Počet četov: :count',
            'file_failed' => 'Nepreposlané: tento server nedokázal spracovať jeden zo súborov.',
            'cancel' => 'Zrušiť',
            'selected' => 'Vybrané:',
        ],
        'quote' => [
            'label' => 'Citovať',
            'heading' => 'Označte časť na citovanie',
            'confirm' => 'Citovať vybrané',
            'cancel' => 'Zrušiť',
            'jump' => 'Zobraziť citovanú správu',
        ],
        'reply' => [
            'label' => 'Odpovedať',
        ],
        'exit_group' => [
            'label' => 'Opustiť skupinu',
            'confirmation_message' => 'Naozaj chcete opustiť túto skupinu?',
        ],
        'upload_file' => [
            'label' => 'Súbor',
        ],
        'upload_media' => [
            'label' => 'Fotky a videá',
        ],
    ],
    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Čet so sebou ani súkromný čet nemožno opustiť.',
        'owner_cannot_exit_conversation' => 'Vlastník nemôže opustiť čet.',
        'rate_limit' => 'Príliš veľa pokusov. Chvíľu počkajte.',
        'conversation_not_found' => 'Čet sa nenašiel.',
        'conversation_id_required' => 'Vyžaduje sa identifikátor četu.',
        'invalid_conversation_input' => 'Neplatné údaje četu.',
        'replies_unavailable' => 'V tomto čete sa nedajú posielať správy.',
    ],
    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Príloha sa zobrazí po prijatí žiadosti.',
            'heading' => 'Žiadosť o čet',
            'description' => 'Ak chcete odpovedať, otvorte čet a prijmite žiadosť.',
            'outgoing_notice' => 'Žiadosť o čet stále čaká na prijatie. Príjemca si môže správy prečítať skôr, než sa pripojí.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Prijať',
            ],
            'dismiss' => [
                'label' => 'Odmietnuť',
            ],
        ],
        'messages' => [
            'accepted' => 'Žiadosť o čet bola prijatá.',
            'dismissed' => 'Žiadosť o čet bola odmietnutá.',
            'accept_required' => 'Pred odoslaním správ prijmite túto žiadosť o čet.',
            'unavailable' => 'Tejto osobe teraz nemôžete poslať žiadosť o čet.',
            'pending_limit' => 'Limit správ pred prijatím žiadosti je :limit. Zostáva odoslať: :remaining.',
            'some_not_sent' => 'Počet príjemcov, ktorým sa správa neodoslala: :count. Žiadosť o čet teraz nie je možné poslať.',
        ],
    ],
    'info' => [
        'heading' => [
            'label' => 'Informácie o čete',
        ],
        'actions' => [
            'message' => ['label' => 'Správa'],
            'search' => ['label' => 'Hľadať'],
            'more' => ['label' => 'Viac'],
            'delete_chat' => [
                'label' => 'Odstrániť čet',
                'confirmation_message' => 'Naozaj chcete odstrániť tento čet? Odstráni sa iba u vás. Ostatným účastníkom zostane zachovaný.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Povolené sú iba súkromné čety a čety so sebou.',
        ],
    ],
    'group' => [
        'verified' => 'Overená skupina',
        'announcement' => 'Oznámenie',
        'invite_message' => [
            'labels' => [
                'type' => 'Pozvánka do skupinového četu',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Zobraziť skupinu',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Informácie o skupine',
            ],
            'labels' => [
                'members' => 'Členovia',
                'add_description' => 'Pridať popis skupiny',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Názov skupiny',
                    'placeholder' => 'Zadajte názov',
                ],
                'description' => [
                    'label' => 'Popis',
                    'placeholder' => 'Nepovinné',
                ],
                'photo' => [
                    'label' => 'Fotka',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Naozaj chcete odstrániť fotku?',
                ],
                'delete_group' => [
                    'label' => 'Odstrániť skupinu',
                    'confirmation_message' => 'Naozaj chcete odstrániť túto skupinu?',
                    'helper_text' => 'Pred odstránením skupiny z nej musíte odobrať všetkých členov.',
                ],
                'add_members' => [
                    'label' => 'Pridať členov',
                ],
                'group_permissions' => [
                    'label' => 'Oprávnenia skupiny',
                ],
                'invite_via_link' => [
                    'label' => 'Pozvať do skupiny cez odkaz',
                ],
                'exit_group' => [
                    'label' => 'Opustiť skupinu',
                    'confirmation_message' => 'Naozaj chcete opustiť túto skupinu?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Nemáte oprávnenie upravovať túto skupinu.',
                'invalid_conversation_type_error' => 'Povolené sú iba skupinové čety.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Členovia',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hľadať',
                    'placeholder' => 'Hľadať členov',
                ],
            ],
            'labels' => [
                'members' => 'Členovia',
                'owner' => 'Vlastník',
                'admin' => 'Správca',
                'no_members_found' => 'Nenašli sa žiadni členovia',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Napísať sebe',
                ],
                'send_message_to_member' => [
                    'label' => 'Napísať používateľovi :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Odobrať rolu správcu',
                    'confirmation_message' => 'Naozaj chcete používateľovi :member odobrať rolu správcu?',
                ],
                'make_admin' => [
                    'label' => 'Vymenovať za správcu',
                    'confirmation_message' => 'Naozaj chcete používateľa :member vymenovať za správcu?',
                ],
                'remove_from_group' => [
                    'label' => 'Odobrať',
                    'confirmation_message' => 'Naozaj chcete používateľa :member odobrať z tejto skupiny?',
                ],
                'block_member' => [
                    'label' => 'Zablokovať člena',
                    'confirmation_message' => 'Naozaj chcete používateľa :member v tejto skupine zablokovať?',
                ],
                'ban_member' => [
                    'label' => 'Zablokovať člena',
                    'confirmation_message' => 'Naozaj chcete používateľa :member v tejto skupine zablokovať?',
                ],
                'past_members' => [
                    'label' => 'Bývalí členovia',
                ],
                'blocked_members' => [
                    'label' => 'Zablokovaní členovia',
                ],
                'banned_members' => [
                    'label' => 'Zablokovaní členovia',
                ],
                'load_more' => [
                    'label' => 'Načítať ďalšie',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Povolené sú iba skupinové čety.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Pridať členov',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hľadať',
                    'placeholder' => 'Hľadať',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Uložiť',
                ],
                'invite_via_link' => [
                    'label' => 'Pozvať do skupiny cez odkaz',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Povolené sú iba skupinové čety.',
                'members_limit_error' => 'Maximálny počet členov je :count.',
                'member_already_exists' => 'Tento používateľ už je v skupine.',
                'member_blocked' => 'Tento používateľ je v skupine zablokovaný.',
                'group_add_privacy_denied' => 'Používateľ :member nedovoľuje ostatným, aby ho pridávali do skupín.',
                'group_add_contacts_only' => 'S používateľom :member si ešte nepíšete, preto ho nemôžete pridať.',
                'group_add_contacts_only_invite' => 'S používateľom :member si ešte nepíšete, preto ho nemôžete pridať. Pošlite mu odkaz s pozvánkou do skupiny.',
                'contacts_only_hint' => 'Pridať môžete iba ľudí, s ktorými si už píšete.',
                'contacts_only_hint_invite' => 'Pridať môžete iba ľudí, s ktorými si už píšete. Ostatní sa môžu pripojiť cez odkaz s pozvánkou.',
                'contacts_only_hint_after_create' => 'Pridať môžete iba ľudí, s ktorými si už píšete. Vytvorte skupinu a potom ostatným pošlite odkaz s pozvánkou.',
                'contacts_only_label' => 'Ešte si nepíšete',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Oprávnenia',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hľadať',
                    'placeholder' => 'Hľadať',
                ],
            ],
            'labels' => [
                'members_can' => 'Členovia môžu',
                'admins_can' => 'Správcovia môžu',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Upravovať informácie o skupine',
                    'helper_text' => 'Zahŕňa názov, ikonu a popis',
                ],
                'send_messages' => [
                    'label' => 'Posielať správy',
                ],
                'add_other_members' => [
                    'label' => 'Pridávať ďalších členov',
                ],
                'invite_others_via_link' => [
                    'label' => 'Pozývať ostatných cez odkaz',
                    'helper_text' => 'Povoliť členom kopírovať a posielať hlavný odkaz s pozvánkou do skupiny',
                ],
                'admin_approval' => [
                    'label' => 'Schvaľovať nových členov',
                    'helper_text' => 'Vyžadovať súhlas správcu pri pripojení cez odkaz s pozvánkou',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Odkazy s pozvánkou',
            ],
            'labels' => [
                'description' => 'Každý, kto má účet, môže otvoriť jeden z týchto odkazov a pripojiť sa ku skupine podľa nastavení prístupu.',
                'primary_link' => 'Hlavný odkaz',
                'admin_approval_enabled' => 'Na pripojenie k tejto skupine je potrebný súhlas správcu.',
                'admin_approval_disabled' => 'K tejto skupine sa možno pripojiť bez súhlasu správcu.',
                'primary_link_usage_empty' => 'Zatiaľ sa nikto nepripojil',
                'primary_link_usage_limited' => 'Použitia: :usages z :limit',
                'primary_link_usage_total' => 'Počet pripojených členov: :usages',
                'group_access' => 'Prístup ku skupine',
                'group_access_requires_approval' => 'Ľudia, ktorí otvoria tieto odkazy, budú na pripojenie potrebovať súhlas správcu.',
                'group_access_open' => 'Ľudia, ktorí otvoria tieto odkazy, sa môžu pripojiť hneď.',
                'join_requests' => 'Žiadosti o pripojenie',
                'join_requests_helper' => 'Pozrite si, kto požiadal o pripojenie k tejto skupine.',
                'additional_links' => 'Ďalšie odkazy',
                'additional_links_helper' => 'Vytvorte ďalšie odkazy s pozvánkou a pre každý nastavte čas platnosti a limit použití.',
                'additional_link_usage_limited' => 'Použitia: :usages z :limit',
                'additional_link_usage_total' => 'Počet použití: :usages',
                'additional_link_expires' => 'Platnosť vyprší :time',
                'additional_link_never_expires' => 'Platí neobmedzene',
                'additional_links_empty' => 'Zatiaľ tu nie sú žiadne ďalšie odkazy. Vytvorte odkaz na časovo obmedzenú kampaň, dočasnú pozvánku alebo súkromný nábor členov.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Oprávnenia skupiny',
                ],
                'send_via_chat' => [
                    'label' => 'Poslať odkaz v čete',
                ],
                'copy_link' => [
                    'label' => 'Kopírovať odkaz',
                ],
                'reset_link' => [
                    'label' => 'Obnoviť odkaz',
                ],
                'create_new_link' => [
                    'label' => 'Vytvoriť nový odkaz',
                ],
                'load_more' => [
                    'label' => 'Načítať ďalšie',
                ],
            ],
            'messages' => [
                'copied_success' => 'Odkaz s pozvánkou sa skopíroval.',
                'copy_prompt' => 'Skopírujte tento odkaz',
                'reset_success' => 'Odkaz s pozvánkou do skupiny sa obnovil.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nový odkaz s pozvánkou',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Názov odkazu (nepovinné)',
                        'helper_text' => 'Tento názov vidia iba správcovia.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Platnosť odkazu',
                    ],
                    'usage' => [
                        'label' => 'Limit pripojení',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 hodina',
                        '1_day' => '1 deň',
                        '1_week' => '1 týždeň',
                        'never' => 'Nikdy',
                    ],
                    'usage' => [
                        'unlimited' => 'Bez obmedzenia',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Naďalej platia nastavenia prístupu ku skupine. K verejným skupinám sa možno pripojiť hneď. V súkromných skupinách a skupinách vyžadujúcich schválenie sa vytvorí žiadosť o pripojenie.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Vytvoriť odkaz',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Odkaz s pozvánkou sa vytvoril.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Odkaz s pozvánkou',
                ],
                'labels' => [
                    'link' => 'Odkaz',
                    'created_by' => 'Autor odkazu',
                    'unknown' => 'Neznámy',
                    'uses' => 'Použitia',
                    'limit' => 'Limit',
                    'unlimited' => 'Bez obmedzenia',
                    'expires' => 'Koniec platnosti',
                    'never' => 'Nikdy',
                    'keep_current' => 'Ponechať: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Upraviť odkaz',
                    ],
                    'save' => [
                        'label' => 'Uložiť zmeny',
                    ],
                    'copy_link' => [
                        'label' => 'Kopírovať odkaz',
                    ],
                    'share_link' => [
                        'label' => 'Zdieľať odkaz',
                    ],
                    'revoke' => [
                        'label' => 'Zrušiť platnosť odkazu',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Odkaz s pozvánkou bol upravený.',
                    'limit_too_low' => 'Zvoľte limit vyšší ako doterajší počet použití (:count).',
                    'copied_success' => 'Odkaz s pozvánkou sa skopíroval.',
                    'copy_prompt' => 'Skopírujte tento odkaz',
                    'revoke_confirmation' => 'Naozaj chcete zrušiť platnosť tohto odkazu s pozvánkou?',
                    'revoked_success' => 'Platnosť odkazu s pozvánkou bola zrušená.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Poslať odkaz s pozvánkou',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Hľadať používateľov',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Odoslať',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Pripojte sa ku skupine „:group“ cez tento odkaz: :url',
                    'unavailable_left' => 'Používateľ :member opustil skupinu. Ak sa chce znova pripojiť, musí odkaz s pozvánkou otvoriť osobne.',
                    'unavailable_removed' => 'Používateľ :member bol z tejto skupiny odobratý, preto mu nemožno poslať odkaz s pozvánkou.',
                    'unavailable_blocked' => 'Používateľ :member je v tejto skupine zablokovaný, preto mu nemožno poslať odkaz s pozvánkou.',
                    'sent_success' => 'Odkaz s pozvánkou sa odoslal. Počet četov: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Máte pozvánku do skupiny',
                    'group_fallback' => 'Skupina',
                    'invite_title' => 'Pozvánka do skupinového četu',
                    'members_count' => 'Počet členov: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Zrušiť',
                    ],
                    'continue' => [
                        'label' => 'Pokračovať',
                    ],
                    'join_group' => [
                        'label' => 'Pripojiť sa ku skupine',
                    ],
                    'request_to_join' => [
                        'label' => 'Požiadať o pripojenie',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Máte pozvánku do tejto skupiny v aplikácii :app.',
                    'join_directly' => 'Cez tento odkaz sa môžete ku skupine pripojiť hneď.',
                    'request_required' => 'Nových členov musí pred pripojením ku skupine schváliť správca.',
                    'request_pending' => 'Vaša žiadosť o pripojenie čaká na schválenie správcom.',
                    'request_submitted' => 'Vaša žiadosť o pripojenie bola odoslaná správcom skupiny.',
                    'join_blocked' => 'Cez tento odkaz sa teraz nemôžete pripojiť k tejto skupine.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Žiadosti o pripojenie',
                ],
                'labels' => [
                    'description' => 'Skontrolujte a vybavte žiadosti ľudí, ktorí sa chcú pripojiť k tejto skupine cez odkaz s pozvánkou.',
                    'review' => 'Skontrolovať',
                    'summary' => 'žiadosť o pripojenie|žiadosti o pripojenie|žiadostí o pripojenie',
                    'unknown_user' => 'Neznámy používateľ',
                    'requested_at' => 'Žiadosť podaná :time',
                    'via_invite_link' => 'cez odkaz s pozvánkou',
                    'empty_state' => 'Na vybavenie teraz nečakajú žiadne žiadosti o pripojenie.',
                    'count' => ':count žiadosť o pripojenie|:count žiadosti o pripojenie|:count žiadostí o pripojenie',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Pridať do skupiny',
                    ],
                    'approve_all' => [
                        'label' => 'Prijať všetky',
                        'confirmation_message' => 'Naozaj chcete prijať všetky čakajúce žiadosti o pripojenie?',
                    ],
                    'dismiss' => [
                        'label' => 'Odmietnuť',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Skryť panel žiadostí o pripojenie',
                    ],
                    'dismiss_all' => [
                        'label' => 'Odmietnuť všetky',
                        'confirmation_message' => 'Naozaj chcete odmietnuť všetky čakajúce žiadosti o pripojenie?',
                    ],
                    'load_more' => [
                        'label' => 'Načítať ďalšie',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Počet neschválených žiadostí: :count. Skupina je plná alebo odkaz s pozvánkou už neplatí.',
                    'invite_inactive' => 'Tento odkaz s pozvánkou už neplatí, preto žiadosť nemožno schváliť.',
                    'approved_success' => 'Žiadosť o pripojenie bola schválená.',
                    'approved_all_success' => 'Schválená :count žiadosť o pripojenie.|Schválené :count žiadosti o pripojenie.|Schválených :count žiadostí o pripojenie.',
                    'dismissed_success' => 'Žiadosť o pripojenie bola odmietnutá.',
                    'dismissed_all_success' => 'Odmietnutá :count žiadosť o pripojenie.|Odmietnuté :count žiadosti o pripojenie.|Odmietnutých :count žiadostí o pripojenie.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Pripojiť sa ku skupine',
                ],
                'labels' => [
                    'default_group_name' => 'Skupina',
                    'members_count' => ':count člen|:count členovia|:count členov',
                    'more_members' => ':count ďalší člen|:count ďalší členovia|:count ďalších členov',
                    'already_member' => 'Už ste členom tejto skupiny.',
                    'join_blocked' => 'S touto pozvánkou sa teraz nemôžete pripojiť k tejto skupine.',
                    'pending_review' => 'Vaša žiadosť o pripojenie už čaká na posúdenie správcom.',
                    'requires_approval' => 'Nových členov musí pred pripojením ku skupine schváliť správca.',
                    'open_access' => 'K tejto skupine sa môžete pripojiť hneď.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Zrušiť',
                    ],
                    'open_group' => [
                        'label' => 'Otvoriť skupinu',
                    ],
                    'request_pending' => [
                        'label' => 'Žiadosť čaká na vybavenie',
                    ],
                    'request_to_join' => [
                        'label' => 'Požiadať o pripojenie',
                    ],
                    'join_group' => [
                        'label' => 'Pripojiť sa ku skupine',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Tento odkaz s pozvánkou už neplatí.',
                    'join_blocked' => 'S touto pozvánkou sa teraz nemôžete pripojiť k tejto skupine.',
                    'pending_request' => 'Vaša žiadosť o pripojenie už čaká na vybavenie.',
                    'request_sent' => 'Vaša žiadosť o pripojenie bola odoslaná správcom.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Bývalí členovia',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hľadať bývalých členov',
                ],
            ],
            'labels' => [
                'no_results' => 'Nenašli sa žiadni bývalí členovia',
                'reason_left' => 'Odchod zo skupiny',
                'reason_removed' => 'Odobratie správcom',
                'reason_blocked' => 'Zablokovanie správcom',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Zablokovaní členovia',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hľadať zablokovaných členov',
                ],
            ],
            'labels' => [
                'no_results' => 'Nenašli sa žiadni zablokovaní členovia',
                'helper' => 'Zablokovaní členovia sa môžu znova pripojiť až po odblokovaní.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Odblokovať',
                    'confirmation_message' => 'Naozaj chcete používateľa :member odblokovať?',
                ],
            ],
            'messages' => [
                'unblocked_success' => 'Používateľ :member sa môže znova pripojiť cez odkaz s pozvánkou do skupiny.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Zablokovaní členovia',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hľadať zablokovaných členov',
                ],
            ],
            'labels' => [
                'no_results' => 'Nenašli sa žiadni zablokovaní členovia',
                'helper' => 'Zablokovaní členovia sa môžu znova pripojiť až po odblokovaní.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Odblokovať',
                    'confirmation_message' => 'Naozaj chcete používateľa :member odblokovať?',
                ],
            ],
            'messages' => [
                'unbanned_success' => 'Používateľ :member sa môže znova pripojiť cez odkaz s pozvánkou do skupiny.',
            ],
        ],
    ],
    'accessibility' => [
        'loading' => 'Načítava sa…',
        'unread_count' => 'Počet neprečítaných správ',
        'unread_dot' => 'Indikátor neprečítaných správ',
        'disappearing' => 'Miznúce správy',
        'close' => 'Zavrieť',
        'back' => 'Späť',
        'message' => 'Správa',
        'chat_options' => 'Možnosti četu',
        'more_options' => 'Ďalšie možnosti',
        'new_chat' => 'Nový čet',
        'home' => 'Domov',
        'emoji' => 'Emoji',
        'attach' => 'Priložiť',
        'send' => 'Odoslať',
        'send_like' => 'Poslať „Páči sa mi to“',
        'remove_upload' => 'Odobrať súbor :file',
        'cancel_reply' => 'Zrušiť odpoveď',
        'play' => 'Prehrať',
        'pause' => 'Pozastaviť',
        'mute' => 'Stlmiť',
        'download' => 'Stiahnuť súbor :file',
        'add_media' => 'Pridať fotky a videá',
        'add_files' => 'Pridať súbory',
        'group_photo' => 'Fotka skupiny',
        'delete_photo' => 'Odstrániť fotku',
        'edit_group_name' => 'Upraviť názov skupiny',
        'save_group_name' => 'Uložiť názov skupiny',
        'edit_description' => 'Upraviť popis',
        'save_description' => 'Uložiť popis',
        'link_options' => 'Možnosti odkazu',
        'link_name' => 'Názov odkazu',
        'remove_member' => 'Odobrať používateľa :member',
        'member_actions' => 'Akcie pre používateľa :member',
        'search_conversations' => 'Hľadať v četoch',
    ],

    'recording' => [
        'delete_question' => 'Odstrániť túto nahrávku?',
        'keep' => 'Ponechať',
        'voice_message' => 'Hlasová správa',
        'video_message' => 'Videospráva',
        'record_voice' => 'Nahrať hlasovú správu',
        'record_video' => 'Nahrať videosprávu',
        'recorder' => 'Nahrávač',
        'starting' => 'Na pokračovanie povoľte prístup…',
        'recording' => 'Nahráva sa',
        'paused' => 'Pozastavené',
        'sending' => 'Odosiela sa…',
        'start' => 'Začať nahrávať',
        'pause' => 'Pozastaviť',
        'resume' => 'Pokračovať',
        'stop' => 'Zastaviť',
        'retake' => 'Nahrať znova',
        'delete' => 'Odstrániť',
        'send' => 'Odoslať',
        'preview' => 'Pred odoslaním si vypočujte alebo pozrite',
        'live_preview' => 'Náhľad kamery',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofón',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofón :number',
        'seek' => 'Posun',
        'fullscreen' => 'Celá obrazovka',
        'audio_unsupported' => 'Prehliadač tento zvuk nedokáže prehrať.',
        'denied' => 'Prístup ku kamere alebo mikrofónu bol zamietnutý. Povoľte ho v nastaveniach prehliadača.',
        'no_device' => 'Nie je dostupná žiadna kamera ani mikrofón.',
        'unsupported' => 'Prehliadač nahrávanie nepodporuje.',
        'insecure' => 'Nahrávanie vyžaduje zabezpečené pripojenie (HTTPS).',
        'failed' => 'Nahrávku sa nepodarilo odoslať. Skúste to znova.',
        'too_large' => 'Video je väčšie ako :size MB.',
        'too_long' => 'Video je dlhšie ako :seconds sekúnd.',
        'unavailable' => 'Tento server nemôže prijímať hlasové ani video správy.',
    ],

    'drop' => [
        'here' => 'Presuňte sem súbory a priložte ich',
        'busy' => 'Počkajte na dokončenie nahrávania.',
        'unavailable' => 'Tu nie je možné prikladať súbory.',
    ],
    'important' => [
        'mark' => 'Označiť ako dôležité',
        'unmark' => 'Zrušiť označenie',
        'badge' => 'Dôležité',
        'title' => 'Dôležité správy',
        'empty' => 'Tu sa zobrazia správy, ktoré označíte ako dôležité. Vidíte ich len vy.',
        'more' => 'Zobraziť ďalšie',
    ],

    'pins' => [
        'title' => 'Pripnutá správa',
        'pin' => 'Pripnúť',
        'unpin' => 'Odopnúť',
        'all' => 'Pripnuté správy',
        'close' => 'Zavrieť',
        'unpin_all' => 'Odopnúť všetko',
        'heading' => 'Pripnúť túto správu?',
        'also_for' => 'Pripnúť aj pre používateľa :name',
        'cancel' => 'Zrušiť',
        'you_pinned' => 'Pripli ste správu',
        'pinned_by' => 'Používateľ :name pripol správu',
        'line' => 'Pripnutá správa',
    ],

    'reactions' => [
        'more' => 'Ďalšie reakcie',
        'title' => 'Reakcie',
        'quick' => 'Reakcia dvojitým ťuknutím',
        'change' => 'Zmeniť',
        'choose' => 'Vyberte reakciu pre dvojité ťuknutie',
        'off' => 'Vypnuté',
        'close' => 'Zavrieť',
    ],

    'read_info' => [
        'today' => 'Prečítané: dnes o :time',
        'yesterday' => 'Prečítané: včera o :time',
        'on' => 'Prečítané: :date o :time',
        'read' => 'Prečítané',
        'seen_by' => 'Videli: :count',
    ],

    'search' => [
        'title' => 'Hľadať správy',
        'placeholder' => 'Hľadať',
        'close' => 'Zavrieť',
        'older' => 'Starší výsledok',
        'newer' => 'Novší výsledok',
        'counter' => ':current z :total',
        'none' => 'Nič sa nenašlo',
        'from' => 'Od',
        'members' => 'Hľadať členov',
        'anyone' => 'Všetci',
        'calendar' => 'Prejsť na dátum',
        'previous_month' => 'Predchádzajúci mesiac',
        'next_month' => 'Ďalší mesiac',
        'list' => 'Zobraziť ako zoznam',
        'more' => 'Načítať ďalšie',
        'all' => 'Všetko',
        'media' => 'Médiá',
        'files' => 'Súbory',
        'links' => 'Odkazy',
        'music' => 'Hudba',
        'voice' => 'Hlasové',
        'shared' => 'Zdieľané médiá',
        'date' => 'Dátum',
        'show_in_chat' => 'Zobraziť v čete',
        'download' => 'Stiahnuť',
        'file_name' => 'Hľadať podľa názvu súboru',
        'hint' => 'Píšte a hľadajte v správach',
    ],

    'calendar' => [
        'choose_month' => 'Vybrať mesiac a rok',
        'previous_year' => 'Predchádzajúci rok',
        'next_year' => 'Ďalší rok',
        'clear' => 'Vymazať dátum',
    ],

    'chat_menu' => [
        'no_reply' => 'Odpoveď netreba',
        'open' => 'Otvoriť',
        'read' => 'Označiť ako prečítané',
        'unread' => 'Označiť ako neprečítané',
        'info' => 'Informácie',
        'cancel' => 'Zrušiť',
    ],

    'mute' => [
        'mute' => 'Stlmiť upozornenia',
        'unmute' => 'Zapnúť upozornenia',
        'muted' => 'Stlmené',
        'mentions' => 'Na zmienky o vás budete upozornení aj tak.',
        'hour' => 'Na 1 hodinu',
        'hours' => 'Na 8 hodín',
        'week' => 'Na 1 týždeň',
        'forever' => 'Kým ich nezapnem',
    ],

    'history' => [
        'unread' => 'Neprečítané správy',
        'first_unread' => 'Prvá neprečítaná správa',
        'latest' => 'Prejsť na najnovšie správy',
        'latest_new' => 'Prejsť na najnovšie správy (nových: :count)',
    ],

    'reorder' => [
        'earlier' => 'Posunúť :file skôr',
        'later' => 'Posunúť :file neskôr',
        'moved' => ':file: pozícia :position z :total',
    ],

    'next_unread' => [
        'pull' => 'Potiahnite nahor pre ďalší neprečítaný čet',
        'release' => 'Pustite a otvorí sa ďalší čet',
        'none' => 'Žiadny ďalší neprečítaný čet',
    ],

    'mentions' => [
        'label' => 'Spomenúť člena',
    ],
];
