// Checks the SQLite file that the application is configured to use (see .env).
import { execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { DatabaseSync } from 'node:sqlite';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('..', import.meta.url));
const php = process.env.WIRECHAT_PHP ?? `${process.env.HOME}/Library/Application Support/envkit/bin/php86`;
const boot = `require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
echo config('database.connections.sqlite.database');`;
const file = execFileSync(php, ['-r', boot], { cwd: root, encoding: 'utf8' });

if (!existsSync(file)) throw new Error(`Missing database: ${file}`);

const db = new DatabaseSync(file, { readOnly: true });
const tables = db.prepare("select name from sqlite_master where type = 'table'").all().map((row) => row.name);
for (const table of ['users', 'wirechat_conversations', 'wirechat_participants', 'wirechat_messages']) {
    if (!tables.includes(table)) throw new Error(`Missing table: ${table}`);
}
if (db.prepare('select count(*) as n from users').get().n < 2) throw new Error('No users: run php artisan migrate --seed');

console.log(`SQLite connection verified: ${file}`);
