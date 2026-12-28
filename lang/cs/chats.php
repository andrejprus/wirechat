<?php

return [
    'labels' => [
        'draft' => 'Koncept',
        'heading' => 'Chaty',
        'no_conversations_yet' => 'Zatím tu nejsou žádné chaty. Až budete chtít, začněte nový chat.',
        'no_conversations_found' => 'Nebyly nalezeny žádné chaty.',
        'you' => 'Vy',
        'attachment' => 'Příloha',
        'now' => 'Teď',
        'load_more' => 'Načíst další',
    ],
    'inputs' => [
        'search' => [
            'label' => 'Hledat v chatech',
            'placeholder' => 'Hledat',
        ],
    ],
    'requests' => [
        'heading' => 'Žádosti o chat',
        'actions' => [
            'open' => [
                'label' => 'Žádosti',
            ],
            'close' => [
                'label' => 'Zavřít žádosti',
            ],
        ],
        'labels' => [
            'description' => 'Projděte si příchozí žádosti a sledujte stav těch odeslaných.',
            'incoming' => 'Příchozí',
            'outgoing' => 'Odeslané',
            'pending' => 'Čekající',
            'no_message' => 'Zatím žádná zpráva',
            'empty_state' => 'Teď nemáte žádné aktivní žádosti o chat.',
            'incoming_empty_state' => 'Teď nemáte žádné příchozí žádosti o chat.',
            'outgoing_empty_state' => 'Žádná z vašich odeslaných žádostí o chat teď není aktivní.',
        ],
    ],
    'settings' => [
        'search' => [
            'placeholder' => 'Hledat v nastavení',
            'empty' => 'Žádná nastavení nenalezena',
            'clear' => 'Vymazat hledání',
        ],
        'edit_profile' => 'Upravit profil',
        'appearance' => [
            'heading' => 'Vzhled',
            'system' => 'Systém',
            'light' => 'Světlý',
            'dark' => 'Tmavý',
        ],
        'heading' => 'Nastavení',
        'actions' => [
            'open' => [
                'label' => 'Nastavení',
            ],
            'close' => [
                'label' => 'Zavřít nastavení',
            ],
            'back' => [
                'label' => 'Zpět',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Obecné',
            'profile' => [
                'description' => 'Váš profil v aplikaci :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Oznámení',
                'description' => 'Zprávy, skupiny, náhledy, zvuk',
            ],
            'security_privacy' => [
                'label' => 'Zabezpečení a soukromí',
                'description' => 'Skupiny, potvrzení o přečtení',
            ],
        ],
        'notifications' => [
            'heading' => 'Oznámení',
            'description' => 'Vyberte, jak vás má aplikace :app upozorňovat na novou aktivitu.',
            'options' => [
                'enabled' => [
                    'label' => 'Povolit oznámení',
                    'description' => 'Zobrazovat oznámení o nových zprávách.',
                ],
                'messages' => [
                    'label' => 'Zprávy',
                    'description' => 'Upozorňovat na nové soukromé zprávy.',
                ],
                'groups' => [
                    'label' => 'Skupiny',
                    'description' => 'Upozorňovat na novou aktivitu ve skupinách.',
                ],
                'sound' => [
                    'label' => 'Zvuk',
                    'description' => 'Při novém oznámení přehrát zvuk a zavibrovat.',
                ],
            ],
            'allow_browser' => 'Povolit oznámení v tomto prohlížeči',
            'blocked_browser' => 'Oznámení jsou zablokovaná. Povolte je pro tento web v nastavení prohlížeče.',
            'install_to_notify' => 'Chcete-li dostávat oznámení, přidejte si aplikaci na plochu a otevřete ji odtud.',
            'content' => [
                'label' => 'Co zobrazují oznámení',
                'description' => 'Platí i na zamčené obrazovce.',
                'name_text' => 'Jméno a zprávu',
                'name' => 'Jen jméno',
                'count' => 'Jen počet zpráv',
                'generic' => 'Jen „Nová zpráva“',
                'hidden' => 'Skrýt na zamčené obrazovce',
                'hidden_hint' => 'Aplikace pro Android je na zamčené obrazovce nezobrazí; prohlížeč v telefonu je nezobrazí vůbec.',
                'new_messages' => 'Nové zprávy: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nová zpráva',
                'private_body' => 'Máte zprávu od uživatele :sender',
                'group_body' => 'Nová zpráva od uživatele :sender',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Zabezpečení a soukromí',
            'description' => 'Nastavte, jak s vámi mohou ostatní uživatelé komunikovat.',
            'options' => [
                'groups' => [
                    'label' => 'Skupiny',
                    'description' => 'Určete, kdo vás může přidávat do skupin.',
                ],
            ],
            'groups' => [
                'heading' => 'Skupiny',
                'options' => [
                    'add_me' => [
                        'label' => 'Povolit ostatním přidávat mě do skupin',
                        'description' => 'Když tuto možnost vypnete, ostatní vás v aplikaci :app nenajdou při hledání nových členů a nebudou vás moci přidávat do skupin.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Fotky',
                'refused' => 'Z této fotky nešlo odstranit polohu, proto nebyla odeslána.',
                'options' => [
                    'location' => [
                        'label' => 'Odstraňovat z fotek polohu',
                        'description' => 'Když je zapnuto, před odesláním se z fotky odstraní místo pořízení a údaje o fotoaparátu. Když je vypnuto, fotky se posílají přesně tak, jak jsou, bez zmenšení a s místem pořízení.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Potvrzení o přečtení',
                'options' => [
                    'share' => [
                        'label' => 'Sdílet čas posledního přečtení',
                        'description' => 'Když tuto možnost vypnete, aplikace :app nebude ostatním posílat údaj o tom, kdy jste si chat naposledy přečetli. Na vaše počty nepřečtených zpráv to nemá vliv.',
                    ],
                ],
            ],
        ],
    ],
    'actions' => [
        'new_group' => [
            'label' => 'Nová skupina',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Čeká na odpověď',
        'mark' => 'Vyžádat odpověď',
        'unmark' => 'Zrušit žádost o odpověď',
        'owed' => 'Čeká se na vaši odpověď',
    ],
];
