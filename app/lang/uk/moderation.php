<?php

return [
    'nav' => [
        'appeals' => 'Апеляції',
        'journal' => 'Журнал',
        'signins' => 'Входи',
    ],
    'filters' => [
        'all' => 'Усі',
        'from' => 'З',
        'to' => 'По',
        'export' => 'Експорт CSV',
        'journal_search' => 'Пошук за людиною, об’єктом або IP',
        'signins_search' => 'Пошук за поштою або IP',
    ],
    'columns' => [
        'number' => 'Номер',
        'time' => 'Час',
        'actor' => 'Хто',
        'action' => 'Дія',
        'subject' => 'Об’єкт',
        'number_of_subject' => 'Номер об’єкта',
        'reason' => 'Причина',
        'before' => 'Було',
        'after' => 'Стало',
        'ip' => 'IP-адреса',
        'device' => 'Пристрій',
        'result' => 'Результат',
    ],
    'actions' => [
        'user_edited' => 'Обліковий запис змінено',
        'user_verified' => 'Email підтверджено адміністратором',
        'reset_sent' => 'Надіслано посилання для скидання пароля',
        'verification_sent' => 'Надіслано лист підтвердження',
        'user_restricted' => 'Користувача обмежено',
        'user_unrestricted' => 'Обмеження користувача знято',
        'group_blocked' => 'Групу обмежено',
        'group_unblocked' => 'Обмеження групи знято',
        'appeal_decided' => 'Рішення щодо апеляції',
        'user_blocked' => 'Користувача заблоковано',
        'user_unblocked' => 'Користувача розблоковано',
        'group_deleted' => 'Групу видалено',
    ],
    'signins' => [
        'success' => 'Успішний вхід',
        'failed' => 'Невдала спроба',
    ],
];
