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
        'tabs' => [
            'label' => 'Sökresultat',
            'groups' => 'Grupper',
        ],

        'groups' => [
            'hint' => 'Skriv ett namn för att hitta en grupp.',
            'none_found' => 'Inga grupper hittades',
            'public' => 'Offentlig',
            'full' => 'Den här gruppen är full.',
            'unavailable' => 'Den här gruppen är inte längre tillgänglig.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Ny grupp',
            ],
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
        ],
    ],
];
