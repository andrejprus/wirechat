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
        'tabs' => [
            'label' => 'Výsledky hledání',
            'groups' => 'Skupiny',
        ],

        'groups' => [
            'hint' => 'Zadejte název a najděte skupinu.',
            'none_found' => 'Žádné skupiny nenalezeny',
            'public' => 'Veřejná',
            'full' => 'Tato skupina je plná.',
            'unavailable' => 'Tato skupina už není dostupná.',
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
        ],
    ],
];
