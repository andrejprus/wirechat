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
        'tabs' => [
            'label' => 'Søgeresultater',
            'groups' => 'Grupper',
        ],

        'groups' => [
            'hint' => 'Skriv et navn for at finde en gruppe.',
            'none_found' => 'Ingen grupper fundet',
            'public' => 'Offentlig',
            'full' => 'Denne gruppe er fuld.',
            'unavailable' => 'Denne gruppe er ikke længere tilgængelig.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Ny gruppe',
            ],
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
        ],
    ],
];
