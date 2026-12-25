# План перехода на Laravel 13

Составлен 25.12.2026. `wirechat` - это пакет, а не приложение. Переход на Laravel 13 в коде уже выполнен, поэтому документ фиксирует, что было, что сделано и что осталось. Откатывать код на Laravel 11 или 12 и повторять миграцию не нужно.

Официальные руководства:

- https://laravel.com/docs/12.x/upgrade
- https://laravel.com/docs/13.x/upgrade
- https://laravel.com/docs/13.x/releases

**Важно про «с Laravel 11».** Первый коммит репозитория `82bb6de` разрешал в `composer.json` Laravel `^11.0|^12.0|^13.0`, но в `composer.lock` уже был зафиксирован `laravel/framework` 13.49.0. На Laravel 11 или 12 проект в этом репозитории не запускался, исходных результатов для них нет.

**Git.** Ветка миграции: `migration/laravel-13`, создана от `adee865` без изменения файлов. В 15:26:35, во время подготовки документа, в этой ветке появился коммит `001f1b1` («Upgrade to PHP 8.6, Laravel 13, and Livewire 4, and convert CSS to SCSS»), сделанный не при подготовке документа. В него вошли прежние незакоммиченные изменения. `main` остаётся на `adee865`.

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

В корне `package.json` нет. Всё находится в `workbench/package.json` и `workbench/package-lock.json`: `vite` 8.4.6, `tailwindcss` 4.3.5, `@tailwindcss/postcss` 4.3.5, `sass-embedded` 1.109.0, `laravel-echo` 2.6.5, `pusher-js` 8.6.0. В `82bb6de` вместо `@tailwindcss/postcss` и `sass-embedded` использовался `@tailwindcss/vite`.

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
| T1 | Carbon 3 возвращает разность со знаком: `now()->diffInSeconds($this->message->created_at)` для прошлого сообщения отрицательна (проверено: -299 для сообщения пятиминутной давности), поэтому отсечка «старше 60 секунд» не срабатывает. Изменить порядок операндов и добавить тест. | `src/Jobs/NotifyParticipants.php:67` (есть уже в `82bb6de`) |
| T2 | Написать инструкцию обновления для приложений (порядок ниже, в «Последовательности миграции»). | `README.md` или `UPGRADE.md` |
| T3 | Исправить 6 ошибок PHPStan и 1 замечание Pint (см. «Известные ошибки»). | |
| T4 | Прогнать тесты на MariaDB и PostgreSQL, запустить `MySqlConversationSnapshotTest`. | `tests/TestCase.php` жёстко задаёт SQLite |
| T5 | Выбрать номер релиза (изменения ломающие) и оформить `[Unreleased]`. | `CHANGELOG.md` |

### Проверка руководства 11.x → 12.0

Статусы: **сделано**, **не применимо**, **приложение** (действие на стороне потребителя пакета), **TODO**.

| Пункт | Статус | Основание |
|---|---|---|
| Updating Dependencies | сделано | `composer.json`: сразу `^13.0`, Pest `^5.0` |
| Carbon 3 | **TODO (T1)** | lock: `nesbot/carbon` 3.16.1. Остальные `diffIn*` (`DeleteExpiredMessagesJob.php:74`, `message-body.blade.php:33`) вызываются от прошлой даты к `now()` |
| Laravel Installer | не применимо | пакет, не приложение |
| `DatabaseTokenRepository` `$expires` | не применимо | класс не используется; демо работает через фасад `Password` |
| Concurrency result index mapping | не применимо | `Concurrency::` не используется |
| Container и значения по умолчанию | не применимо | nullable-параметры есть (policies, методы панели и моделей), но их значения передаются явно или `null` и есть ожидаемое значение; замыкания панели разрешает собственный `EvaluatesClosures::evaluate()` |
| Multi-schema inspecting | не применимо | `getTables`/`getViews`/`getTypes`/`getTableListing` не используются; `hasTable`/`hasColumn` в миграциях и `UpgradeMorphColumns.php` - с именем без схемы |
| Конструкторы `Blueprint`/`Grammar` | не применимо | не создаются вручную |
| UUIDv7 | сделано | пакет использует свой `HasDynamicIds` с `Str::uuid7()`; `HasUuids`/`HasVersion7Uuids` не используются |
| Nested `mergeIfMissing` | не применимо | не используется |
| Route precedence | не применимо для пакета | имена маршрутов зависят от `path` панели (`routes/web.php`). `workbench/routes/web.php` повторно объявляет `wirechat.{path}.chats/chat` - это тестовое приложение, тесты проходят |
| Корень диска `local` | приложение | по умолчанию пакет использует `public` (`config/wirechat.php`, `WIRECHAT_STORAGE_DISK`). Если приложение выбрало `local` и не объявляет этот диск, файлы будут искаться в `storage/app/private` |
| `image` не принимает SVG | не применимо | фото групп ограничены `mimes:png,jpg,jpeg,webp` (`Group/Info.php:156`, `New/Group.php:44`); вложения проверяются правилом `mimes` |
| Miscellaneous (скелет приложения) | приложение | сравнить `laravel/laravel` 11.x...12.x |

