<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Новий чат',
            'you' => 'Ви',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Пошук чатів',
                'placeholder' => 'Пошук',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Нова група',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'За вашим запитом користувачів не знайдено.',
        ],
    ],
    'group' => [
        'labels' => [
            'heading' => 'Нова група',
            'add_members' => 'Додати учасників',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Назва групи',
                'placeholder' => 'Введіть назву',
            ],
            'description' => [
                'label' => 'Опис',
                'placeholder' => 'Необов’язково',
            ],
            'search' => [
                'label' => 'Пошук',
                'placeholder' => 'Пошук',
            ],
            'photo' => [
                'label' => 'Фото',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Скасувати',
            ],
            'next' => [
                'label' => 'Далі',
            ],
            'create' => [
                'label' => 'Створити',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Максимальна кількість учасників — :count.',
            'empty_search_result' => 'За вашим запитом користувачів не знайдено.',
        ],
    ],
];
