<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Uusi keskustelu',
            'you' => 'Sinä',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Hae keskusteluja',
                'placeholder' => 'Hae',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Uusi ryhmä',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'Hakuasi vastaavia käyttäjiä ei löytynyt.',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Uusi ryhmä',
            'add_members' => 'Lisää jäseniä',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Ryhmän nimi',
                'placeholder' => 'Anna nimi',
            ],
            'description' => [
                'label' => 'Kuvaus',
                'placeholder' => 'Valinnainen',
            ],
            'search' => [
                'label' => 'Hae',
                'placeholder' => 'Hae',
            ],
            'photo' => [
                'label' => 'Kuva',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Peruuta',
            ],
            'next' => [
                'label' => 'Seuraava',
            ],
            'create' => [
                'label' => 'Luo',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Jäsenten enimmäismäärä on :count.',
            'empty_search_result' => 'Hakuasi vastaavia käyttäjiä ei löytynyt.',
        ],
    ],
];