### Проверка руководства 12.x → 13.0

| Пункт | Статус | Основание |
|---|---|---|
| Updating Dependencies | сделано | framework `^13.0`; PHPUnit 13.4.7 через Pest 5; tinker 3.2.0 (dev, транзитивно); Boost не используется |
| Upgrading Using AI, Laravel Installer | не применимо | |
| Cache prefixes и имя session cookie | приложение | задать `CACHE_PREFIX`, `REDIS_PREFIX`, `SESSION_COOKIE`, чтобы не разлогинить пользователей и не потерять кэш |
| `Store`/`Repository::touch` | не применимо | своих реализаций нет |
| `serializable_classes` | сделано | пакет кэширует только `true` (`Chat.php:442`); единственный `#[Computed]` с настройкой кэша - `cache: false` (`HasPanel.php:89`), `#[Session]` не используется |
| `Container::call` и nullable | не применимо | пакет не вызывает `Container::call` (`EvaluatesClosures::evaluate()` вызывает замыкание сам); nullable-параметры компонентов не рассчитывают на автосоздание объекта |
| `Dispatcher`, `ResponseFactory`, `MustVerifyEmail` | не применимо | своих реализаций нет (`workbench/app/Models/User.php`: импорт закомментирован) |
| `upsert` с пустым `uniqueBy` | не применимо | `upsert` не используется |
| `DELETE` с `JOIN`/`ORDER BY`/`LIMIT` | не применимо | таких запросов не найдено; в удаляемых отношениях нет `orderBy`/`limit`/`join` |
| Создание моделей во время boot | не применимо | `booted()` моделей только регистрируют scopes и события |
| Имена polymorphic pivot | не применимо | своих pivot-классов нет; таблица задана явно (`InteractsWithWirechat::conversations()`) |
| Сериализация коллекций с отношениями | не применимо | конструкторы в `src/Jobs` и `src/Events` принимают отдельные модели, не коллекции |
| HTTP Client `throw`/`throwIf` | не применимо | своих Response-классов нет |
| Тема письма сброса пароля | сделано (демо) | `workbench/lang/en/auth.php`: «Reset your password»; пакет писем не шлёт |
| Очередные уведомления и удалённые модели | не применимо | уведомления пакета не реализуют `ShouldQueue` |
| `JobAttempted`, `QueueBusy`, контракт `Queue` | не применимо | не используются |
| Приоритет доменных маршрутов | не применимо | `Route::domain()` не используется |
| Session `serialization` = `json` | сделано | в сессию кладутся только идентификаторы и строки (`InviteController.php:68-69, 101-102`). Приложению: смена значения завершит активные сессии |
| `withScheduling` | не применимо | пакет расписание не регистрирует |
| Request Forgery Protection | сделано | на `VerifyCsrfToken` ссылок нет; POST приглашения в группе `web`, в формах есть `@csrf` (`views/pages/invite.blade.php:24`) |
| Manager `extend` | сделано | замыкание в `WorkbenchServiceProvider.php:37` не использует `$this` провайдера |
| Сброс фабрик `Str` | не применимо | не используются |
| `Js::from` Unicode | сделано | `@js` используется в views, тесты проходят |
| PHP 8.5 polyfill | не применимо | PHP 8.6; `array_first()` (`InteractsWithWirechat.php:248`) встроенная |
| Bootstrap pagination views | не применимо | не используются |
| Удаление global scope во вложенных `where` | не применимо | во вложенных `where(fn)` scopes не снимаются; в `Conversation.php:672` это `whereHas`, покрыт тестами |
| Miscellaneous (скелет приложения) | приложение | сравнить `laravel/laravel` 12.x...13.x |

## Потенциальные проблемы

### Приложения, переходящие с Laravel 11

