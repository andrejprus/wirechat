<?php

return [

    'labels' => [
        'tampered' => 'Ez az üzenet nem jeleníthető meg: nem ment át a biztonsági ellenőrzésen.',
        'self_read_only' => 'A Mentett üzenetek tárhely: továbbítsa ide a megőrizni kívánt üzeneteket.',
        'writing_unavailable' => 'Ebben a nézetben még nem lehet írni.',
        'only_admins_can_send' => 'Csak az adminisztrátorok küldhetnek üzenetet',
        'video_unsupported' => 'A böngésződ nem támogatja a HTML5-videókat.',
        'validation_error' => 'Érvényesítési hiba: :error',
        'upload_failed' => 'Nem sikerült feltölteni a fájlt.',
        'this_app' => 'ez az alkalmazás',
        'edited' => 'szerkesztve',
        'message_actions' => 'Üzenetműveletek',
        'you_replied_to_yourself' => 'A saját üzenetedre válaszoltál',
        'participant_replied_to_you' => ':sender válaszolt neked',
        'participant_replied_to_themself' => ':sender a saját üzenetére válaszolt',
        'participant_replied_other_participant' => ':sender válaszolt :receiver üzenetére',
        'you' => 'Te',
        'user' => 'Felhasználó',
        'replying_to' => 'Válasz :participant üzenetére',
        'replying_to_yourself' => 'Válasz a saját üzenetedre',
        'attachment' => 'Melléklet',
    ],
    'inputs' => [
        'message' => [
            'label' => 'Üzenet',
            'placeholder' => 'Írj üzenetet',
        ],
        'media' => [
            'label' => 'Média',
            'placeholder' => 'Média',
        ],
        'files' => [
            'label' => 'Fájlok',
            'placeholder' => 'Fájlok',
        ],
    ],
    'message_groups' => [
        'today' => 'Ma',
        'yesterday' => 'Tegnap',
    ],
    'date_formats' => [
        'date' => 'Y. m. d.',
        'date_time' => 'Y. m. d. H:i',
    ],
    'emoji_picker' => [
        'categoriesLabel' => 'Kategóriák',
        'emojiUnsupportedMessage' => 'A böngésződ nem támogatja a színes emojikat.',
        'favoritesLabel' => 'Kedvencek',
        'loadingMessage' => 'Betöltés…',
        'networkErrorMessage' => 'Nem sikerült betölteni az emojikat.',
        'regionLabel' => 'Emojiválasztó',
        'searchDescription' => 'Amikor megjelennek a találatok, a fel és le nyíllal lépkedhetsz közöttük. A választást az Enterrel erősítheted meg.',
        'searchLabel' => 'Keresés',
        'searchResultsLabel' => 'Keresési találatok',
        'skinToneDescription' => 'A lista megnyitása után a fel és le nyíllal lépkedhetsz az elemek között. A választást az Enterrel erősítheted meg.',
        'skinToneLabel' => 'Válassz bőrtónust (jelenleg: {skinTone})',
        'skinTonesLabel' => 'Bőrtónusok',
        'skinTones' => [
            'Alapértelmezett',
            'Világos',
            'Középvilágos',
            'Közepes',
            'Középsötét',
            'Sötét',
        ],
        'categories' => [
            'custom' => 'Egyéni',
            'smileys-emotion' => 'Mosolygós arcok és hangulatjelek',
            'people-body' => 'Emberek és testrészek',
            'animals-nature' => 'Állatok és természet',
            'food-drink' => 'Ételek és italok',
            'travel-places' => 'Utazás és helyek',
            'activities' => 'Tevékenységek',
            'objects' => 'Tárgyak',
            'symbols' => 'Szimbólumok',
            'flags' => 'Zászlók',
        ],
    ],
    'actions' => [
        'copy_message' => [
            'label' => 'Másolás',
            'success_message' => 'Üzenet másolva',
            'prompt' => 'Üzenet másolása',
        ],
        'download_attachment' => [
            'label' => 'Letöltés',
        ],
        'edit_message' => [
            'label' => 'Szerkesztés',
            'heading' => 'Üzenet szerkesztése',
            'save' => 'Mentés',
            'cancel' => 'Mégse',
        ],
        'react' => [
            'label' => 'Reagálás ezzel: :emoji',
        ],
        'open_group_info' => [
            'label' => 'Csoport adatai',
        ],
        'open_chat_info' => [
            'label' => 'Beszélgetés adatai',
        ],
        'close_chat' => [
            'label' => 'Beszélgetés bezárása',
        ],
        'clear_chat' => [
            'label' => 'Beszélgetési előzmények törlése',
            'confirmation_message' => 'Biztosan törlöd a beszélgetés előzményeit? Csak nálad törlődnek, a többi résztvevő továbbra is láthatja őket.',
        ],
        'delete_chat' => [
            'label' => 'Beszélgetés törlése',
            'confirmation_message' => 'Biztosan törlöd ezt a beszélgetést? Csak nálad törlődik, a többi résztvevő továbbra is láthatja.',
        ],
        'delete_for_everyone' => [
            'label' => 'Törlés mindenkinél',
            'confirmation_message' => 'Biztos vagy benne?',
        ],
        'delete_for_me' => [
            'label' => 'Törlés nálam',
            'confirmation_message' => 'Biztos vagy benne?',
        ],
        'delete_message' => [
            'label' => 'Törlés',
            'heading' => 'Törli az üzenetet?',
            'heading_many' => 'Törli a kijelölt üzeneteket?',
            'also_for' => 'Törlés :name számára is',
            'cancel' => 'Mégse',
            'confirm' => 'Törlés',
            'deleted_quote' => 'Az üzenet törölve',
        ],
        'forward' => [
            'label' => 'Továbbítás',
            'select' => 'Kijelölés',
            'from' => 'Továbbítva tőle:',
            'heading' => 'Üzenetek továbbítása (:count)',
            'search' => 'Csevegések és személyek keresése',
            'saved' => 'Mentett üzenetek',
            'hide_name' => 'Feladó nevének elrejtése',
            'hide_captions' => 'Képaláírások elrejtése',
            'comment' => 'Megjegyzés hozzáadása',
            'send' => 'Küldés',
            'sent' => 'Továbbítva. Csevegések: :count',
            'file_failed' => 'Nem továbbítottuk: ez a szerver nem tudta feldolgozni az egyik fájlt.',
            'cancel' => 'Mégse',
            'selected' => 'Kijelölve:',
        ],
        'quote' => [
            'label' => 'Idézés',
            'heading' => 'Jelölje ki az idézendő részt',
            'confirm' => 'Kijelölés idézése',
            'cancel' => 'Mégse',
            'jump' => 'Az idézett üzenet megjelenítése',
        ],
        'reply' => [
            'label' => 'Válasz',
        ],
        'exit_group' => [
            'label' => 'Kilépés a csoportból',
            'confirmation_message' => 'Biztosan kilépsz ebből a csoportból?',
        ],
        'upload_file' => [
            'label' => 'Fájl',
        ],
        'upload_media' => [
            'label' => 'Fényképek és videók',
        ],
    ],
    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'A saját magaddal folytatott és a privát beszélgetésekből nem lehet kilépni.',
        'owner_cannot_exit_conversation' => 'A tulajdonos nem léphet ki a beszélgetésből.',
        'rate_limit' => 'Túl sok próbálkozás. Várj egy kicsit.',
        'conversation_not_found' => 'Nem található a beszélgetés.',
        'conversation_id_required' => 'Meg kell adni a beszélgetés azonosítóját.',
        'invalid_conversation_input' => 'Érvénytelen beszélgetési adatok.',
        'replies_unavailable' => 'Ebben a beszélgetésben nem lehet üzenetet küldeni.',
    ],
    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'A melléklet a kérelem elfogadása után válik láthatóvá.',
            'heading' => 'Üzenetküldési kérelem',
            'description' => 'A válaszadáshoz nyisd meg a beszélgetést, és fogadd el a kérelmet.',
            'outgoing_notice' => 'Az üzenetküldési kérelem még függőben van. A címzett csatlakozás előtt elolvashatja az üzeneteket.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Elfogadás',
            ],
            'dismiss' => [
                'label' => 'Elutasítás',
            ],
        ],
        'messages' => [
            'accepted' => 'Üzenetküldési kérelem elfogadva.',
            'dismissed' => 'Üzenetküldési kérelem elutasítva.',
            'accept_required' => 'Üzenetküldés előtt fogadd el ezt a kérelmet.',
            'unavailable' => 'Ennek a személynek most nem küldhetsz üzenetküldési kérelmet.',
            'pending_limit' => 'A kérelem elfogadásáig legfeljebb :limit üzenetet küldhetsz. Ebből még :remaining van hátra.',
            'some_not_sent' => 'Nem sikerült elküldeni az üzenetet :count címzettnek, mert most nem lehet üzenetküldési kérelmet küldeni.',
        ],
    ],
    'info' => [
        'heading' => [
            'label' => 'Beszélgetés adatai',
        ],
        'actions' => [
            'message' => ['label' => 'Üzenet'],
            'search' => ['label' => 'Keresés'],
            'more' => ['label' => 'Több'],
            'delete_chat' => [
                'label' => 'Beszélgetés törlése',
                'confirmation_message' => 'Biztosan törlöd ezt a beszélgetést? Csak nálad törlődik, a többi résztvevő továbbra is láthatja.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Csak privát és saját magaddal folytatott beszélgetések engedélyezettek.',
        ],
    ],
    'group' => [
        'verified' => 'Ellenőrzött csoport',
        'announcement' => 'Közlemény',
        'invite_message' => [
            'labels' => [
                'type' => 'Meghívó csoportos beszélgetésre',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Csoport megtekintése',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Csoport adatai',
            ],
            'labels' => [
                'members' => 'Tagok',
                'add_description' => 'Adj meg egy csoportleírást',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Csoport neve',
                    'placeholder' => 'Add meg a nevet',
                ],
                'description' => [
                    'label' => 'Leírás',
                    'placeholder' => 'Nem kötelező',
                ],
                'photo' => [
                    'label' => 'Fénykép',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Biztosan törlöd a fényképet?',
                ],
                'delete_group' => [
                    'label' => 'Csoport törlése',
                    'confirmation_message' => 'Biztosan törlöd ezt a csoportot?',
                    'helper_text' => 'A csoport törlése előtt minden tagot el kell távolítanod.',
                ],
                'add_members' => [
                    'label' => 'Tagok hozzáadása',
                ],
                'group_permissions' => [
                    'label' => 'Csoportengedélyek',
                ],
                'invite_via_link' => [
                    'label' => 'Meghívás linkkel',
                ],
                'exit_group' => [
                    'label' => 'Kilépés a csoportból',
                    'confirmation_message' => 'Biztosan kilépsz ebből a csoportból?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Nincs jogosultságod a csoport szerkesztéséhez.',
                'invalid_conversation_type_error' => 'Csak csoportos beszélgetések engedélyezettek.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Tagok',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Keresés',
                    'placeholder' => 'Tagok keresése',
                ],
            ],
            'labels' => [
                'members' => 'Tagok',
                'owner' => 'Tulajdonos',
                'admin' => 'Adminisztrátor',
                'no_members_found' => 'Nem található tag',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Üzenet saját magadnak',
                ],
                'send_message_to_member' => [
                    'label' => 'Üzenet küldése: :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Adminisztrátori jog megvonása',
                    'confirmation_message' => 'Biztosan megvonod :member adminisztrátori jogát?',
                ],
                'make_admin' => [
                    'label' => 'Kinevezés adminisztrátornak',
                    'confirmation_message' => 'Biztosan adminisztrátori jogot adsz ennek a tagnak: :member?',
                ],
                'remove_from_group' => [
                    'label' => 'Eltávolítás',
                    'confirmation_message' => 'Biztosan eltávolítod a csoportból ezt a tagot: :member?',
                ],
                'block_member' => [
                    'label' => 'Tag kitiltása',
                    'confirmation_message' => 'Biztosan kitiltod a csoportból ezt a tagot: :member?',
                ],
                'ban_member' => [
                    'label' => 'Tag kitiltása',
                    'confirmation_message' => 'Biztosan kitiltod a csoportból ezt a tagot: :member?',
                ],
                'past_members' => [
                    'label' => 'Korábbi tagok',
                ],
                'blocked_members' => [
                    'label' => 'Kitiltott tagok',
                ],
                'banned_members' => [
                    'label' => 'Kitiltott tagok',
                ],
                'load_more' => [
                    'label' => 'Továbbiak betöltése',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Csak csoportos beszélgetések engedélyezettek.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Tagok hozzáadása',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Keresés',
                    'placeholder' => 'Keresés',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Mentés',
                ],
                'invite_via_link' => [
                    'label' => 'Meghívás a csoportba linkkel',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Csak csoportos beszélgetések engedélyezettek.',
                'members_limit_error' => 'A tagok maximális száma :count.',
                'member_already_exists' => 'Ez a személy már a csoport tagja.',
                'member_blocked' => 'Ez a személy ki van tiltva a csoportból.',
                'group_add_privacy_denied' => ':member nem engedélyezi, hogy mások csoportokhoz adják.',
                'group_add_contacts_only' => ':member még nem szerepel a beszélgetéseidben, ezért nem adhatod hozzá a csoporthoz.',
                'group_add_contacts_only_invite' => ':member még nem szerepel a beszélgetéseidben, ezért nem adhatod hozzá a csoporthoz. Küldd el neki a csoport meghívólinkjét.',
                'contacts_only_hint' => 'Csak olyanokat adhatsz hozzá, akikkel már beszélgetsz.',
                'contacts_only_hint_invite' => 'Csak olyanokat adhatsz hozzá, akikkel már beszélgetsz. Mások a meghívólinkkel csatlakozhatnak.',
                'contacts_only_hint_after_create' => 'Csak olyanokat adhatsz hozzá, akikkel már beszélgetsz. Hozd létre a csoportot, majd oszd meg a meghívólinket a többiekkel.',
                'contacts_only_label' => 'Még nem szerepel a beszélgetéseidben',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Engedélyek',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Keresés',
                    'placeholder' => 'Keresés',
                ],
            ],
            'labels' => [
                'members_can' => 'A tagok jogosultságai',
                'admins_can' => 'Az adminisztrátorok jogosultságai',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Csoportadatok szerkesztése',
                    'helper_text' => 'Ide tartozik a név, az ikon és a leírás',
                ],
                'send_messages' => [
                    'label' => 'Üzenetek küldése',
                ],
                'add_other_members' => [
                    'label' => 'További tagok hozzáadása',
                ],
                'invite_others_via_link' => [
                    'label' => 'Mások meghívása linkkel',
                    'helper_text' => 'A tagok másolhatják és elküldhetik a csoport elsődleges meghívólinkjét',
                ],
                'admin_approval' => [
                    'label' => 'Új tagok jóváhagyása',
                    'helper_text' => 'A meghívólinkkel való csatlakozáshoz adminisztrátori jóváhagyás szükséges',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Meghívólinkek',
            ],
            'labels' => [
                'description' => 'Bárki, akinek van fiókja, megnyithatja az egyik linket, és a hozzáférési beállítások szerint csatlakozhat a csoporthoz.',
                'primary_link' => 'Elsődleges link',
                'admin_approval_enabled' => 'A csoporthoz való csatlakozáshoz adminisztrátori jóváhagyás szükséges.',
                'admin_approval_disabled' => 'A csoporthoz adminisztrátori jóváhagyás nélkül is lehet csatlakozni.',
                'primary_link_usage_empty' => 'Még senki sem csatlakozott',
                'primary_link_usage_limited' => 'Felhasználások: :usages / :limit',
                'primary_link_usage_total' => 'Eddig :usages fő csatlakozott',
                'group_access' => 'Hozzáférés a csoporthoz',
                'group_access_requires_approval' => 'A linkek megnyitása után csak adminisztrátori jóváhagyással lehet csatlakozni.',
                'group_access_open' => 'A linkek megnyitása után azonnal lehet csatlakozni.',
                'join_requests' => 'Csatlakozási kérelmek',
                'join_requests_helper' => 'Nézd meg, kik szeretnének csatlakozni a csoporthoz.',
                'additional_links' => 'További linkek',
                'additional_links_helper' => 'Hozz létre további meghívólinkeket egyedi lejárati idővel és felhasználási korláttal.',
                'additional_link_usage_limited' => 'Felhasználások: :usages / :limit',
                'additional_link_usage_total' => ':usages felhasználás',
                'additional_link_expires' => 'Lejárat: :time',
                'additional_link_never_expires' => 'Soha nem jár le',
                'additional_links_empty' => 'Még nincs további link. Hozz létre egyet egy rövid kampányhoz, ideiglenes meghíváshoz vagy zártkörű csatlakozáshoz.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Csoportengedélyek',
                ],
                'send_via_chat' => [
                    'label' => 'Link küldése beszélgetésben',
                ],
                'copy_link' => [
                    'label' => 'Link másolása',
                ],
                'reset_link' => [
                    'label' => 'Link alaphelyzetbe állítása',
                ],
                'create_new_link' => [
                    'label' => 'Új link létrehozása',
                ],
                'load_more' => [
                    'label' => 'Továbbiak betöltése',
                ],
            ],
            'messages' => [
                'copied_success' => 'Meghívólink másolva.',
                'copy_prompt' => 'Másold ki ezt a linket',
                'reset_success' => 'A csoport meghívólinkje alaphelyzetbe állt.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Új meghívólink',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Link neve (nem kötelező)',
                        'helper_text' => 'Ezt a nevet csak az adminisztrátorok látják.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Link érvényességi ideje',
                    ],
                    'usage' => [
                        'label' => 'Csatlakozások korlátja',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 óra',
                        '1_day' => '1 nap',
                        '1_week' => '1 hét',
                        'never' => 'Soha',
                    ],
                    'usage' => [
                        'unlimited' => 'Korlátlan',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'A csoport hozzáférési beállításai továbbra is érvényesek. A nyilvános csoportokhoz azonnal lehet csatlakozni. A privát vagy jóváhagyást igénylő csoportoknál csatlakozási kérelem jön létre.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Link létrehozása',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Meghívólink létrehozva.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Meghívólink',
                ],
                'labels' => [
                    'link' => 'Link',
                    'created_by' => 'Link létrehozója',
                    'unknown' => 'Ismeretlen',
                    'uses' => 'Felhasználások',
                    'limit' => 'Korlát',
                    'unlimited' => 'Korlátlan',
                    'expires' => 'Lejárat',
                    'never' => 'Soha',
                    'keep_current' => 'Marad: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Hivatkozás szerkesztése',
                    ],
                    'save' => [
                        'label' => 'Módosítások mentése',
                    ],
                    'copy_link' => [
                        'label' => 'Link másolása',
                    ],
                    'share_link' => [
                        'label' => 'Link megosztása',
                    ],
                    'revoke' => [
                        'label' => 'Link visszavonása',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'A meghívó hivatkozás frissítve.',
                    'limit_too_low' => 'Az eddigi felhasználások számánál (:count) nagyobb korlátot válasszon.',
                    'copied_success' => 'Meghívólink másolva.',
                    'copy_prompt' => 'Másold ki ezt a linket',
                    'revoke_confirmation' => 'Biztosan visszavonod ezt a meghívólinket?',
                    'revoked_success' => 'Meghívólink visszavonva.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Meghívólink küldése',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Felhasználók keresése',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Küldés',
                    ],
                ],
                'messages' => [
                    'invite_message' => '„:group” – csatlakozz a csoporthoz ezen a linken: :url',
                    'unavailable_left' => ':member kilépett a csoportból. A visszatéréshez személyesen kell megnyitnia a meghívólinket.',
                    'unavailable_removed' => ':member már nem kaphat meghívólinket, mert eltávolították a csoportból.',
                    'unavailable_blocked' => ':member ki van tiltva a csoportból, ezért nem kaphat meghívólinket.',
                    'sent_success' => 'A meghívólinket :count beszélgetésbe küldtük el.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Meghívtak egy csoportba',
                    'group_fallback' => 'Csoport',
                    'invite_title' => 'Meghívó csoportos beszélgetésre',
                    'members_count' => 'Tagok száma: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Mégse',
                    ],
                    'continue' => [
                        'label' => 'Folytatás',
                    ],
                    'join_group' => [
                        'label' => 'Csatlakozás a csoporthoz',
                    ],
                    'request_to_join' => [
                        'label' => 'Csatlakozás kérése',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Meghívtak ebbe a csoportba a(z) :app alkalmazásban.',
                    'join_directly' => 'Ezzel a meghívólinkkel azonnal csatlakozhatsz a csoporthoz.',
                    'request_required' => 'Az új tagok csak adminisztrátori jóváhagyással csatlakozhatnak a csoporthoz.',
                    'request_pending' => 'Csatlakozási kérelmed adminisztrátori jóváhagyásra vár.',
                    'request_submitted' => 'Elküldtük csatlakozási kérelmedet a csoport adminisztrátorainak.',
                    'join_blocked' => 'Ezzel a meghívólinkkel most nem csatlakozhatsz a csoporthoz.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Csatlakozási kérelmek',
                ],
                'labels' => [
                    'description' => 'Nézd át és bíráld el azoknak a kérelmeit, akik meghívólinkkel szeretnének csatlakozni a csoporthoz.',
                    'review' => 'Áttekintés:',
                    'summary' => 'csatlakozási kérelem',
                    'unknown_user' => 'Ismeretlen felhasználó',
                    'requested_at' => 'Kérelem elküldve: :time',
                    'via_invite_link' => 'meghívólinkkel',
                    'empty_state' => 'Jelenleg nincs függőben lévő csatlakozási kérelem.',
                    'count' => ':count csatlakozási kérelem',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Hozzáadás a csoporthoz',
                    ],
                    'approve_all' => [
                        'label' => 'Összes elfogadása',
                        'confirmation_message' => 'Biztosan elfogadod az összes függőben lévő csatlakozási kérelmet?',
                    ],
                    'dismiss' => [
                        'label' => 'Elutasítás',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Csatlakozási kérelmek sávjának bezárása',
                    ],
                    'dismiss_all' => [
                        'label' => 'Összes elutasítása',
                        'confirmation_message' => 'Biztosan elutasítod az összes függőben lévő csatlakozási kérelmet?',
                    ],
                    'load_more' => [
                        'label' => 'Továbbiak betöltése',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Nem sikerült jóváhagyni :count kérelmet. A csoport megtelt, vagy a meghívólink már nem aktív.',
                    'invite_inactive' => 'A meghívólink már nem aktív, ezért a kérelem nem hagyható jóvá.',
                    'approved_success' => 'Csatlakozási kérelem jóváhagyva.',
                    'approved_all_success' => ':count csatlakozási kérelem jóváhagyva.',
                    'dismissed_success' => 'Csatlakozási kérelem elutasítva.',
                    'dismissed_all_success' => ':count csatlakozási kérelem elutasítva.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Csatlakozás a csoporthoz',
                ],
                'labels' => [
                    'default_group_name' => 'Csoport',
                    'members_count' => ':count tag',
                    'more_members' => 'További :count tag',
                    'already_member' => 'Már tagja vagy ennek a csoportnak.',
                    'join_blocked' => 'Ezzel a meghívóval most nem csatlakozhatsz a csoporthoz.',
                    'pending_review' => 'Csatlakozási kérelmed már az adminisztrátorok elbírálására vár.',
                    'requires_approval' => 'Az új tagok csak adminisztrátori jóváhagyással csatlakozhatnak a csoporthoz.',
                    'open_access' => 'Azonnal csatlakozhatsz ehhez a csoporthoz.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Mégse',
                    ],
                    'open_group' => [
                        'label' => 'Csoport megnyitása',
                    ],
                    'request_pending' => [
                        'label' => 'Kérelem függőben',
                    ],
                    'request_to_join' => [
                        'label' => 'Csatlakozás kérése',
                    ],
                    'join_group' => [
                        'label' => 'Csatlakozás a csoporthoz',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Ez a meghívólink már nem aktív.',
                    'join_blocked' => 'Ezzel a meghívóval most nem csatlakozhatsz a csoporthoz.',
                    'pending_request' => 'Csatlakozási kérelmed már függőben van.',
                    'request_sent' => 'Elküldtük csatlakozási kérelmedet az adminisztrátoroknak.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Korábbi tagok',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Korábbi tagok keresése',
                ],
            ],
            'labels' => [
                'no_results' => 'Nem található korábbi tag',
                'reason_left' => 'Kilépett a csoportból',
                'reason_removed' => 'Egy adminisztrátor eltávolította',
                'reason_blocked' => 'Egy adminisztrátor kitiltotta',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Kitiltott tagok',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Kitiltott tagok keresése',
                ],
            ],
            'labels' => [
                'no_results' => 'Nem található kitiltott tag',
                'helper' => 'A kitiltott tagok csak a kitiltás feloldása után csatlakozhatnak újra.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Kitiltás feloldása',
                    'confirmation_message' => 'Biztosan feloldod :member kitiltását?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member újra csatlakozhat a csoporthoz egy meghívólinkkel.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Kitiltott tagok',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Kitiltott tagok keresése',
                ],
            ],
            'labels' => [
                'no_results' => 'Nem található kitiltott tag',
                'helper' => 'A kitiltott tagok csak a kitiltás feloldása után csatlakozhatnak újra.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Kitiltás feloldása',
                    'confirmation_message' => 'Biztosan feloldod :member kitiltását?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member újra csatlakozhat a csoporthoz egy meghívólinkkel.',
            ],
        ],
    ],
    'accessibility' => [
        'loading' => 'Betöltés…',
        'unread_count' => 'Olvasatlan üzenetek száma',
        'unread_dot' => 'Olvasatlan üzenetek jelzője',
        'disappearing' => 'Eltűnő üzenetek',
        'close' => 'Bezárás',
        'back' => 'Vissza',
        'message' => 'Üzenet',
        'chat_options' => 'Beszélgetés beállításai',
        'more_options' => 'További lehetőségek',
        'new_chat' => 'Új beszélgetés',
        'home' => 'Kezdőlap',
        'emoji' => 'Emoji',
        'attach' => 'Csatolás',
        'send' => 'Küldés',
        'send_like' => 'Kedvelés küldése',
        'remove_upload' => 'Fájl eltávolítása: :file',
        'cancel_reply' => 'Válasz megszakítása',
        'play' => 'Lejátszás',
        'pause' => 'Szünet',
        'mute' => 'Némítás',
        'download' => 'Fájl letöltése: :file',
        'add_media' => 'Fényképek és videók hozzáadása',
        'add_files' => 'Fájlok hozzáadása',
        'group_photo' => 'Csoportkép',
        'delete_photo' => 'Fénykép törlése',
        'edit_group_name' => 'Csoport nevének szerkesztése',
        'save_group_name' => 'Csoport nevének mentése',
        'edit_description' => 'Leírás szerkesztése',
        'save_description' => 'Leírás mentése',
        'link_options' => 'Link beállításai',
        'link_name' => 'Link neve',
        'remove_member' => 'Tag eltávolítása: :member',
        'member_actions' => 'Tag műveletei: :member',
        'search_conversations' => 'Keresés a beszélgetésekben',
    ],

    'recording' => [
        'delete_question' => 'Törli ezt a felvételt?',
        'keep' => 'Megtartás',
        'voice_message' => 'Hangüzenet',
        'video_message' => 'Videóüzenet',
        'record_voice' => 'Hangüzenet felvétele',
        'record_video' => 'Videóüzenet felvétele',
        'recorder' => 'Felvevő',
        'starting' => 'A folytatáshoz engedélyezze a hozzáférést…',
        'recording' => 'Felvétel',
        'paused' => 'Szüneteltetve',
        'sending' => 'Küldés…',
        'start' => 'Felvétel indítása',
        'pause' => 'Szünet',
        'resume' => 'Folytatás',
        'stop' => 'Leállítás',
        'retake' => 'Újrafelvétel',
        'delete' => 'Törlés',
        'send' => 'Küldés',
        'preview' => 'Küldés előtt hallgassa vagy nézze meg',
        'live_preview' => 'Kamerakép',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofon',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofon :number',
        'seek' => 'Tekerés',
        'fullscreen' => 'Teljes képernyő',
        'audio_unsupported' => 'A böngésző nem tudja lejátszani ezt a hangot.',
        'denied' => 'A kamera vagy a mikrofon elérése megtagadva. Engedélyezze a böngésző beállításaiban.',
        'no_device' => 'Nincs elérhető kamera vagy mikrofon.',
        'unsupported' => 'A böngésző nem támogatja a felvételt.',
        'insecure' => 'A felvételhez biztonságos (HTTPS) kapcsolat szükséges.',
        'failed' => 'A felvételt nem sikerült elküldeni. Próbálja újra.',
        'too_large' => 'A videó nagyobb, mint :size MB.',
        'too_long' => 'A videó hosszabb, mint :seconds másodperc.',
        'unavailable' => 'Ez a szerver nem tud hang- vagy videóüzeneteket fogadni.',
    ],

    'drop' => [
        'here' => 'Húzza ide a fájlokat a csatoláshoz',
        'busy' => 'Várja meg az aktuális feltöltés végét.',
        'unavailable' => 'Ide nem csatolhat fájlokat.',
    ],
    'important' => [
        'mark' => 'Megjelölés fontosként',
        'unmark' => 'Jelölés eltávolítása',
        'badge' => 'Fontos',
        'title' => 'Fontos üzenetek',
        'empty' => 'A fontosként megjelölt üzenetek itt jelennek meg. Csak te látod őket.',
        'more' => 'Több megjelenítése',
    ],

    'pins' => [
        'title' => 'Kitűzött üzenet',
        'pin' => 'Kitűzés',
        'unpin' => 'Levétel',
        'all' => 'Kitűzött üzenetek',
        'close' => 'Bezárás',
        'unpin_all' => 'Összes levétele',
        'heading' => 'Kitűzöd ezt az üzenetet?',
        'also_for' => 'Kitűzés neki is: :name',
        'cancel' => 'Mégse',
        'you_pinned' => 'Kitűztél egy üzenetet',
        'pinned_by' => ':name kitűzött egy üzenetet',
        'line' => 'Kitűzött egy üzenetet',
    ],

    'reactions' => [
        'more' => 'További reakciók',
        'title' => 'Reakciók',
        'quick' => 'Dupla koppintás reakciója',
        'change' => 'Módosítás',
        'choose' => 'Válaszd ki a dupla koppintás reakcióját',
        'off' => 'Kikapcsolva',
        'close' => 'Bezárás',
    ],

    'read_info' => [
        'today' => 'Elolvasva: ma :time',
        'yesterday' => 'Elolvasva: tegnap :time',
        'on' => 'Elolvasva: :date :time',
        'read' => 'Elolvasva',
        'seen_by' => 'Látta: :count',
    ],

    'search' => [
        'title' => 'Üzenetek keresése',
        'placeholder' => 'Keresés',
        'close' => 'Bezárás',
        'older' => 'Régebbi találat',
        'newer' => 'Újabb találat',
        'counter' => ':current / :total',
        'none' => 'Nincs találat',
        'from' => 'Feladó',
        'members' => 'Tagok keresése',
        'anyone' => 'Mindenki',
        'calendar' => 'Ugrás dátumra',
        'previous_month' => 'Előző hónap',
        'next_month' => 'Következő hónap',
        'list' => 'Listanézet',
        'more' => 'Több betöltése',
        'all' => 'Mind',
        'media' => 'Média',
        'files' => 'Fájlok',
        'links' => 'Linkek',
        'music' => 'Zene',
        'voice' => 'Hang',
        'shared' => 'Megosztott média',
        'date' => 'Dátum',
        'show_in_chat' => 'Megjelenítés a csevegésben',
        'download' => 'Letöltés',
        'file_name' => 'Keresés fájlnév szerint',
        'hint' => 'Írjon az üzenetek kereséséhez',
    ],

    'calendar' => [
        'choose_month' => 'Hónap és év választása',
        'previous_year' => 'Előző év',
        'next_year' => 'Következő év',
        'clear' => 'Dátum törlése',
    ],

    'chat_menu' => [
        'no_reply' => 'Nem kell válasz',
        'open' => 'Megnyitás',
        'read' => 'Megjelölés olvasottként',
        'unread' => 'Megjelölés olvasatlanként',
        'info' => 'Információ',
        'cancel' => 'Mégse',
    ],

    'mute' => [
        'mute' => 'Értesítések némítása',
        'unmute' => 'Némítás feloldása',
        'muted' => 'Némítva',
        'mentions' => 'Az Ön említéseiről továbbra is értesítést kap.',
        'hour' => '1 órára',
        'hours' => '8 órára',
        'week' => '1 hétre',
        'forever' => 'Amíg be nem kapcsolom',
    ],

    'history' => [
        'unread' => 'Olvasatlan üzenetek',
        'first_unread' => 'Első olvasatlan üzenet',
        'latest' => 'Ugrás a legújabb üzenetekhez',
        'latest_new' => 'Ugrás a legújabb üzenetekhez (:count új)',
    ],

    'reorder' => [
        'earlier' => ':file előrébb',
        'later' => ':file hátrébb',
        'moved' => ':file helye: :position/:total',
    ],

    'next_unread' => [
        'pull' => 'Húzza felfelé a következő olvasatlan csevegéshez',
        'release' => 'Engedje el a következő csevegés megnyitásához',
        'none' => 'Nincs több olvasatlan csevegés',
    ],

    'mentions' => [
        'label' => 'Tag megemlítése',
    ],
];
