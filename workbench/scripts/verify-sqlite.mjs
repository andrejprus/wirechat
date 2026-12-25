// Checks the SQLite file that the local demo is configured to use (workbench/demo-env.php).
import { execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { DatabaseSync } from 'node:sqlite';
import { fileURLToPath } from 'node:url';

const env = fileURLToPath(new URL('../demo-env.php', import.meta.url));
const php = process.env.WIRECHAT_PHP ?? `${process.env.HOME}/Library/Application Support/envkit/bin/php86`;
const file = execFileSync(php, ['-r', 'require $argv[1]; echo getenv("DB_DATABASE");', '--', env], { encoding: 'utf8' });

if (!existsSync(file)) throw new Error(`Missing database: ${file}`);

const db = new DatabaseSync(file, { readOnly: true });
const tables = db.prepare("select name from sqlite_master where type = 'table'").all().map((row) => row.name);
for (const table of ['users', 'wirechat_conversations', 'wirechat_participants', 'wirechat_messages']) {
    if (!tables.includes(table)) throw new Error(`Missing table: ${table}`);
}
const users = db.prepare("select count(*) as n from users where email in ('demo@example.test', 'friend@example.test')").get().n;
if (users !== 2) throw new Error('Demo users are not seeded');

console.log(`SQLite connection verified: ${file}`);
