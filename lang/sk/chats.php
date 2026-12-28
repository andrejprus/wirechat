<?php

return [
    'labels' => [
        'draft' => 'Koncept',
        'heading' => 'Čety',
        'no_conversations_yet' => 'Zatiaľ tu nie sú žiadne čety. Keď budete chcieť, začnite nový čet.',
        'no_conversations_found' => 'Nenašli sa žiadne čety.',
        'you' => 'Vy',
        'attachment' => 'Príloha',
        'now' => 'Teraz',
        'load_more' => 'Načítať ďalšie',
    ],
    'inputs' => [
        'search' => [
            'label' => 'Hľadať v četoch',
            'placeholder' => 'Hľadať',
        ],
    ],
    'requests' => [
        'heading' => 'Žiadosti o čet',
        'actions' => [
            'open' => [
                'label' => 'Žiadosti',
            ],
            'close' => [
                'label' => 'Zavrieť žiadosti',
            ],
        ],
        'labels' => [
            'description' => 'Prezrite si prichádzajúce žiadosti a sledujte stav odoslaných žiadostí.',
            'incoming' => 'Prichádzajúce',
            'outgoing' => 'Odoslané',
            'pending' => 'Čaká na prijatie',
            'no_message' => 'Zatiaľ žiadna správa',
            'empty_state' => 'Momentálne nemáte žiadne aktívne žiadosti o čet.',
            'incoming_empty_state' => 'Momentálne nemáte žiadne prichádzajúce žiadosti o čet.',
            'outgoing_empty_state' => 'Žiadna z vašich odoslaných žiadostí o čet teraz nie je aktívna.',
        ],
    ],
    'settings' => [
        'search' => [
            'placeholder' => 'Hľadať v nastaveniach',
            'empty' => 'Nenašli sa žiadne nastavenia',
            'clear' => 'Vymazať vyhľadávanie',
        ],
        'edit_profile' => 'Upraviť profil',
        'appearance' => [
            'heading' => 'Vzhľad',
            'system' => 'Systémový',
            'light' => 'Svetlý',
            'dark' => 'Tmavý',
        ],
        'heading' => 'Nastavenia',
        'actions' => [
            'open' => [
                'label' => 'Nastavenia',
            ],
            'close' => [
                'label' => 'Zavrieť nastavenia',
            ],
            'back' => [
                'label' => 'Späť',
            ],
        ],
        'labels' => [
            'profile' => 'Profil',
        ],
        'general' => [
            'heading' => 'Všeobecné',
            'profile' => [
                'description' => 'Váš profil v aplikácii :app.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Zoznam chatov',
                'description' => 'Nezodpovedané chaty, automatický archív',
            ],
            'notifications' => [
                'label' => 'Upozornenia',
                'description' => 'Správy, skupiny, ukážky, zvuk',
            ],
            'security_privacy' => [
                'label' => 'Zabezpečenie a súkromie',
                'description' => 'Skupiny, potvrdenia o prečítaní',
            ],
        ],
        'chat_list' => [
            'heading' => 'Zoznam chatov',
            'waiting' => [
                'label' => 'Vracať nezodpovedané chaty navrch',
                'description' => 'Chat sa vráti navrch, keď posledná správa nie je vaša a tak dlho ste neodpovedali. Skupiny len pri zmienke, citácii alebo žiadosti o odpoveď.',
                'off' => 'Vypnuté',
                '1h' => 'Po 1 hodine',
                '4h' => 'Po 4 hodinách',
                '24h' => 'Po 24 hodinách',
                '3d' => 'Po 3 dňoch',
            ],
            'archive' => [
                'label' => 'Archivovať neaktívne chaty',
                'description' => 'Chaty bez nových správ sa presunú do archívu. Neprečítané a nezodpovedané chaty, koncepty a chaty s uloženými správami zostanú.',
                'off' => 'Vypnuté',
                '7d' => 'Po 7 dňoch',
                '30d' => 'Po 30 dňoch',
                '3m' => 'Po 3 mesiacoch',
                '6m' => 'Po 6 mesiacoch',
            ],
        ],
        'notifications' => [
            'heading' => 'Upozornenia',
            'description' => 'Vyberte, ako vás má aplikácia :app upozorňovať na novú aktivitu.',
            'options' => [
                'enabled' => [
                    'label' => 'Povoliť upozornenia',
                    'description' => 'Zobrazovať upozornenia na nové správy.',
                ],
                'messages' => [
                    'label' => 'Správy',
                    'description' => 'Upozorňovať na nové súkromné správy.',
                ],
                'groups' => [
                    'label' => 'Skupiny',
                    'description' => 'Upozorňovať na novú aktivitu v skupinách.',
                ],
                'sound' => [
                    'label' => 'Zvuk',
                    'description' => 'Pri novom upozornení prehrať zvuk a zavibrovať.',
                ],
            ],
            'allow_browser' => 'Povoliť upozornenia v tomto prehliadači',
            'blocked_browser' => 'Upozornenia sú zablokované. Povoľte ich pre tento web v nastaveniach prehliadača.',
            'install_to_notify' => 'Ak chcete dostávať upozornenia, pridajte si aplikáciu na plochu a otvorte ju odtiaľ.',
            'content' => [
                'label' => 'Čo zobrazujú upozornenia',
                'description' => 'Platí aj na uzamknutej obrazovke.',
                'name_text' => 'Meno a správu',
                'name' => 'Len meno',
                'count' => 'Len počet správ',
                'generic' => 'Len „Nová správa“',
                'hidden' => 'Skryť na uzamknutej obrazovke',
                'hidden_hint' => 'Aplikácia pre Android ich na uzamknutej obrazovke nezobrazí; prehliadač v telefóne ich nezobrazí vôbec.',
                'new_messages' => 'Nové správy: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nová správa',
                'private_body' => 'Máte správu od používateľa :sender',
                'group_body' => 'Nová správa od používateľa :sender',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Zabezpečenie a súkromie',
            'description' => 'Nastavte, ako s vami môžu ostatní používatelia komunikovať.',
            'options' => [
                'groups' => [
                    'label' => 'Skupiny',
                    'description' => 'Určte, kto vás môže pridávať do skupín.',
                ],
            ],
            'groups' => [
                'heading' => 'Skupiny',
                'options' => [
                    'add_me' => [
                        'label' => 'Povoliť ostatným pridávať ma do skupín',
                        'description' => 'Keď túto možnosť vypnete, ostatní vás v aplikácii :app nenájdu pri hľadaní nových členov a nebudú vás môcť pridávať do skupín.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Potvrdenia o prečítaní',
                'options' => [
                    'share' => [
                        'label' => 'Zdieľať čas posledného prečítania',
                        'description' => 'Keď túto možnosť vypnete, aplikácia :app nebude ostatným posielať údaj o tom, kedy ste si čet naposledy prečítali. Na vaše počty neprečítaných správ to nemá vplyv.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Indikátor písania',
                'options' => [
                    'share' => [
                        'label' => 'Ukazovať, keď píšem',
                        'description' => 'Ak je vypnuté, ostatní nevidia, že píšete, nahrávate zvuk či video alebo odosielate súbor. Vy to u nich vidíte naďalej.',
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
        'badge' => 'Čaká na odpoveď',
        'mark' => 'Vyžiadať odpoveď',
        'unmark' => 'Zrušiť žiadosť o odpoveď',
        'owed' => 'Čaká sa na vašu odpoveď',
    ],

    'waiting' => [
        'marker' => 'Čaká na vašu odpoveď',
    ],
];
