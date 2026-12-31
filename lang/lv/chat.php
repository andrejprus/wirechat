<?php

return [

    'labels' => [
        'tampered' => 'Šo ziņojumu nevar parādīt: tas neizturēja drošības pārbaudi.',
        'self_read_only' => 'Saglabātās ziņas ir krātuve: pārsūtiet šurp ziņas, kuras vēlaties paturēt.',
        'writing_unavailable' => 'Šajā skatā vēl nevar rakstīt.',
        'only_admins_can_send' => 'Ziņas var sūtīt tikai administratori',
        'video_unsupported' => 'Tava pārlūkprogramma neatbalsta HTML5 video.',
        'validation_error' => 'Datu pārbaudes kļūda: :error',
        'upload_failed' => 'Neizdevās augšupielādēt failu.',
        'this_app' => 'šī lietotne',
        'edited' => 'rediģēta',
        'message_actions' => 'Darbības ar ziņu',
        'you_replied_to_yourself' => 'Tu atbildēji uz savu ziņu',
        'participant_replied_to_you' => ':sender tev atbildēja',
        'participant_replied_to_themself' => ':sender atbildēja uz savu ziņu',
        'participant_replied_other_participant' => ':sender atbildēja uz lietotāja :receiver ziņu',
        'you' => 'Tu',
        'user' => 'Lietotājs',
        'replying_to' => 'Tu atbildi uz lietotāja :participant ziņu',
        'replying_to_yourself' => 'Tu atbildi uz savu ziņu',
        'attachment' => 'Pielikums',
    ],
    'inputs' => [
        'message' => [
            'label' => 'Ziņa',
            'placeholder' => 'Raksti ziņu',
        ],
        'media' => [
            'label' => 'Multivide',
            'placeholder' => 'Multivide',
        ],
        'files' => [
            'label' => 'Faili',
            'placeholder' => 'Faili',
        ],
    ],
    'message_groups' => [
        'today' => 'Šodien',
        'yesterday' => 'Vakar',
    ],
    'date_formats' => [
        'date' => 'd.m.Y.',
        'date_time' => 'd.m.Y. H:i',
    ],
    'emoji_picker' => [
        'categoriesLabel' => 'Kategorijas',
        'emojiUnsupportedMessage' => 'Tava pārlūkprogramma neatbalsta krāsainas emocijzīmes.',
        'favoritesLabel' => 'Izlase',
        'loadingMessage' => 'Ielādē…',
        'networkErrorMessage' => 'Neizdevās ielādēt emocijzīmes.',
        'regionLabel' => 'Emocijzīmju izvēlne',
        'searchDescription' => 'Kad parādās meklēšanas rezultāti, izvēlies kādu ar bulttaustiņiem uz augšu vai leju un apstiprini ar Enter.',
        'searchLabel' => 'Meklēt',
        'searchResultsLabel' => 'Meklēšanas rezultāti',
        'skinToneDescription' => 'Pēc saraksta atvēršanas izvēlies variantu ar bulttaustiņiem uz augšu vai leju un apstiprini ar Enter.',
        'skinToneLabel' => 'Izvēlies ādas toni (pašlaik: {skinTone})',
        'skinTonesLabel' => 'Ādas toņi',
        'skinTones' => [
            'Noklusējuma',
            'Gaišs',
            'Vidēji gaišs',
            'Vidējs',
            'Vidēji tumšs',
            'Tumšs',
        ],
        'categories' => [
            'custom' => 'Pielāgotas',
            'smileys-emotion' => 'Smaidiņi un emocijas',
            'people-body' => 'Cilvēki un ķermenis',
            'animals-nature' => 'Dzīvnieki un daba',
            'food-drink' => 'Ēdieni un dzērieni',
            'travel-places' => 'Ceļojumi un vietas',
            'activities' => 'Nodarbes',
            'objects' => 'Priekšmeti',
            'symbols' => 'Simboli',
            'flags' => 'Karogi',
        ],
    ],
    'actions' => [
        'copy_message' => [
            'label' => 'Kopēt',
            'success_message' => 'Ziņa nokopēta',
            'prompt' => 'Kopēt ziņu',
        ],
        'download_attachment' => [
            'label' => 'Lejupielādēt',
        ],
        'edit_message' => [
            'label' => 'Rediģēt',
            'heading' => 'Rediģēt ziņu',
            'save' => 'Saglabāt',
            'cancel' => 'Atcelt',
        ],
        'react' => [
            'label' => 'Reaģēt ar :emoji',
        ],
        'open_group_info' => [
            'label' => 'Informācija par grupu',
        ],
        'open_chat_info' => [
            'label' => 'Informācija par sarunu',
        ],
        'close_chat' => [
            'label' => 'Aizvērt sarunu',
        ],
        'clear_chat' => [
            'label' => 'Notīrīt sarunas vēsturi',
            'confirmation_message' => 'Vai tiešām vēlies notīrīt sarunas vēsturi? Tā tiks notīrīta tikai tev. Pārējie dalībnieki to joprojām redzēs.',
        ],
        'delete_chat' => [
            'label' => 'Dzēst sarunu',
            'confirmation_message' => 'Vai tiešām vēlies dzēst šo sarunu? Tā tiks dzēsta tikai tev. Pārējie dalībnieki to joprojām redzēs.',
        ],
        'delete_for_everyone' => [
            'label' => 'Dzēst visiem',
            'confirmation_message' => 'Vai tiešām?',
        ],
        'delete_for_me' => [
            'label' => 'Dzēst tikai man',
            'confirmation_message' => 'Vai tiešām?',
        ],
        'delete_message' => [
            'label' => 'Dzēst',
            'heading' => 'Dzēst ziņu?',
            'heading_many' => 'Vai dzēst atlasītās ziņas?',
            'also_for' => 'Dzēst arī lietotājam :name',
            'cancel' => 'Atcelt',
            'confirm' => 'Dzēst',
            'deleted_quote' => 'Ziņa izdzēsta',
        ],
        'forward' => [
            'label' => 'Pārsūtīt',
            'select' => 'Atlasīt',
            'from' => 'Pārsūtīts no',
            'heading' => 'Pārsūtīt ziņas (:count)',
            'search' => 'Meklēt tērzēšanas un cilvēkus',
            'saved' => 'Saglabātās ziņas',
            'hide_name' => 'Slēpt sūtītāja vārdu',
            'hide_captions' => 'Slēpt parakstus',
            'comment' => 'Pievienot komentāru',
            'send' => 'Sūtīt',
            'sent' => 'Pārsūtīts. Tērzēšanas: :count',
            'file_failed' => 'Nav pārsūtīts: šis serveris nevarēja apstrādāt vienu no failiem.',
            'cancel' => 'Atcelt',
            'selected' => 'Atlasīts:',
        ],
        'quote' => [
            'label' => 'Citēt',
            'heading' => 'Iezīmējiet citējamo daļu',
            'confirm' => 'Citēt iezīmēto',
            'cancel' => 'Atcelt',
            'jump' => 'Rādīt citēto ziņu',
        ],
        'reply' => [
            'label' => 'Atbildēt',
        ],
        'exit_group' => [
            'label' => 'Pamest grupu',
            'confirmation_message' => 'Vai tiešām vēlies pamest šo grupu?',
        ],
        'upload_file' => [
            'label' => 'Fails',
        ],
        'upload_media' => [
            'label' => 'Fotoattēli un video',
        ],
    ],
    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Nevar pamest sarunu ar sevi vai privātu sarunu.',
        'owner_cannot_exit_conversation' => 'Īpašnieks nevar pamest sarunu.',
        'rate_limit' => 'Pārāk daudz mēģinājumu. Mazliet uzgaidi.',
        'conversation_not_found' => 'Saruna nav atrasta.',
        'conversation_id_required' => 'Nepieciešams sarunas identifikators.',
        'invalid_conversation_input' => 'Nederīgi sarunas dati.',
        'replies_unavailable' => 'Šajā sarunā nevar sūtīt ziņas.',
    ],
    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Pielikums būs redzams, kad pieņemsi pieprasījumu.',
            'heading' => 'Sarunas pieprasījums',
            'description' => 'Lai atbildētu, atver sarunu un pieņem pieprasījumu.',
            'outgoing_notice' => 'Sarunas pieprasījums joprojām gaida apstiprinājumu. Saņēmējs pirms pievienošanās var izlasīt saraksti.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Pieņemt',
            ],
            'dismiss' => [
                'label' => 'Noraidīt',
            ],
        ],
        'messages' => [
            'accepted' => 'Sarunas pieprasījums pieņemts.',
            'dismissed' => 'Sarunas pieprasījums noraidīts.',
            'accept_required' => 'Pirms ziņu sūtīšanas pieņem šo sarunas pieprasījumu.',
            'unavailable' => 'Pašlaik šai personai nevar nosūtīt sarunas pieprasījumu.',
            'pending_limit' => 'Ziņu limits līdz pieprasījuma pieņemšanai ir :limit. Vēl vari nosūtīt: :remaining.',
            'some_not_sent' => 'Saņēmēju skaits, kuriem ziņa netika nosūtīta: :count. Pašlaik nevar nosūtīt sarunas pieprasījumu.',
        ],
    ],
    'info' => [
        'heading' => [
            'label' => 'Informācija par sarunu',
        ],
        'actions' => [
            'message' => ['label' => 'Rakstīt'],
            'search' => ['label' => 'Meklēt'],
            'more' => ['label' => 'Vairāk'],
            'delete_chat' => [
                'label' => 'Dzēst sarunu',
                'confirmation_message' => 'Vai tiešām vēlies dzēst šo sarunu? Tā tiks dzēsta tikai tev. Pārējie dalībnieki to joprojām redzēs.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Atļautas tikai privātas sarunas un sarunas ar sevi.',
        ],
    ],
    'group' => [
        'verified' => 'Verificēta grupa',
        'announcement' => 'Paziņojums',
        'invite_message' => [
            'labels' => [
                'type' => 'Uzaicinājums uz grupas sarunu',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Skatīt grupu',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Informācija par grupu',
            ],
            'labels' => [
                'members' => 'Dalībnieki',
                'add_description' => 'Pievieno grupas aprakstu',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Grupas nosaukums',
                    'placeholder' => 'Ievadi nosaukumu',
                ],
                'description' => [
                    'label' => 'Apraksts',
                    'placeholder' => 'Nav obligāti',
                ],
                'photo' => [
                    'label' => 'Fotoattēls',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Vai tiešām vēlies dzēst fotoattēlu?',
                ],
                'delete_group' => [
                    'label' => 'Dzēst grupu',
                    'confirmation_message' => 'Vai tiešām vēlies dzēst šo grupu?',
                    'helper_text' => 'Pirms grupas dzēšanas no tās jānoņem visi dalībnieki.',
                ],
                'add_members' => [
                    'label' => 'Pievienot dalībniekus',
                ],
                'group_permissions' => [
                    'label' => 'Grupas atļaujas',
                ],
                'invite_via_link' => [
                    'label' => 'Uzaicināt ar grupas saiti',
                ],
                'exit_group' => [
                    'label' => 'Pamest grupu',
                    'confirmation_message' => 'Vai tiešām vēlies pamest šo grupu?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Tev nav atļaujas rediģēt šo grupu.',
                'invalid_conversation_type_error' => 'Atļautas tikai grupu sarunas.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Dalībnieki',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Meklēt',
                    'placeholder' => 'Meklēt dalībniekus',
                ],
            ],
            'labels' => [
                'members' => 'Dalībnieki',
                'owner' => 'Īpašnieks',
                'admin' => 'Administrators',
                'no_members_found' => 'Neviens dalībnieks nav atrasts',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Rakstīt sev',
                ],
                'send_message_to_member' => [
                    'label' => 'Rakstīt lietotājam :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Atņemt administratora tiesības',
                    'confirmation_message' => 'Vai tiešām vēlies lietotājam :member atņemt administratora tiesības?',
                ],
                'make_admin' => [
                    'label' => 'Piešķirt administratora tiesības',
                    'confirmation_message' => 'Vai tiešām vēlies lietotājam :member piešķirt administratora tiesības?',
                ],
                'remove_from_group' => [
                    'label' => 'Noņemt',
                    'confirmation_message' => 'Vai tiešām vēlies noņemt lietotāju :member no šīs grupas?',
                ],
                'block_member' => [
                    'label' => 'Bloķēt dalībnieku',
                    'confirmation_message' => 'Vai tiešām vēlies bloķēt lietotāju :member šajā grupā?',
                ],
                'ban_member' => [
                    'label' => 'Bloķēt dalībnieku',
                    'confirmation_message' => 'Vai tiešām vēlies bloķēt lietotāju :member šajā grupā?',
                ],
                'past_members' => [
                    'label' => 'Bijušie dalībnieki',
                ],
                'blocked_members' => [
                    'label' => 'Bloķētie dalībnieki',
                ],
                'banned_members' => [
                    'label' => 'Bloķētie dalībnieki',
                ],
                'load_more' => [
                    'label' => 'Ielādēt vēl',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Atļautas tikai grupu sarunas.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Pievienot dalībniekus',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Meklēt',
                    'placeholder' => 'Meklēt',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Saglabāt',
                ],
                'invite_via_link' => [
                    'label' => 'Uzaicināt uz grupu ar saiti',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Atļautas tikai grupu sarunas.',
                'members_limit_error' => 'Maksimālais dalībnieku skaits ir :count.',
                'member_already_exists' => 'Šis lietotājs jau ir pievienots grupai.',
                'member_blocked' => 'Šis lietotājs šajā grupā ir bloķēts.',
                'group_add_privacy_denied' => 'Lietotājs :member neļauj citiem viņu pievienot grupām.',
                'group_add_contacts_only' => 'Tev vēl nav sarunas ar lietotāju :member, tāpēc nevari viņu pievienot.',
                'group_add_contacts_only_invite' => 'Tev vēl nav sarunas ar lietotāju :member, tāpēc nevari viņu pievienot. Nosūti viņam grupas uzaicinājuma saiti.',
                'contacts_only_hint' => 'Vari pievienot tikai cilvēkus, ar kuriem jau saraksties.',
                'contacts_only_hint_invite' => 'Vari pievienot tikai cilvēkus, ar kuriem jau saraksties. Pārējie var pievienoties ar uzaicinājuma saiti.',
                'contacts_only_hint_after_create' => 'Vari pievienot tikai cilvēkus, ar kuriem jau saraksties. Izveido grupu un pēc tam nosūti pārējiem uzaicinājuma saiti.',
                'contacts_only_label' => 'Vēl nav kopīgas sarunas',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Atļaujas',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Meklēt',
                    'placeholder' => 'Meklēt',
                ],
            ],
            'labels' => [
                'members_can' => 'Dalībnieki var',
                'admins_can' => 'Administratori var',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Rediģēt grupas informāciju',
                    'helper_text' => 'Tas ietver nosaukumu, ikonu un aprakstu',
                ],
                'send_messages' => [
                    'label' => 'Sūtīt ziņas',
                ],
                'add_other_members' => [
                    'label' => 'Pievienot citus dalībniekus',
                ],
                'invite_others_via_link' => [
                    'label' => 'Uzaicināt citus ar saiti',
                    'helper_text' => 'Ļaut dalībniekiem kopēt un sūtīt grupas galveno uzaicinājuma saiti',
                ],
                'admin_approval' => [
                    'label' => 'Apstiprināt jaunus dalībniekus',
                    'helper_text' => 'Pieprasīt administratora apstiprinājumu, ja kāds pievienojas ar uzaicinājuma saiti',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Uzaicinājuma saites',
            ],
            'labels' => [
                'description' => 'Ikviens, kam ir konts, var atvērt kādu no šīm saitēm un pievienoties grupai atbilstoši tās piekļuves iestatījumiem.',
                'primary_link' => 'Galvenā saite',
                'admin_approval_enabled' => 'Lai pievienotos šai grupai, nepieciešams administratora apstiprinājums.',
                'admin_approval_disabled' => 'Šai grupai var pievienoties bez administratora apstiprinājuma.',
                'primary_link_usage_empty' => 'Neviens vēl nav pievienojies',
                'primary_link_usage_limited' => 'Izmantots: :usages no :limit',
                'primary_link_usage_total' => 'Līdz šim pievienojušies: :usages',
                'group_access' => 'Piekļuve grupai',
                'group_access_requires_approval' => 'Lai pievienotos ar šīm saitēm, būs vajadzīgs administratora apstiprinājums.',
                'group_access_open' => 'Atverot šīs saites, var pievienoties uzreiz.',
                'join_requests' => 'Pievienošanās pieprasījumi',
                'join_requests_helper' => 'Apskati, kas vēlas pievienoties šai grupai.',
                'additional_links' => 'Papildu saites',
                'additional_links_helper' => 'Izveido papildu uzaicinājuma saites un katrai norādi derīguma termiņu un lietošanas reižu limitu.',
                'additional_link_usage_limited' => 'Izmantots: :usages no :limit',
                'additional_link_usage_total' => 'Lietošanas reižu skaits: :usages',
                'additional_link_expires' => 'Derīgums beidzas :time',
                'additional_link_never_expires' => 'Bez derīguma termiņa',
                'additional_links_empty' => 'Vēl nav papildu saišu. Izveido saiti īslaicīgai kampaņai, pagaidu uzaicinājumam vai slēgtai dalībnieku uzņemšanai.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Grupas atļaujas',
                ],
                'send_via_chat' => [
                    'label' => 'Nosūtīt saiti sarunā',
                ],
                'copy_link' => [
                    'label' => 'Kopēt saiti',
                ],
                'reset_link' => [
                    'label' => 'Atiestatīt saiti',
                ],
                'create_new_link' => [
                    'label' => 'Izveidot jaunu saiti',
                ],
                'load_more' => [
                    'label' => 'Ielādēt vēl',
                ],
            ],
            'messages' => [
                'copied_success' => 'Uzaicinājuma saite nokopēta.',
                'copy_prompt' => 'Nokopē šo saiti',
                'reset_success' => 'Grupas uzaicinājuma saite atiestatīta.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Jauna uzaicinājuma saite',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Saites nosaukums (nav obligāts)',
                        'helper_text' => 'Šo nosaukumu redz tikai administratori.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Saites derīguma termiņš',
                    ],
                    'usage' => [
                        'label' => 'Pievienošanās reižu limits',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 stunda',
                        '1_day' => '1 diena',
                        '1_week' => '1 nedēļa',
                        'never' => 'Nekad',
                    ],
                    'usage' => [
                        'unlimited' => 'Bez ierobežojuma',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Joprojām ir spēkā grupas piekļuves iestatījumi. Publiskām grupām var pievienoties uzreiz. Privātām grupām un grupām, kurās vajadzīgs apstiprinājums, tiek izveidots pievienošanās pieprasījums.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Izveidot saiti',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Uzaicinājuma saite izveidota.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Uzaicinājuma saite',
                ],
                'labels' => [
                    'link' => 'Saite',
                    'created_by' => 'Saites izveidotājs',
                    'unknown' => 'Nezināms',
                    'uses' => 'Lietošanas reizes',
                    'limit' => 'Limits',
                    'unlimited' => 'Bez ierobežojuma',
                    'expires' => 'Derīguma termiņš',
                    'never' => 'Nekad',
                    'keep_current' => 'Paturēt: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Rediģēt saiti',
                    ],
                    'save' => [
                        'label' => 'Saglabāt izmaiņas',
                    ],
                    'copy_link' => [
                        'label' => 'Kopēt saiti',
                    ],
                    'share_link' => [
                        'label' => 'Kopīgot saiti',
                    ],
                    'revoke' => [
                        'label' => 'Atsaukt saiti',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Uzaicinājuma saite atjaunināta.',
                    'limit_too_low' => 'Izvēlieties ierobežojumu, kas lielāks par līdzšinējo izmantošanas reižu skaitu (:count).',
                    'copied_success' => 'Uzaicinājuma saite nokopēta.',
                    'copy_prompt' => 'Nokopē šo saiti',
                    'revoke_confirmation' => 'Vai tiešām vēlies atsaukt šo uzaicinājuma saiti?',
                    'revoked_success' => 'Uzaicinājuma saite atsaukta.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Nosūtīt uzaicinājuma saiti',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Meklēt lietotājus',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Nosūtīt',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Pievienojies grupai “:group”, izmantojot šo uzaicinājuma saiti: :url',
                    'unavailable_left' => 'Lietotājs :member pameta grupu. Lai atgrieztos, viņam pašam jāatver uzaicinājuma saite.',
                    'unavailable_removed' => 'Lietotājs :member tika noņemts no šīs grupas, tāpēc viņam nevar nosūtīt uzaicinājuma saiti.',
                    'unavailable_blocked' => 'Lietotājs :member šajā grupā ir bloķēts, tāpēc viņam nevar nosūtīt uzaicinājuma saiti.',
                    'sent_success' => 'Uzaicinājuma saite nosūtīta. Sarunu skaits: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Tu saņēmi uzaicinājumu pievienoties grupai',
                    'group_fallback' => 'Grupa',
                    'invite_title' => 'Uzaicinājums uz grupas sarunu',
                    'members_count' => 'Dalībnieki: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Atcelt',
                    ],
                    'continue' => [
                        'label' => 'Turpināt',
                    ],
                    'join_group' => [
                        'label' => 'Pievienoties grupai',
                    ],
                    'request_to_join' => [
                        'label' => 'Pieprasīt pievienošanos',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Tu saņēmi uzaicinājumu pievienoties šai grupai lietotnē :app.',
                    'join_directly' => 'Ar šo uzaicinājuma saiti vari uzreiz pievienoties grupai.',
                    'request_required' => 'Jauni dalībnieki var pievienoties grupai tikai pēc administratora apstiprinājuma.',
                    'request_pending' => 'Tavs pievienošanās pieprasījums gaida administratora apstiprinājumu.',
                    'request_submitted' => 'Tavs pievienošanās pieprasījums nosūtīts grupas administratoriem.',
                    'join_blocked' => 'Pašlaik ar šo uzaicinājuma saiti nevari pievienoties šai grupai.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Pievienošanās pieprasījumi',
                ],
                'labels' => [
                    'description' => 'Pārskati un apstrādā pieprasījumus no cilvēkiem, kuri vēlas pievienoties šai grupai ar uzaicinājuma saiti.',
                    'review' => 'Pārskatīt',
                    'summary' => 'pievienošanās pieprasījumu|pievienošanās pieprasījumu|pievienošanās pieprasījumus',
                    'unknown_user' => 'Nezināms lietotājs',
                    'requested_at' => 'Pieprasījums nosūtīts :time',
                    'via_invite_link' => 'ar uzaicinājuma saiti',
                    'empty_state' => 'Pašlaik nav neizskatītu pievienošanās pieprasījumu.',
                    'count' => ':count pievienošanās pieprasījumu|:count pievienošanās pieprasījums|:count pievienošanās pieprasījumi',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Pievienot grupai',
                    ],
                    'approve_all' => [
                        'label' => 'Pieņemt visus',
                        'confirmation_message' => 'Vai tiešām vēlies pieņemt visus neizskatītos pievienošanās pieprasījumus?',
                    ],
                    'dismiss' => [
                        'label' => 'Noraidīt',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Paslēpt pievienošanās pieprasījumu joslu',
                    ],
                    'dismiss_all' => [
                        'label' => 'Noraidīt visus',
                        'confirmation_message' => 'Vai tiešām vēlies noraidīt visus neizskatītos pievienošanās pieprasījumus?',
                    ],
                    'load_more' => [
                        'label' => 'Ielādēt vēl',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Neapstiprināto pieprasījumu skaits: :count. Grupa ir pilna vai uzaicinājuma saite vairs nav aktīva.',
                    'invite_inactive' => 'Uzaicinājuma saite vairs nav aktīva, tāpēc pieprasījumu nevar apstiprināt.',
                    'approved_success' => 'Pievienošanās pieprasījums apstiprināts.',
                    'approved_all_success' => 'Apstiprināto pievienošanās pieprasījumu skaits: :count.|Apstiprināts :count pievienošanās pieprasījums.|Apstiprināti :count pievienošanās pieprasījumi.',
                    'dismissed_success' => 'Pievienošanās pieprasījums noraidīts.',
                    'dismissed_all_success' => 'Noraidīto pievienošanās pieprasījumu skaits: :count.|Noraidīts :count pievienošanās pieprasījums.|Noraidīti :count pievienošanās pieprasījumi.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Pievienoties grupai',
                ],
                'labels' => [
                    'default_group_name' => 'Grupa',
                    'members_count' => ':count dalībnieku|:count dalībnieks|:count dalībnieki',
                    'more_members' => 'Vēl :count dalībnieku|Vēl :count dalībnieks|Vēl :count dalībnieki',
                    'already_member' => 'Tu jau esi šajā grupā.',
                    'join_blocked' => 'Ar šo uzaicinājumu pašlaik nevar pievienoties grupai.',
                    'pending_review' => 'Tavs pievienošanās pieprasījums jau gaida administratora pārbaudi.',
                    'requires_approval' => 'Jauni dalībnieki var pievienoties grupai tikai pēc administratora apstiprinājuma.',
                    'open_access' => 'Vari uzreiz pievienoties šai grupai.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Atcelt',
                    ],
                    'open_group' => [
                        'label' => 'Atvērt grupu',
                    ],
                    'request_pending' => [
                        'label' => 'Pieprasījums gaida apstiprinājumu',
                    ],
                    'request_to_join' => [
                        'label' => 'Pieprasīt pievienošanos',
                    ],
                    'join_group' => [
                        'label' => 'Pievienoties grupai',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Šī uzaicinājuma saite vairs nav aktīva.',
                    'join_blocked' => 'Ar šo uzaicinājumu pašlaik nevar pievienoties grupai.',
                    'pending_request' => 'Tavs pievienošanās pieprasījums jau gaida izskatīšanu.',
                    'request_sent' => 'Tavs pievienošanās pieprasījums nosūtīts administratoriem.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Bijušie dalībnieki',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Meklēt bijušos dalībniekus',
                ],
            ],
            'labels' => [
                'no_results' => 'Nav atrasts neviens bijušais dalībnieks',
                'reason_left' => 'Pameta grupu',
                'reason_removed' => 'Noņēma administrators',
                'reason_blocked' => 'Bloķēja administrators',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Bloķētie dalībnieki',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Meklēt bloķētos dalībniekus',
                ],
            ],
            'labels' => [
                'no_results' => 'Nav atrasts neviens bloķēts dalībnieks',
                'helper' => 'Bloķētie dalībnieki var atgriezties grupā tikai pēc atbloķēšanas.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Atbloķēt',
                    'confirmation_message' => 'Vai tiešām vēlies atbloķēt lietotāju :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => 'Lietotājs :member var atkal pievienoties grupai ar uzaicinājuma saiti.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Bloķētie dalībnieki',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Meklēt bloķētos dalībniekus',
                ],
            ],
            'labels' => [
                'no_results' => 'Nav atrasts neviens bloķēts dalībnieks',
                'helper' => 'Bloķētie dalībnieki var atgriezties grupā tikai pēc atbloķēšanas.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Atbloķēt',
                    'confirmation_message' => 'Vai tiešām vēlies atbloķēt lietotāju :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => 'Lietotājs :member var atkal pievienoties grupai ar uzaicinājuma saiti.',
            ],
        ],
    ],
    'accessibility' => [
        'loading' => 'Ielādē…',
        'unread_count' => 'Nelasīto ziņu skaits',
        'unread_dot' => 'Nelasīto ziņu indikators',
        'disappearing' => 'Izzūdošās ziņas',
        'close' => 'Aizvērt',
        'back' => 'Atpakaļ',
        'message' => 'Ziņa',
        'chat_options' => 'Sarunas opcijas',
        'more_options' => 'Citas opcijas',
        'new_chat' => 'Jauna saruna',
        'home' => 'Sākums',
        'emoji' => 'Emocijzīmes',
        'attach' => 'Pievienot pielikumu',
        'send' => 'Nosūtīt',
        'send_like' => 'Nosūtīt atzīmi “Patīk”',
        'remove_upload' => 'Noņemt failu :file',
        'cancel_reply' => 'Atcelt atbildi',
        'play' => 'Atskaņot',
        'pause' => 'Pauzēt',
        'mute' => 'Izslēgt skaņu',
        'download' => 'Lejupielādēt failu :file',
        'add_media' => 'Pievienot fotoattēlus un video',
        'add_files' => 'Pievienot failus',
        'group_photo' => 'Grupas fotoattēls',
        'delete_photo' => 'Dzēst fotoattēlu',
        'edit_group_name' => 'Rediģēt grupas nosaukumu',
        'save_group_name' => 'Saglabāt grupas nosaukumu',
        'edit_description' => 'Rediģēt aprakstu',
        'save_description' => 'Saglabāt aprakstu',
        'link_options' => 'Saites opcijas',
        'link_name' => 'Saites nosaukums',
        'remove_member' => 'Noņemt lietotāju :member',
        'member_actions' => 'Darbības ar dalībnieku :member',
        'search_conversations' => 'Meklēt sarunās',
    ],

    'recording' => [
        'delete_question' => 'Dzēst šo ierakstu?',
        'keep' => 'Paturēt',
        'voice_message' => 'Balss ziņa',
        'video_message' => 'Video ziņa',
        'record_voice' => 'Ierakstīt balss ziņu',
        'record_video' => 'Ierakstīt video ziņu',
        'recorder' => 'Ierakstītājs',
        'starting' => 'Atļaujiet piekļuvi, lai turpinātu…',
        'recording' => 'Notiek ierakstīšana',
        'paused' => 'Apturēts',
        'sending' => 'Sūta…',
        'start' => 'Sākt ierakstu',
        'pause' => 'Pauze',
        'resume' => 'Turpināt',
        'stop' => 'Apturēt',
        'retake' => 'Ierakstīt vēlreiz',
        'delete' => 'Dzēst',
        'send' => 'Sūtīt',
        'preview' => 'Pirms sūtīšanas noklausieties vai noskatieties',
        'live_preview' => 'Kameras skats',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofons',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofons :number',
        'seek' => 'Pārtīt',
        'fullscreen' => 'Pilnekrāns',
        'audio_unsupported' => 'Jūsu pārlūks nevar atskaņot šo audio.',
        'denied' => 'Piekļuve kamerai vai mikrofonam ir liegta. Atļaujiet to pārlūka iestatījumos.',
        'no_device' => 'Nav pieejama kamera vai mikrofons.',
        'unsupported' => 'Jūsu pārlūks neatbalsta ierakstīšanu.',
        'insecure' => 'Ierakstīšanai nepieciešams drošs (HTTPS) savienojums.',
        'failed' => 'Ierakstu neizdevās nosūtīt. Mēģiniet vēlreiz.',
        'too_large' => 'Video ir lielāks par :size MB.',
        'too_long' => 'Video ir garāks par :seconds sekundēm.',
        'unavailable' => 'Šis serveris nevar pieņemt balss vai video ziņas.',
    ],

    'drop' => [
        'here' => 'Ievelciet failus šeit, lai tos pievienotu',
        'busy' => 'Uzgaidiet, līdz beidzas augšupielāde.',
        'unavailable' => 'Šeit nevar pievienot failus.',
    ],
    'important' => [
        'mark' => 'Atzīmēt kā svarīgu',
        'unmark' => 'Noņemt atzīmi',
        'badge' => 'Svarīgi',
        'title' => 'Svarīgās ziņas',
        'empty' => 'Šeit redzamas ziņas, ko atzīmējat kā svarīgas. Tās redzat tikai jūs.',
        'more' => 'Rādīt vairāk',
    ],

    'pins' => [
        'title' => 'Piespraustā ziņa',
        'pin' => 'Piespraust',
        'unpin' => 'Atspraust',
        'all' => 'Piespraustās ziņas',
        'close' => 'Aizvērt',
        'unpin_all' => 'Atspraust visas',
        'heading' => 'Piespraust šo ziņu?',
        'also_for' => 'Piespraust arī lietotājam :name',
        'cancel' => 'Atcelt',
        'you_pinned' => 'Jūs piespraudāt ziņu',
        'pinned_by' => ':name piesprauda ziņu',
        'line' => 'Piesprauda ziņu',
    ],

    'reactions' => [
        'more' => 'Vairāk reakciju',
        'title' => 'Reakcijas',
        'quick' => 'Dubultpieskāriena reakcija',
        'change' => 'Mainīt',
        'choose' => 'Izvēlieties dubultpieskāriena reakciju',
        'off' => 'Izslēgta',
        'close' => 'Aizvērt',
    ],

    'read_info' => [
        'today' => 'Izlasīts: šodien plkst. :time',
        'yesterday' => 'Izlasīts: vakar plkst. :time',
        'on' => 'Izlasīts: :date plkst. :time',
        'read' => 'Izlasīts',
        'seen_by' => 'Redzējuši: :count',
    ],

    'search' => [
        'title' => 'Meklēt ziņas',
        'placeholder' => 'Meklēt',
        'close' => 'Aizvērt',
        'older' => 'Vecāks rezultāts',
        'newer' => 'Jaunāks rezultāts',
        'counter' => ':current no :total',
        'none' => 'Nekas nav atrasts',
        'from' => 'No',
        'members' => 'Meklēt dalībniekus',
        'anyone' => 'Visi',
        'calendar' => 'Pāriet uz datumu',
        'previous_month' => 'Iepriekšējais mēnesis',
        'next_month' => 'Nākamais mēnesis',
        'list' => 'Rādīt sarakstā',
        'more' => 'Ielādēt vēl',
        'all' => 'Visi',
        'media' => 'Multivide',
        'files' => 'Faili',
        'links' => 'Saites',
        'music' => 'Mūzika',
        'voice' => 'Balss',
        'shared' => 'Koplietotā multivide',
        'date' => 'Datums',
        'show_in_chat' => 'Rādīt tērzēšanā',
        'download' => 'Lejupielādēt',
        'file_name' => 'Meklēt pēc faila nosaukuma',
        'hint' => 'Rakstiet, lai meklētu ziņas',
    ],

    'calendar' => [
        'choose_month' => 'Izvēlēties mēnesi un gadu',
        'previous_year' => 'Iepriekšējais gads',
        'next_year' => 'Nākamais gads',
        'clear' => 'Notīrīt datumu',
    ],

    'chat_menu' => [
        'no_reply' => 'Atbilde nav vajadzīga',
        'open' => 'Atvērt',
        'read' => 'Atzīmēt kā izlasītu',
        'unread' => 'Atzīmēt kā nelasītu',
        'info' => 'Informācija',
        'cancel' => 'Atcelt',
    ],

    'mute' => [
        'mute' => 'Izslēgt paziņojumu skaņu',
        'unmute' => 'Ieslēgt paziņojumus',
        'muted' => 'Izslēgti',
        'mentions' => 'Par jūsu pieminēšanu joprojām paziņos.',
        'hour' => 'Uz 1 stundu',
        'hours' => 'Uz 8 stundām',
        'week' => 'Uz 1 nedēļu',
        'forever' => 'Līdz ieslēgšu',
    ],

    'history' => [
        'unread' => 'Nelasītās ziņas',
        'first_unread' => 'Pirmais nelasītais ziņojums',
        'latest' => 'Uz jaunākajām ziņām',
        'latest_new' => 'Uz jaunākajām ziņām (jaunas: :count)',
    ],

    'reorder' => [
        'earlier' => 'Pārvietot :file agrāk',
        'later' => 'Pārvietot :file vēlāk',
        'moved' => ':file pārvietots uz vietu :position no :total',
    ],

    'next_unread' => [
        'pull' => 'Velciet uz augšu, lai atvērtu nākamo nelasīto sarunu',
        'release' => 'Atlaidiet, lai atvērtu nākamo sarunu',
        'none' => 'Citu nelasītu sarunu nav',
    ],

    'mentions' => [
        'label' => 'Pieminēt dalībnieku',
    ],
];
