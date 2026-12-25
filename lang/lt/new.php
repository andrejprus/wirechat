<?php

return [

    // new-chat component
    'chat' => [
        'labels' => [
            'heading' => 'Naujas pokalbis',
            'you' => 'Jūs',

        ],

        'inputs' => [
            'search' => [
                'label' => 'Ieškoti pokalbių',
                'placeholder' => 'Paieška',
            ],
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Nauja grupė',
            ],

        ],

        'messages' => [

            'empty_search_result' => 'Pagal jūsų paiešką naudotojų nerasta.',
        ],
    ],

    // new-group component
    'group' => [
        'labels' => [
            'heading' => 'Naujas pokalbis',
            'add_members' => 'Pridėti narių',

        ],

        'inputs' => [
            'name' => [
                'label' => 'Grupės pavadinimas',
                'placeholder' => 'Įveskite pavadinimą',
            ],
            'description' => [
                'label' => 'Aprašymas',
                'placeholder' => 'Neprivaloma',
            ],
            'search' => [
                'label' => 'Paieška',
                'placeholder' => 'Paieška',
            ],
            'photo' => [
                'label' => 'Nuotrauka',
            ],
        ],

        'actions' => [
            'cancel' => [
                'label' => 'Atšaukti',
            ],
            'next' => [
                'label' => 'Toliau',
            ],
            'create' => [
                'label' => 'Sukurti',
            ],

        ],

        'messages' => [
            'members_limit_error' => 'Narių skaičius negali viršyti :count',
            'empty_search_result' => 'Pagal jūsų paiešką naudotojų nerasta.',
        ],
    ],

];
