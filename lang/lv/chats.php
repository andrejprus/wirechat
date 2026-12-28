<?php

return [
    'labels' => [
        'draft' => 'Melnraksts',
        'heading' => 'Sarunas',
        'no_conversations_yet' => 'Tev vēl nav sarunu. Sāc jaunu sarunu, kad vēlies.',
        'no_conversations_found' => 'Nav atrasta neviena saruna.',
        'you' => 'Tu',
        'attachment' => 'Pielikums',
        'now' => 'Tagad',
        'load_more' => 'Ielādēt vēl',
    ],
    'inputs' => [
        'search' => [
            'label' => 'Meklēt sarunās',
            'placeholder' => 'Meklēt',
        ],
    ],
    'requests' => [
        'heading' => 'Sarunu pieprasījumi',
        'actions' => [
            'open' => [
                'label' => 'Pieprasījumi',
            ],
            'close' => [
                'label' => 'Aizvērt pieprasījumus',
            ],
        ],
        'labels' => [
            'description' => 'Pārskati saņemtos pieprasījumus un seko nosūtīto pieprasījumu statusam.',
            'incoming' => 'Saņemtie',
            'outgoing' => 'Nosūtītie',
            'pending' => 'Gaida atbildi',
            'no_message' => 'Vēl nav ziņu',
            'empty_state' => 'Tev pašlaik nav aktīvu sarunu pieprasījumu.',
            'incoming_empty_state' => 'Tev pašlaik nav ienākošu sarunu pieprasījumu.',
            'outgoing_empty_state' => 'Pašlaik neviens no taviem nosūtītajiem sarunu pieprasījumiem nav aktīvs.',
        ],
    ],
    'settings' => [
        'search' => [
            'placeholder' => 'Meklēt iestatījumos',
            'empty' => 'Iestatījumi nav atrasti',
            'clear' => 'Notīrīt meklēšanu',
        ],
        'edit_profile' => 'Rediģēt profilu',
        'appearance' => [
            'heading' => 'Izskats',
            'system' => 'Sistēmas',
            'light' => 'Gaišs',
            'dark' => 'Tumšs',
        ],
        'heading' => 'Iestatījumi',
        'actions' => [
            'open' => [
                'label' => 'Iestatījumi',
            ],
            'close' => [
                'label' => 'Aizvērt iestatījumus',
            ],
            'back' => [
                'label' => 'Atpakaļ',
            ],
        ],
        'labels' => [
            'profile' => 'Profils',
        ],
        'general' => [
            'heading' => 'Vispārīgi',
            'profile' => [
                'description' => 'Tavs profils lietotnē :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Paziņojumi',
                'description' => 'Ziņas, grupas, priekšskatījumi, skaņa',
            ],
            'security_privacy' => [
                'label' => 'Drošība un privātums',
                'description' => 'Grupas, lasīšanas apliecinājumi',
            ],
        ],
        'notifications' => [
            'heading' => 'Paziņojumi',
            'description' => 'Izvēlies, kā lietotne :app tevi informēs par jaunumiem.',
            'options' => [
                'enabled' => [
                    'label' => 'Atļaut paziņojumus',
                    'description' => 'Rādīt paziņojumus par jaunām ziņām.',
                ],
                'messages' => [
                    'label' => 'Ziņas',
                    'description' => 'Paziņot par jaunām privātām ziņām.',
                ],
                'groups' => [
                    'label' => 'Grupas',
                    'description' => 'Paziņot par jaunumiem grupās.',
                ],
                'sound' => [
                    'label' => 'Skaņa',
                    'description' => 'Atskaņot skaņu un ieslēgt vibrāciju, saņemot jaunu paziņojumu.',
                ],
            ],
            'allow_browser' => 'Atļaut paziņojumus šajā pārlūkprogrammā',
            'blocked_browser' => 'Paziņojumi ir bloķēti. Atļaujiet tos šai vietnei pārlūka iestatījumos.',
            'install_to_notify' => 'Lai saņemtu paziņojumus, pievienojiet lietotni sākuma ekrānam un atveriet to no turienes.',
            'content' => [
                'label' => 'Ko rādīt paziņojumos',
                'description' => 'Attiecas arī uz bloķētu ekrānu.',
                'name_text' => 'Vārdu un tekstu',
                'name' => 'Tikai vārdu',
                'count' => 'Tikai ziņu skaitu',
                'generic' => 'Tikai “Jauna ziņa”',
                'hidden' => 'Slēpt bloķētā ekrānā',
                'hidden_hint' => 'Android lietotne tos nerāda bloķētā ekrānā; tālruņa pārlūks nerāda nemaz.',
                'new_messages' => 'Jaunas ziņas: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Jauna ziņa',
                'private_body' => ':sender nosūtīja tev ziņu',
                'group_body' => ':sender nosūtīja ziņu',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Drošība un privātums',
            'description' => 'Izvēlies, kā citi lietotāji var ar tevi sazināties.',
            'options' => [
                'groups' => [
                    'label' => 'Grupas',
                    'description' => 'Norādi, kas drīkst tevi pievienot grupām.',
                ],
            ],
            'groups' => [
                'heading' => 'Grupas',
                'options' => [
                    'add_me' => [
                        'label' => 'Atļaut citiem pievienot mani grupām',
                        'description' => 'Ja izslēgsi šo opciju, citi lietotnes :app lietotāji nevarēs tevi atrast, meklējot jaunus grupas dalībniekus, vai pievienot tevi grupām.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Fotoattēli',
                'refused' => 'Atrašanās vietu no šī fotoattēla neizdevās noņemt, tāpēc tas netika nosūtīts.',
                'options' => [
                    'location' => [
                        'label' => 'Noņemt atrašanās vietu no fotoattēliem',
                        'description' => 'Ja ieslēgts, pirms nosūtīšanas tiek noņemta uzņemšanas vieta un kameras dati. Ja izslēgts, fotoattēli tiek sūtīti tādi, kādi tie ir: nesamazināti un ar uzņemšanas vietu.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Lasīšanas apliecinājumi',
                'options' => [
                    'share' => [
                        'label' => 'Rādīt pēdējās lasīšanas laiku',
                        'description' => 'Ja izslēgsi šo opciju, lietotne :app citiem vairs nesūtīs informāciju par to, kad pēdējo reizi lasīji sarunu. Tas neietekmēs tavus nelasīto ziņu skaitītājus.',
                    ],
                ],
            ],
        ],
    ],
    'actions' => [
        'new_group' => [
            'label' => 'Jauna grupa',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Vajag atbildi',
        'mark' => 'Lūgt atbildi',
        'unmark' => 'Noņemt atbildes atzīmi',
        'owed' => 'Gaida jūsu atbildi',
    ],
];
