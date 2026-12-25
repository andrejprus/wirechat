# План перехода на Laravel 13

Составлен 25.12.2026. `wirechat` - это пакет, а не приложение. Переход на Laravel 13 в коде уже выполнен, поэтому документ фиксирует, что было, что сделано и что осталось. Откатывать код на Laravel 11 или 12 и повторять миграцию не нужно.

Официальные руководства:

- https://laravel.com/docs/12.x/upgrade
- https://laravel.com/docs/13.x/upgrade
- https://laravel.com/docs/13.x/releases

**Важно про «с Laravel 11».** Первый коммит репозитория `82bb6de` разрешал в `composer.json` Laravel `^11.0|^12.0|^13.0`, но в `composer.lock` уже был зафиксирован `laravel/framework` 13.49.0. На Laravel 11 или 12 проект в этом репозитории не запускался, исходных результатов для них нет.

**Git.** Ветка миграции: `migration/laravel-13`, создана от `adee865` без изменения файлов. В 15:26:35, во время подготовки документа, в этой ветке появился коммит `001f1b1` («Upgrade to PHP 8.6, Laravel 13, and Livewire 4, and convert CSS to SCSS»), сделанный не при подготовке документа. В него вошли прежние незакоммиченные изменения. На тот момент `main` был на `adee865`. Позже ветка объединена в `main`, а приложение из `workbench/` перенесено в корень репозитория (`5906d21`).

## Этап 1

Этап 1 (Laravel 11 → 12) считается пройденным по решению владельца. Код уже работал на Laravel 13 (`composer.lock` с первого коммита фиксировал 13.49.0), поэтому:

- **понижения до Laravel 12 не было**: оно откатило бы требования пакета и зависимости только ради повторного обновления, а исходных результатов на Laravel 11 и 12 для этого репозитория нет;
- **коммита «upgrade project from Laravel 11 to Laravel 12» нет**: создать его без понижения можно было бы только как пустой или фиктивный.

Вместо этого каждый пункт руководства 12.x проверен на коде с Laravel 13 (таблица ниже), а изменённое поведение закреплено тестами в `tests/Feature/Upgrade`.

## Версии

### PHP, фреймворк и пакет

| Компонент | Было (`82bb6de`) | Сейчас (`001f1b1`), это и есть цель |
|---|---|---|
| PHP (требование) | `^8.2\|^8.3\|^8.4\|^8.5` | `^8.6` |
| `laravel/framework` (требование) | `^11.0\|^12.0\|^13.0` | `^13.0` |
| `laravel/framework` (lock) | 13.49.0 | 13.49.0 |
| `livewire/livewire` | `^3.7\|^4.0`, lock 4.4.13 | `^4.0`, lock 4.4.13 |
| `laravel/prompts` | `^0.1.0\|^0.3.5`, lock 0.3.29 | `^0.3.5`, lock 0.3.29 |
| `orchestra/testbench` | `^9\|^10\|^11`, lock 11.5.1 | `^11.0`, lock 11.5.1 |
| `pestphp/pest` | `^3\|^4\|^5`, lock 5.5.0 | `^5.0`, lock 5.5.0 |

Поддерживаемый PHP по странице релизов: Laravel 11 - 8.2-8.4, Laravel 12 - 8.2-8.5, Laravel 13 - 8.3-8.6.

### Окружение (EnvKit)

| Компонент | Версия и состояние |
|---|---|
| PHP | 8.6.0 (CLI и FPM, работает); есть 8.5.12 |
| Composer | 2.11.3 |
| Node.js / npm | 26.14.0 / 12.2.3 |
| MySQL | не установлен; вместо него работает MariaDB 11.8.9 |
| Redis | 7.4.1, работает (демо его не использует: кэш и сессии в файлах) |
| PostgreSQL | 17.2, работает (проектом не используется) |
| База демо и тестов | SQLite (демо - файл, тесты - `:memory:`) |

### Frontend

`package.json` и `package-lock.json` находятся в корне: `vite` 8.4.6, `tailwindcss` 4.3.5, `@tailwindcss/postcss` 4.3.5, `sass-embedded` 1.109.0, `laravel-echo` 2.6.5, `pusher-js` 8.6.0. В `82bb6de` они лежали в `workbench/`, а вместо `@tailwindcss/postcss` и `sass-embedded` использовался `@tailwindcss/vite`.

