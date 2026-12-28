<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Nový čet',
            'you' => 'Vy',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Hľadať v četoch',
                'placeholder' => 'Hľadať',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Nová skupina',
            ],
        ],
    ],
    'group' => [
        'labels' => [
            'heading' => 'Nová skupina',
            'add_members' => 'Pridať členov',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Názov skupiny',
                'placeholder' => 'Zadajte názov',
            ],
            'description' => [
                'label' => 'Popis',
                'placeholder' => 'Nepovinné',
            ],
            'search' => [
                'label' => 'Hľadať',
                'placeholder' => 'Hľadať',
            ],
            'photo' => [
                'label' => 'Fotka',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Zrušiť',
            ],
            'next' => [
                'label' => 'Ďalej',
            ],
            'create' => [
                'label' => 'Vytvoriť',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Maximálny počet členov je :count.',
        ],
    ],
];
