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

        'tabs' => [
            'label' => 'Paieškos rezultatai',
            'groups' => 'Grupės',
        ],

        'groups' => [
            'hint' => 'Įveskite pavadinimą, kad rastumėte grupę.',
            'none_found' => 'Grupių nerasta',
            'public' => 'Vieša',
            'full' => 'Ši grupė pilna.',
            'unavailable' => 'Ši grupė nebepasiekiama.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Nauja grupė',
            ],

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
        ],
    ],

];
