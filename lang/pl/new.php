<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Nowy czat',
            'you' => 'Ty',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Szukaj czatów',
                'placeholder' => 'Szukaj',
            ],
        ],
        'tabs' => [
            'label' => 'Wyniki wyszukiwania',
            'groups' => 'Grupy',
        ],

        'groups' => [
            'hint' => 'Wpisz nazwę, aby znaleźć grupę.',
            'none_found' => 'Nie znaleziono grup',
            'public' => 'Publiczna',
            'full' => 'Ta grupa jest pełna.',
            'unavailable' => 'Ta grupa nie jest już dostępna.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Nowa grupa',
            ],
        ],
    ],
    'group' => [
        'labels' => [
            'heading' => 'Nowa grupa',
            'add_members' => 'Dodaj członków',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Nazwa grupy',
                'placeholder' => 'Wpisz nazwę',
            ],
            'description' => [
                'label' => 'Opis',
                'placeholder' => 'Opcjonalnie',
            ],
            'search' => [
                'label' => 'Szukaj',
                'placeholder' => 'Szukaj',
            ],
            'photo' => [
                'label' => 'Zdjęcie',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Anuluj',
            ],
            'next' => [
                'label' => 'Dalej',
            ],
            'create' => [
                'label' => 'Utwórz',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Maksymalna liczba członków to :count.',
        ],
    ],
];
