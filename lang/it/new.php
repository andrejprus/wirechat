<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Nuova chat',
            'you' => 'Tu',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Cerca conversazioni',
                'placeholder' => 'Cerca',
            ],
        ],
        'tabs' => [
            'label' => 'Risultati della ricerca',
            'groups' => 'Gruppi',
        ],

        'groups' => [
            'hint' => 'Digita un nome per trovare un gruppo.',
            'none_found' => 'Nessun gruppo trovato',
            'public' => 'Pubblico',
            'full' => 'Questo gruppo è al completo.',
            'unavailable' => 'Questo gruppo non è più disponibile.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Nuovo gruppo',
            ],
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Nuovo gruppo',
            'add_members' => 'Aggiungi membri',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Nome del gruppo',
                'placeholder' => 'Inserisci un nome',
            ],
            'description' => [
                'label' => 'Descrizione',
                'placeholder' => 'Facoltativa',
            ],
            'search' => [
                'label' => 'Cerca',
                'placeholder' => 'Cerca',
            ],
            'photo' => [
                'label' => 'Foto',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Annulla',
            ],
            'next' => [
                'label' => 'Avanti',
            ],
            'create' => [
                'label' => 'Crea',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Numero massimo di membri: :count',
        ],
    ],
];
