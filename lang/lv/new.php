<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Jauna saruna',
            'you' => 'Tu',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Meklēt sarunās',
                'placeholder' => 'Meklēt',
            ],
        ],
        'tabs' => [
            'label' => 'Meklēšanas rezultāti',
            'groups' => 'Grupas',
        ],

        'groups' => [
            'hint' => 'Ierakstiet nosaukumu, lai atrastu grupu.',
            'none_found' => 'Grupas netika atrastas',
            'public' => 'Publiska',
            'full' => 'Šī grupa ir pilna.',
            'unavailable' => 'Šī grupa vairs nav pieejama.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Jauna grupa',
            ],
        ],
    ],
    'group' => [
        'labels' => [
            'heading' => 'Jauna grupa',
            'add_members' => 'Pievienot dalībniekus',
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
            'search' => [
                'label' => 'Meklēt',
                'placeholder' => 'Meklēt',
            ],
            'photo' => [
                'label' => 'Fotoattēls',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Atcelt',
            ],
            'next' => [
                'label' => 'Tālāk',
            ],
            'create' => [
                'label' => 'Izveidot',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Maksimālais dalībnieku skaits ir :count.',
        ],
    ],
];
