<?php

return [
    'labels' => [
        'only_admins_can_send' => 'Лише адміністратори можуть надсилати повідомлення',
        'video_unsupported' => 'Ваш браузер не підтримує відео HTML5.',
        'validation_error' => 'Помилка перевірки: :error',
        'upload_failed' => 'Не вдалося завантажити файл.',
        'this_app' => 'цей застосунок',
        'edited' => 'відредаговано',
        'message_actions' => 'Дії з повідомленням',
        'you_replied_to_yourself' => 'Ви відповіли на власне повідомлення',
        'participant_replied_to_you' => ':sender відповідає вам',
        'participant_replied_to_themself' => ':sender відповідає на власне повідомлення',
        'participant_replied_other_participant' => ':sender відповідає на повідомлення від :receiver',
        'you' => 'Ви',
        'user' => 'Користувач',
        'replying_to' => 'Ви відповідаєте на повідомлення від :participant',
        'replying_to_yourself' => 'Ви відповідаєте на власне повідомлення',
        'attachment' => 'Вкладення',
    ],
    'inputs' => [
        'message' => [
            'label' => 'Повідомлення',
            'placeholder' => 'Напишіть повідомлення',
        ],
        'media' => [
            'label' => 'Медіафайли',
            'placeholder' => 'Медіафайли',
        ],
        'files' => [
            'label' => 'Файли',
            'placeholder' => 'Файли',
        ],
    ],
    'message_groups' => [
        'today' => 'Сьогодні',
        'yesterday' => 'Учора',
    ],
    'date_formats' => [
        'date' => 'd.m.Y',
        'date_time' => 'd.m.Y H:i',
    ],
    'emoji_picker' => [
        'categoriesLabel' => 'Категорії',
        'emojiUnsupportedMessage' => 'Ваш браузер не підтримує кольорові емодзі.',
        'favoritesLabel' => 'Улюблені',
        'loadingMessage' => 'Завантаження…',
        'networkErrorMessage' => 'Не вдалося завантажити емодзі.',
        'regionLabel' => 'Вибір емодзі',
        'searchDescription' => 'Коли з’являться результати пошуку, переходьте між ними стрілками вгору й униз. Натисніть Enter, щоб підтвердити вибір.',
        'searchLabel' => 'Пошук',
        'searchResultsLabel' => 'Результати пошуку',
        'skinToneDescription' => 'Розгорніть список і переходьте між варіантами стрілками вгору й униз. Натисніть Enter, щоб підтвердити вибір.',
        'skinToneLabel' => 'Виберіть тон шкіри (зараз — {skinTone})',
        'skinTonesLabel' => 'Тони шкіри',
        'skinTones' => [
            'Стандартний',
            'Світлий',
            'Середньосвітлий',
            'Середній',
            'Середньотемний',
            'Темний',
        ],
        'categories' => [
            'custom' => 'Власні',
            'smileys-emotion' => 'Смайлики й емоції',
            'people-body' => 'Люди й тіло',
            'animals-nature' => 'Тварини й природа',
            'food-drink' => 'Їжа й напої',
            'travel-places' => 'Подорожі й місця',
            'activities' => 'Заняття',
            'objects' => 'Предмети',
            'symbols' => 'Символи',
            'flags' => 'Прапори',
        ],
    ],
    'actions' => [
        'copy_message' => [
            'label' => 'Копіювати',
            'success_message' => 'Повідомлення скопійовано',
            'prompt' => 'Копіювати повідомлення',
        ],
        'download_attachment' => [
            'label' => 'Завантажити',
        ],
        'edit_message' => [
            'label' => 'Редагувати',
            'heading' => 'Редагувати повідомлення',
            'save' => 'Зберегти',
            'cancel' => 'Скасувати',
        ],
        'react' => [
            'label' => 'Відреагувати за допомогою :emoji',
        ],
        'open_group_info' => [
            'label' => 'Про групу',
        ],
        'open_chat_info' => [
            'label' => 'Про чат',
        ],
        'close_chat' => [
            'label' => 'Закрити чат',
        ],
        'clear_chat' => [
            'label' => 'Очистити історію чату',
            'confirmation_message' => 'Справді очистити історію чату? Історію буде очищено лише у вас. Інші учасники й далі бачитимуть повідомлення.',
        ],
        'delete_chat' => [
            'label' => 'Видалити чат',
            'confirmation_message' => 'Справді видалити цей чат? Він зникне лише у вас. Інші учасники й далі бачитимуть чат.',
        ],
        'delete_for_everyone' => [
            'label' => 'Видалити для всіх',
            'confirmation_message' => 'Ви впевнені?',
        ],
        'delete_for_me' => [
            'label' => 'Видалити для мене',
            'confirmation_message' => 'Ви впевнені?',
        ],
        'delete_message' => [
            'label' => 'Видалити',
            'heading' => 'Видалити повідомлення?',
            'also_for' => 'Також видалити у :name',
            'cancel' => 'Скасувати',
            'confirm' => 'Видалити',
            'deleted_quote' => 'Повідомлення видалено',
        ],
        'reply' => [
            'label' => 'Відповісти',
        ],
        'exit_group' => [
            'label' => 'Вийти з групи',
            'confirmation_message' => 'Справді вийти з цієї групи?',
        ],
        'upload_file' => [
            'label' => 'Файл',
        ],
        'upload_media' => [
            'label' => 'Фото й відео',
        ],
    ],
    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Не можна вийти з чату із собою або з приватного чату.',
        'owner_cannot_exit_conversation' => 'Власник не може вийти з чату.',
        'rate_limit' => 'Забагато спроб. Зачекайте трохи.',
        'conversation_not_found' => 'Чат не знайдено.',
        'conversation_id_required' => 'Потрібен ідентифікатор чату.',
        'invalid_conversation_input' => 'Неправильні дані чату.',
        'replies_unavailable' => 'У цьому чаті не можна надсилати повідомлення.',
    ],
    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Вкладення стане видимим, коли ви приймете запит.',
            'heading' => 'Запит на спілкування',
            'description' => 'Щоб відповісти, відкрийте чат і прийміть запит.',
            'outgoing_notice' => 'Запит на спілкування ще очікує на відповідь. Одержувач може переглянути листування, перш ніж приєднатися.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Прийняти',
            ],
            'dismiss' => [
                'label' => 'Відхилити',
            ],
        ],
        'messages' => [
            'accepted' => 'Запит на спілкування прийнято.',
            'dismissed' => 'Запит на спілкування відхилено.',
            'accept_required' => 'Прийміть цей запит на спілкування, щоб надсилати повідомлення.',
            'unavailable' => 'Зараз ви не можете надіслати цій людині запит на спілкування.',
            'pending_limit' => 'До прийняття запиту діє ліміт повідомлень: :limit. Ще можна надіслати: :remaining.',
            'some_not_sent' => 'Кількість одержувачів, яким не вдалося надіслати повідомлення: :count. Запит на спілкування зараз недоступний.',
        ],
    ],
    'info' => [
        'heading' => [
            'label' => 'Про чат',
        ],
        'actions' => [
            'delete_chat' => [
                'label' => 'Видалити чат',
                'confirmation_message' => 'Справді видалити цей чат? Він зникне лише у вас. Інші учасники й далі бачитимуть чат.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Дозволено лише приватні чати й чати із собою.',
        ],
    ],
    'group' => [
        'invite_message' => [
            'labels' => [
                'type' => 'Запрошення до групового чату',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Переглянути групу',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Про групу',
            ],
            'labels' => [
                'members' => 'Учасники',
                'add_description' => 'Додайте опис групи',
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
                'photo' => [
                    'label' => 'Фото',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Справді видалити фото?',
                ],
                'delete_group' => [
                    'label' => 'Видалити групу',
                    'confirmation_message' => 'Справді видалити цю групу?',
                    'helper_text' => 'Перш ніж видалити групу, вилучіть із неї всіх учасників.',
                ],
                'add_members' => [
                    'label' => 'Додати учасників',
                ],
                'group_permissions' => [
                    'label' => 'Дозволи групи',
                ],
                'invite_via_link' => [
                    'label' => 'Запросити за посиланням на групу',
                ],
                'exit_group' => [
                    'label' => 'Вийти з групи',
                    'confirmation_message' => 'Справді вийти з цієї групи?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Ви не маєте дозволу редагувати цю групу.',
                'invalid_conversation_type_error' => 'Дозволено лише групові чати.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Учасники',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Пошук',
                    'placeholder' => 'Пошук учасників',
                ],
            ],
            'labels' => [
                'members' => 'Учасники',
                'owner' => 'Власник',
                'admin' => 'Адміністратор',
                'no_members_found' => 'Учасників не знайдено',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Написати собі',
                ],
                'send_message_to_member' => [
                    'label' => 'Написати користувачу :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Позбавити прав адміністратора',
                    'confirmation_message' => 'Справді позбавити користувача :member прав адміністратора?',
                ],
                'make_admin' => [
                    'label' => 'Призначити адміністратором',
                    'confirmation_message' => 'Справді призначити користувача :member адміністратором?',
                ],
                'remove_from_group' => [
                    'label' => 'Вилучити',
                    'confirmation_message' => 'Справді вилучити користувача :member із цієї групи?',
                ],
                'block_member' => [
                    'label' => 'Заблокувати учасника',
                    'confirmation_message' => 'Справді заблокувати користувача :member у цій групі?',
                ],
                'ban_member' => [
                    'label' => 'Заблокувати учасника',
                    'confirmation_message' => 'Справді заблокувати користувача :member у цій групі?',
                ],
                'past_members' => [
                    'label' => 'Колишні учасники',
                ],
                'blocked_members' => [
                    'label' => 'Заблоковані учасники',
                ],
                'banned_members' => [
                    'label' => 'Заблоковані учасники',
                ],
                'load_more' => [
                    'label' => 'Завантажити ще',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Дозволено лише групові чати.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Додати учасників',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Пошук',
                    'placeholder' => 'Пошук',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Зберегти',
                ],
                'invite_via_link' => [
                    'label' => 'Запросити до групи за посиланням',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Дозволено лише групові чати.',
                'members_limit_error' => 'Максимальна кількість учасників — :count.',
                'member_already_exists' => 'Цього учасника вже додано до групи.',
                'member_blocked' => 'Цього користувача заблоковано в групі.',
                'group_add_privacy_denied' => 'Налаштування приватності користувача :member не дозволяють додавати його до груп.',
                'group_add_contacts_only' => 'Ви ще не спілкувалися з користувачем :member, тому не можете додати його до групи.',
                'group_add_contacts_only_invite' => 'Ви ще не спілкувалися з користувачем :member, тому не можете додати його до групи. Надішліть йому посилання для запрошення.',
                'contacts_only_hint' => 'Можна додавати лише тих, з ким ви вже спілкуєтеся.',
                'contacts_only_hint_invite' => 'Можна додавати лише тих, з ким ви вже спілкуєтеся. Інші зможуть приєднатися за посиланням.',
                'contacts_only_hint_after_create' => 'Можна додавати лише тих, з ким ви вже спілкуєтеся. Створіть групу, а потім надішліть іншим посилання для запрошення.',
                'contacts_only_label' => 'Ще немає у ваших чатах',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Дозволи',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Пошук',
                    'placeholder' => 'Пошук',
                ],
            ],
            'labels' => [
                'members_can' => 'Учасники можуть',
                'admins_can' => 'Адміністратори можуть',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Редагувати відомості про групу',
                    'helper_text' => 'Зокрема назву, піктограму й опис',
                ],
                'send_messages' => [
                    'label' => 'Надсилати повідомлення',
                ],
                'add_other_members' => [
                    'label' => 'Додавати інших учасників',
                ],
                'invite_others_via_link' => [
                    'label' => 'Запрошувати інших за посиланням',
                    'helper_text' => 'Дозволити учасникам копіювати й надсилати основне посилання для запрошення до групи',
                ],
                'admin_approval' => [
                    'label' => 'Схвалювати нових учасників',
                    'helper_text' => 'Вимагати схвалення адміністратора для приєднання за посиланням',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Посилання для запрошення',
            ],
            'labels' => [
                'description' => 'Кожен, хто має обліковий запис, зможе відкрити одне з цих посилань і приєднатися до групи відповідно до налаштувань доступу.',
                'primary_link' => 'Основне посилання',
                'admin_approval_enabled' => 'Для приєднання до цієї групи потрібне схвалення адміністратора.',
                'admin_approval_disabled' => 'Для приєднання до цієї групи не потрібне схвалення адміністратора.',
                'primary_link_usage_empty' => 'Ще ніхто не приєднався',
                'primary_link_usage_limited' => 'Використано: :usages із :limit',
                'primary_link_usage_total' => 'Усього приєдналося: :usages',
                'group_access' => 'Доступ до групи',
                'group_access_requires_approval' => 'Щоб приєднатися за цими посиланнями, потрібно отримати схвалення адміністратора.',
                'group_access_open' => 'За цими посиланнями можна приєднатися відразу.',
                'join_requests' => 'Запити на приєднання',
                'join_requests_helper' => 'Перегляньте, хто хоче приєднатися до цієї групи.',
                'additional_links' => 'Додаткові посилання',
                'additional_links_helper' => 'Створіть додаткові посилання для запрошення й задайте для кожного термін дії та ліміт використань.',
                'additional_link_usage_limited' => 'Використано: :usages із :limit',
                'additional_link_usage_total' => 'Кількість використань: :usages',
                'additional_link_expires' => 'Термін дії спливає :time',
                'additional_link_never_expires' => 'Безстрокове',
                'additional_links_empty' => 'Додаткових посилань ще немає. Створіть посилання для короткострокової кампанії, тимчасового запрошення чи закритого набору до групи.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Дозволи групи',
                ],
                'send_via_chat' => [
                    'label' => 'Надіслати посилання в чаті',
                ],
                'copy_link' => [
                    'label' => 'Копіювати посилання',
                ],
                'reset_link' => [
                    'label' => 'Скинути посилання',
                ],
                'create_new_link' => [
                    'label' => 'Створити нове посилання',
                ],
                'load_more' => [
                    'label' => 'Завантажити ще',
                ],
            ],
            'messages' => [
                'copied_success' => 'Посилання для запрошення скопійовано.',
                'copy_prompt' => 'Скопіюйте це посилання',
                'reset_success' => 'Посилання для запрошення до групи скинуто.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Нове посилання для запрошення',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Назва посилання (необов’язково)',
                        'helper_text' => 'Цю назву бачать лише адміністратори.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Термін дії посилання',
                    ],
                    'usage' => [
                        'label' => 'Ліміт приєднань',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 година',
                        '1_day' => '1 день',
                        '1_week' => '1 тиждень',
                        'never' => 'Ніколи',
                    ],
                    'usage' => [
                        'unlimited' => 'Без обмежень',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Діють налаштування доступу до групи. До публічних груп можна приєднатися відразу. Для приватних груп і груп зі схваленням створюється запит на приєднання.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Створити посилання',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Посилання для запрошення створено.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Посилання для запрошення',
                ],
                'labels' => [
                    'link' => 'Посилання',
                    'created_by' => 'Автор посилання',
                    'unknown' => 'Невідомо',
                    'uses' => 'Використання',
                    'limit' => 'Ліміт',
                    'unlimited' => 'Без обмежень',
                    'expires' => 'Кінець терміну дії',
                    'never' => 'Ніколи',
                ],
                'actions' => [
                    'copy_link' => [
                        'label' => 'Копіювати посилання',
                    ],
                    'share_link' => [
                        'label' => 'Поділитися посиланням',
                    ],
                    'revoke' => [
                        'label' => 'Відкликати посилання',
                    ],
                ],
                'messages' => [
                    'copied_success' => 'Посилання для запрошення скопійовано.',
                    'copy_prompt' => 'Скопіюйте це посилання',
                    'revoke_confirmation' => 'Справді відкликати це посилання для запрошення?',
                    'revoked_success' => 'Посилання для запрошення відкликано.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Надіслати посилання для запрошення',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Пошук користувачів',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Надіслати',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Приєднуйтеся до групи «:group» за посиланням: :url',
                    'unavailable_left' => 'Користувач :member вийшов із групи. Щоб повернутися, він має особисто відкрити посилання для запрошення.',
                    'unavailable_removed' => 'Користувача :member вилучено з цієї групи, тому йому не можна надіслати посилання для запрошення.',
                    'unavailable_blocked' => 'Користувача :member заблоковано в цій групі, тому йому не можна надіслати посилання для запрошення.',
                    'sent_success' => 'Посилання для запрошення надіслано. Кількість чатів: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Вас запросили до групи',
                    'group_fallback' => 'Група',
                    'invite_title' => 'Запрошення до групового чату',
                    'members_count' => 'Учасників: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Скасувати',
                    ],
                    'continue' => [
                        'label' => 'Продовжити',
                    ],
                    'join_group' => [
                        'label' => 'Приєднатися до групи',
                    ],
                    'request_to_join' => [
                        'label' => 'Подати запит на приєднання',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Вас запросили до цієї групи в застосунку :app.',
                    'join_directly' => 'За цим посиланням ви можете приєднатися до групи відразу.',
                    'request_required' => 'Нові учасники можуть приєднатися до цієї групи лише після схвалення адміністратором.',
                    'request_pending' => 'Ваш запит на приєднання очікує на схвалення адміністратора.',
                    'request_submitted' => 'Ваш запит на приєднання надіслано адміністраторам групи.',
                    'join_blocked' => 'Зараз ви не можете приєднатися до цієї групи за цим посиланням.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Запити на приєднання',
                ],
                'labels' => [
                    'description' => 'Перегляньте й опрацюйте запити всіх, хто хоче приєднатися до цієї групи за посиланням.',
                    'review' => 'Переглянути',
                    'summary' => 'запит на приєднання|запити на приєднання|запитів на приєднання',
                    'unknown_user' => 'Невідомий користувач',
                    'requested_at' => 'Запит надіслано :time',
                    'via_invite_link' => 'за посиланням для запрошення',
                    'empty_state' => 'Зараз немає запитів на приєднання, що очікують на розгляд.',
                    'count' => ':count запит на приєднання|:count запити на приєднання|:count запитів на приєднання',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Додати до групи',
                    ],
                    'approve_all' => [
                        'label' => 'Прийняти всі',
                        'confirmation_message' => 'Справді прийняти всі запити на приєднання, що очікують на розгляд?',
                    ],
                    'dismiss' => [
                        'label' => 'Відхилити',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Сховати банер запитів на приєднання',
                    ],
                    'dismiss_all' => [
                        'label' => 'Відхилити всі',
                        'confirmation_message' => 'Справді відхилити всі запити на приєднання, що очікують на розгляд?',
                    ],
                    'load_more' => [
                        'label' => 'Завантажити ще',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Не схвалено: :count. Група заповнена або посилання для запрошення більше не діє.',
                    'invite_inactive' => 'Посилання для запрошення більше не діє, тому запит неможливо схвалити.',
                    'approved_success' => 'Запит на приєднання схвалено.',
                    'approved_all_success' => 'Схвалено :count запит на приєднання.|Схвалено :count запити на приєднання.|Схвалено :count запитів на приєднання.',
                    'dismissed_success' => 'Запит на приєднання відхилено.',
                    'dismissed_all_success' => 'Відхилено :count запит на приєднання.|Відхилено :count запити на приєднання.|Відхилено :count запитів на приєднання.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Приєднатися до групи',
                ],
                'labels' => [
                    'default_group_name' => 'Група',
                    'members_count' => ':count учасник|:count учасники|:count учасників',
                    'more_members' => 'Ще :count учасник|Ще :count учасники|Ще :count учасників',
                    'already_member' => 'Ви вже в цій групі.',
                    'join_blocked' => 'Зараз ви не можете приєднатися до цієї групи за цим запрошенням.',
                    'pending_review' => 'Адміністратор уже отримав ваш запит на приєднання й має його розглянути.',
                    'requires_approval' => 'Нові учасники можуть приєднатися до цієї групи лише після схвалення адміністратором.',
                    'open_access' => 'Ви можете приєднатися до цієї групи відразу.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Скасувати',
                    ],
                    'open_group' => [
                        'label' => 'Відкрити групу',
                    ],
                    'request_pending' => [
                        'label' => 'Запит на розгляді',
                    ],
                    'request_to_join' => [
                        'label' => 'Подати запит на приєднання',
                    ],
                    'join_group' => [
                        'label' => 'Приєднатися до групи',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Це посилання для запрошення більше не діє.',
                    'join_blocked' => 'Зараз ви не можете приєднатися до цієї групи за цим запрошенням.',
                    'pending_request' => 'Ваш запит на приєднання вже очікує на розгляд.',
                    'request_sent' => 'Ваш запит на приєднання надіслано адміністраторам.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Колишні учасники',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Пошук колишніх учасників',
                ],
            ],
            'labels' => [
                'no_results' => 'Колишніх учасників не знайдено',
                'reason_left' => 'Вихід із групи',
                'reason_removed' => 'Вилучено адміністратором',
                'reason_blocked' => 'Заблоковано адміністратором',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Заблоковані учасники',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Пошук заблокованих учасників',
                ],
            ],
            'labels' => [
                'no_results' => 'Заблокованих учасників не знайдено',
                'helper' => 'Заблоковані учасники можуть повернутися до групи лише після зняття блокування.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Розблокувати',
                    'confirmation_message' => 'Справді розблокувати користувача :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member знову може приєднатися до групи за посиланням.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Заблоковані учасники',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Пошук заблокованих учасників',
                ],
            ],
            'labels' => [
                'no_results' => 'Заблокованих учасників не знайдено',
                'helper' => 'Заблоковані учасники можуть повернутися до групи лише після зняття блокування.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Розблокувати',
                    'confirmation_message' => 'Справді розблокувати користувача :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member знову може приєднатися до групи за посиланням.',
            ],
        ],
    ],
    'accessibility' => [
        'loading' => 'Завантаження…',
        'unread_count' => 'Кількість непрочитаних повідомлень',
        'unread_dot' => 'Індикатор непрочитаних повідомлень',
        'disappearing' => 'Повідомлення, що зникають',
        'close' => 'Закрити',
        'back' => 'Назад',
        'message' => 'Повідомлення',
        'chat_options' => 'Параметри чату',
        'more_options' => 'Інші дії',
        'new_chat' => 'Новий чат',
        'home' => 'Головна',
        'emoji' => 'Емодзі',
        'attach' => 'Вкласти файл',
        'send' => 'Надіслати',
        'send_like' => 'Надіслати вподобайку',
        'remove_upload' => 'Видалити файл :file',
        'cancel_reply' => 'Скасувати відповідь',
        'play' => 'Відтворити відео',
        'pause' => 'Призупинити відео',
        'mute' => 'Вимкнути звук відео',
        'download' => 'Завантажити файл :file',
        'add_media' => 'Додати фото й відео',
        'add_files' => 'Додати файли',
        'group_photo' => 'Фото групи',
        'delete_photo' => 'Видалити фото',
        'edit_group_name' => 'Змінити назву групи',
        'save_group_name' => 'Зберегти назву групи',
        'edit_description' => 'Змінити опис',
        'save_description' => 'Зберегти опис',
        'link_options' => 'Параметри посилання',
        'link_name' => 'Назва посилання',
        'remove_member' => 'Вилучити користувача :member',
        'member_actions' => 'Дії з учасником :member',
        'search_conversations' => 'Пошук чатів',
    ],

    'recording' => [
        'voice_message' => 'Голосове повідомлення',
        'video_message' => 'Відеоповідомлення',
        'record_voice' => 'Записати голосове повідомлення',
        'record_video' => 'Записати відеоповідомлення',
        'recorder' => 'Запис',
        'starting' => 'Дозвольте доступ, щоб продовжити…',
        'recording' => 'Триває запис',
        'paused' => 'Пауза',
        'sending' => 'Надсилання…',
        'start' => 'Почати запис',
        'pause' => 'Пауза',
        'resume' => 'Продовжити',
        'stop' => 'Стоп',
        'retake' => 'Записати знову',
        'delete' => 'Видалити',
        'send' => 'Надіслати',
        'preview' => 'Прослухайте або перегляньте перед надсиланням',
        'live_preview' => 'Зображення з камери',
        'camera_label' => 'Камера',
        'microphone_label' => 'Мікрофон',
        'camera' => 'Камера :number',
        'microphone' => 'Мікрофон :number',
        'seek' => 'Перемотування',
        'fullscreen' => 'На весь екран',
        'audio_unsupported' => 'Браузер не може відтворити це аудіо.',
        'denied' => 'Доступ до камери або мікрофона заборонено. Дозвольте його в налаштуваннях браузера.',
        'no_device' => 'Камеру або мікрофон не знайдено.',
        'unsupported' => 'Браузер не підтримує запис.',
        'insecure' => 'Для запису потрібне захищене з’єднання (HTTPS).',
        'failed' => 'Не вдалося надіслати запис. Спробуйте ще раз.',
        'too_large' => 'Відео більше за :size МБ.',
        'too_long' => 'Відео довше за :seconds с.',
    ],

    'drop' => [
        'here' => 'Перетягніть сюди файли, щоб прикріпити їх',
        'busy' => 'Дочекайтеся завершення поточного завантаження.',
        'unavailable' => 'Тут не можна прикріплювати файли.',
    ],

];
