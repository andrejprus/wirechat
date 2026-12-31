<?php

return [

    /**-------------------------
     * Chat
     *------------------------*/
    'labels' => [
        'tampered' => 'Šio pranešimo parodyti negalima: jis neperėjo saugumo patikros.',
        'self_read_only' => 'Įrašytos žinutės yra tik saugykla: persiųskite čia žinutes, kurias norite pasilikti.',
        'writing_unavailable' => 'Šiame rodinyje rašyti dar negalima.',
        'only_admins_can_send' => 'Žinutes siųsti gali tik administratoriai',
        'video_unsupported' => 'jūsų naršyklė nepalaiko HTML5 vaizdo įrašų',
        'validation_error' => 'Tikrinimo klaida: :error',
        'upload_failed' => 'Failo įkelti nepavyko.',
        'this_app' => 'ši programėlė',
        'edited' => 'redaguota',
        'message_actions' => 'Žinutės veiksmai',

        'you_replied_to_yourself' => 'Jūs atsakėte sau',
        'participant_replied_to_you' => ':sender atsakė jums',
        'participant_replied_to_themself' => ':sender atsakė sau',
        'participant_replied_other_participant' => ':sender: atsakymas naudotojui :receiver',
        'you' => 'Jūs',
        'user' => 'Naudotojas',
        'replying_to' => 'Atsakymas naudotojui :participant',
        'replying_to_yourself' => 'Atsakymas sau',
        'attachment' => 'Priedas',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Žinutė',
            'placeholder' => 'Rašykite žinutę',
        ],
        'media' => [
            'label' => 'Medija',
            'placeholder' => 'Medija',
        ],
        'files' => [
            'label' => 'Failai',
            'placeholder' => 'Failai',
        ],
    ],

    'message_groups' => [
        'today' => 'Šiandien',
        'yesterday' => 'Vakar',

    ],

    // PHP date() formats of dates the server writes out.
    'date_formats' => [
        'date' => 'Y-m-d',
        'date_time' => 'Y-m-d H:i',
    ],

    // Interface of the emoji picker.
    'emoji_picker' => [
        'categoriesLabel' => 'Kategorijos',
        'emojiUnsupportedMessage' => 'Jūsų naršyklė nerodo spalvotų jaustukų.',
        'favoritesLabel' => 'Mėgstami',
        'loadingMessage' => 'Įkeliama…',
        'networkErrorMessage' => 'Nepavyko įkelti jaustukų.',
        'regionLabel' => 'Jaustukų parinkiklis',
        'searchDescription' => 'Kai rodomi paieškos rezultatai, rinkitės rodyklėmis aukštyn ir žemyn, o patvirtinkite klavišu „Enter“.',
        'searchLabel' => 'Ieškoti',
        'searchResultsLabel' => 'Paieškos rezultatai',
        'skinToneDescription' => 'Kai sąrašas išskleistas, rinkitės rodyklėmis aukštyn ir žemyn, o patvirtinkite klavišu „Enter“.',
        'skinToneLabel' => 'Pasirinkite odos atspalvį (dabar {skinTone})',
        'skinTonesLabel' => 'Odos atspalviai',
        'skinTones' => [
            'Numatytasis',
            'Šviesus',
            'Vidutiniškai šviesus',
            'Vidutinis',
            'Vidutiniškai tamsus',
            'Tamsus',
        ],
        'categories' => [
            'custom' => 'Pasirinktiniai',
            'smileys-emotion' => 'Šypsenėlės ir emocijos',
            'people-body' => 'Žmonės ir kūnas',
            'animals-nature' => 'Gyvūnai ir gamta',
            'food-drink' => 'Maistas ir gėrimai',
            'travel-places' => 'Kelionės ir vietos',
            'activities' => 'Veikla',
            'objects' => 'Daiktai',
            'symbols' => 'Simboliai',
            'flags' => 'Vėliavos',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Kopijuoti',
            'success_message' => 'Žinutė nukopijuota',
            'prompt' => 'Nukopijuokite žinutę',
        ],
        'download_attachment' => [
            'label' => 'Atsisiųsti',
        ],
        'edit_message' => [
            'label' => 'Redaguoti',
            'heading' => 'Redaguoti žinutę',
            'save' => 'Įrašyti',
            'cancel' => 'Atšaukti',
        ],
        'react' => [
            'label' => 'Reaguoti: :emoji',
        ],
        'open_group_info' => [
            'label' => 'Grupės informacija',
        ],
        'open_chat_info' => [
            'label' => 'Pokalbio informacija',
        ],
        'close_chat' => [
            'label' => 'Uždaryti pokalbį',
        ],
        'clear_chat' => [
            'label' => 'Išvalyti pokalbio istoriją',
            'confirmation_message' => 'Ar tikrai norite išvalyti savo pokalbio istoriją? Bus išvalytas tik jūsų pokalbis, kitiems dalyviams tai įtakos neturės.',
        ],
        'delete_chat' => [
            'label' => 'Ištrinti pokalbį',
            'confirmation_message' => 'Ar tikrai norite ištrinti šį pokalbį? Pokalbis bus pašalintas tik jūsų pusėje, kitiems dalyviams jis nebus ištrintas.',
        ],

        'delete_for_everyone' => [
            'label' => 'Ištrinti visiems',
            'confirmation_message' => 'Ar tikrai?',
        ],
        'delete_for_me' => [
            'label' => 'Ištrinti man',
            'confirmation_message' => 'Ar tikrai?',
        ],
        'delete_message' => [
            'label' => 'Ištrinti',
            'heading' => 'Ištrinti žinutę?',
            'heading_many' => 'Ištrinti pasirinktas žinutes?',
            'also_for' => 'Ištrinti ir pas :name',
            'cancel' => 'Atšaukti',
            'confirm' => 'Ištrinti',
            'deleted_quote' => 'Žinutė ištrinta',
        ],
        'forward' => [
            'label' => 'Persiųsti',
            'select' => 'Pažymėti',
            'from' => 'Persiųsta nuo',
            'heading' => 'Persiųsti žinutes (:count)',
            'search' => 'Ieškoti pokalbių ir žmonių',
            'saved' => 'Išsaugotos žinutės',
            'hide_name' => 'Slėpti siuntėjo vardą',
            'hide_captions' => 'Slėpti antraštes',
            'comment' => 'Pridėti komentarą',
            'send' => 'Siųsti',
            'sent' => 'Persiųsta. Pokalbių: :count',
            'file_failed' => 'Nepersiųsta: šis serveris negalėjo apdoroti vieno iš failų.',
            'cancel' => 'Atšaukti',
            'selected' => 'Pažymėta:',
        ],
        'quote' => [
            'label' => 'Cituoti',
            'heading' => 'Pažymėkite cituojamą dalį',
            'confirm' => 'Cituoti pažymėtą',
            'cancel' => 'Atšaukti',
            'jump' => 'Rodyti cituojamą žinutę',
        ],
        'reply' => [
            'label' => 'Atsakyti',
        ],

        'exit_group' => [
            'label' => 'Išeiti iš grupės',
            'confirmation_message' => 'Ar tikrai norite išeiti iš šios grupės?',
        ],
        'upload_file' => [
            'label' => 'Failas',
        ],
        'upload_media' => [
            'label' => 'Nuotraukos ir vaizdo įrašai',
        ],
    ],

    'messages' => [

        'cannot_exit_self_or_private_conversation' => 'Iš pokalbio su savimi ar privataus pokalbio išeiti negalima',
        'owner_cannot_exit_conversation' => 'Savininkas negali išeiti iš pokalbio',
        'rate_limit' => 'Per daug bandymų! Neskubėkite',
        'conversation_not_found' => 'Pokalbis nerastas.',
        'conversation_id_required' => 'Būtinas pokalbio ID',
        'invalid_conversation_input' => 'Netinkami pokalbio duomenys.',
        'replies_unavailable' => 'Šiame pokalbyje žinučių siųsti negalima.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Priedas paslėptas, kol nepriimsite šios užklausos.',
            'heading' => 'Žinučių užklausa',
            'description' => 'Kad galėtumėte atsakyti, atverkite pokalbį ir priimkite užklausą.',
            'outgoing_notice' => 'Ši žinučių užklausa dar laukia atsakymo. Gavėjas gali peržiūrėti pokalbį prieš prisijungdamas.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Priimti',
            ],
            'dismiss' => [
                'label' => 'Atmesti',
            ],
        ],
        'messages' => [
            'accepted' => 'Žinučių užklausa priimta.',
            'dismissed' => 'Žinučių užklausa atmesta.',
            'accept_required' => 'Prieš siųsdami žinutes, priimkite šią žinučių užklausą.',
            'unavailable' => 'Šiuo metu negalite siųsti žinučių užklausos šiam asmeniui.',
            'pending_limit' => 'Didžiausias žinučių skaičius, kol užklausa nepriimta: :limit. Dar galite išsiųsti: :remaining.',
            'some_not_sent' => 'Neišsiųsta (gavėjų: :count): šiuo metu žinučių užklausos siųsti negalima.',
        ],
    ],

    /**-------------------------
     * Info Component
     *------------------------*/

    'info' => [
        'heading' => [
            'label' => 'Pokalbio informacija',
        ],
        'actions' => [
            'message' => ['label' => 'Rašyti'],
            'search' => ['label' => 'Ieškoti'],
            'more' => ['label' => 'Daugiau'],
            'delete_chat' => [
                'label' => 'Ištrinti pokalbį',
                'confirmation_message' => 'Ar tikrai norite ištrinti šį pokalbį? Pokalbis bus pašalintas tik jūsų pusėje, kitiems dalyviams jis nebus ištrintas.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Leidžiami tik privatūs pokalbiai ir pokalbiai su savimi',
        ],

    ],

    /**-------------------------
     * Group Folder
     *------------------------*/

    'group' => [
        'verified' => 'Patvirtinta grupė',
        'announcement' => 'Skelbimas',

        'invite_message' => [
            'labels' => [
                'type' => 'Kvietimas į grupės pokalbį',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Peržiūrėti grupę',
                ],
            ],
        ],

        // Group info component
        'info' => [
            'heading' => [
                'label' => 'Grupės informacija',
            ],
            'labels' => [
                'members' => 'Nariai',
                'add_description' => 'Pridėkite grupės aprašymą',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Grupės pavadinimas',
                    'placeholder' => 'Įveskite pavadinimą',
                ],
                'description' => [
                    'label' => 'Aprašymas',
                    'placeholder' => 'Neprivaloma',
                ],
                'photo' => [
                    'label' => 'Nuotrauka',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Ar tikrai norite ištrinti nuotrauką?',
                ],
                'delete_group' => [
                    'label' => 'Ištrinti grupę',
                    'confirmation_message' => 'Ar tikrai norite ištrinti šią grupę?',
                    'helper_text' => 'Kad galėtumėte ištrinti grupę, pirmiausia turite pašalinti visus jos narius.',
                ],
                'add_members' => [
                    'label' => 'Pridėti narių',
                ],
                'group_permissions' => [
                    'label' => 'Grupės leidimai',
                ],
                'invite_via_link' => [
                    'label' => 'Kviesti grupės nuoroda',
                ],
                'exit_group' => [
                    'label' => 'Išeiti iš grupės',
                    'confirmation_message' => 'Ar tikrai norite išeiti iš grupės?',

                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Neturite leidimo redaguoti šios grupės.',
                'invalid_conversation_type_error' => 'Leidžiami tik grupės pokalbiai',
            ],
        ],
        // Members component
        'members' => [
            'heading' => [
                'label' => 'Nariai',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Paieška',
                    'placeholder' => 'Ieškoti narių',
                ],
            ],
            'labels' => [
                'members' => 'Nariai',
                'owner' => 'Savininkas',
                'admin' => 'Administratorius',
                'no_members_found' => 'Narių nerasta',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Rašyti sau',

                ],
                'send_message_to_member' => [
                    'label' => 'Rašyti: :member',

                ],
                'dismiss_admin' => [
                    'label' => 'Atimti administratoriaus teises',
                    'confirmation_message' => 'Ar tikrai norite atimti administratoriaus teises iš šio nario: :member?',
                ],
                'make_admin' => [
                    'label' => 'Suteikti administratoriaus teises',
                    'confirmation_message' => 'Ar tikrai norite suteikti administratoriaus teises šiam nariui: :member?',
                ],
                'remove_from_group' => [
                    'label' => 'Pašalinti',
                    'confirmation_message' => 'Ar tikrai norite pašalinti iš šios grupės šį narį: :member?',
                ],
                'block_member' => [
                    'label' => 'Užblokuoti narį',
                    'confirmation_message' => 'Ar tikrai norite užblokuoti šioje grupėje šį narį: :member?',
                ],
                'ban_member' => [
                    'label' => 'Užblokuoti narį',
                    'confirmation_message' => 'Ar tikrai norite užblokuoti šioje grupėje šį narį: :member?',
                ],
                'past_members' => [
                    'label' => 'Buvę nariai',
                ],
                'blocked_members' => [
                    'label' => 'Užblokuoti nariai',
                ],
                'banned_members' => [
                    'label' => 'Užblokuoti nariai',
                ],
                'load_more' => [
                    'label' => 'Įkelti daugiau',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Leidžiami tik grupės pokalbiai',
            ],
        ],
        // add-Members component
        'add_members' => [
            'heading' => [
                'label' => 'Pridėti narių',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Paieška',
                    'placeholder' => 'Paieška',
                ],
            ],
            'labels' => [

            ],
            'actions' => [
                'save' => [
                    'label' => 'Įrašyti',

                ],
                'invite_via_link' => [
                    'label' => 'Pakviesti į grupę nuoroda',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Leidžiami tik grupės pokalbiai',
                'members_limit_error' => 'Narių skaičius negali viršyti :count',
                'member_already_exists' => 'Jau grupėje',
                'member_blocked' => 'Šioje grupėje užblokuota',
                'group_add_privacy_denied' => ':member neleidžia kitiems pridėti savęs į grupes.',
                'group_add_contacts_only' => ':member dar nėra tarp jūsų pokalbių, todėl pridėti negalite.',
                'group_add_contacts_only_invite' => ':member dar nėra tarp jūsų pokalbių, todėl pridėti negalite. Vietoj to nusiųskite šiam asmeniui grupės kvietimo nuorodą.',
                'contacts_only_hint' => 'Galite pridėti tik tuos žmones, su kuriais jau susirašinėjate.',
                'contacts_only_hint_invite' => 'Galite pridėti tik tuos žmones, su kuriais jau susirašinėjate. Kiti gali prisijungti per kvietimo nuorodą.',
                'contacts_only_hint_after_create' => 'Galite pridėti tik tuos žmones, su kuriais jau susirašinėjate. Sukurkite grupę ir pasidalykite jos kvietimo nuoroda su kitais.',
                'contacts_only_label' => 'Dar nėra tarp jūsų pokalbių',
            ],
        ],
        // permissions component
        'permissions' => [
            'heading' => [
                'label' => 'Leidimai',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Paieška',
                    'placeholder' => 'Paieška',
                ],
            ],
            'labels' => [
                'members_can' => 'Nariai gali',
                'admins_can' => 'Administratoriai gali',

            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Redaguoti grupės informaciją',
                    'helper_text' => 'Tai apima pavadinimą, piktogramą ir aprašymą',
                ],
                'send_messages' => [
                    'label' => 'Siųsti žinutes',
                ],
                'add_other_members' => [
                    'label' => 'Pridėti kitų narių',
                ],
                'invite_others_via_link' => [
                    'label' => 'Kviesti kitus nuoroda',
                    'helper_text' => 'Leisti nariams kopijuoti ir siųsti pagrindinę grupės kvietimo nuorodą',
                ],
                'admin_approval' => [
                    'label' => 'Tvirtinti naujus narius',
                    'helper_text' => 'Reikalauti, kad administratoriai patvirtintų žmones, prisijungiančius per kvietimo nuorodą',
                ],

            ],
            'messages' => [
            ],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Kvietimo nuorodos',
            ],
            'labels' => [
                'description' => 'Kiekvienas, turintis paskyrą, galės atverti vieną iš šių nuorodų ir prisijungti prie jūsų grupės pagal prieigos nustatymus.',
                'primary_link' => 'Pagrindinė nuoroda',
                'admin_approval_enabled' => 'Norint prisijungti prie šios grupės, reikia administratorių patvirtinimo.',
                'admin_approval_disabled' => 'Norint prisijungti prie šios grupės, administratorių patvirtinimo nereikia.',
                'primary_link_usage_empty' => 'Dar niekas neprisijungė',
                'primary_link_usage_limited' => 'Panaudota: :usages / :limit',
                'primary_link_usage_total' => 'Prisijungimų iki šiol: :usages',
                'group_access' => 'Prieiga prie grupės',
                'group_access_requires_approval' => 'Šias nuorodas atvėrusiems žmonėms prieš prisijungiant reikės administratoriaus patvirtinimo.',
                'group_access_open' => 'Šias nuorodas atvėrę žmonės gali prisijungti iš karto.',
                'join_requests' => 'Prašymai prisijungti',
                'join_requests_helper' => 'Peržiūrėkite, kas paprašė prisijungti prie šios grupės.',
                'additional_links' => 'Papildomos nuorodos',
                'additional_links_helper' => 'Kurkite papildomas kvietimo nuorodas su atskirais galiojimo ir panaudojimo apribojimais.',
                'additional_link_usage_limited' => 'Panaudota: :usages / :limit',
                'additional_link_usage_total' => 'Panaudojimų: :usages',
                'additional_link_expires' => 'Galiojimo pabaiga: :time',
                'additional_link_never_expires' => 'Galioja neribotai',
                'additional_links_empty' => 'Papildomų nuorodų dar nėra. Sukurkite nuorodą ribotai kampanijai, laikinam kvietimui ar privačiam naujų narių priėmimui.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Grupės leidimai',
                ],
                'send_via_chat' => [
                    'label' => 'Siųsti nuorodą pokalbyje',
                ],
                'copy_link' => [
                    'label' => 'Kopijuoti nuorodą',
                ],
                'reset_link' => [
                    'label' => 'Nustatyti nuorodą iš naujo',
                ],
                'create_new_link' => [
                    'label' => 'Sukurti naują nuorodą',
                ],
                'load_more' => [
                    'label' => 'Įkelti daugiau',
                ],
            ],
            'messages' => [
                'copied_success' => 'Kvietimo nuoroda nukopijuota.',
                'copy_prompt' => 'Nukopijuokite šią nuorodą',
                'reset_success' => 'Grupės kvietimo nuoroda nustatyta iš naujo.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nauja kvietimo nuoroda',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Nuorodos pavadinimas (neprivaloma)',
                        'helper_text' => 'Šį pavadinimą mato tik administratoriai.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Nuorodos galiojimas',
                    ],
                    'usage' => [
                        'label' => 'Prisijungimų limitas',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 valanda',
                        '1_day' => '1 diena',
                        '1_week' => '1 savaitė',
                        'never' => 'Neribotai',
                    ],
                    'usage' => [
                        'unlimited' => 'Neribota',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Patvirtinimas priklauso nuo jūsų grupės prieigos nustatymų. Prie viešų grupių žmonės prisijungia iš karto, o privačiose grupėse ar grupėse, kuriose būtinas patvirtinimas, sukuriami prašymai prisijungti.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Sukurti nuorodą',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Kvietimo nuoroda sukurta.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Kvietimo nuoroda',
                ],
                'labels' => [
                    'link' => 'Nuoroda',
                    'created_by' => 'Nuorodos autorius',
                    'unknown' => 'Nežinoma',
                    'uses' => 'Panaudojimai',
                    'limit' => 'Limitas',
                    'unlimited' => 'Neribota',
                    'expires' => 'Galiojimo pabaiga',
                    'never' => 'Niekada',
                    'keep_current' => 'Palikti: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Redaguoti nuorodą',
                    ],
                    'save' => [
                        'label' => 'Išsaugoti pakeitimus',
                    ],
                    'copy_link' => [
                        'label' => 'Kopijuoti nuorodą',
                    ],
                    'share_link' => [
                        'label' => 'Dalytis nuoroda',
                    ],
                    'revoke' => [
                        'label' => 'Panaikinti nuorodą',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Pakvietimo nuoroda atnaujinta.',
                    'limit_too_low' => 'Pasirinkite ribą, didesnę už ligšiolinį panaudojimų skaičių (:count).',
                    'copied_success' => 'Kvietimo nuoroda nukopijuota.',
                    'copy_prompt' => 'Nukopijuokite šią nuorodą',
                    'revoke_confirmation' => 'Ar tikrai norite panaikinti šią kvietimo nuorodą?',
                    'revoked_success' => 'Kvietimo nuoroda panaikinta.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Siųsti kvietimo nuorodą',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Ieškoti naudotojų',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Siųsti',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Prisijunkite prie grupės „:group“ per šią kvietimo nuorodą: :url',
                    'unavailable_left' => ':member išėjo iš šios grupės. Kad sugrįžtų, šis asmuo turi pats atverti kvietimo nuorodą.',
                    'unavailable_removed' => ':member nebėra šioje grupėje, nes administratorius pašalino šį asmenį, todėl grupės kvietimo nuorodos išsiųsti negalima.',
                    'unavailable_blocked' => ':member negali gauti grupės kvietimo nuorodos, nes šioje grupėje šis asmuo užblokuotas.',
                    'sent_success' => 'Kvietimo nuoroda išsiųsta. Pokalbių skaičius: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Jus pakvietė prisijungti prie grupės',
                    'group_fallback' => 'Grupė',
                    'invite_title' => 'Kvietimas į grupės pokalbį',
                    'members_count' => 'Narių: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Atšaukti',
                    ],
                    'continue' => [
                        'label' => 'Tęsti',
                    ],
                    'join_group' => [
                        'label' => 'Prisijungti prie grupės',
                    ],
                    'request_to_join' => [
                        'label' => 'Prašyti prisijungti',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Jus pakvietė prisijungti prie šios grupės (:app).',
                    'join_directly' => 'Per šią kvietimo nuorodą prie grupės galite prisijungti iš karto.',
                    'request_required' => 'Kad nauji nariai galėtų prisijungti prie šios grupės, juos turi patvirtinti administratoriai.',
                    'request_pending' => 'Jūsų prašymas prisijungti laukia administratoriaus patvirtinimo.',
                    'request_submitted' => 'Jūsų prašymas prisijungti išsiųstas grupės administratoriams.',
                    'join_blocked' => 'Šiuo metu per šią kvietimo nuorodą prie grupės prisijungti negalite.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Prašymai prisijungti',
                ],
                'labels' => [
                    'description' => 'Peržiūrėkite ir tvarkykite visų, per kvietimo nuorodą paprašiusių prisijungti prie šios grupės, prašymus.',
                    'review' => 'Peržiūrėti',
                    'summary' => 'prašymą prisijungti|prašymus prisijungti|prašymų prisijungti',
                    'unknown_user' => 'Nežinomas naudotojas',
                    'requested_at' => 'Prašymas pateiktas :time',
                    'via_invite_link' => 'per kvietimo nuorodą',
                    'empty_state' => 'Šiuo metu laukiančių prašymų prisijungti nėra.',
                    'count' => ':count prašymas prisijungti|:count prašymai prisijungti|:count prašymų prisijungti',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Pridėti į grupę',
                    ],
                    'approve_all' => [
                        'label' => 'Priimti visus',
                        'confirmation_message' => 'Ar tikrai norite priimti visus laukiančius prašymus prisijungti?',
                    ],
                    'dismiss' => [
                        'label' => 'Atmesti',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Paslėpti pranešimą apie prašymus prisijungti',
                    ],
                    'dismiss_all' => [
                        'label' => 'Atmesti visus',
                        'confirmation_message' => 'Ar tikrai norite atmesti visus laukiančius prašymus prisijungti?',
                    ],
                    'load_more' => [
                        'label' => 'Įkelti daugiau',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Nepatvirtinta: :count. Grupė pilna arba kvietimo nuoroda nebegalioja.',
                    'invite_inactive' => 'Ši kvietimo nuoroda nebegalioja, todėl prašymo patvirtinti negalima.',
                    'approved_success' => 'Prašymas prisijungti patvirtintas.',
                    'approved_all_success' => 'Patvirtintas :count prašymas prisijungti.|Patvirtinti :count prašymai prisijungti.|Patvirtinta :count prašymų prisijungti.',
                    'dismissed_success' => 'Prašymas prisijungti atmestas.',
                    'dismissed_all_success' => 'Atmestas :count prašymas prisijungti.|Atmesti :count prašymai prisijungti.|Atmesta :count prašymų prisijungti.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Prisijungti prie grupės',
                ],
                'labels' => [
                    'default_group_name' => 'Grupė',
                    'members_count' => ':count narys|:count nariai|:count narių',
                    'more_members' => 'dar :count narys|dar :count nariai|dar :count narių',
                    'already_member' => 'Jūs jau priklausote šiai grupei.',
                    'join_blocked' => 'Šiuo metu su šiuo kvietimu prie grupės prisijungti negalite.',
                    'pending_review' => 'Jūsų prašymas prisijungti jau laukia administratoriaus peržiūros.',
                    'requires_approval' => 'Kad nauji nariai galėtų prisijungti prie šios grupės, reikia administratoriaus patvirtinimo.',
                    'open_access' => 'Prie šios grupės galite prisijungti iš karto.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Atšaukti',
                    ],
                    'open_group' => [
                        'label' => 'Atverti grupę',
                    ],
                    'request_pending' => [
                        'label' => 'Prašymas laukia',
                    ],
                    'request_to_join' => [
                        'label' => 'Prašyti prisijungti',
                    ],
                    'join_group' => [
                        'label' => 'Prisijungti prie grupės',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Ši kvietimo nuoroda nebegalioja.',
                    'join_blocked' => 'Šiuo metu su šiuo kvietimu prie grupės prisijungti negalite.',
                    'pending_request' => 'Jūsų prašymas prisijungti jau laukia patvirtinimo.',
                    'request_sent' => 'Jūsų prašymas prisijungti išsiųstas administratoriams.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Buvę nariai',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Ieškoti buvusių narių',
                ],
            ],
            'labels' => [
                'no_results' => 'Buvusių narių nerasta',
                'reason_left' => 'Išėjo iš grupės',
                'reason_removed' => 'Pašalino administratorius',
                'reason_blocked' => 'Užblokavo administratorius',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Užblokuoti nariai',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Ieškoti užblokuotų narių',
                ],
            ],
            'labels' => [
                'no_results' => 'Užblokuotų narių nerasta',
                'helper' => 'Užblokuoti nariai negali vėl prisijungti, kol nepanaikintas blokavimas.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Atblokuoti',
                    'confirmation_message' => 'Ar tikrai norite atblokuoti šį narį: :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member vėl gali prisijungti per grupės kvietimo nuorodą.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Užblokuoti nariai',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Ieškoti užblokuotų narių',
                ],
            ],
            'labels' => [
                'no_results' => 'Užblokuotų narių nerasta',
                'helper' => 'Užblokuoti nariai negali vėl prisijungti, kol nepanaikintas blokavimas.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Atblokuoti',
                    'confirmation_message' => 'Ar tikrai norite atblokuoti šį narį: :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member vėl gali prisijungti per grupės kvietimo nuorodą.',
            ],
        ],

    ],

    /**-------------------------
     * Accessible names of controls without visible text
     *------------------------*/
    'accessibility' => [
        'loading' => 'Įkeliama…',
        'unread_count' => 'neskaitytų žinučių skaičius',
        'unread_dot' => 'neskaitytų žinučių žymė',
        'disappearing' => 'dingstančios žinutės',
        'close' => 'Uždaryti',
        'back' => 'Atgal',
        'message' => 'Žinutė',
        'chat_options' => 'Pokalbio parinktys',
        'more_options' => 'Daugiau parinkčių',
        'new_chat' => 'Naujas pokalbis',
        'home' => 'Pradžia',
        'emoji' => 'Jaustukai',
        'attach' => 'Prisegti',
        'send' => 'Siųsti',
        'send_like' => 'Siųsti „patinka“',
        'remove_upload' => 'Pašalinti: :file',
        'cancel_reply' => 'Atšaukti atsakymą',
        'play' => 'Leisti',
        'pause' => 'Pristabdyti',
        'mute' => 'Nutildyti',
        'download' => 'Atsisiųsti: :file',
        'add_media' => 'Pridėti nuotraukų ir vaizdo įrašų',
        'add_files' => 'Pridėti failų',
        'group_photo' => 'Grupės nuotrauka',
        'delete_photo' => 'Ištrinti nuotrauką',
        'edit_group_name' => 'Redaguoti grupės pavadinimą',
        'save_group_name' => 'Įrašyti grupės pavadinimą',
        'edit_description' => 'Redaguoti aprašymą',
        'save_description' => 'Įrašyti aprašymą',
        'link_options' => 'Nuorodos parinktys',
        'link_name' => 'Nuorodos pavadinimas',
        'remove_member' => 'Pašalinti: :member',
        'member_actions' => 'Nario veiksmai: :member',
        'search_conversations' => 'Ieškoti pokalbių',
    ],

    'recording' => [
        'delete_question' => 'Ištrinti šį įrašą?',
        'keep' => 'Palikti',
        'voice_message' => 'Balso žinutė',
        'video_message' => 'Vaizdo žinutė',
        'record_voice' => 'Įrašyti balso žinutę',
        'record_video' => 'Įrašyti vaizdo žinutę',
        'recorder' => 'Įrašymas',
        'starting' => 'Leiskite prieigą, kad tęstumėte…',
        'recording' => 'Įrašoma',
        'paused' => 'Pristabdyta',
        'sending' => 'Siunčiama…',
        'start' => 'Pradėti įrašą',
        'pause' => 'Pristabdyti',
        'resume' => 'Tęsti',
        'stop' => 'Stabdyti',
        'retake' => 'Įrašyti iš naujo',
        'delete' => 'Ištrinti',
        'send' => 'Siųsti',
        'preview' => 'Prieš siųsdami perklausykite ar peržiūrėkite',
        'live_preview' => 'Kameros vaizdas',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofonas',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofonas :number',
        'seek' => 'Persukti',
        'fullscreen' => 'Visas ekranas',
        'audio_unsupported' => 'Jūsų naršyklė negali atkurti šio garso.',
        'denied' => 'Prieiga prie kameros ar mikrofono atmesta. Leiskite ją naršyklės nustatymuose.',
        'no_device' => 'Nėra kameros ar mikrofono.',
        'unsupported' => 'Jūsų naršyklė nepalaiko įrašymo.',
        'insecure' => 'Įrašymui reikia saugaus (HTTPS) ryšio.',
        'failed' => 'Įrašo išsiųsti nepavyko. Bandykite dar kartą.',
        'too_large' => 'Vaizdo įrašas didesnis nei :size MB.',
        'too_long' => 'Vaizdo įrašas ilgesnis nei :seconds s.',
        'unavailable' => 'Šis serveris negali priimti balso ar vaizdo žinučių.',
    ],

    'drop' => [
        'here' => 'Nutempkite failus čia, kad juos pridėtumėte',
        'busy' => 'Palaukite, kol baigsis įkėlimas.',
        'unavailable' => 'Čia negalima pridėti failų.',
    ],
    'important' => [
        'mark' => 'Pažymėti kaip svarbią',
        'unmark' => 'Pašalinti žymą',
        'badge' => 'Svarbu',
        'title' => 'Svarbios žinutės',
        'empty' => 'Čia rodomos žinutės, kurias pažymėjote kaip svarbias. Jas matote tik jūs.',
        'more' => 'Rodyti daugiau',
    ],

    'pins' => [
        'title' => 'Prisegta žinutė',
        'pin' => 'Prisegti',
        'unpin' => 'Atsegti',
        'all' => 'Prisegtos žinutės',
        'close' => 'Uždaryti',
        'unpin_all' => 'Atsegti visas',
        'heading' => 'Prisegti šią žinutę?',
        'also_for' => 'Prisegti ir naudotojui :name',
        'cancel' => 'Atšaukti',
        'you_pinned' => 'Jūs prisegėte žinutę',
        'pinned_by' => ':name prisegė žinutę',
        'line' => 'Prisegė žinutę',
    ],

    'reactions' => [
        'more' => 'Daugiau reakcijų',
        'title' => 'Reakcijos',
        'quick' => 'Dvigubo bakstelėjimo reakcija',
        'change' => 'Keisti',
        'choose' => 'Pasirinkite dvigubo bakstelėjimo reakciją',
        'off' => 'Išjungta',
        'close' => 'Užverti',
    ],

    'read_info' => [
        'today' => 'Perskaityta: šiandien :time',
        'yesterday' => 'Perskaityta: vakar :time',
        'on' => 'Perskaityta: :date :time',
        'read' => 'Perskaityta',
        'seen_by' => 'Matė: :count',
    ],

    'search' => [
        'title' => 'Ieškoti žinučių',
        'placeholder' => 'Ieškoti',
        'close' => 'Užverti',
        'older' => 'Senesnis rezultatas',
        'newer' => 'Naujesnis rezultatas',
        'counter' => ':current iš :total',
        'none' => 'Nieko nerasta',
        'from' => 'Nuo',
        'members' => 'Ieškoti narių',
        'anyone' => 'Visi',
        'calendar' => 'Eiti į datą',
        'previous_month' => 'Ankstesnis mėnuo',
        'next_month' => 'Kitas mėnuo',
        'list' => 'Rodyti sąrašu',
        'more' => 'Įkelti daugiau',
        'all' => 'Visi',
        'media' => 'Medija',
        'files' => 'Failai',
        'links' => 'Nuorodos',
        'music' => 'Muzika',
        'voice' => 'Balso',
        'shared' => 'Bendrinta medija',
        'date' => 'Data',
        'show_in_chat' => 'Rodyti pokalbyje',
        'download' => 'Atsisiųsti',
        'file_name' => 'Ieškoti pagal failo vardą',
        'hint' => 'Rašykite, kad rastumėte žinutes',
    ],

    'calendar' => [
        'choose_month' => 'Pasirinkti mėnesį ir metus',
        'previous_year' => 'Ankstesni metai',
        'next_year' => 'Kiti metai',
        'clear' => 'Išvalyti datą',
    ],

    'chat_menu' => [
        'no_reply' => 'Atsakyti nereikia',
        'open' => 'Atidaryti',
        'read' => 'Pažymėti kaip skaitytą',
        'unread' => 'Žymėti kaip neskaitytą',
        'info' => 'Informacija',
        'cancel' => 'Atšaukti',
    ],

    'mute' => [
        'mute' => 'Nutildyti pranešimus',
        'unmute' => 'Įjungti pranešimus',
        'muted' => 'Nutildyta',
        'mentions' => 'Apie jūsų paminėjimus vis tiek bus pranešta.',
        'hour' => '1 valandai',
        'hours' => '8 valandoms',
        'week' => '1 savaitei',
        'forever' => 'Kol įjungsiu',
    ],

    'history' => [
        'unread' => 'Neskaitytos žinutės',
        'first_unread' => 'Pirmoji neskaityta žinutė',
        'latest' => 'Pereiti prie naujausių žinučių',
        'latest_new' => 'Pereiti prie naujausių žinučių (naujų: :count)',
    ],

    'reorder' => [
        'earlier' => 'Perkelti :file anksčiau',
        'later' => 'Perkelti :file vėliau',
        'moved' => ':file perkeltas į vietą :position iš :total',
    ],

    'next_unread' => [
        'pull' => 'Patraukite aukštyn, kad atvertumėte kitą neskaitytą pokalbį',
        'release' => 'Atleiskite, kad atvertumėte kitą pokalbį',
        'none' => 'Kitų neskaitytų pokalbių nėra',
    ],

    'mentions' => [
        'label' => 'Paminėti narį',
    ],
];
