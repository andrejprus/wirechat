<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Ny chat',
            'you' => 'Du',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Søg i samtaler',
                'placeholder' => 'Søg',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Ny gruppe',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'Ingen brugere matchede din søgning.',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Ny gruppe',
            'add_members' => 'Tilføj medlemmer',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Gruppenavn',
                'placeholder' => 'Indtast et navn',
            ],
            'description' => [
                'label' => 'Beskrivelse',
                'placeholder' => 'Valgfrit',
            ],
            'search' => [
                'label' => 'Søg',
                'placeholder' => 'Søg',
            ],
            'photo' => [
                'label' => 'Billede',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Annuller',
            ],
            'next' => [
                'label' => 'Næste',
            ],
            'create' => [
                'label' => 'Opret',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Maksimalt antal medlemmer: :count',
            'empty_search_result' => 'Ingen brugere matchede din søgning.',
        ],
    ],
];
