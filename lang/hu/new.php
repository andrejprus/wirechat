<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Új beszélgetés',
            'you' => 'Te',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Keresés a beszélgetésekben',
                'placeholder' => 'Keresés',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Új csoport',
            ],
        ],
    ],
    'group' => [
        'labels' => [
            'heading' => 'Új csoport',
            'add_members' => 'Tagok hozzáadása',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Csoport neve',
                'placeholder' => 'Add meg a nevet',
            ],
            'description' => [
                'label' => 'Leírás',
                'placeholder' => 'Nem kötelező',
            ],
            'search' => [
                'label' => 'Keresés',
                'placeholder' => 'Keresés',
            ],
            'photo' => [
                'label' => 'Fénykép',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Mégse',
            ],
            'next' => [
                'label' => 'Tovább',
            ],
            'create' => [
                'label' => 'Létrehozás',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'A tagok maximális száma :count.',
        ],
    ],
];
