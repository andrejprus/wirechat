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
            'chat_list' => [
                'label' => 'Tērzēšanas saraksts',
                'description' => 'Neatbildētas tērzēšanas, automātisks arhīvs',
            ],
            'notifications' => [
                'label' => 'Paziņojumi',
                'description' => 'Ziņas, grupas, priekšskatījumi, skaņa',
            ],
            'security_privacy' => [
                'label' => 'Drošība un privātums',
                'description' => 'Grupas, lasīšanas apliecinājumi',
            ],
        ],
        'chat_list' => [
            'heading' => 'Tērzēšanas saraksts',
            'waiting' => [
                'label' => 'Atgriezt neatbildētās tērzēšanas augšpusē',
                'description' => 'Tērzēšana atgriežas augšpusē, ja pēdējā ziņa nav jūsu un tik ilgi neesat atbildējis. Grupas tikai tad, ja esat pieminēts, citēts vai lūgts atbildēt.',
                'off' => 'Izslēgts',
                '1h' => 'Pēc 1 stundas',
                '4h' => 'Pēc 4 stundām',
                '24h' => 'Pēc 24 stundām',
                '3d' => 'Pēc 3 dienām',
            ],
            'archive' => [
                'label' => 'Arhivēt neaktīvās tērzēšanas',
                'description' => 'Tērzēšanas bez jaunām ziņām pāriet uz arhīvu. Nelasītās un neatbildētās, melnraksti un tērzēšanas ar saglabātām ziņām paliek.',
                'off' => 'Izslēgts',
                '7d' => 'Pēc 7 dienām',
                '30d' => 'Pēc 30 dienām',
                '3m' => 'Pēc 3 mēnešiem',
                '6m' => 'Pēc 6 mēnešiem',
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
            'read_receipts' => [
                'heading' => 'Lasīšanas apliecinājumi',
                'options' => [
                    'share' => [
                        'label' => 'Rādīt pēdējās lasīšanas laiku',
                        'description' => 'Ja izslēgsi šo opciju, lietotne :app citiem vairs nesūtīs informāciju par to, kad pēdējo reizi lasīji sarunu. Tas neietekmēs tavus nelasīto ziņu skaitītājus.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Rakstīšanas indikators',
                'options' => [
                    'share' => [
                        'label' => 'Rādīt, kad rakstu',
                        'description' => 'Ja izslēgts, citi neredz, ka rakstāt, ierakstāt vai augšupielādējat. Jūs joprojām redzat, kad to dara viņi.',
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

    'waiting' => [
        'marker' => 'Gaida jūsu atbildi',
    ],
];
