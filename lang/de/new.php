<?php

return [

    // new-chat component
    'chat' => [
        'labels' => [
            'heading' => 'Neuer Chat',
            'you' => 'Du',

        ],

        'inputs' => [
            'search' => [
                'label' => 'Konversationen suchen',
                'placeholder' => 'Suchen',
            ],
        ],

        'tabs' => [
            'label' => 'Suchergebnisse',
            'groups' => 'Gruppen',
        ],

        'groups' => [
            'hint' => 'Gib einen Namen ein, um eine Gruppe zu finden.',
            'none_found' => 'Keine Gruppen gefunden',
            'public' => 'Öffentlich',
            'full' => 'Diese Gruppe ist voll.',
            'unavailable' => 'Diese Gruppe ist nicht mehr verfügbar.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Neue Gruppe',
            ],

        ],
    ],

    // new-group-Komponente
    'group' => [
        'labels' => [
            'heading' => 'Neuer Chat',
            'add_members' => 'Mitglieder hinzufügen',

        ],

        'inputs' => [
            'name' => [
                'label' => 'Gruppenname',
                'placeholder' => 'Name eingeben',
            ],
            'description' => [
                'label' => 'Beschreibung',
                'placeholder' => 'Optional',
            ],
            'search' => [
                'label' => 'Suchen',
                'placeholder' => 'Suchen',
            ],
            'photo' => [
                'label' => 'Foto',
            ],
        ],

        'actions' => [
            'cancel' => [
                'label' => 'Abbrechen',
            ],
            'next' => [
                'label' => 'Weiter',
            ],
            'create' => [
                'label' => 'Erstellen',
            ],

        ],

        'messages' => [
            'members_limit_error' => 'Mitgliederanzahl darf :count nicht überschreiten',
        ],
    ],

];
