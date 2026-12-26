<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Nový chat',
            'you' => 'Vy',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Hledat v chatech',
                'placeholder' => 'Hledat',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Nová skupina',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'Vašemu hledání neodpovídají žádní uživatelé.',
        ],
    ],
    'group' => [
        'labels' => [
            'heading' => 'Nová skupina',
            'add_members' => 'Přidat členy',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Název skupiny',
                'placeholder' => 'Zadejte název',
            ],
            'description' => [
                'label' => 'Popis',
                'placeholder' => 'Nepovinné',
            ],
            'search' => [
                'label' => 'Hledat',
                'placeholder' => 'Hledat',
            ],
            'photo' => [
                'label' => 'Fotka',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Zrušit',
            ],
            'next' => [
                'label' => 'Další',
            ],
            'create' => [
                'label' => 'Vytvořit',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Maximální počet členů je :count.',
            'empty_search_result' => 'Vašemu hledání neodpovídají žádní uživatelé.',
        ],
    ],
];
