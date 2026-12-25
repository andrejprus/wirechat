<?php

return [

    // new-chat component
    'chat' => [
        'labels' => [
            'heading' => ' Новый чат',
            'you' => 'Вы',

        ],

        'inputs' => [
            'search' => [
                'label' => 'Поиск по чатам',
                'placeholder' => 'Поиск',
            ],
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Новая группа',
            ],

        ],

        'messages' => [

            'empty_search_result' => 'По вашему запросу пользователи не найдены.',
        ],
    ],

    // new-group component
    'group' => [
        'labels' => [
            'heading' => ' Новый чат',
            'add_members' => ' Добавить участников',

        ],

        'inputs' => [
            'name' => [
                'label' => 'Название группы',
                'placeholder' => 'Введите название',
            ],
            'description' => [
                'label' => 'Описание',
                'placeholder' => 'Необязательно',
            ],
            'search' => [
                'label' => 'Поиск',
                'placeholder' => 'Поиск',
            ],
            'photo' => [
                'label' => 'Фото',
            ],
        ],

        'actions' => [
            'cancel' => [
                'label' => 'Отмена',
            ],
            'next' => [
                'label' => 'Далее',
            ],
            'create' => [
                'label' => 'Создать',
            ],

        ],

        'messages' => [
            'members_limit_error' => 'Максимальное число участников: :count',
            'empty_search_result' => 'По вашему запросу пользователи не найдены.',
        ],
    ],

];
