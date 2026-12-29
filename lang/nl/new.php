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
        'tabs' => [
            'label' => 'Zoekresultaten',
            'groups' => 'Groepen',
        ],

        'groups' => [
            'hint' => 'Typ een naam om een groep te vinden.',
            'none_found' => 'Geen groepen gevonden',
            'public' => 'Openbaar',
            'full' => 'Deze groep is vol.',
            'unavailable' => 'Deze groep is niet meer beschikbaar.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Nieuwe groep',
            ],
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
        ],
    ],
];
