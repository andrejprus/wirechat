#!/bin/sh
# Runs Testbench with the settings of the local SQLite demo (workbench/demo-env.php).
# Usage: workbench/scripts/testbench.sh <artisan command> [options]
set -eu

ROOT=$(cd "$(dirname "$0")/../.." && pwd)
PHP=${WIRECHAT_PHP:-"$HOME/Library/Application Support/envkit/bin/php85"}

cd "$ROOT"
[ -f workbench/database/database.sqlite ] || : > workbench/database/database.sqlite
exec "$PHP" -d "auto_prepend_file=$ROOT/workbench/demo-env.php" vendor/bin/testbench "$@"