## Несовместимые пакеты

С Laravel 13 несовместимых пакетов нет. Проверены все 153 пакета из `composer.lock`; у 12 есть ограничения на `illuminate/*` или `laravel/framework`. `composer outdated --direct` не нашёл обновлений, `composer audit` - уязвимостей.

| Пакет (lock) | L11 | L12 | L13 |
|---|---|---|---|
| `livewire/livewire` 4.4.13 | да | да | да |
| `christophrumpel/missing-livewire-assertions` 4.0.1 (dev) | да | да | да |
| `larastan/larastan` 3.16.0 (dev) | да | да | да |
| `spatie/laravel-package-tools` 1.93.3 (dev) | да | да | да |
| `laravel/reverb` 1.15.0 (dev) | **нет** | да | да |
| `laravel/pail` 1.3.0 (dev) | **нет** | да | да |
| `laravel/tinker` 3.2.0 (dev) | **нет** | да | да |
| `orchestra/testbench` 11.5.1 (dev) | **нет** | **нет** | да |
| `orchestra/workbench` 11.3.2 (dev) | **нет** | **нет** | да |
| `orchestra/canvas` 11.1.0, `canvas-core` 11.0.0 (dev) | **нет** | **нет** | да |
| `pestphp/pest-plugin-laravel` 5.0.1 (dev) | **нет** | **нет** | да |

«Нет» относится к зафиксированной версии, а не ко всем версиям пакета.

Пробное разрешение зависимостей (`composer update --dry-run`) для исходного `composer.json`:

- с `laravel/framework:^12.0` разрешается, с понижением testbench до 10.15.1 и Pest до 4.7.8;
- с `^11.0` не разрешается: Composer блокирует релизы Laravel 11 из-за security advisories. Даже с отключённой блокировкой мешает `laravel/reverb ^1.15`, которому нужен Laravel 12 или 13.

Приложениям-потребителям: новый пакет не устанавливается на Laravel 11 и 12, PHP ниже 8.6 и Livewire 3.

## Необходимые изменения

### Уже сделано

- Требования подняты до PHP `^8.6`, Laravel `^13.0`, Livewire `^4.0`; ветки для старых версий удалены.
- Код обновлён под PHP 8.6, слушатели Livewire переведены на `#[On]`, CSS переведён в SCSS, исправлены находки аудита безопасности.
- Полный список, включая ломающие изменения: раздел `[Unreleased]` в `CHANGELOG.md`; ход работ: `TASKS.md`.
- Из изменений поведения заметны для приложений: новые rate limits, `maxMessageLength()`, лимит участников группы, `#[Locked]`-свойства, удаление трёх команд.

### Осталось (TODO)

| № | Задача | Где |
|---|---|---|
| T1 | **Сделано.** Отсечка старше 60 секунд в `NotifyParticipants` работает; тесты по обе стороны границы - `tests/Feature/Upgrade/DatesTest.php`. Изменение поведения описано в `CHANGELOG.md`. | `src/Jobs/NotifyParticipants.php` |
| T2 | Написать инструкцию обновления для приложений (порядок ниже, в «Последовательности миграции»). | `README.md` или `UPGRADE.md` |
| T3 | **Сделано.** 6 ошибок PHPStan исправлены уточнением типов, без `ignore` и baseline; два неиспользуемых `ignoreErrors` удалены из `phpstan.neon`. Pint проходит. | |
| T4 | Прогнать тесты на MariaDB и PostgreSQL, запустить `MySqlConversationSnapshotTest`. | `tests/TestCase.php` жёстко задаёт SQLite |
| T5 | Выбрать номер релиза (изменения ломающие) и оформить `[Unreleased]`. | `CHANGELOG.md` |

### Проверка руководства 11.x → 12.0

Сверено с https://laravel.com/docs/12.x/upgrade (исходник `laravel/docs`, ветка `12.x`) 25.12.2026. «Тест» - файл в `tests/Feature/Upgrade`.

