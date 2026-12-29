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

        'tabs' => [
            'label' => 'Результаты поиска',
            'groups' => 'Группы',
        ],

        'groups' => [
            'hint' => 'Введите название, чтобы найти группу.',
            'none_found' => 'Группы не найдены',
            'public' => 'Открытая',
            'full' => 'В этой группе нет свободных мест.',
            'unavailable' => 'Эта группа больше недоступна.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Новая группа',
            ],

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
        ],
    ],

];
