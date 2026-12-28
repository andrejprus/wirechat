<?php

return [
    'nav' => [
        'appeals' => 'Апелляции',
        'journal' => 'Журнал',
        'signins' => 'Входы',
    ],
    'filters' => [
        'all' => 'Все',
        'from' => 'С',
        'to' => 'По',
        'export' => 'Экспорт CSV',
        'journal_search' => 'Поиск по человеку, объекту или IP',
        'signins_search' => 'Поиск по почте или IP',
    ],
    'columns' => [
        'number' => 'Номер',
        'time' => 'Время',
        'actor' => 'Кто',
        'action' => 'Действие',
        'subject' => 'Объект',
        'number_of_subject' => 'Номер объекта',
        'reason' => 'Причина',
        'before' => 'Было',
        'after' => 'Стало',
        'ip' => 'IP-адрес',
        'device' => 'Устройство',
        'result' => 'Результат',
    ],
    'actions' => [
        'user_edited' => 'Аккаунт изменён',
        'user_verified' => 'Email подтверждён администратором',
        'reset_sent' => 'Отправлена ссылка сброса пароля',
        'verification_sent' => 'Отправлено письмо подтверждения',
        'user_restricted' => 'Пользователь ограничен',
        'user_unrestricted' => 'Ограничение пользователя снято',
        'group_blocked' => 'Группа ограничена',
        'group_unblocked' => 'Ограничение группы снято',
        'appeal_decided' => 'Решение по апелляции',
        'user_blocked' => 'Пользователь заблокирован',
        'user_unblocked' => 'Пользователь разблокирован',
        'group_deleted' => 'Группа удалена',
    ],
    'signins' => [
        'success' => 'Успешный вход',
        'failed' => 'Неудачная попытка',
    ],
];