| Пункт | Применимо | Основание |
|---|---|---|
| Updating Dependencies | да, сделано | `composer.json`: сразу `^13.0`, Pest `^5.0` (PHPUnit 13.4.7) |
| Carbon 3 | да, исправлено | `NotifyParticipants` вычислял разность в обратную сторону. Остальные `diffIn*` (`DeleteExpiredMessagesJob`, `chats/partials/message-body.blade.php`) идут от прошлой даты к `now()`. Тест: `DatesTest` |
| Laravel Installer | нет | пакет, не приложение |
| `DatabaseTokenRepository` `$expires` | нет | класс не используется; демо работает через фасад `Password` |
| Concurrency result index mapping | нет | `Concurrency::` не используется |
| Container и значения по умолчанию | нет | в методах, которые вызывает контейнер, один nullable-параметр с классом - `Chat::canPostMessages(?Participant)`, и `null` там ожидаемое значение (см. 13.x). Тест: `ContainerTest` |
| Multi-schema inspecting | нет | `getTables`/`getViews`/`getTypes`/`getTableListing` не используются; `hasTable`/`hasColumn`/`hasIndex`/`getColumnListing` вызываются с именем без схемы |
| Конструкторы `Blueprint`/`Grammar`, префиксы | нет | не создаются вручную, удалённые методы не вызываются |
| UUIDv7 | да, сделано | пакет использует свой `HasDynamicIds` с `Str::uuid7()`; `HasUuids`/`HasVersion7Uuids` не используются. Ключи v4 остаются действительными. Тест: `UuidsTest` |
| Nested `mergeIfMissing` | нет | не используется |
| Route precedence | нет | демо (`routes/app.php`) повторно объявляет `wirechat.{path}.chats/chat`, но адреса и проверки доступа совпадают. Тест: `RequestTest` |
| Корень диска `local` | приложению | пакет по умолчанию пишет на `public` (`WIRECHAT_STORAGE_DISK`). Приложению, выбравшему `local` без объявления диска: файлы ищутся в `storage/app/private`. Тест: `FilesystemTest` |
| `image` не принимает SVG | да, поведение подходит | фото групп ограничены `png,jpg,jpeg,webp`, вложения - `mimes` панели. Тест: `ValidationTest` |
| Miscellaneous (скелет) | см. сравнение конфигурации | |

### Проверка руководства 12.x → 13.0

Сверено с https://laravel.com/docs/13.x/upgrade (ветка `13.x`) 25.12.2026.

| Пункт | Применимо | Основание |
|---|---|---|
| Updating Dependencies | да, сделано | framework `^13.0`; PHPUnit 13.4.7 через Pest 5; tinker 3.2.0 (dev, транзитивно); Boost не используется |
| Upgrading Using AI, Laravel Installer | нет | |
| Request Forgery Protection | да, проверено | на `VerifyCsrfToken` ссылок нет; POST приглашения в группе `web`, в формах есть `@csrf`. Теперь запрос того же источника проходит по `Sec-Fetch-Site`, чужого без токена - 419. Тест: `RequestTest` |
| Cache prefixes и имя session cookie | приложению | задать `CACHE_PREFIX`, `REDIS_PREFIX`, `SESSION_COOKIE`, чтобы не разлогинить пользователей и не потерять кэш |
| `Store`/`Repository::touch` | нет | своих реализаций нет |
| `serializable_classes` | да, проверено | пакет кэширует только `true` (защита от повторной отправки в `Chat`); `#[Computed]` кэш приложения не использует, `#[Session]` нет. Тест: `CacheAndSessionTest` |
| `Container::call` и nullable | да, поведение подходит | Livewire вызывает действия через контейнер: `canPostMessages()` без аргумента из браузера получает `null` и отвечает про вошедшего пользователя (раньше получил бы пустую модель). Тест: `ContainerTest` |
| `Dispatcher`, `ResponseFactory`, `MustVerifyEmail` | нет | своих реализаций нет |
| `upsert` с пустым `uniqueBy` | нет | `upsert` не используется |
| `DELETE` с `JOIN`/`ORDER BY`/`LIMIT` | нет | тест собирает SQL удалений сообщения, участника и диалога (`EloquentTest`) |
| Создание моделей во время boot | нет | тест загружает все модели пакета заново (`EloquentTest`) |
| Имена polymorphic pivot | нет | своих pivot-классов нет, таблица задана явно (`EloquentTest`) |
| Сериализация коллекций с отношениями | нет | задания и события принимают отдельные модели |
| HTTP Client `throw`/`throwIf` | нет | своих Response-классов нет |
| Тема письма сброса пароля | да (демо), сделано | `resources/demo/lang`; пакет писем не шлёт |
| Очередные уведомления и удалённые модели | нет | уведомления пакета не реализуют `ShouldQueue` |
| `JobAttempted`, `QueueBusy`, контракт `Queue` | нет | не используются |
| Приоритет доменных маршрутов | нет | `Route::domain()` не используется |
| Session `serialization` = `json` | приложению, пакет совместим | в сессию кладутся только идентификаторы и строки. Смена значения завершит активные сессии. Тест: `CacheAndSessionTest` |
| `withScheduling` | нет | пакет расписание не регистрирует |
| Manager `extend` | да (демо), совместимо | замыкание в `DemoServiceProvider` не использует `$this` |
| Сброс фабрик `Str` | нет | не используются |
| `Js::from` Unicode | да, без последствий | тесты не сравнивают escape-последовательности |
| PHP 8.5 polyfill | нет | PHP 8.6, `array_first()` встроенная; своих функций с такими именами нет |
| Bootstrap pagination views | нет | не используются |
| Удаление global scope во вложенных `where` | нет | во вложенных `where(fn)` нет `withoutGlobalScope(s)`, `withExited`, `withTrashed`, `onlyTrashed` |
| Miscellaneous (скелет) | см. сравнение конфигурации | |

