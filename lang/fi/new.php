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
        'tabs' => [
            'label' => 'Hakutulokset',
            'groups' => 'Ryhmät',
        ],

        'groups' => [
            'hint' => 'Kirjoita nimi löytääksesi ryhmän.',
            'none_found' => 'Ryhmiä ei löytynyt',
            'public' => 'Julkinen',
            'full' => 'Tämä ryhmä on täynnä.',
            'unavailable' => 'Tämä ryhmä ei ole enää saatavilla.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Uusi ryhmä',
            ],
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
        ],
    ],
];
