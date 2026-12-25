# Project task register

## Request history

- Initial request: install https://github.com/wirechat/wirechat?ref=BestOfLaravel.com here and use SQLite.
- Follow-up: provide a URL where the result can be viewed.

## Acceptance criteria

- [x] Check out the WireChat repository in this project directory.
- [x] Configure the local Laravel workbench to use SQLite and verify the actual connection.
- [x] Start the local preview and provide its working URL.
- [x] Record verified setup steps and any remaining work in the project guide.

## Status

Done. The demo runs at https://wirechat.test on a SQLite file.

## How it is served

- EnvKit site `wirechat` (type detected, web root `public/`, PHP 8.5.12 for this site only; PHP 8.6 prints deprecation notices from vendor code).
- `public/index.php` boots the Testbench workbench under nginx/PHP-FPM. No `testbench serve` process or port: EnvKit does not allow managed processes on proxy sites.
- `workbench/demo-env.php` holds the demo settings. The tests do not load it.
- Database: `workbench/database/database.sqlite` (git-ignored). Uploads: `workbench/storage/app/public`.
- Opening the site signs in as `demo@example.test`. Demo Friend: https://wirechat.test/_workbench/login/friend@example.test (both passwords are `password`; no login form).

## Setup from a fresh clone

    composer install
    (cd workbench && npm install && npm run build)
    mkdir -p workbench/storage/app/public
    ln -s ../workbench/storage/app/public public/storage
    workbench/scripts/testbench.sh migrate:fresh --force   # erases the demo data; seeds both users
    workbench/scripts/testbench.sh view:clear

In EnvKit: add the project folder as site `wirechat` and set its PHP version to 8.5.12.

- Rebuild the CSS (`npm run build` in `workbench/`) after changing Blade views.
- Run `workbench/scripts/testbench.sh view:clear` after changing a panel provider.

## Verified on 2026-12-25

- Chrome: styled chat UI, no console errors; a message to Demo Friend survived a reload and a PHP-FPM 8.5.12 restart, and is in the SQLite file.
- Page load requests (assets, Livewire, fonts, emoji picker scripts) all returned 200.
- Not tried: attachment upload, group chats, picking an emoji.
- `vendor/bin/pest` (PHP 8.5.12): 1101 passed, 2 skipped, the same as a clean checkout.

## Remaining

- No live updates: no broadcaster (Reverb) is set up, so reload to see new messages. The console shows the warning "Laravel Echo cannot be found".
- Sign-in is automatic, so do not share the site publicly or on the LAN.