## Сравнение конфигурации с laravel/laravel 13.x

Только сравнение, файлы скелета не копировались (скелет на коммите `a61022a`). В корневом `config/` лежат `wirechat.php` (пакет), `demo.php` и `view.php` (демо), поэтому демо использует значения фреймворка из `vendor/laravel/framework/config` и `.env`.

| Настройка | Скелет | Демо (фактически) | Решение |
|---|---|---|---|
| `cache.serializable_classes` | `false` | не задано: разрешены все классы | не менялось; пакет совместим с `false` |
| `session.serialization` | `json` | не задано: `php` | не менялось (завершило бы сессии); пакет совместим с `json` |
| `cache.prefix`, Redis prefix, `session.cookie` | с дефисом | `wirechat-cache-`, `wirechat-database-`, `wirechat_session` (`.env` не задаёт; это значения конфигурации фреймворка, имя cookie там по-прежнему с подчёркиванием) | без изменений |
| `.env.example`: сессии, кэш, очередь | `database` | `file`, `file`, `sync` | демо на SQLite и без worker, без изменений |
| `.env.example`: `FILESYSTEM_DISK`, `MAIL_MAILER`, `BROADCAST_CONNECTION` | `local`, `log`, `log` | `local`, `smtp` (Mailpit), `reverb` | без изменений |
| `.env.example`: `APP_LOCALE`, `LOG_STACK`, `LOG_DEPRECATIONS_CHANNEL` и др. | есть | значения фреймворка | без изменений |
| `bootstrap/app.php`: `health: '/up'`, `shouldRenderJsonWhen` | есть | нет | демо без API и мониторинга, не добавлялось |
| `composer.json`: framework, tinker | `^13.17`, `^3.0` | `^13.0`, tinker транзитивно | это библиотека, нижняя граница не поднималась |

## Проход по PHP 8.6 и Laravel 13

Просмотрены PHP-файлы репозитория поиском по конструкциям; `php -l` с `E_ALL` на 8.6.0 не выдал предупреждений. Основная модернизация выполнена раньше (`001f1b1`). Сейчас изменено только:

- проверки частей домена в `InteractsWithLinks` - `array_all()`;
- поиск guard в `AttachmentController` и `routes/channels.php` - `array_find()`.

