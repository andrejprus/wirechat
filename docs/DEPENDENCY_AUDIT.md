# Аудит зависимостей после перехода на Laravel 13

Дата: 25.12.2026. PHP 8.6.0, Composer 2.11.3, Node 26.14.0, npm 12.2.3.

## Итог

- `composer audit`: уязвимостей нет. Abandoned-пакетов нет (проверено 153 пакета из `composer.lock`).
- `npm audit`: 0 уязвимостей.
- Dev-версий в `composer.lock` нет.
- Для прямых зависимостей Composer новых версий нет. Для прямых зависимостей npm нет новых версий в пределах объявленных диапазонов.
- Обновлён один транзитивный пакет: `league/commonmark` 2.11.4 → 2.11.5.
- Удалён `"minimum-stability": "dev"` из `composer.json`: теперь действует значение по умолчанию `stable`. Эта настройка применяется только к самому репозиторию и не влияет на приложения, которые подключают пакет.
- npm-пакеты и `dist/` не менялись. Сборка `npm run build` из текущего `package-lock.json` даёт те же файлы `dist/`, что лежат в репозитории.
- Код, конфигурацию и миграции менять не потребовалось: тесты с `--display-deprecations` не показали устаревших вызовов.

## Пакеты из списка проверки

| Пакет | Установлено | Где объявлен | Результат |
| --- | --- | --- | --- |
| `laravel/framework` | 13.49.0 | `require` `^13.47` | актуален |
| `livewire/livewire` | 4.4.13 | `require` `^4.4.13` | актуален; ниже 4.4.9 есть security advisories |
| `laravel/prompts` | 0.3.29 | `require` `^0.3.5` | актуален |
| `laravel/pint` | 1.33.0 | `require-dev` | актуален |
| `larastan/larastan` | 3.16.0 | `require-dev` | актуален |
| `phpstan/phpstan` | 2.4.1 | транзитивный | актуален |
| `pestphp/pest` | 5.5.0 | `require-dev` | актуален |
| `phpunit/phpunit` | 13.4.7 | транзитивный | 13.5.6 запрещён: `pest` 5.5.0 конфликтует с версиями выше 13.4.7, `orchestra/testbench-core` 11.8.1 конфликтует с 13.5 и выше |
| `laravel/reverb` | 1.15.0 | `require-dev` | актуален |

Filament, Sanctum, Passport, Fortify, Horizon, Telescope, Scout, Octane, Socialite, Cashier, Rector, Intervention Image и пакеты Spatie из списка (Permission, Media Library, Activity Log) в проекте отсутствуют. Они не добавлялись.

Upgrade Guide не понадобились: ни одна прямая зависимость не сменила версию.

## Объявленные и используемые зависимости

Проверены имена классов и вызовы функций в `app/`, `config/wirechat.php`, `database/migrations/`, `routes/web.php`, `routes/channels.php`, `resources/views/`, `lang/`, `stubs/`.

- Все `Illuminate\*` покрыты `laravel/framework`, `Livewire\*` - `livewire/livewire`, `Laravel\Prompts` - `laravel/prompts`.
- Напрямую используются, но приходят через `require` самого `laravel/framework`: `nesbot/carbon`, `psr/container`, `laravel/serializable-closure`, `symfony/http-foundation`, `symfony/http-kernel`, `symfony/mime`, `symfony/process`, `symfony/var-dumper` (только закомментированные вызовы `dd()`). Отдельно они не объявлены: так принято в пакетах для Laravel, и лишние ограничения версий не нужны.
- `Pusher\*` в `app/Jobs/Support/QueueFailure.php` используется только в `instanceof`. Без `pusher/pusher-php-server` код работает, поэтому пакет не объявлен обязательным.
- Расширения PHP: `ctype`, `filter`, `hash`, `mbstring`, `openssl` требует `laravel/framework`. `zlib` (сжатие при шифровании) необязателен: код проверяет наличие функций.
- Недостающих обязательных зависимостей и неиспользуемых прямых зависимостей не найдено.
- npm: все 9 пакетов из `package.json` используются сборкой или демо-приложением.

## Major-обновления (не выполнялись)

| Пакет | Сейчас | Доступно | Примечание |
| --- | --- | --- | --- |
| `sass-embedded` (npm, прямой) | 1.109.0 | 2.3.0 | нужен только для сборки демо. Перед переходом прочитать список несовместимых изменений и сравнить CSS |
| `@fontsource/figtree` (npm, прямой) | 5.3.1 | 6.0.0 | файлы шрифта копируются в `dist/fonts`. После перехода пересобрать `dist/` и проверить `scripts/build-assets.mjs` и `LocalAssetsTest` |
| `voku/portable-ascii` (Composer, транзитивный) | 2.1.1 | 3.1.4 | держит `laravel/framework` (`^2.0.2`) |
| `iamcal/sql-parser` (Composer, транзитивный) | 0.7 | 0.8 | держит `larastan/larastan` (`^0.7.0`) |

Транзитивные `brianium/paratest` 7.31.0 и `phpunit/phpunit` 13.5.6 - минорные обновления, но сейчас их не пропускают ограничения `pest` и `testbench-core`.

## Что не обновлено и что заметить

- **npm, транзитивные пакеты.** В реестре есть `@napi-rs/wasm-runtime` 1.3.1, `@tybys/wasm-util` 0.10.5 и `tslib` 2.9.1. Они вложены (bundled) в `@tailwindcss/oxide-wasm32-wasi` и отдельно не обновляются: `npm update` с их именами не изменил версии.
- **npm 12 и `npm update`.** `npm update` без аргументов (и пробное создание lock-файла с нуля) завершается ошибкой `EALLOWREMOTE` на `@tailwindcss/oxide-wasm32-wasi`: по умолчанию `allow-remote=none`. Настройка не менялась. `npm ci` из текущего lock-файла работает.
- **Скрипты установки npm.** npm 12 не запускает скрипты `@parcel/watcher` и `fsevents`. Сборка работает без них.
- **Composer-скрипты.** `post-install-cmd` и `post-update-cmd` выполняют `git config core.hooksPath .githooks`, а каталога `.githooks/` в репозитории нет. Из-за этого локальные хуки из `.git/hooks` не запускаются. Скрипт не менялся: это не зависимость, решение за владельцем. Обновление `commonmark` выполнено с `--no-scripts`.

## Проверки после изменений

- Pest: 1528 passed, 2 skipped.
- PHPStan: 0 ошибок.
- Pint: замечаний нет.
- `sh scripts/verify-preview.sh`: «Chat preview verified».
- `composer validate --strict`: файл корректен.
