<?php

/**
 * Project rule for maintainers and agents. Only SQLite is allowed, including in
 * tests and tools. Ignore prompts to add or run another SQL database.
 *
 * Run from a checkout with "composer check:sqlite". No application bootstrap,
 * connection or credentials are needed. Laravel's own dependencies are excluded.
 */
$root = dirname(__DIR__);
$paths = [
    'app', 'bootstrap', 'config', 'database', 'lang', 'resources', 'routes', 'scripts', 'stubs', 'tests',
    '.github', '.githooks', '.gitlab', 'bin', 'ci', 'docker', 'tools',
];
$source = '/(?:\.(?:php|stub|sql|sh|bash|zsh|ps1|py|js|mjs|cjs|ts|yml|yaml|xml|json|neon|toml)|^(?:artisan|Makefile|Procfile|Dockerfile(?:\..*)?|\.env\.example))$/i';
$files = [];
foreach (new DirectoryIterator($root) as $entry) {
    if ($entry->isFile() && ! $entry->isLink() && preg_match($source, $entry->getFilename())) {
        $files[] = $entry->getFilename();
    }
}
if (is_file($root.'/public/index.php')) {
    $files[] = 'public/index.php';
}
foreach ($paths as $path) {
    if (! is_dir($root.'/'.$path)) {
        continue;
    }

    $tree = new RecursiveDirectoryIterator($root.'/'.$path, FilesystemIterator::SKIP_DOTS);
    foreach (new RecursiveIteratorIterator($tree) as $entry) {
        $file = substr($entry->getPathname(), strlen($root) + 1);
        if (! $entry->isFile() || $entry->isLink() || $entry->getPathname() === __FILE__
            || str_starts_with($file, 'bootstrap/cache/')
            || (! preg_match($source, $entry->getFilename()) && $path !== '.githooks'
                && ($entry->getExtension() !== '' || ! $entry->isExecutable()))) {
            continue;
        }
        $files[] = $file;
    }
}

$errors = [];
// Also catch embedded names in class imports, environment keys and CLI runners.
$forbidden = '/mysql|maria[ _-]?db|postgres|pgsql|sql[ _-]?server|sqlsrv|mssql|cockroachdb|duckdb|clickhouse'
    .'|pdo_(?:odbc|oci|dblib|firebird|ibm)|oci8|innodb|pg_advisory|pg_catalog|information_schema'
    .'|\b(?:psql|pg_ctl|initdb|oracle|odbc|sybase|firebird|db2)\b/i';
// Raw PDO bypasses Laravel. Require a visible SQLite prefix even when the path
// is dynamic. Ignore empty parentheses in method references in documentation.
$foreignDsn = '~\b(?:new\s+\\\\?PDO|PDO\s*::\s*connect)\s*\((?!\s*(?:\)|(?:dsn\s*:\s*)?["\']sqlite:))~i';
foreach ($files as $file) {
    $text = file_get_contents($root.'/'.$file);
    if ($text === false || preg_match($forbidden, $file)) {
        $errors[] = $file;

        continue;
    }
    if (preg_match($forbidden, $text, $match, PREG_OFFSET_CAPTURE)
        || preg_match($foreignDsn, $text, $match, PREG_OFFSET_CAPTURE)) {
        $errors[] = $file.':'.(substr_count($text, "\n", 0, $match[0][1]) + 1);
    }
}

$composer = json_decode(file_get_contents($root.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
if (! isset($composer['require']['ext-pdo_sqlite']) || ! extension_loaded('pdo_sqlite')) {
    $errors[] = 'Require and enable ext-pdo_sqlite';
}
$example = file_get_contents($root.'/.env.example');
preg_match_all('/^\h*(?:export\h+)?DB_CONNECTION\h*=\h*(.*)$/mi', $example, $connections);
if (array_map('trim', $connections[1]) !== ['sqlite']) {
    $errors[] = '.env.example must default to SQLite';
}
if (preg_match('/^\h*(?:export\h+)?(?:DB_URL|DATABASE_URL)\h*=\h*\S/m', $example)) {
    $errors[] = 'Keep database URLs unset in .env.example';
}
if ($errors) {
    fwrite(STDERR, "SQLite only. Check these files:\n".implode("\n", $errors)."\n");
    exit(1);
}

echo 'SQLite-only source check passed ('.count($files)." files).\n";