Функции 8.6 `clamp()` и частичное применение `f(?, ...)` в бинарнике есть. Мест для `clamp()` не найдено. Частичное применение не вводилось: замена существующих коротких замыканий была бы косметической, а поддержка синтаксиса в Pint и PHPStan не проверялась. Атрибуты `#[Table]`, `#[Fillable]`, `#[Tries]` и т. п. не вводились: они меняют то, что приложения переопределяют свойствами. Типы, `final` и `readonly` к переопределяемым членам не добавлялись.

## Потенциальные проблемы

### Приложения, переходящие с Laravel 11

- **Очереди.** Перед выкладкой дождаться опустошения очередей: задания и события, сериализованные старым кодом, не проверялись на совместимость с новым.
- **Миграции.** Появилась таблица `wirechat_message_reactions`. Опубликовать (`vendor:publish --tag=wirechat-migrations`) и выполнить миграцию до включения `messageReactions()`. Миграции invites и join requests изменены только в способе получения имени таблицы.
- **UUID диалогов.** Существующие ключи UUIDv4 остаются действительными, новые будут UUIDv7.
- **Пользователи с UUID-ключами.** `participants.participantable_id` имеет тип `unsignedBigInteger`. Это ограничение было и раньше; для части таблиц есть `wirechat:upgrade-morph-columns` и stub, но таблицу participants команда не меняет.
- **Опубликованные views.** Обновить вручную; в частности, `wire:model.blur` заменить на `wire:model.live.blur`.
- **Расширенные компоненты.** Переопределённый метод теряет слушатель без повторного `#[On]`; `$listeners` больше нет.
- **Типизированные константы** в подклассах должны объявлять тот же тип.
- **Уведомления.** `NotifyParticipants` старше 60 секунд теперь удаляется без уведомлений (раньше отсечка не работала). Очередь событий панели должна обрабатываться без задержек.
- **Стили.** `app.css` пакета удалён, импортировать `app.scss`.
- **Файлы.** Уже опубликованные вложения на диске `public` остаются доступны по старым URL, даже с `protect_attachments`.
- **Кэш и сессии.** См. префиксы, `SESSION_COOKIE` и `serialization` в таблице 13.x.

### Сам пакет

- Покрытие только SQLite. Ветки для MySQL/MariaDB и PostgreSQL (блокировки в `InteractsWithWirechat.php:215-295`, `UpgradeMorphColumns.php`) обычным прогоном не проверяются. `MySqlConversationSnapshotTest` запускается только с `WIRECHAT_MYSQL_TEST_SOCKET`.
- PHP 8.6 как минимум сильно сужает круг приложений, которые смогут обновиться.
- CI в репозитории нет (каталога `.github` нет).
- Демо не задаёт `serializable_classes` и `serialization` (см. сравнение конфигурации).
- По записи в `TASKS.md` (повторно не проверялось): сторонние `guzzlehttp/promises`, `hamcrest/hamcrest-php`, `psy/psysh` дают compile deprecations на PHP 8.6.
- Во время подготовки документа дерево меняли параллельно; перед релизом повторить все проверки на финальном коммите.

## Последовательность миграции

### В репозитории

1. ~~Исходный импорт `82bb6de`.~~
2. ~~Функциональные доработки `adee865`.~~
3. ~~PHP 8.6, Laravel 13, Livewire 4, SCSS: `001f1b1` в `migration/laravel-13`.~~
4. ~~T1: отсечка старых уведомлений и тест.~~
5. ~~T3: PHPStan и Pint.~~
6. T4: прогон на MariaDB и PostgreSQL.
7. T2 и T5: инструкция обновления, номер релиза.
8. Повторить все проверки, объединить в `main`.

### В приложении-потребителе

Новая версия не ставится на Laravel 11 и 12, поэтому сначала обновляется приложение, и только потом пакет. Опубликованная `wirechat/wirechat` v0.6.0 требует PHP `^8.2|^8.3|^8.4|^8.5`, Laravel `^11|^12|^13` и Livewire `^3.7|^4.0` (проверено на Packagist). Ограничение `^8.2` формально разрешает и PHP 8.6, но работа v0.6.0 на 8.6 не проверялась.

