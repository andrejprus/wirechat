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
        'actions' => [
            'new_group' => [
                'label' => 'Nuovo gruppo',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'Nessun utente corrisponde alla tua ricerca.',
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
            'empty_search_result' => 'Nessun utente corrisponde alla tua ricerca.',
        ],
    ],
];
