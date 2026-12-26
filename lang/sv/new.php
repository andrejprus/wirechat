<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Ny chatt',
            'you' => 'Du',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Sök i konversationer',
                'placeholder' => 'Sök',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Ny grupp',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'Inga användare matchade din sökning.',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Ny grupp',
            'add_members' => 'Lägg till medlemmar',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Gruppnamn',
                'placeholder' => 'Ange ett namn',
            ],
            'description' => [
                'label' => 'Beskrivning',
                'placeholder' => 'Valfritt',
            ],
            'search' => [
                'label' => 'Sök',
                'placeholder' => 'Sök',
            ],
            'photo' => [
                'label' => 'Bild',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Avbryt',
            ],
            'next' => [
                'label' => 'Nästa',
            ],
            'create' => [
                'label' => 'Skapa',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Max antal medlemmar: :count',
            'empty_search_result' => 'Inga användare matchade din sökning.',
        ],
    ],
];
