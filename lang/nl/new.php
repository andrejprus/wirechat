<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Nieuwe chat',
            'you' => 'Jij',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Gesprekken zoeken',
                'placeholder' => 'Zoeken',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Nieuwe groep',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'Geen gebruikers gevonden die aan je zoekopdracht voldoen.',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Nieuwe groep',
            'add_members' => 'Leden toevoegen',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Groepsnaam',
                'placeholder' => 'Vul een naam in',
            ],
            'description' => [
                'label' => 'Beschrijving',
                'placeholder' => 'Optioneel',
            ],
            'search' => [
                'label' => 'Zoeken',
                'placeholder' => 'Zoeken',
            ],
            'photo' => [
                'label' => 'Foto',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Annuleren',
            ],
            'next' => [
                'label' => 'Volgende',
            ],
            'create' => [
                'label' => 'Aanmaken',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Maximumaantal leden: :count',
            'empty_search_result' => 'Geen gebruikers gevonden die aan je zoekopdracht voldoen.',
        ],
    ],
];
