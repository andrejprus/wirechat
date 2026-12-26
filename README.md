# **Wirechat** 🚀  

![Wirechat Preview](wirechat-preview.png)  

**Wirechat** is a powerful Laravel Livewire chat package that brings real-time private & group communication to your application. With embeddable components, it seamlessly integrates into your project, providing a feature-rich chat experience for your users.  

Some of the features include :

- **Private & Group Chats**: Real-time messaging with customizable groups, admins, and permissions.  
- **Smart Deletes**: Delete messages or chats without affecting others.  
- **Media Sharing**: Send files with easy previews and attachment management.  
- **Search & Realtime**: Instant messaging with powerful search capabilities.  
- **Customizable Themes**: Match your brand with configurable colors and dark mode.  
- **Message Replies**: Easily reply to messages and attachments.  


 
## Requirements

- PHP 8.6 or newer
- Laravel 13
- Livewire 4

---

## Database upgrades

For an existing consumer, review pending application migrations and the configured connection, model tables, prefixes and conversation ID type. Publish missing package migrations without overwriting existing files.

~~~sh
php artisan vendor:publish --tag=wirechat-migrations
php artisan migrate:status
php artisan migrate
php artisan migrate:status
~~~

The new `2026_12_26_000002_add_wirechat_group_lookup_indexes` migration adds ordered lookups for active members and pending join requests. Rehearse index builds on large groups and allow for locks. Resolve incompatible names before running the migration. Keep existing published filenames. The package checks index definitions and records ownership on objects it creates. Previously published files keep their own rollback logic.

Review the [upgrade notes](CHANGELOG.md) before reverting. Undoing the reactions migration destroys reaction data. The optional morph conversion is separate and does not enable UUID account IDs in the default participant table. Developers with the verification workspace can find the detailed rollout and recovery procedure at `docs/audit/phase-07/36-deployment-runbook.md`.

---

## Stylesheet

The package ships `resources/css/app.scss` (there is no CSS file). `php artisan wirechat:install` adds it to your stylesheet. It uses only syntax that is also valid CSS, so Tailwind 4 can read it without Sass:

```css
/* resources/css/app.css */
@import 'tailwindcss';
@import '../../vendor/wirechat/wirechat/resources/css/app.scss';
@custom-variant dark (&:where(.dark, .dark *));
```