- **Очереди.** Перед выкладкой дождаться опустошения очередей: задания и события, сериализованные старым кодом, не проверялись на совместимость с новым.
- **Миграции.** Появилась таблица `wirechat_message_reactions`. Опубликовать (`vendor:publish --tag=wirechat-migrations`) и выполнить миграцию до включения `messageReactions()`. Миграции invites и join requests изменены только в способе получения имени таблицы.
- **UUID диалогов.** Существующие ключи UUIDv4 остаются действительными, новые будут UUIDv7.
- **Пользователи с UUID-ключами.** `participants.participantable_id` имеет тип `unsignedBigInteger`. Это ограничение было и раньше; для части таблиц есть `wirechat:upgrade-morph-columns` и stub, но таблицу participants команда не меняет.
- **Опубликованные views.** Обновить вручную; в частности, `wire:model.blur` заменить на `wire:model.live.blur`.
- **Расширенные компоненты.** Переопределённый метод теряет слушатель без повторного `#[On]`; `$listeners` больше нет.
- **Типизированные константы** в подклассах должны объявлять тот же тип.
- **Стили.** `app.css` пакета удалён, импортировать `app.scss`.
- **Файлы.** Уже опубликованные вложения на диске `public` остаются доступны по старым URL, даже с `protect_attachments`.
- **Кэш и сессии.** См. префиксы, `SESSION_COOKIE` и `serialization` в таблице 13.x.

### Сам пакет

- Покрытие только SQLite. Ветки для MySQL/MariaDB и PostgreSQL (блокировки в `InteractsWithWirechat.php:215-295`, `UpgradeMorphColumns.php`) обычным прогоном не проверяются. `MySqlConversationSnapshotTest` запускается только с `WIRECHAT_MYSQL_TEST_SOCKET`.
- PHP 8.6 как минимум сильно сужает круг приложений, которые смогут обновиться.
- CI в репозитории нет (каталога `.github` нет).
- По записи в `TASKS.md` (повторно не проверялось): сторонние `guzzlehttp/promises`, `hamcrest/hamcrest-php`, `psy/psysh` дают compile deprecations на PHP 8.6.
- Во время подготовки документа дерево меняли параллельно; перед релизом повторить все проверки на финальном коммите.

## Последовательность миграции

### В репозитории

1. ~~Исходный импорт `82bb6de`.~~
2. ~~Функциональные доработки `adee865`.~~
3. ~~PHP 8.6, Laravel 13, Livewire 4, SCSS: `001f1b1` в `migration/laravel-13`.~~
4. T1: исправить отсечку старых уведомлений, добавить тест.
5. T3: PHPStan и Pint.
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
- [x] `vendor/bin/pest`: 1270 passed, 2 skipped на PHP 8.6.0.
- [ ] T1 исправлена и покрыта тестом.
- [ ] `vendor/bin/phpstan analyse` без ошибок (сейчас 6).
- [ ] `vendor/bin/pint --test` проходит (сейчас 1 файл).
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

- Для `adee865` использовалась копия текущего `vendor/`.
- Пропущены: `MySqlConversationSnapshotTest` (нет `WIRECHAT_MYSQL_TEST_SOCKET`) и один UUID-тест в `tests/Unit/Models/ConversationTest.php`.
- JavaScript: `node --test tests/JavaScript/local-time.test.mjs` - 14 из 14 на `82bb6de` и на незакоммиченной копии 15:23.
- `npm run build` в `workbench/` (незакоммиченная копия 15:23) прошёл; предупреждения о `/brand/logo*.svg` (путь разрешается во время выполнения). Сборка для `82bb6de` не запускалась.
- Браузерные проверки при подготовке документа не выполнялись; прежние описаны в `TASKS.md`.

## Известные ошибки

### Были уже в `82bb6de`

- PHPStan `property.notFound`: `src/Models/Conversation.php`, `participantable_id` и `participantable_type` (тогда строки 707-708, сейчас 799-800).
- T1: не срабатывает отсечка старых уведомлений в `NotifyParticipants` при Carbon 3. Отдельные уведомления о сообщениях старше минуты всё же отсекаются в `NotifyParticipant.php:85`.

### Появились после `82bb6de`

- PHPStan `argument.type`: `src/Livewire/Chat/Chat.php:269` и `:743` (есть уже в `adee865`).
- PHPStan `nullsafe.neverNull`: `src/Policies/GroupPolicy.php:87` и `:92` (есть уже в `adee865`).
- Pint: `workbench/routes/web.php` (`fully_qualified_strict_types`, `unary_operator_spaces`, `not_operator_with_successor_space`, `ordered_imports`). Файл изменён между прогонами 15:23 и 15:27 и в таком виде вошёл в `001f1b1`.
