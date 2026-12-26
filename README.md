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

Wirechat loads nothing from third-party servers. The emoji picker, its emoji data and the Figtree font are prebuilt files in the package's `dist/` folder, and your application serves them from `public/vendor/wirechat`:

```bash
php artisan vendor:publish --tag=wirechat-assets --force
```

`php artisan wirechat:install` runs this for you. Publish again after updating the package. A standard Laravel `composer.json` already does so: its `post-update-cmd` publishes the `laravel-assets` tag, which includes these files. On a server without internet access, deploy `public/vendor/wirechat` together with your application.

- If you use your own layout and want the font, add `<link href="{{ asset('vendor/wirechat/fonts/figtree.css') }}" rel="stylesheet">`.
- To bundle the picker with your own Vite instead, `npm install emoji-picker-element` and `import 'emoji-picker-element';` in your JavaScript. Wirechat then does not load its copy. The emoji data still comes from the published `emoji/data.json`.
- Published views (`wirechat-views`) keep their old markup, which still uses the CDNs. Republish them, or port the changes to your copies of `layouts/app.blade.php`, `livewire/chat/chat.blade.php` and `livewire/chat/partials/footer.blade.php`.
- Over plain HTTP (for example `http://192.168.x.x`), the emoji picker needs a web server that sends an `ETag` header for `emoji/data.json`, or it stays empty. nginx and Apache do so by default; `php artisan serve` and `php -S` do not. With HTTPS or on `localhost` it works either way.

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

The local application offers 26 languages on the account pages and in chat settings. A single native dropdown shows a country flag and the language's own name. The choice is applied on selection and remembered in the session and a cookie. Without JavaScript, choose a language and use the check button. The supported names and codes live in [SetLocale](app/Http/Middleware/SetLocale.php). The [language checks](docs/audit/phase-06/languages.json) cover the catalogs and the dropdown in three browser engines. The package continues to use the host application's locale.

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