Tailwind 4 is [not designed to be used with Sass](https://tailwindcss.com/docs/compatibility), and `@tailwindcss/vite` ignores `.scss` files. If your own entry is SCSS:

1. `npm install -D sass-embedded@^1 @tailwindcss/postcss`
2. In `vite.config.js`, replace the `@tailwindcss/vite` plugin with `css: { postcss: { plugins: [tailwindcss()] } }`, importing `tailwindcss` from `@tailwindcss/postcss`. Vite then runs Sass first and Tailwind second.
3. Write the imports so that Sass passes them through to Tailwind:

```scss
@import 'tailwindcss/index.css';
@import url('../../vendor/wirechat/wirechat/resources/css/app.scss');
```

4. Set `'stylesheet' => 'resources/css/app.scss'` in `config/wirechat.php` (and use the same path in `vite.config.js`).

Do not load the package file with `@use`: Sass would inline it and Tailwind would then look for the package's classes in the wrong folders.

## Assets (no CDN)

Wirechat loads nothing from third-party servers. The chat and theme scripts, emoji picker, emoji data and Figtree font are prebuilt files in the package's `dist/` folder, and your application serves them from `public/vendor/wirechat`:

```bash
php artisan vendor:publish --tag=wirechat-assets --force
```

`php artisan wirechat:install` runs this for you. Publish again after updating the package. A standard Laravel `composer.json` already does so: its `post-update-cmd` publishes the `laravel-assets` tag, which includes these files. On a server without internet access, deploy `public/vendor/wirechat` together with your application.

Livewire supplies Alpine.js. Keep `@livewireStyles` and `@wirechatStyles(panel: $panel)` in your layout head and `@livewireScripts` and `@wirechatAssets(panel: $panel)` before the closing body tag. Livewire's shared `@assets` directive loads `wirechat.min.js` once, including when a page has several widgets. The default full-page layout opts into the saved theme with `data-wirechat-appearance` on `<html>`. A custom layout can include `<x-wirechat::appearance-script />` before its stylesheets to apply the saved theme before first paint. Embedded widgets inherit the host theme.

- If you use your own layout and want the font, add `<link href="{{ asset('vendor/wirechat/fonts/figtree.css') }}" rel="stylesheet">`.
- If your application already registers `emoji-picker-element`, Wirechat uses that element. The single chat script contains the picker code, but initializes it only on an enabled panel without a host picker. Emoji data still comes from the published `emoji/data.json`.
- If you published `wirechat-views`, merge the layout, chat, list, drawer, modal, widget, settings and component bindings together. Replace any published inline script bodies with the new partials. Keep `@include('wirechat::livewire.recheck-access')` inside the chat and chat list roots. Publish the matching assets, clear compiled views with `php artisan view:clear` and rebuild your Tailwind entry.
- A published chat footer or conversation list without the new Livewire Islands still receives ordinary component renders. To adopt partial updates, merge the footer with `chat/partials/previews` and the list root with `chats/partials/results`. Keep the preview and result includes inside their respective `always: true` boundaries. Keep the search field, text input and drawers outside them.
- Over plain HTTP (for example `http://192.168.x.x`), the emoji picker needs a web server that sends an `ETag` header for `emoji/data.json`, or it stays empty. nginx and Apache do so by default; `php artisan serve` and `php -S` do not. With HTTPS or on `localhost` it works either way.

### Working on the scripts

The package entry point is [resources/js/wirechat.ts](resources/js/wirechat.ts). Its Alpine components live in [resources/js/wirechat](resources/js/wirechat). Keep data such as upload limits and translations in Blade bindings using `@js`. Keep authorization in Livewire. The application loads `auth.ts` on account pages and `profile.ts` when the editor opens.

Keep method bodies and callbacks in TypeScript. Blade can bind a handler such as `x-on:keydown.enter="openMatch($event)"` to its Alpine component. Run `npm run typecheck` for strict TypeScript checks, including indexed access and optional fields. Run `npm run check:views` to catch inline scripts, HTML event handlers and multi-step Alpine handlers in both view trees.

`npm run build` runs both checks, generates the package assets and then builds the application into `public/build/`. The package build validates its output in memory before replacing each file in `dist/` and `public/vendor/wirechat/` atomically. Pages can keep loading the previous file while its replacement is being built. Keep the committed package assets in sync with their sources.

Vite emits the chat runtime as one minified `dist/wirechat.min.js` without source maps. It contains the theme initializer, Alpine controllers and optional picker. `appearance.js` serves guest pages and custom layouts. `emoji/picker.js` remains available to older published views. The default chat loads only the combined package script. The host still supplies Livewire, optional Echo and its own application entry points. Treat the shipped script as public code. Keep credentials and authorization decisions on the server.

Maintainers update the bundled versions (pinned in `package-lock.json`) like this, then commit `dist/`:

```bash
npm update emoji-picker-element emoji-picker-element-data @fontsource/figtree
npm run build
```

`npm` and `composer` need their registries (or a mirror or cache of them) to install and update. Running the application does not.

---

## Documentation 📚  
Explore the full documentation to get started and unlock Wirechat's potential:  
👉 [**Wirechat Documentation**](https://wirechat.namuio.com)  

---

## Contributing 🔧
Thank you for considering contributing to WireChat! You can find out more on how to get started on the [**Contribution Docs**](https://wirechat.namuio.com/docs/contribution).

### Local development

Never create new Git branches or worktrees. Keep development, reviews and verification in the current branch and worktree.

For a first installation, run these commands from the existing repository root.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed   # local only: alice@, bob@, carol@, dave@, sam@example.test, password "password"
php artisan storage:link
npm ci && npm run build
```

The package (`Wirechat\Wirechat\`) and local Laravel application (`App\`) share `app/`. Composer distributes the package classes and helpers. Orchestra Testbench runs the automated tests with its own application and database.

Package views live in `resources/views/`. The sign-in pages and local settings override live in `app/views/`. Both use `lang/`, where the application owns `<locale>/auth.php` and the JSON catalogs. The `wirechat-translations` tag publishes only the package groups.

The local application offers 26 languages on the account pages and in chat settings. A single native dropdown shows a country flag and each language's own name. The choice applies immediately and is remembered in the session and a cookie. On an account page without JavaScript, choose a language and use the check button. In settings, searching for the translated word for Language and pressing Enter focuses the dropdown. Escape cancels an open picker without closing settings.

The [language list](app/Http/Middleware/SetLocale.php) also determines the default. Without a saved choice, the application matches a configured regional locale such as `pt_BR` to `pt`, then tries the fallback locale and finally English. Only the exact listed codes are accepted as visitor preferences. The [browser checks](docs/SETTINGS.md#verification) cover all 26 selections. The package continues to use the host application's locale.

For chat lists, use `withUnreadCountFor()` for exact totals or `withUnreadExistsFor()` for a dot. Single-conversation unread methods check the current membership and read marker even if the caller loaded a subset of messages or participants. The [database performance guide](docs/audit/phase-06/README.md) includes the measured query budgets, driver checks and opt-in benchmark commands. A [Russian report](docs/audit/phase-06/REPORT.ru.md) covers the results and limitations.

After updating an existing checkout to this layout, run `composer dump-autoload`, `php artisan view:clear` and `npm run build` from the repository root.

The local [profile editor](docs/SETTINGS.md#profile-photos) uses PHP GD with JPEG support and the private `local` disk. Older application checkouts that lack `users.avatar_url` can apply the [single repair migration](docs/SETTINGS.md#application-setup). Name editing also works without GD. The photo editor and the repair belong to the local application.

Serve `public/` with a web server, or run `php artisan serve` after setting `APP_URL=http://127.0.0.1:8000` and `SESSION_SECURE_COOKIE=false` in `.env`. Realtime updates need `BROADCAST_CONNECTION=reverb` with your own `REVERB_APP_*` values in `.env` (before `npm run build`), `php artisan reverb:start` and a web server that proxies `/app/` to it (the Echo client in `resources/js/app.js` connects to port 443). Without that, messages appear after a reload.

Let the web server compress `application/json` (nginx: `gzip_types application/json;`), or the Livewire responses travel uncompressed. See [`docs/livewire/HOSTING.md`](docs/livewire/HOSTING.md), also for the upload limits.

Sign-in, registration and password reset are always on. New users must verify their email before opening chat. Before exposing the application beyond your machine, set `APP_ENV=production` and `APP_DEBUG=false`, use your own Reverb secret and remove any seeded accounts.

Before opening a pull request, run the checks that match your change:

```bash
composer test
php vendor/bin/pest
php vendor/bin/pint --test
php vendor/bin/phpstan analyse
```

Documentation-only changes do not usually require the full test suite, but code changes should include a focused test run and any relevant formatting or static analysis checks.

## Support Me ❤️
I've invested a lot of time and resources in building and maintaining Wirechat, and your support truly makes a difference. If you find Wirechat helpful, please consider showing your appreciation by:

- **Sponsoring on GitHub** – Your sponsorship helps me continue improving and supporting Wirechat.
- **Buying Me a Coffee** – A small donation goes a long way in keeping the project running.
- Sharing Wirechat with your network or contributing code, ideas, or feedback.

Every bit of support fuels future enhancements and ensures Wirechat remains a powerful tool for the community. Thank you for being part of the journey!

[GitHub Sponsors](https://github.com/sponsors/namumakwembo) | [Buy Me a Coffee](https://www.buymeacoffee.com/namuio)

<a href="https://www.buymeacoffee.com/namuio" target="_blank"><img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" alt="Buy Me A Coffee" style="height: 60px !important;width: 217px !important;" ></a>

## Changelog 📜  
Stay updated with the latest changes and improvements:  
👉 [**View the Changelog**](https://github.com/namumakwembo/wirechat/blob/main/CHANGELOG.md)  

---

## Author ✍️  
Wirechat is developed and maintained by [**Namu Makwembo**](https://x.com/namuio).  
