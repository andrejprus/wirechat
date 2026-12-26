#!/bin/sh
# Prepare a THROWAWAY copy of the repository for H-browser.mjs. Usage, from the copy root (baseline SHA, with vendor/ and
# node_modules/): sh <path>/H-setup.sh <path to a playwright-core package directory>
# Changes only the copy: .env, database/audit.sqlite, Reverb port in resources/js/app.js, allowed origin, built assets.
set -eu
here=$(cd "$(dirname "$0")" && pwd)
[ ! -e .env ] || { echo ".env exists: not a fresh copy" >&2; exit 1; }
sed -e 's|^APP_DEBUG=.*|APP_DEBUG=false|' -e 's|^APP_URL=.*|APP_URL=http://127.0.0.1:8857|' \
    -e 's|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=false|' -e 's|^MAIL_MAILER=.*|MAIL_MAILER=array|' \
    -e 's|^LOG_LEVEL=.*|LOG_LEVEL=error|' -e 's|^REVERB_PORT=.*|REVERB_PORT=8858|' \
    -e 's|^REVERB_SERVER_PORT=.*|REVERB_SERVER_PORT=8858|' .env.example > .env
echo "DB_DATABASE=$PWD/database/audit.sqlite" >> .env
sed -i '' -e 's|wsPort: 443|wsPort: 8858|' -e 's|wssPort: 443|wssPort: 8858|' -e 's|forceTLS: true|forceTLS: false|' resources/js/app.js
sed -i '' "s|\['wirechat.test'\]|['wirechat.test', '127.0.0.1']|" app/Providers/DemoServiceProvider.php
touch database/audit.sqlite
php artisan key:generate --force
php artisan migrate:fresh --seed --force
cp "$here/H-seed.php" "$here/H-send.php" "$here/H-browser.mjs" .
php H-seed.php
cp database/audit.sqlite database/audit.pristine.sqlite
npm run build
mkdir -p node_modules && [ -e node_modules/playwright-core ] || cp -Rc "$1" node_modules/playwright-core
echo "Start:  php artisan reverb:start --host=127.0.0.1 --port=8858"
echo "Start:  PHP_CLI_SERVER_WORKERS=4 php artisan serve --no-reload --port=8857"
echo "Run:    node H-browser.mjs 5 results.jsonl"
