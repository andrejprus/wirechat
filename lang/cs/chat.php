<?php

return [

    'labels' => [
        'tampered' => 'Tuto zprávu nelze zobrazit: neprošla bezpečnostní kontrolou.',
        'self_read_only' => 'Uložené zprávy slouží k ukládání: přepošlete sem zprávy, které chcete uchovat.',
        'writing_unavailable' => 'V tomto zobrazení zatím nelze psát.',
        'only_admins_can_send' => 'Zprávy mohou posílat jen správci',
        'video_unsupported' => 'Váš prohlížeč nepodporuje video HTML5.',
        'validation_error' => 'Chyba při ověřování údajů: :error',
        'upload_failed' => 'Soubor se nepodařilo nahrát.',
        'this_app' => 'tato aplikace',
        'edited' => 'upraveno',
        'message_actions' => 'Možnosti zprávy',
        'you_replied_to_yourself' => 'Odpověděli jste na vlastní zprávu',
        'participant_replied_to_you' => ':sender vám odpovídá',
        'participant_replied_to_themself' => ':sender odpovídá na vlastní zprávu',
        'participant_replied_other_participant' => ':sender odpovídá na zprávu od uživatele :receiver',
        'you' => 'Vy',
        'user' => 'Uživatel',
        'replying_to' => 'Odpovídáte na zprávu od uživatele :participant',
        'replying_to_yourself' => 'Odpovídáte na vlastní zprávu',
        'attachment' => 'Příloha',
    ],
    'inputs' => [
        'message' => [
            'label' => 'Zpráva',
            'placeholder' => 'Napište zprávu',
        ],
        'media' => [
            'label' => 'Média',
            'placeholder' => 'Média',
        ],
        'files' => [
            'label' => 'Soubory',
            'placeholder' => 'Soubory',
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
        'categoriesLabel' => 'Kategorie',
        'emojiUnsupportedMessage' => 'Váš prohlížeč nepodporuje barevné emoji.',
        'favoritesLabel' => 'Oblíbené',
        'loadingMessage' => 'Načítání…',
        'networkErrorMessage' => 'Emoji se nepodařilo načíst.',
        'regionLabel' => 'Výběr emoji',
        'searchDescription' => 'Až se zobrazí výsledky hledání, vyberte položku šipkami nahoru a dolů a potvrďte ji klávesou Enter.',
        'searchLabel' => 'Hledat',
        'searchResultsLabel' => 'Výsledky hledání',
        'skinToneDescription' => 'Po rozbalení vyberte položku šipkami nahoru a dolů a potvrďte ji klávesou Enter.',
        'skinToneLabel' => 'Vyberte odstín pleti (aktuálně {skinTone})',
        'skinTonesLabel' => 'Odstíny pleti',
        'skinTones' => [
            'Výchozí',
            'Světlý',
            'Středně světlý',
            'Střední',
            'Středně tmavý',
            'Tmavý',
        ],
        'categories' => [
            'custom' => 'Vlastní',
            'smileys-emotion' => 'Smajlíci a emotikony',
            'people-body' => 'Lidé a tělo',
            'animals-nature' => 'Zvířata a příroda',
            'food-drink' => 'Jídlo a pití',
            'travel-places' => 'Cestování a místa',
            'activities' => 'Aktivity',
            'objects' => 'Předměty',
            'symbols' => 'Symboly',
            'flags' => 'Vlajky',
        ],
    ],
    'actions' => [
        'copy_message' => [
            'label' => 'Kopírovat',
            'success_message' => 'Zpráva zkopírována',
            'prompt' => 'Kopírovat zprávu',
        ],
        'download_attachment' => [
            'label' => 'Stáhnout',
        ],
        'edit_message' => [
            'label' => 'Upravit',
            'heading' => 'Upravit zprávu',
            'save' => 'Uložit',
            'cancel' => 'Zrušit',
        ],
        'react' => [
            'label' => 'Reagovat pomocí :emoji',
        ],
        'open_group_info' => [
            'label' => 'Informace o skupině',
        ],
        'open_chat_info' => [
            'label' => 'Informace o chatu',
        ],
        'close_chat' => [
            'label' => 'Zavřít chat',
        ],
        'clear_chat' => [
            'label' => 'Vymazat historii chatu',
            'confirmation_message' => 'Opravdu chcete vymazat historii chatu? Vymaže se jen u vás. Ostatním účastníkům zůstane zachovaná.',
        ],
        'delete_chat' => [
            'label' => 'Smazat chat',
            'confirmation_message' => 'Opravdu chcete smazat tento chat? Smaže se jen u vás. Ostatním účastníkům zůstane zachovaný.',
        ],
        'delete_for_everyone' => [
            'label' => 'Smazat všem',
            'confirmation_message' => 'Opravdu?',
        ],
        'delete_for_me' => [
            'label' => 'Smazat u mě',
            'confirmation_message' => 'Opravdu?',
        ],
        'delete_message' => [
            'label' => 'Smazat',
            'heading' => 'Smazat zprávu?',
            'heading_many' => 'Smazat vybrané zprávy?',
            'also_for' => 'Smazat také pro uživatele :name',
            'cancel' => 'Zrušit',
            'confirm' => 'Smazat',
            'deleted_quote' => 'Zpráva byla smazána',
        ],
        'forward' => [
            'label' => 'Přeposlat',
            'select' => 'Vybrat',
            'from' => 'Přeposláno od',
            'heading' => 'Přeposlat zprávy (:count)',
            'search' => 'Hledat chaty a lidi',
            'saved' => 'Uložené zprávy',
            'hide_name' => 'Skrýt jméno odesílatele',
            'hide_captions' => 'Skrýt popisky',
            'comment' => 'Přidat komentář',
            'send' => 'Odeslat',
            'sent' => 'Přeposláno. Počet chatů: :count',
            'file_failed' => 'Nepřeposláno: tento server nedokázal zpracovat jeden ze souborů.',
            'cancel' => 'Zrušit',
            'selected' => 'Vybráno:',
        ],
        'quote' => [
            'label' => 'Citovat',
            'heading' => 'Označte část k citování',
            'confirm' => 'Citovat vybrané',
            'cancel' => 'Zrušit',
            'jump' => 'Zobrazit citovanou zprávu',
        ],
        'reply' => [
            'label' => 'Odpovědět',
        ],
        'exit_group' => [
            'label' => 'Opustit skupinu',
            'confirmation_message' => 'Opravdu chcete opustit tuto skupinu?',
        ],
        'upload_file' => [
            'label' => 'Soubor',
        ],
        'upload_media' => [
            'label' => 'Fotky a videa',
        ],
    ],
    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Chat se sebou ani soukromý chat nelze opustit.',
        'owner_cannot_exit_conversation' => 'Vlastník nemůže chat opustit.',
        'rate_limit' => 'Příliš mnoho pokusů. Chvíli počkejte.',
        'conversation_not_found' => 'Chat nebyl nalezen.',
        'conversation_id_required' => 'Je nutné zadat ID chatu.',
        'invalid_conversation_input' => 'Neplatné údaje o chatu.',
        'replies_unavailable' => 'V tomto chatu nelze posílat zprávy.',
    ],
    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Příloha se zobrazí, až žádost přijmete.',
            'heading' => 'Žádost o chat',
            'description' => 'Chcete-li odpovědět, otevřete chat a přijměte žádost.',
            'outgoing_notice' => 'Žádost o chat stále čeká na přijetí. Příjemce si může zprávy přečíst, než se připojí.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Přijmout',
            ],
            'dismiss' => [
                'label' => 'Odmítnout',
            ],
        ],
        'messages' => [
            'accepted' => 'Žádost o chat byla přijata.',
            'dismissed' => 'Žádost o chat byla odmítnuta.',
            'accept_required' => 'Než začnete posílat zprávy, přijměte tuto žádost o chat.',
            'unavailable' => 'Tomuto uživateli teď nemůžete poslat žádost o chat.',
            'pending_limit' => 'Limit zpráv před přijetím žádosti je :limit. Zbývá odeslat: :remaining.',
            'some_not_sent' => 'Počet příjemců, kterým zpráva nebyla odeslána: :count. Žádost o chat teď nelze poslat.',
        ],
    ],
    'info' => [
        'heading' => [
            'label' => 'Informace o chatu',
        ],
        'actions' => [
            'message' => ['label' => 'Zpráva'],
            'search' => ['label' => 'Hledat'],
            'more' => ['label' => 'Více'],
            'delete_chat' => [
                'label' => 'Smazat chat',
                'confirmation_message' => 'Opravdu chcete smazat tento chat? Smaže se jen u vás. Ostatním účastníkům zůstane zachovaný.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Povoleny jsou jen soukromé chaty a chaty se sebou.',
        ],
    ],
    'group' => [
        'verified' => 'Ověřená skupina',
        'announcement' => 'Oznámení',
        'invite_message' => [
            'labels' => [
                'type' => 'Pozvánka do skupinového chatu',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Zobrazit skupinu',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Informace o skupině',
            ],
            'labels' => [
                'members' => 'Členové',
                'add_description' => 'Přidat popis skupiny',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Název skupiny',
                    'placeholder' => 'Zadejte název',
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
                    'confirmation_message' => 'Opravdu chcete smazat fotku?',
                ],
                'delete_group' => [
                    'label' => 'Smazat skupinu',
                    'confirmation_message' => 'Opravdu chcete smazat tuto skupinu?',
                    'helper_text' => 'Před smazáním skupiny z ní musíte odebrat všechny členy.',
                ],
                'add_members' => [
                    'label' => 'Přidat členy',
                ],
                'group_permissions' => [
                    'label' => 'Oprávnění skupiny',
                ],
                'invite_via_link' => [
                    'label' => 'Pozvat do skupiny přes odkaz',
                ],
                'exit_group' => [
                    'label' => 'Opustit skupinu',
                    'confirmation_message' => 'Opravdu chcete opustit tuto skupinu?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Nemáte oprávnění upravovat tuto skupinu.',
                'invalid_conversation_type_error' => 'Povoleny jsou jen skupinové chaty.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Členové',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hledat',
                    'placeholder' => 'Hledat členy',
                ],
            ],
            'labels' => [
                'members' => 'Členové',
                'owner' => 'Vlastník',
                'admin' => 'Správce',
                'no_members_found' => 'Nebyli nalezeni žádní členové',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Napsat sobě',
                ],
                'send_message_to_member' => [
                    'label' => 'Napsat uživateli :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Odebrat roli správce',
                    'confirmation_message' => 'Opravdu chcete uživateli :member odebrat roli správce?',
                ],
                'make_admin' => [
                    'label' => 'Jmenovat správcem',
                    'confirmation_message' => 'Opravdu chcete uživatele :member jmenovat správcem?',
                ],
                'remove_from_group' => [
                    'label' => 'Odebrat',
                    'confirmation_message' => 'Opravdu chcete uživatele :member odebrat z této skupiny?',
                ],
                'block_member' => [
                    'label' => 'Zablokovat člena',
                    'confirmation_message' => 'Opravdu chcete uživatele :member v této skupině zablokovat?',
                ],
                'ban_member' => [
                    'label' => 'Zablokovat člena',
                    'confirmation_message' => 'Opravdu chcete uživatele :member v této skupině zablokovat?',
                ],
                'past_members' => [
                    'label' => 'Bývalí členové',
                ],
                'blocked_members' => [
                    'label' => 'Zablokovaní členové',
                ],
                'banned_members' => [
                    'label' => 'Zablokovaní členové',
                ],
                'load_more' => [
                    'label' => 'Načíst další',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Povoleny jsou jen skupinové chaty.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Přidat členy',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hledat',
                    'placeholder' => 'Hledat',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Uložit',
                ],
                'invite_via_link' => [
                    'label' => 'Pozvat do skupiny přes odkaz',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Povoleny jsou jen skupinové chaty.',
                'members_limit_error' => 'Maximální počet členů je :count.',
                'member_already_exists' => 'Tento uživatel už je ve skupině.',
                'member_blocked' => 'Tento uživatel je ve skupině zablokovaný.',
                'group_add_privacy_denied' => 'Uživatel :member nepovoluje ostatním, aby ho přidávali do skupin.',
                'group_add_contacts_only' => 'S uživatelem :member si ještě nepíšete, takže ho nemůžete přidat.',
                'group_add_contacts_only_invite' => 'S uživatelem :member si ještě nepíšete, takže ho nemůžete přidat. Pošlete mu odkaz s pozvánkou do skupiny.',
                'contacts_only_hint' => 'Přidat můžete jen lidi, se kterými si už píšete.',
                'contacts_only_hint_invite' => 'Přidat můžete jen lidi, se kterými si už píšete. Ostatní se mohou připojit přes odkaz s pozvánkou.',
                'contacts_only_hint_after_create' => 'Přidat můžete jen lidi, se kterými si už píšete. Vytvořte skupinu a pak ostatním pošlete odkaz s pozvánkou.',
                'contacts_only_label' => 'Ještě si nepíšete',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Oprávnění',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Hledat',
                    'placeholder' => 'Hledat',
                ],
            ],
            'labels' => [
                'members_can' => 'Členové mohou',
                'admins_can' => 'Správci mohou',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Upravovat informace o skupině',
                    'helper_text' => 'Zahrnuje název, ikonu a popis',
                ],
                'send_messages' => [
                    'label' => 'Posílat zprávy',
                ],
                'add_other_members' => [
                    'label' => 'Přidávat další členy',
                ],
                'invite_others_via_link' => [
                    'label' => 'Zvát ostatní přes odkaz',
                    'helper_text' => 'Povolit členům kopírovat a posílat hlavní odkaz s pozvánkou do skupiny',
                ],
                'admin_approval' => [
                    'label' => 'Schvalovat nové členy',
                    'helper_text' => 'Vyžadovat souhlas správce při připojení přes odkaz s pozvánkou',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Odkazy s pozvánkou',
            ],
            'labels' => [
                'description' => 'Každý, kdo má účet, může otevřít některý z těchto odkazů a připojit se ke skupině podle nastavení přístupu.',
                'primary_link' => 'Hlavní odkaz',
                'admin_approval_enabled' => 'Připojení k této skupině vyžaduje souhlas správce.',
                'admin_approval_disabled' => 'K této skupině se lze připojit bez souhlasu správce.',
                'primary_link_usage_empty' => 'Zatím se nikdo nepřipojil',
                'primary_link_usage_limited' => 'Použití: :usages z :limit',
                'primary_link_usage_total' => 'Počet připojených členů: :usages',
                'group_access' => 'Přístup ke skupině',
                'group_access_requires_approval' => 'Lidé, kteří tyto odkazy otevřou, budou k připojení potřebovat souhlas správce.',
                'group_access_open' => 'Lidé, kteří tyto odkazy otevřou, se mohou připojit hned.',
                'join_requests' => 'Žádosti o připojení',
                'join_requests_helper' => 'Podívejte se, kdo požádal o připojení k této skupině.',
                'additional_links' => 'Další odkazy',
                'additional_links_helper' => 'Vytvořte další odkazy s pozvánkou a u každého nastavte dobu platnosti a limit použití.',
                'additional_link_usage_limited' => 'Použití: :usages z :limit',
                'additional_link_usage_total' => 'Počet použití: :usages',
                'additional_link_expires' => 'Vyprší :time',
                'additional_link_never_expires' => 'Platí trvale',
                'additional_links_empty' => 'Zatím tu nejsou žádné další odkazy. Vytvořte odkaz pro časově omezenou kampaň, dočasnou pozvánku nebo soukromý nábor členů.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Oprávnění skupiny',
                ],
                'send_via_chat' => [
                    'label' => 'Poslat odkaz v chatu',
                ],
                'copy_link' => [
                    'label' => 'Kopírovat odkaz',
                ],
                'reset_link' => [
                    'label' => 'Obnovit odkaz',
                ],
                'create_new_link' => [
                    'label' => 'Vytvořit nový odkaz',
                ],
                'load_more' => [
                    'label' => 'Načíst další',
                ],
            ],
            'messages' => [
                'copied_success' => 'Odkaz s pozvánkou byl zkopírován.',
                'copy_prompt' => 'Zkopírujte tento odkaz',
                'reset_success' => 'Odkaz s pozvánkou do skupiny byl obnoven.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nový odkaz s pozvánkou',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Název odkazu (nepovinné)',
                        'helper_text' => 'Tento název vidí jen správci.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Platnost odkazu',
                    ],
                    'usage' => [
                        'label' => 'Limit připojení',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 hodina',
                        '1_day' => '1 den',
                        '1_week' => '1 týden',
                        'never' => 'Nikdy',
                    ],
                    'usage' => [
                        'unlimited' => 'Bez omezení',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Stále platí nastavení přístupu ke skupině. K veřejným skupinám se lze připojit hned. U soukromých skupin a skupin vyžadujících schválení se vytvoří žádost o připojení.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Vytvořit odkaz',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Odkaz s pozvánkou byl vytvořen.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Odkaz s pozvánkou',
                ],
                'labels' => [
                    'link' => 'Odkaz',
                    'created_by' => 'Autor odkazu',
                    'unknown' => 'Neznámý',
                    'uses' => 'Použití',
                    'limit' => 'Limit',
                    'unlimited' => 'Bez omezení',
                    'expires' => 'Platnost vyprší',
                    'never' => 'Nikdy',
                    'keep_current' => 'Ponechat: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Upravit odkaz',
                    ],
                    'save' => [
                        'label' => 'Uložit změny',
                    ],
                    'copy_link' => [
                        'label' => 'Kopírovat odkaz',
                    ],
                    'share_link' => [
                        'label' => 'Sdílet odkaz',
                    ],
                    'revoke' => [
                        'label' => 'Zneplatnit odkaz',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Odkaz s pozvánkou byl upraven.',
                    'limit_too_low' => 'Zvolte limit vyšší než dosavadní počet použití (:count).',
                    'copied_success' => 'Odkaz s pozvánkou byl zkopírován.',
                    'copy_prompt' => 'Zkopírujte tento odkaz',
                    'revoke_confirmation' => 'Opravdu chcete tento odkaz s pozvánkou zneplatnit?',
                    'revoked_success' => 'Odkaz s pozvánkou byl zneplatněn.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Poslat odkaz s pozvánkou',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Hledat uživatele',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Odeslat',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Připojte se ke skupině „:group“ přes tento odkaz: :url',
                    'unavailable_left' => 'Uživatel :member skupinu opustil. Pokud se chce znovu připojit, musí odkaz s pozvánkou otevřít osobně.',
                    'unavailable_removed' => 'Uživatel :member byl z této skupiny odebrán, takže mu nelze poslat odkaz s pozvánkou.',
                    'unavailable_blocked' => 'Uživatel :member je v této skupině zablokován, takže mu nelze poslat odkaz s pozvánkou.',
                    'sent_success' => 'Odkaz s pozvánkou byl odeslán. Počet chatů: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Máte pozvánku do skupiny',
                    'group_fallback' => 'Skupina',
                    'invite_title' => 'Pozvánka do skupinového chatu',
                    'members_count' => 'Počet členů: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Zrušit',
                    ],
                    'continue' => [
                        'label' => 'Pokračovat',
                    ],
                    'join_group' => [
                        'label' => 'Připojit se ke skupině',
                    ],
                    'request_to_join' => [
                        'label' => 'Požádat o připojení',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Máte pozvánku do této skupiny v aplikaci :app.',
                    'join_directly' => 'Přes tento odkaz se můžete ke skupině připojit hned.',
                    'request_required' => 'Nové členy musí před připojením ke skupině schválit správce.',
                    'request_pending' => 'Vaše žádost o připojení čeká na schválení správcem.',
                    'request_submitted' => 'Vaše žádost o připojení byla odeslána správcům skupiny.',
                    'join_blocked' => 'Přes tento odkaz se teď ke skupině nemůžete připojit.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Žádosti o připojení',
                ],
                'labels' => [
                    'description' => 'Projděte a vyřiďte žádosti lidí, kteří se chtějí připojit k této skupině přes odkaz s pozvánkou.',
                    'review' => 'Zkontrolovat',
                    'summary' => 'žádost o připojení|žádosti o připojení|žádostí o připojení',
                    'unknown_user' => 'Neznámý uživatel',
                    'requested_at' => 'Žádost podána :time',
                    'via_invite_link' => 'přes odkaz s pozvánkou',
                    'empty_state' => 'Na vyřízení teď nečekají žádné žádosti o připojení.',
                    'count' => ':count žádost o připojení|:count žádosti o připojení|:count žádostí o připojení',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Přidat do skupiny',
                    ],
                    'approve_all' => [
                        'label' => 'Přijmout všechny',
                        'confirmation_message' => 'Opravdu chcete přijmout všechny čekající žádosti o připojení?',
                    ],
                    'dismiss' => [
                        'label' => 'Odmítnout',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Skrýt panel žádostí o připojení',
                    ],
                    'dismiss_all' => [
                        'label' => 'Odmítnout všechny',
                        'confirmation_message' => 'Opravdu chcete odmítnout všechny čekající žádosti o připojení?',
                    ],
                    'load_more' => [
                        'label' => 'Načíst další',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Počet neschválených žádostí: :count. Skupina je plná nebo odkaz s pozvánkou už neplatí.',
                    'invite_inactive' => 'Tento odkaz s pozvánkou už neplatí, takže žádost nelze schválit.',
                    'approved_success' => 'Žádost o připojení byla schválena.',
                    'approved_all_success' => 'Schválena :count žádost o připojení.|Schváleny :count žádosti o připojení.|Schváleno :count žádostí o připojení.',
                    'dismissed_success' => 'Žádost o připojení byla odmítnuta.',
                    'dismissed_all_success' => 'Odmítnuta :count žádost o připojení.|Odmítnuty :count žádosti o připojení.|Odmítnuto :count žádostí o připojení.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Připojit se ke skupině',
                ],
                'labels' => [
                    'default_group_name' => 'Skupina',
                    'members_count' => ':count člen|:count členové|:count členů',
                    'more_members' => ':count další člen|:count další členové|:count dalších členů',
                    'already_member' => 'Už jste členem této skupiny.',
                    'join_blocked' => 'S touto pozvánkou se teď ke skupině nemůžete připojit.',
                    'pending_review' => 'Vaše žádost o připojení už čeká na posouzení správcem.',
                    'requires_approval' => 'Nové členy musí před připojením ke skupině schválit správce.',
                    'open_access' => 'K této skupině se můžete připojit hned.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Zrušit',
                    ],
                    'open_group' => [
                        'label' => 'Otevřít skupinu',
                    ],
                    'request_pending' => [
                        'label' => 'Žádost čeká na vyřízení',
                    ],
                    'request_to_join' => [
                        'label' => 'Požádat o připojení',
                    ],
                    'join_group' => [
                        'label' => 'Připojit se ke skupině',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Tento odkaz s pozvánkou už neplatí.',
                    'join_blocked' => 'S touto pozvánkou se teď ke skupině nemůžete připojit.',
                    'pending_request' => 'Vaše žádost o připojení už čeká na vyřízení.',
                    'request_sent' => 'Vaše žádost o připojení byla odeslána správcům.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Bývalí členové',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hledat bývalé členy',
                ],
            ],
            'labels' => [
                'no_results' => 'Nebyli nalezeni žádní bývalí členové',
                'reason_left' => 'Odchod ze skupiny',
                'reason_removed' => 'Odebrání správcem',
                'reason_blocked' => 'Zablokování správcem',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Zablokovaní členové',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hledat zablokované členy',
                ],
            ],
            'labels' => [
                'no_results' => 'Nebyli nalezeni žádní zablokovaní členové',
                'helper' => 'Zablokovaní členové se mohou znovu připojit až po odblokování.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Odblokovat',
                    'confirmation_message' => 'Opravdu chcete uživatele :member odblokovat?',
                ],
            ],
            'messages' => [
                'unblocked_success' => 'Uživatel :member se může znovu připojit přes odkaz s pozvánkou do skupiny.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Zablokovaní členové',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Hledat zablokované členy',
                ],
            ],
            'labels' => [
                'no_results' => 'Nebyli nalezeni žádní zablokovaní členové',
                'helper' => 'Zablokovaní členové se mohou znovu připojit až po odblokování.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Odblokovat',
                    'confirmation_message' => 'Opravdu chcete uživatele :member odblokovat?',
                ],
            ],
            'messages' => [
                'unbanned_success' => 'Uživatel :member se může znovu připojit přes odkaz s pozvánkou do skupiny.',
            ],
        ],
    ],
    'accessibility' => [
        'loading' => 'Načítání…',
        'unread_count' => 'Počet nepřečtených zpráv',
        'unread_dot' => 'Indikátor nepřečtených zpráv',
        'disappearing' => 'Mizející zprávy',
        'close' => 'Zavřít',
        'back' => 'Zpět',
        'message' => 'Zpráva',
        'chat_options' => 'Možnosti chatu',
        'more_options' => 'Další možnosti',
        'new_chat' => 'Nový chat',
        'home' => 'Domů',
        'emoji' => 'Emoji',
        'attach' => 'Přiložit',
        'send' => 'Odeslat',
        'send_like' => 'Poslat „To se mi líbí“',
        'remove_upload' => 'Odebrat soubor :file',
        'cancel_reply' => 'Zrušit odpověď',
        'play' => 'Přehrát',
        'pause' => 'Pozastavit',
        'mute' => 'Ztlumit',
        'download' => 'Stáhnout soubor :file',
        'add_media' => 'Přidat fotky a videa',
        'add_files' => 'Přidat soubory',
        'group_photo' => 'Fotka skupiny',
        'delete_photo' => 'Smazat fotku',
        'edit_group_name' => 'Upravit název skupiny',
        'save_group_name' => 'Uložit název skupiny',
        'edit_description' => 'Upravit popis',
        'save_description' => 'Uložit popis',
        'link_options' => 'Možnosti odkazu',
        'link_name' => 'Název odkazu',
        'remove_member' => 'Odebrat uživatele :member',
        'member_actions' => 'Akce pro uživatele :member',
        'search_conversations' => 'Hledat v chatech',
    ],

    'recording' => [
        'delete_question' => 'Smazat tuto nahrávku?',
        'keep' => 'Ponechat',
        'voice_message' => 'Hlasová zpráva',
        'video_message' => 'Videozpráva',
        'record_voice' => 'Nahrát hlasovou zprávu',
        'record_video' => 'Nahrát videozprávu',
        'recorder' => 'Nahrávač',
        'starting' => 'Pro pokračování povolte přístup…',
        'recording' => 'Nahrává se',
        'paused' => 'Pozastaveno',
        'sending' => 'Odesílání…',
        'start' => 'Začít nahrávat',
        'pause' => 'Pozastavit',
        'resume' => 'Pokračovat',
        'stop' => 'Zastavit',
        'retake' => 'Nahrát znovu',
        'delete' => 'Smazat',
        'send' => 'Odeslat',
        'preview' => 'Před odesláním si poslechněte nebo prohlédněte',
        'live_preview' => 'Náhled kamery',
        'camera_label' => 'Kamera',
        'microphone_label' => 'Mikrofon',
        'camera' => 'Kamera :number',
        'microphone' => 'Mikrofon :number',
        'seek' => 'Posun',
        'fullscreen' => 'Celá obrazovka',
        'audio_unsupported' => 'Prohlížeč tento zvuk nedokáže přehrát.',
        'denied' => 'Přístup ke kameře nebo mikrofonu byl odepřen. Povolte ho v nastavení prohlížeče.',
        'no_device' => 'Není k dispozici žádná kamera ani mikrofon.',
        'unsupported' => 'Prohlížeč nahrávání nepodporuje.',
        'insecure' => 'Nahrávání vyžaduje zabezpečené připojení (HTTPS).',
        'failed' => 'Nahrávku se nepodařilo odeslat. Zkuste to znovu.',
        'too_large' => 'Video je větší než :size MB.',
        'too_long' => 'Video je delší než :seconds sekund.',
        'unavailable' => 'Tento server nemůže přijímat hlasové ani video zprávy.',
    ],

    'drop' => [
        'here' => 'Přetáhněte sem soubory a přiložte je',
        'busy' => 'Počkejte na dokončení nahrávání.',
        'unavailable' => 'Zde nelze přikládat soubory.',
    ],
    'important' => [
        'mark' => 'Označit jako důležité',
        'unmark' => 'Zrušit označení',
        'badge' => 'Důležité',
        'title' => 'Důležité zprávy',
        'empty' => 'Zde se zobrazí zprávy, které označíte jako důležité. Vidíte je jen vy.',
        'more' => 'Zobrazit další',
    ],

    'pins' => [
        'title' => 'Připnutá zpráva',
        'pin' => 'Připnout',
        'unpin' => 'Odepnout',
        'all' => 'Připnuté zprávy',
        'close' => 'Zavřít',
        'unpin_all' => 'Odepnout vše',
        'heading' => 'Připnout tuto zprávu?',
        'also_for' => 'Připnout i pro uživatele :name',
        'cancel' => 'Zrušit',
        'you_pinned' => 'Připnuli jste zprávu',
        'pinned_by' => 'Uživatel :name připnul zprávu',
        'line' => 'Připnutá zpráva',
    ],

    'reactions' => [
        'more' => 'Další reakce',
        'title' => 'Reakce',
        'quick' => 'Reakce dvojitým klepnutím',
        'change' => 'Změnit',
        'choose' => 'Vyberte reakci pro dvojité klepnutí',
        'off' => 'Vypnuto',
        'close' => 'Zavřít',
    ],

    'read_info' => [
        'today' => 'Přečteno: dnes v :time',
        'yesterday' => 'Přečteno: včera v :time',
        'on' => 'Přečteno: :date v :time',
        'read' => 'Přečteno',
        'seen_by' => 'Zobrazilo: :count',
    ],

    'search' => [
        'title' => 'Hledat zprávy',
        'placeholder' => 'Hledat',
        'close' => 'Zavřít',
        'older' => 'Starší výsledek',
        'newer' => 'Novější výsledek',
        'counter' => ':current z :total',
        'none' => 'Nic nenalezeno',
        'from' => 'Od',
        'members' => 'Hledat členy',
        'anyone' => 'Všichni',
        'calendar' => 'Přejít na datum',
        'previous_month' => 'Předchozí měsíc',
        'next_month' => 'Další měsíc',
        'list' => 'Zobrazit jako seznam',
        'more' => 'Načíst další',
        'all' => 'Vše',
        'media' => 'Média',
        'files' => 'Soubory',
        'links' => 'Odkazy',
        'music' => 'Hudba',
        'voice' => 'Hlasové',
        'shared' => 'Sdílená média',
        'date' => 'Datum',
        'show_in_chat' => 'Zobrazit v chatu',
        'download' => 'Stáhnout',
        'file_name' => 'Hledat podle názvu souboru',
        'hint' => 'Pište a hledejte ve zprávách',
    ],

    'calendar' => [
        'choose_month' => 'Vybrat měsíc a rok',
        'previous_year' => 'Předchozí rok',
        'next_year' => 'Další rok',
        'clear' => 'Vymazat datum',
    ],

    'chat_menu' => [
        'no_reply' => 'Odpověď není potřeba',
        'open' => 'Otevřít',
        'read' => 'Označit jako přečtené',
        'unread' => 'Označit jako nepřečtené',
        'info' => 'Informace',
        'cancel' => 'Zrušit',
    ],

    'mute' => [
        'mute' => 'Ztlumit oznámení',
        'unmute' => 'Zapnout oznámení',
        'muted' => 'Oznámení ztlumena',
        'mentions' => 'Na zmínky o vás budete upozorněni i tak.',
        'hour' => 'Na 1 hodinu',
        'hours' => 'Na 8 hodin',
        'week' => 'Na 1 týden',
        'forever' => 'Dokud je nezapnu',
    ],

    'history' => [
        'unread' => 'Nepřečtené zprávy',
        'first_unread' => 'První nepřečtená zpráva',
        'latest' => 'Přejít na nejnovější zprávy',
        'latest_new' => 'Přejít na nejnovější zprávy (nových: :count)',
    ],

    'reorder' => [
        'earlier' => 'Posunout :file dřív',
        'later' => 'Posunout :file později',
        'moved' => ':file: pozice :position z :total',
    ],

    'next_unread' => [
        'pull' => 'Potáhněte nahoru pro další nepřečtený chat',
        'release' => 'Pusťte a otevře se další chat',
        'none' => 'Žádný další nepřečtený chat',
    ],

    'mentions' => [
        'label' => 'Zmínit člena',
    ],
];
