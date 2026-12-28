<?php

return [

    /**-------------------------
     * Chat
     *------------------------*/
    'labels' => [
        'self_read_only' => 'Избранное — только хранилище: пересылайте сюда сообщения, чтобы сохранить их.',
        'only_admins_can_send' => 'Отправлять сообщения могут только администраторы',
        'video_unsupported' => 'ваш браузер не поддерживает видео HTML5',
        'validation_error' => 'Ошибка проверки: :error',
        'upload_failed' => 'Не удалось загрузить файл.',
        'this_app' => 'чата',
        'edited' => 'изменено',
        'message_actions' => 'Действия с сообщением',

        'you_replied_to_yourself' => 'Вы ответили себе',
        'participant_replied_to_you' => 'Ответ: :sender → вам',
        'participant_replied_to_themself' => ':sender: ответ на своё сообщение',
        'participant_replied_other_participant' => 'Ответ: :sender → :receiver',
        'you' => 'Вы',
        'user' => 'Пользователь',
        'replying_to' => 'Ответ: :participant',
        'replying_to_yourself' => 'Ответ на своё сообщение',
        'attachment' => 'Вложение',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Сообщение',
            'placeholder' => 'Сообщение',
        ],
        'media' => [
            'label' => 'Медиа',
            'placeholder' => 'Медиа',
        ],
        'files' => [
            'label' => 'Файлы',
            'placeholder' => 'Файлы',
        ],
    ],

    'message_groups' => [
        'today' => 'Сегодня',
        'yesterday' => 'Вчера',

    ],

    // PHP date() formats of dates the server writes out.
    'date_formats' => [
        'date' => 'd.m.Y',
        'date_time' => 'd.m.Y H:i',
    ],

    // Interface of the emoji picker.
    'emoji_picker' => [
        'categoriesLabel' => 'Категории',
        'emojiUnsupportedMessage' => 'Ваш браузер не поддерживает цветные эмодзи.',
        'favoritesLabel' => 'Избранное',
        'loadingMessage' => 'Загрузка…',
        'networkErrorMessage' => 'Не удалось загрузить эмодзи. Попробуйте перезагрузить страницу.',
        'regionLabel' => 'Выберите эмодзи',
        'searchDescription' => 'Когда результаты поиска станут доступны, выберите их с помощью стрелок вверх и вниз, затем нажмите для подтверждения.',
        'searchLabel' => 'Искать',
        'searchResultsLabel' => 'Результаты поиска',
        'skinToneDescription' => 'При отображении используйте клавиши со стрелками вверх и вниз для выбора, нажмите для подтверждения.',
        'skinToneLabel' => 'Выберите оттенок кожи (текущий {skinTone})',
        'skinTonesLabel' => 'Оттенки кожи',
        'skinTones' => [
            'Стандартный',
            'Светлый',
            'Средне-светлый',
            'Средний',
            'Средне-темный',
            'Темный',
        ],
        'categories' => [
            'custom' => 'Пользовательский',
            'smileys-emotion' => 'Смайлики и Эмотиконы',
            'people-body' => 'Люди и Тела',
            'animals-nature' => 'Животные и Природа',
            'food-drink' => 'Еда и Напитки',
            'travel-places' => 'Путешествия и Места',
            'activities' => 'Виды деятельности',
            'objects' => 'Объекты',
            'symbols' => 'Символы',
            'flags' => 'Флаги',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Копировать',
            'success_message' => 'Сообщение скопировано',
            'prompt' => 'Скопировать сообщение',
        ],
        'download_attachment' => [
            'label' => 'Скачать',
        ],
        'edit_message' => [
            'label' => 'Изменить',
            'heading' => 'Изменить сообщение',
            'save' => 'Сохранить',
            'cancel' => 'Отмена',
        ],
        'react' => [
            'label' => 'Отреагировать: :emoji',
        ],
        'open_group_info' => [
            'label' => 'О группе',
        ],
        'open_chat_info' => [
            'label' => 'О чате',
        ],
        'close_chat' => [
            'label' => 'Закрыть чат',
        ],
        'clear_chat' => [
            'label' => 'Очистить историю чата',
            'confirmation_message' => 'Вы уверены, что хотите очистить историю чата? Она будет очищена только у вас, у других участников ничего не изменится.',
        ],
        'delete_chat' => [
            'label' => 'Удалить чат',
            'confirmation_message' => 'Вы уверены, что хотите удалить этот чат? Он будет удалён только у вас, у других участников он останется.',
        ],

        'delete_for_everyone' => [
            'label' => 'Удалить у всех',
            'confirmation_message' => 'Вы уверены?',
        ],
        'delete_for_me' => [
            'label' => 'Удалить у меня',
            'confirmation_message' => 'Вы уверены?',
        ],
        'delete_message' => [
            'label' => 'Удалить',
            'heading' => 'Удалить сообщение?',
            'also_for' => 'Также удалить у :name',
            'cancel' => 'Отмена',
            'confirm' => 'Удалить',
            'deleted_quote' => 'Сообщение удалено',
        ],
        'forward' => [
            'label' => 'Переслать',
            'select' => 'Выбрать',
            'from' => 'Переслано от',
            'heading' => 'Переслать сообщения (:count)',
            'search' => 'Поиск чатов и людей',
            'saved' => 'Избранное',
            'hide_name' => 'Скрыть имя отправителя',
            'hide_captions' => 'Скрыть подписи',
            'comment' => 'Добавить комментарий',
            'send' => 'Отправить',
            'sent' => 'Переслано. Чатов: :count',
            'cancel' => 'Отмена',
            'selected' => 'Выбрано:',
        ],
        'quote' => [
            'label' => 'Цитировать',
            'heading' => 'Выделите часть для цитаты',
            'confirm' => 'Цитировать выделенное',
            'cancel' => 'Отмена',
            'jump' => 'Показать процитированное сообщение',
        ],
        'reply' => [
            'label' => 'Ответить',
        ],

        'exit_group' => [
            'label' => 'Выйти из группы',
            'confirmation_message' => 'Вы уверены, что хотите выйти из этой группы?',
        ],
        'upload_file' => [
            'label' => 'Файл',
        ],
        'upload_media' => [
            'label' => 'Фото и видео',
        ],
    ],

    'messages' => [

        'cannot_exit_self_or_private_conversation' => 'Нельзя выйти из личного чата или чата с собой',
        'owner_cannot_exit_conversation' => 'Владелец не может выйти из чата',
        'rate_limit' => 'Слишком много попыток! Пожалуйста, не так быстро',
        'conversation_not_found' => 'Чат не найден.',
        'conversation_id_required' => 'Требуется идентификатор чата',
        'invalid_conversation_input' => 'Некорректные данные чата.',
        'replies_unavailable' => 'Отправка сообщений в этом чате недоступна.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Вложение скрыто, пока вы не примете этот запрос.',
            'heading' => 'Запрос на переписку',
            'description' => 'Откройте чат и примите запрос, чтобы ответить.',
            'outgoing_notice' => 'Этот запрос на переписку ещё не принят. Получатель может просмотреть сообщения, прежде чем принять его.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Принять',
            ],
            'dismiss' => [
                'label' => 'Отклонить',
            ],
        ],
        'messages' => [
            'accepted' => 'Запрос на переписку принят.',
            'dismissed' => 'Запрос на переписку отклонён.',
            'accept_required' => 'Примите этот запрос на переписку, прежде чем отправлять сообщения.',
            'unavailable' => 'Сейчас нельзя отправить этому пользователю запрос на переписку.',
            'pending_limit' => 'Лимит сообщений до принятия запроса: :limit. Можно отправить ещё: :remaining.',
            'some_not_sent' => 'Не отправлено (получателей: :count): запрос на переписку сейчас невозможен.',
        ],
    ],

    /**-------------------------
     * Info Component
     *------------------------*/

    'info' => [
        'heading' => [
            'label' => 'О чате',
        ],
        'actions' => [
            'message' => ['label' => 'Написать'],
            'search' => ['label' => 'Поиск'],
            'more' => ['label' => 'Ещё'],
            'delete_chat' => [
                'label' => 'Удалить чат',
                'confirmation_message' => 'Вы уверены, что хотите удалить этот чат? Он будет удалён только у вас, у других участников он останется.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Доступно только для личных чатов и чата с собой',
        ],

    ],

    /**-------------------------
     * Group Folder
     *------------------------*/

    'group' => [
        'verified' => 'Проверенная группа',
        'announcement' => 'Объявление',

        'invite_message' => [
            'labels' => [
                'type' => 'Приглашение в групповой чат',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Открыть группу',
                ],
            ],
        ],

        // Group info component
        'info' => [
            'heading' => [
                'label' => 'О группе',
            ],
            'labels' => [
                'members' => 'Участников:',
                'add_description' => 'Добавьте описание группы',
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
                'photo' => [
                    'label' => 'Фото',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Вы уверены, что хотите удалить фото?',
                ],
                'delete_group' => [
                    'label' => 'Удалить группу',
                    'confirmation_message' => 'Вы уверены, что хотите удалить эту группу?',
                    'helper_text' => 'Прежде чем удалить группу, нужно исключить всех участников.',
                ],
                'add_members' => [
                    'label' => 'Добавить участников',
                ],
                'group_permissions' => [
                    'label' => 'Разрешения группы',
                ],
                'invite_via_link' => [
                    'label' => 'Пригласить по ссылке',
                ],
                'exit_group' => [
                    'label' => 'Выйти из группы',
                    'confirmation_message' => 'Вы уверены, что хотите выйти из группы?',

                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'У вас нет разрешения изменять эту группу.',
                'invalid_conversation_type_error' => 'Доступно только для групповых чатов',
            ],
        ],
        // Members component
        'members' => [
            'heading' => [
                'label' => 'Участники',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Поиск',
                    'placeholder' => 'Поиск участников',
                ],
            ],
            'labels' => [
                'members' => 'Участники',
                'owner' => 'Владелец',
                'admin' => 'Админ',
                'no_members_found' => 'Участники не найдены',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Написать себе',

                ],
                'send_message_to_member' => [
                    'label' => 'Написать: :member',

                ],
                'dismiss_admin' => [
                    'label' => 'Снять права администратора',
                    'confirmation_message' => ':member: снять права администратора?',
                ],
                'make_admin' => [
                    'label' => 'Назначить администратором',
                    'confirmation_message' => ':member: назначить администратором?',
                ],
                'remove_from_group' => [
                    'label' => 'Исключить',
                    'confirmation_message' => ':member: исключить из этой группы?',
                ],
                'block_member' => [
                    'label' => 'Заблокировать участника',
                    'confirmation_message' => ':member: заблокировать в этой группе?',
                ],
                'ban_member' => [
                    'label' => 'Заблокировать участника',
                    'confirmation_message' => ':member: заблокировать в этой группе?',
                ],
                'past_members' => [
                    'label' => 'Бывшие участники',
                ],
                'blocked_members' => [
                    'label' => 'Заблокированные участники',
                ],
                'banned_members' => [
                    'label' => 'Заблокированные участники',
                ],
                'load_more' => [
                    'label' => 'Показать ещё',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Доступно только для групповых чатов',
            ],
        ],
        // add-Members component
        'add_members' => [
            'heading' => [
                'label' => 'Добавить участников',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Поиск',
                    'placeholder' => 'Поиск',
                ],
            ],
            'labels' => [

            ],
            'actions' => [
                'save' => [
                    'label' => 'Сохранить',

                ],
                'invite_via_link' => [
                    'label' => 'Пригласить в группу по ссылке',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Доступно только для групповых чатов',
                'members_limit_error' => 'Максимальное число участников: :count',
                'member_already_exists' => ' Уже в группе',
                'member_blocked' => 'Блокировка в этой группе',
                'group_add_privacy_denied' => ':member: настройки конфиденциальности не позволяют другим добавлять этого пользователя в группы.',
                'group_add_contacts_only' => ':member: этого пользователя пока нет в ваших чатах, поэтому добавить его нельзя.',
                'group_add_contacts_only_invite' => ':member: этого пользователя пока нет в ваших чатах, поэтому добавить его нельзя. Вместо этого отправьте ссылку-приглашение в группу.',
                'contacts_only_hint' => 'Добавить можно только тех, с кем у вас уже есть чат.',
                'contacts_only_hint_invite' => 'Добавить можно только тех, с кем у вас уже есть чат. Остальные могут вступить по ссылке-приглашению.',
                'contacts_only_hint_after_create' => 'Добавить можно только тех, с кем у вас уже есть чат. Создайте группу и отправьте остальным ссылку-приглашение.',
                'contacts_only_label' => 'Пока нет в ваших чатах',
            ],
        ],
        // permissions component
        'permissions' => [
            'heading' => [
                'label' => 'Разрешения',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Поиск',
                    'placeholder' => 'Поиск',
                ],
            ],
            'labels' => [
                'members_can' => 'Участники могут',
                'admins_can' => 'Администраторы могут',

            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Изменять данные группы',
                    'helper_text' => 'Название, значок и описание',
                ],
                'send_messages' => [
                    'label' => 'Отправлять сообщения',
                ],
                'add_other_members' => [
                    'label' => 'Добавлять участников',
                ],
                'invite_others_via_link' => [
                    'label' => 'Приглашать по ссылке',
                    'helper_text' => 'Участники смогут копировать и отправлять основную ссылку-приглашение в группу',
                ],
                'admin_approval' => [
                    'label' => 'Одобрять новых участников',
                    'helper_text' => 'Вступающие по ссылке-приглашению должны получить одобрение администратора',
                ],

            ],
            'messages' => [
            ],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Ссылки-приглашения',
            ],
            'labels' => [
                'description' => 'Любой пользователь с аккаунтом сможет открыть одну из этих ссылок и вступить в вашу группу в соответствии с настройками доступа.',
                'primary_link' => 'Основная ссылка',
                'admin_approval_enabled' => 'Для вступления в эту группу нужно одобрение администратора.',
                'admin_approval_disabled' => 'Для вступления в эту группу одобрение администратора не нужно.',
                'primary_link_usage_empty' => 'Пока никто не вступил',
                'primary_link_usage_limited' => 'Использовано: :usages / :limit',
                'primary_link_usage_total' => 'Всего вступлений: :usages',
                'group_access' => 'Доступ к группе',
                'group_access_requires_approval' => 'Тем, кто откроет эти ссылки, для вступления понадобится одобрение администратора.',
                'group_access_open' => 'Те, кто откроет эти ссылки, смогут вступить сразу.',
                'join_requests' => 'Заявки на вступление',
                'join_requests_helper' => 'Посмотрите, кто хочет вступить в эту группу.',
                'additional_links' => 'Дополнительные ссылки',
                'additional_links_helper' => 'Создавайте дополнительные ссылки-приглашения со своим сроком действия и лимитом использований.',
                'additional_link_usage_limited' => 'Использовано: :usages / :limit',
                'additional_link_usage_total' => 'Использований: :usages',
                'additional_link_expires' => 'Истекает :time',
                'additional_link_never_expires' => 'Бессрочная',
                'additional_links_empty' => 'Дополнительных ссылок пока нет. Создайте ссылку для ограниченной кампании, временного приглашения или закрытого подключения новых участников.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Разрешения группы',
                ],
                'send_via_chat' => [
                    'label' => 'Отправить ссылку в чат',
                ],
                'copy_link' => [
                    'label' => 'Копировать ссылку',
                ],
                'reset_link' => [
                    'label' => 'Сбросить ссылку',
                ],
                'create_new_link' => [
                    'label' => 'Создать новую ссылку',
                ],
                'load_more' => [
                    'label' => 'Показать ещё',
                ],
            ],
            'messages' => [
                'copied_success' => 'Ссылка-приглашение скопирована.',
                'copy_prompt' => 'Скопируйте эту ссылку',
                'reset_success' => 'Ссылка-приглашение в группу сброшена.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Новая ссылка-приглашение',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Название ссылки (необязательно)',
                        'helper_text' => 'Это название видят только администраторы.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Срок действия ссылки',
                    ],
                    'usage' => [
                        'label' => 'Лимит вступлений',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 час',
                        '1_day' => '1 день',
                        '1_week' => '1 неделя',
                        'never' => 'Никогда',
                    ],
                    'usage' => [
                        'unlimited' => 'Без ограничений',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Одобрение по-прежнему зависит от настроек доступа группы. В открытую группу можно вступить сразу, а в закрытой или группе с одобрением создаётся заявка на вступление.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Создать ссылку',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Ссылка-приглашение создана.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Ссылка-приглашение',
                ],
                'labels' => [
                    'link' => 'Ссылка',
                    'created_by' => 'Автор ссылки',
                    'unknown' => 'Неизвестно',
                    'uses' => 'Использований',
                    'limit' => 'Лимит',
                    'unlimited' => 'Без ограничений',
                    'expires' => 'Истекает',
                    'never' => 'Никогда',
                ],
                'actions' => [
                    'copy_link' => [
                        'label' => 'Копировать ссылку',
                    ],
                    'share_link' => [
                        'label' => 'Поделиться ссылкой',
                    ],
                    'revoke' => [
                        'label' => 'Отозвать ссылку',
                    ],
                ],
                'messages' => [
                    'copied_success' => 'Ссылка-приглашение скопирована.',
                    'copy_prompt' => 'Скопируйте эту ссылку',
                    'revoke_confirmation' => 'Вы уверены, что хотите отозвать эту ссылку-приглашение?',
                    'revoked_success' => 'Ссылка-приглашение отозвана.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Отправить ссылку-приглашение',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Поиск пользователей',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Отправить',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Приглашение в группу «:group»: :url',
                    'unavailable_left' => ':member больше не в этой группе. Чтобы вернуться, нужно самостоятельно открыть ссылку-приглашение.',
                    'unavailable_removed' => ':member: отправить ссылку-приглашение нельзя, так как участие в этой группе прекращено администратором.',
                    'unavailable_blocked' => ':member: отправить ссылку-приглашение нельзя, так как действует блокировка в этой группе.',
                    'sent_success' => 'Ссылка-приглашение отправлена. Чатов: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Вас пригласили вступить в группу',
                    'group_fallback' => 'Группа',
                    'invite_title' => 'Приглашение в групповой чат',
                    'members_count' => 'Участников: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Отмена',
                    ],
                    'continue' => [
                        'label' => 'Продолжить',
                    ],
                    'join_group' => [
                        'label' => 'Вступить в группу',
                    ],
                    'request_to_join' => [
                        'label' => 'Подать заявку',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Вас пригласили вступить в эту группу в приложении :app.',
                    'join_directly' => 'По этой ссылке-приглашению можно сразу вступить в группу.',
                    'request_required' => 'Новые участники могут вступить в эту группу только после одобрения администратора.',
                    'request_pending' => 'Ваша заявка на вступление ожидает одобрения администратора.',
                    'request_submitted' => 'Ваша заявка на вступление отправлена администраторам группы.',
                    'join_blocked' => 'Сейчас вы не можете вступить в эту группу по этой ссылке-приглашению.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Заявки на вступление',
                ],
                'labels' => [
                    'description' => 'Здесь все, кто подал заявку на вступление в эту группу по ссылке-приглашению.',
                    'review' => 'Посмотреть',
                    'summary' => 'заявку на вступление|заявки на вступление|заявок на вступление',
                    'unknown_user' => 'Неизвестный пользователь',
                    'requested_at' => 'Заявка подана :time',
                    'via_invite_link' => 'по ссылке-приглашению',
                    'empty_state' => 'Сейчас нет заявок на вступление, ожидающих рассмотрения.',
                    'count' => ':count заявка на вступление|:count заявки на вступление|:count заявок на вступление',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Добавить в группу',
                    ],
                    'approve_all' => [
                        'label' => 'Принять все',
                        'confirmation_message' => 'Вы уверены, что хотите принять все ожидающие заявки на вступление?',
                    ],
                    'dismiss' => [
                        'label' => 'Отклонить',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Скрыть уведомление о заявках',
                    ],
                    'dismiss_all' => [
                        'label' => 'Отклонить все',
                        'confirmation_message' => 'Вы уверены, что хотите отклонить все ожидающие заявки на вступление?',
                    ],
                    'load_more' => [
                        'label' => 'Показать ещё',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Не одобрено: :count. Группа заполнена или ссылка-приглашение больше не действует.',
                    'invite_inactive' => 'Ссылка-приглашение больше не действует, поэтому заявку нельзя одобрить.',
                    'approved_success' => 'Заявка на вступление одобрена.',
                    'approved_all_success' => ':count заявка на вступление одобрена.|:count заявки на вступление одобрены.|:count заявок на вступление одобрено.',
                    'dismissed_success' => 'Заявка на вступление отклонена.',
                    'dismissed_all_success' => ':count заявка на вступление отклонена.|:count заявки на вступление отклонены.|:count заявок на вступление отклонено.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Вступление в группу',
                ],
                'labels' => [
                    'default_group_name' => 'Группа',
                    'members_count' => ':count участник|:count участника|:count участников',
                    'more_members' => 'ещё :count участник|ещё :count участника|ещё :count участников',
                    'already_member' => 'Вы уже состоите в этой группе.',
                    'join_blocked' => 'Сейчас вы не можете вступить в эту группу по этому приглашению.',
                    'pending_review' => 'Ваша заявка на вступление уже ожидает рассмотрения администратором.',
                    'requires_approval' => 'Новым участникам для вступления в эту группу нужно одобрение администратора.',
                    'open_access' => 'Вы можете вступить в эту группу прямо сейчас.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Отмена',
                    ],
                    'open_group' => [
                        'label' => 'Открыть группу',
                    ],
                    'request_pending' => [
                        'label' => 'Заявка на рассмотрении',
                    ],
                    'request_to_join' => [
                        'label' => 'Подать заявку',
                    ],
                    'join_group' => [
                        'label' => 'Вступить в группу',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Эта ссылка-приглашение больше не действует.',
                    'join_blocked' => 'Сейчас вы не можете вступить в эту группу по этому приглашению.',
                    'pending_request' => 'Ваша заявка на вступление уже ожидает рассмотрения.',
                    'request_sent' => 'Ваша заявка на вступление отправлена администраторам.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Бывшие участники',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Поиск бывших участников',
                ],
            ],
            'labels' => [
                'no_results' => 'Бывшие участники не найдены',
                'reason_left' => 'Выход из группы',
                'reason_removed' => 'Исключение администратором',
                'reason_blocked' => 'Блокировка администратором',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Заблокированные участники',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Поиск заблокированных участников',
                ],
            ],
            'labels' => [
                'no_results' => 'Заблокированные участники не найдены',
                'helper' => 'Заблокированные участники не могут вернуться, пока не будут разблокированы.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Разблокировать',
                    'confirmation_message' => ':member: разблокировать?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member может снова вступить по ссылке-приглашению в группу.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Заблокированные участники',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Поиск заблокированных участников',
                ],
            ],
            'labels' => [
                'no_results' => 'Заблокированные участники не найдены',
                'helper' => 'Заблокированные участники не могут вернуться, пока не будут разблокированы.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Разблокировать',
                    'confirmation_message' => ':member: разблокировать?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member может снова вступить по ссылке-приглашению в группу.',
            ],
        ],

    ],

    /**-------------------------
     * Accessible names of controls without visible text
     *------------------------*/
    'accessibility' => [
        'loading' => 'Загрузка…',
        'unread_count' => 'количество непрочитанных сообщений',
        'unread_dot' => 'есть непрочитанные',
        'disappearing' => 'исчезающие сообщения',
        'close' => 'Закрыть',
        'back' => 'Назад',
        'message' => 'Сообщение',
        'chat_options' => 'Параметры чата',
        'more_options' => 'Другие параметры',
        'new_chat' => 'Новый чат',
        'home' => 'Главная',
        'emoji' => 'Эмодзи',
        'attach' => 'Прикрепить',
        'send' => 'Отправить',
        'send_like' => 'Отправить лайк',
        'remove_upload' => 'Убрать файл: :file',
        'cancel_reply' => 'Отменить ответ',
        'play' => 'Воспроизвести видео',
        'pause' => 'Приостановить видео',
        'mute' => 'Выключить звук видео',
        'download' => 'Скачать файл: :file',
        'add_media' => 'Добавить фото и видео',
        'add_files' => 'Добавить файлы',
        'group_photo' => 'Фото группы',
        'delete_photo' => 'Удалить фото',
        'edit_group_name' => 'Изменить название группы',
        'save_group_name' => 'Сохранить название группы',
        'edit_description' => 'Изменить описание',
        'save_description' => 'Сохранить описание',
        'link_options' => 'Действия со ссылкой',
        'link_name' => 'Название ссылки',
        'remove_member' => 'Убрать из списка: :member',
        'member_actions' => 'Действия с участником: :member',
        'search_conversations' => 'Поиск по чатам',
    ],

    'recording' => [
        'delete_question' => 'Удалить эту запись?',
        'keep' => 'Оставить',
        'voice_message' => 'Голосовое сообщение',
        'video_message' => 'Видеосообщение',
        'record_voice' => 'Записать голосовое сообщение',
        'record_video' => 'Записать видеосообщение',
        'recorder' => 'Запись',
        'starting' => 'Разрешите доступ, чтобы продолжить…',
        'recording' => 'Идёт запись',
        'paused' => 'Пауза',
        'sending' => 'Отправка…',
        'start' => 'Начать запись',
        'pause' => 'Пауза',
        'resume' => 'Продолжить',
        'stop' => 'Стоп',
        'retake' => 'Записать заново',
        'delete' => 'Удалить',
        'send' => 'Отправить',
        'preview' => 'Прослушайте или посмотрите перед отправкой',
        'live_preview' => 'Изображение с камеры',
        'camera_label' => 'Камера',
        'microphone_label' => 'Микрофон',
        'camera' => 'Камера :number',
        'microphone' => 'Микрофон :number',
        'seek' => 'Перемотка',
        'fullscreen' => 'Во весь экран',
        'audio_unsupported' => 'Браузер не может воспроизвести это аудио.',
        'denied' => 'Доступ к камере или микрофону запрещён. Разрешите его в настройках браузера.',
        'no_device' => 'Камера или микрофон не найдены.',
        'unsupported' => 'Браузер не поддерживает запись.',
        'insecure' => 'Для записи нужно защищённое соединение (HTTPS).',
        'failed' => 'Не удалось отправить запись. Попробуйте ещё раз.',
        'too_large' => 'Видео больше :size МБ.',
        'too_long' => 'Видео длиннее :seconds с.',
    ],

    'drop' => [
        'here' => 'Перетащите сюда файлы, чтобы прикрепить их',
        'busy' => 'Дождитесь окончания текущей загрузки.',
        'unavailable' => 'Здесь нельзя прикреплять файлы.',
    ],
    'pins' => [
        'title' => 'Закреплённое сообщение',
        'pin' => 'Закрепить',
        'unpin' => 'Открепить',
        'all' => 'Закреплённые сообщения',
        'close' => 'Закрыть',
        'unpin_all' => 'Открепить все',
        'heading' => 'Закрепить это сообщение?',
        'also_for' => 'Закрепить также для :name',
        'cancel' => 'Отмена',
        'you_pinned' => 'Вы закрепили сообщение',
        'pinned_by' => ':name закрепляет сообщение',
        'line' => 'Закреплено сообщение',
    ],

    'reactions' => [
        'more' => 'Другие реакции',
        'title' => 'Реакции',
        'quick' => 'Реакция по двойному нажатию',
        'change' => 'Изменить',
        'choose' => 'Выберите реакцию для двойного нажатия',
        'off' => 'Выкл.',
        'close' => 'Закрыть',
    ],

    'read_info' => [
        'today' => 'Прочитано: сегодня в :time',
        'yesterday' => 'Прочитано: вчера в :time',
        'on' => 'Прочитано: :date в :time',
        'read' => 'Прочитано',
        'seen_by' => 'Просмотрели: :count',
    ],

    'search' => [
        'title' => 'Поиск сообщений',
        'placeholder' => 'Поиск',
        'close' => 'Закрыть',
        'older' => 'Более раннее',
        'newer' => 'Более позднее',
        'counter' => ':current из :total',
        'none' => 'Ничего не найдено',
        'from' => 'От',
        'members' => 'Поиск участников',
        'anyone' => 'Все',
        'calendar' => 'Перейти к дате',
        'previous_month' => 'Предыдущий месяц',
        'next_month' => 'Следующий месяц',
        'list' => 'Показать списком',
        'more' => 'Загрузить ещё',
        'all' => 'Все',
        'media' => 'Медиа',
        'gif' => 'GIF',
        'files' => 'Файлы',
        'links' => 'Ссылки',
        'music' => 'Музыка',
        'voice' => 'Голосовые',
        'shared' => 'Общие медиа',
        'date' => 'Дата',
        'show_in_chat' => 'Показать в чате',
        'download' => 'Скачать',
        'file_name' => 'Поиск по имени файла',
        'hint' => 'Введите текст для поиска по сообщениям',
    ],

    'calendar' => [
        'choose_month' => 'Выбрать месяц и год',
        'previous_year' => 'Предыдущий год',
        'next_year' => 'Следующий год',
        'clear' => 'Сбросить дату',
    ],

    'chat_menu' => [
        'open' => 'Открыть',
        'read' => 'Отметить как прочитанное',
        'unread' => 'Отметить как непрочитанное',
        'info' => 'Информация',
        'cancel' => 'Отмена',
    ],

    'mute' => [
        'mute' => 'Выключить уведомления',
        'unmute' => 'Включить уведомления',
        'muted' => 'Уведомления выключены',
        'mentions' => 'Об упоминаниях вас уведомления всё равно придут.',
        'hour' => 'На 1 час',
        'hours' => 'На 8 часов',
        'week' => 'На 1 неделю',
        'forever' => 'Пока не включу',
    ],

    'history' => [
        'unread' => 'Непрочитанные сообщения',
        'first_unread' => 'Первое непрочитанное сообщение',
        'latest' => 'К последним сообщениям',
        'latest_new' => 'К последним сообщениям (новых: :count)',
    ],

    'reorder' => [
        'earlier' => 'Переместить :file раньше',
        'later' => 'Переместить :file позже',
        'moved' => ':file: позиция :position из :total',
    ],

    'next_unread' => [
        'pull' => 'Потяните вверх, чтобы перейти к следующему непрочитанному чату',
        'release' => 'Отпустите, чтобы открыть следующий чат',
        'none' => 'Других непрочитанных чатов нет',
    ],

    'mentions' => [
        'label' => 'Упомянуть участника',
    ],
];