1. Резервная копия базы и файлов.
2. Оставаясь на v0.6.0: Laravel 11 → 12 по руководству 12.x, проверить.
3. Laravel 12 → 13 по руководству 13.x, проверить.
4. Livewire 3 → 4.
5. PHP → 8.6.
6. Остановить приём заданий, дождаться опустошения очередей.
7. Обновить `wirechat/wirechat`, опубликовать новые миграции и выполнить `migrate`; перенести изменения конфигурации и views; заменить импорт стилей; `npm run build`.
8. Очистить кэши, перезапустить очереди и Reverb, проверить чат, группы, приглашения, вложения и realtime.

`php artisan wirechat:install` повторно запускает весь установщик; перед его использованием прочитать предупреждение в `CHANGELOG.md`.

## Критерии завершения

- [x] `composer.json` требует Laravel 13; установлен 13.49.0.
- [x] Все зависимости в lock совместимы с Laravel 13; `composer audit` чист.
- [x] Пройдены все пункты руководств 12.x и 13.x.
- [x] `vendor/bin/pest`: 1423 passed, 2 skipped (6381 assertions) на PHP 8.6.0.
- [x] T1 исправлена и покрыта тестом.
- [x] `vendor/bin/phpstan analyse` без ошибок.
- [x] `vendor/bin/pint --test` проходит.
- [ ] Тесты проходят на MariaDB и PostgreSQL.
- [ ] Обновление существующих данных с v0.6.0 проверено на копии базы.
- [ ] Есть инструкция обновления, выбран номер релиза.

## Исходные результаты тестов

Прогоны 25.12.2026 на изолированных копиях, рабочее дерево не менялось.

| Состояние | PHP, время | Pest | PHPStan | Pint |
|---|---|---|---|---|
| `82bb6de`, чистый `git archive` и `composer install` из lock | 8.5.12, 15:27 | 1101 passed, 2 skipped (3792 assertions) | 2 ошибки | passed |
| `adee865` | 8.6.0, 15:28 | 1183 passed, 2 skipped (4053) | 7 ошибок | passed |
| незакоммиченное дерево | 8.6.0, тесты 15:23, анализ 15:25 | 1270 passed, 2 skipped (4327) | 6 ошибок | passed |
| дерево `001f1b1` | 8.6.0, 15:27 | 1270 passed, 2 skipped (4327) | 6 ошибок | 1 файл |

После этапа (25.12.2026, копия дерева, PHP 8.6.0): Pest 1423 passed, 2 skipped (6381 assertions); PHPStan без ошибок; Pint passed.

- Для `adee865` использовалась копия текущего `vendor/`.
- Пропущены: `MySqlConversationSnapshotTest` (нет `WIRECHAT_MYSQL_TEST_SOCKET`) и один UUID-тест в `tests/Unit/Models/ConversationTest.php`.
- JavaScript: `node --test tests/JavaScript/local-time.test.mjs` - 14 из 14 на `82bb6de` и на незакоммиченной копии 15:23.
- `npm run build` в `workbench/` (незакоммиченная копия 15:23) прошёл; предупреждения о `/brand/logo*.svg` (путь разрешается во время выполнения). Сборка для `82bb6de` не запускалась.
- Браузерные проверки при подготовке документа не выполнялись; прежние описаны в `TASKS.md`.

## Известные ошибки

Все перечисленные ниже исправлены; раздел сохранён как история.

### Были уже в `82bb6de`

- PHPStan `property.notFound`: `src/Models/Conversation.php`, `participantable_id` и `participantable_type` (тогда строки 707-708, сейчас 799-800).
- T1: не срабатывает отсечка старых уведомлений в `NotifyParticipants` при Carbon 3. Отдельные уведомления о сообщениях старше минуты всё же отсекаются в `NotifyParticipant.php:85`.

### Появились после `82bb6de`

- PHPStan `argument.type`: `src/Livewire/Chat/Chat.php:269` и `:743` (есть уже в `adee865`).
- PHPStan `nullsafe.neverNull`: `src/Policies/GroupPolicy.php:87` и `:92` (есть уже в `adee865`).
- Pint: `workbench/routes/web.php` (`fully_qualified_strict_types`, `unary_operator_spaces`, `not_operator_with_successor_space`, `ordered_imports`). Файл изменён между прогонами 15:23 и 15:27 и в таком виде вошёл в `001f1b1`.
