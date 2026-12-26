<?php

/**
 * Phase 01 inventory generator (agent B).
 * Usage: php inventory.php <repo-root-with-vendor> <out-dir>
 * Counts come from the files listed in <repo>/files.txt (git ls-files) and PHP's tokenizer + reflection.
 * "tests" = number of test files that mention the class/view/alias by name (reference evidence, NOT line coverage).
 */
[$_, $root, $out] = $argv;
require $root.'/vendor/autoload.php';
$files = array_values(array_filter(explode("\n", is_file($root.'/files.txt') ? file_get_contents($root.'/files.txt') : (string) shell_exec('git -C '.escapeshellarg($root).' ls-files'))));

function category(string $f): string
{
    return match (true) {
        str_starts_with($f, 'tests/JavaScript/') || (str_starts_with($f, 'tests/') && preg_match('/\.(m?js|ts)$/', $f)) => 'js-test',
        str_starts_with($f, 'tests/') && str_ends_with($f, '.php') => 'test',
        str_starts_with($f, 'tests/') => 'test-fixture',
        str_starts_with($f, 'dist/') => 'dist-asset',
        str_starts_with($f, 'database/migrations/') || str_starts_with($f, 'database/demo-migrations/') => 'migration',
        str_starts_with($f, 'database/') => 'factory-seeder',
        str_starts_with($f, 'lang/') || str_starts_with($f, 'resources/demo/lang/') => 'translation',
        str_starts_with($f, 'stubs/') => 'stub',
        str_ends_with($f, '.blade.php') => 'blade',
        str_starts_with($f, 'src/Livewire/') => 'livewire',
        str_starts_with($f, 'src/') && str_ends_with($f, '.php') => 'php',
        str_starts_with($f, 'app/') => 'demo-php',
        str_starts_with($f, 'config/') => 'config',
        str_starts_with($f, 'routes/') => 'routes',
        str_starts_with($f, 'bootstrap/') => 'demo-php',
        (bool) preg_match('/\.s?css$/', $f) => 'css',
        (bool) preg_match('/\.(m?js|ts)$/', $f) => 'js',
        str_ends_with($f, '.md') => 'markdown',
        str_ends_with($f, '.php') => 'php-other',
        default => 'other',
    };
}

function lineStats(string $path, string $file): array
{
    $src = file_get_contents($path);
    if (str_contains(substr($src, 0, 8000), "\0")) {
        return ['total' => null, 'comment' => null, 'blank' => null, 'binary' => true];
    }
    $lines = preg_split('/\R/', rtrim($src, "\n"));
    $total = $src === '' ? 0 : count($lines);
    $blank = count(array_filter($lines, fn ($l) => trim($l) === ''));
    $comment = 0;
    if (str_ends_with($file, '.php') && ! str_ends_with($file, '.blade.php')) {
        $commentLines = [];
        $codeLines = [];
        $line = 1;
        foreach (PhpToken::tokenize($src) as $t) {
            $n = substr_count($t->text, "\n");
            if ($t->is([T_COMMENT, T_DOC_COMMENT])) {
                for ($i = 0; $i <= substr_count(rtrim($t->text, "\n"), "\n"); $i++) {
                    $commentLines[$t->line + $i] = true;
                }
            } elseif (! $t->is([T_WHITESPACE])) {
                for ($i = 0; $i <= $n; $i++) {
                    $codeLines[$t->line + $i] = true;
                }
            }
        }
        $comment = count(array_diff_key($commentLines, $codeLines));
    } else {
        // block/line comments that occupy whole lines
        $in = null;
        foreach ($lines as $l) {
            $t = trim($l);
            if ($in) {
                if ($t !== '') {
                    $comment++;
                } if (str_contains($t, $in)) {
                    $in = null;
                }

continue;
            }
            foreach (['{{--' => '--}}', '<!--' => '-->', '/*' => '*/'] as $o => $c) {
                if (str_starts_with($t, $o)) {
                    $comment++;
                    if (! str_contains($t, $c)) {
                        $in = $c;
                    }

continue 2;
                }
            }
            if (str_starts_with($t, '//')) {
                $comment++;
            }
        }
    }

    return ['total' => $total, 'comment' => $comment, 'blank' => $blank, 'binary' => false];
}

$testSources = [];
foreach ($files as $f) {
    if (preg_match('#^tests/.*\.(php|js|mjs)$#', $f)) {
        $testSources[$f] = file_get_contents("$root/$f");
    }
}

$mentions = function (array $needles) use ($testSources): array {
    $hit = [];
    foreach ($testSources as $tf => $src) {
        foreach ($needles as $n) {
            if (preg_match($n, $src)) {
                $hit[] = $tf;
                break;
            }
        }
    }

    return $hit;
};

$aliases = [];
preg_match_all("/Livewire::component\('([^']+)',\s*(\w+)::class\)/", file_get_contents("$root/src/WirechatServiceProvider.php"), $m, PREG_SET_ORDER);
preg_match_all('/^use ([\w\\\\]+?)(?: as (\w+))?;/m', file_get_contents("$root/src/WirechatServiceProvider.php"), $u, PREG_SET_ORDER);
$uses = [];
foreach ($u as $x) {
    $parts = explode('\\', $x[1]);
    $uses[($x[2] ?? '') ?: end($parts)] = $x[1];
}
foreach ($m as $x) {
    $aliases[$uses[$x[2]]][] = $x[1];
}

$rows = [];
foreach ($files as $f) {
    if (! is_file("$root/$f")) {
        continue;
    }
    $row = ['path' => $f, 'category' => category($f), 'bytes' => filesize("$root/$f")] + lineStats("$root/$f", $f);
    if (str_starts_with($f, 'src/') && str_ends_with($f, '.php') && preg_match('/^(?:(?:final|abstract|readonly)\s+)*(class|trait|interface|enum)\s+(\w+)/m', file_get_contents("$root/$f"), $d)) {
        $fqcn = 'Wirechat\\Wirechat\\'.str_replace('/', '\\', substr($f, 4, -4));
        $r = new ReflectionClass($fqcn);
        $own = array_filter($r->getMethods(), fn ($mm) => $mm->getFileName() === $r->getFileName());
        $src = file_get_contents("$root/$f");
        preg_match_all('/^use ([\w\\\\]+)(?:\s+as\s+\w+)?;/m', $src, $imports);
        $row['class'] = $fqcn;
        $row['kind'] = $d[1];
        $row['methods'] = [
            'public' => count(array_filter($own, fn ($mm) => $mm->isPublic())),
            'protected' => count(array_filter($own, fn ($mm) => $mm->isProtected())),
            'private' => count(array_filter($own, fn ($mm) => $mm->isPrivate())),
        ];
        $row['longest_methods'] = [];
        foreach ($own as $mm) {
            $row['longest_methods'][$mm->getName().':'.$mm->getStartLine().'-'.$mm->getEndLine()] = $mm->getEndLine() - $mm->getStartLine() + 1;
        }
        arsort($row['longest_methods']);
        $row['longest_methods'] = array_slice($row['longest_methods'], 0, 5, true);
        $row['imports'] = count($imports[1]);
        $row['package_imports'] = count(array_filter($imports[1], fn ($i) => str_starts_with($i, 'Wirechat\\')));
        $row['traits'] = array_values($r->getTraitNames());
        $short = $r->getShortName();
        $needles = ['/'.preg_quote($fqcn, '/').'\b(?!\\\\)/'];
        foreach ($aliases[$fqcn] ?? [] as $a) {
            $needles[] = '/[\'"]'.preg_quote($a, '/').'[\'"]/';
        }
        // short-name reference only when the short name is unique in src/
        if (count(glob_short($files, $short)) === 1) {
            $needles[] = '/\b'.$short.'(::|;|\()/';
        }
        foreach (['WirechatService' => 'Wirechat', 'ColorService' => 'WirechatColor', 'WirechatEncryption' => 'WirechatEncryption'] as $svc => $facade) {
            if ($short === $svc) {
                $needles[] = '/\\b'.$facade.'::/';
            }
        }
        $basis = 'name';
        if ($d[1] === 'trait') {
            $names = array_map(fn ($mm) => $mm->getName(), array_filter($own, fn ($mm) => $mm->isPublic()));
            if ($names) {
                $needles[] = '/(->|::)('.implode('|', $names).')\\(/';
                $basis = 'name-or-public-method-call';
            }
        }
        $row['tests'] = count($mentions($needles));
        $row['tests_basis'] = $basis;
    } elseif (str_starts_with($f, 'resources/views/')) {
        $name = str_replace('/', '.', substr($f, 16, -10));
        $needles = ['/wirechat::'.preg_quote($name, '/').'\b(?!\.)/'];
        if (str_starts_with($name, 'components.')) {
            $needles[] = '/x-wirechat::'.preg_quote(substr($name, 11), '/').'\b(?!\.)/';
        }
        $row['view'] = 'wirechat::'.$name;
        $row['tests'] = count($mentions($needles));
    }
    $rows[] = $row;
}
function glob_short(array $files, string $short): array
{
    return array_filter($files, fn ($f) => str_starts_with($f, 'src/') && basename($f) === "$short.php");
}

$byCat = [];
$byDir = [];
foreach ($rows as $r) {
    foreach ([[&$byCat, $r['category']], [&$byDir, implode('/', array_slice(explode('/', dirname($r['path'])), 0, 2))]] as $pair) {
        $acc = &$pair[0];
        $k = $pair[1];
        $acc[$k] ??= ['files' => 0, 'lines' => 0, 'comment' => 0, 'blank' => 0, 'binary_files' => 0];
        $acc[$k]['files']++;
        if ($r['binary']) {
            $acc[$k]['binary_files']++;
        } else {
            foreach (['total' => 'lines', 'comment' => 'comment', 'blank' => 'blank'] as $a => $b) {
                $acc[$k][$b] += $r[$a];
            }
        }
        unset($acc);
    }
}
ksort($byCat);
ksort($byDir);
@mkdir($out, 0777, true);
file_put_contents("$out/files.json", json_encode([
    'commit' => 'b7e36f471ae90a238f90cfc2d9514b4a860e9d72',
    'generator' => 'docs/audit/phase-01/evidence/inventory.php',
    'notes' => ['tests = count of test files mentioning the symbol; reference evidence only', 'line coverage: not measured'],
    'tracked_files' => count($files),
    'by_category' => $byCat,
    'by_directory' => $byDir,
    'files' => $rows,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

// Markdown tables
$md = "| category | files | lines | comment | blank | binary |\n|---|--:|--:|--:|--:|--:|\n";
foreach ($byCat as $k => $v) {
    $md .= "| $k | {$v['files']} | {$v['lines']} | {$v['comment']} | {$v['blank']} | {$v['binary_files']} |\n";
}
$md .= "\n### Directories\n\n| directory | files | lines |\n|---|--:|--:|\n";
foreach ($byDir as $k => $v) {
    $md .= "| $k | {$v['files']} | {$v['lines']} |\n";
}
foreach (['php' => 'PHP (src, non-Livewire)', 'livewire' => 'Livewire', 'blade' => 'Blade', 'js' => 'JS', 'css' => 'CSS/SCSS', 'test' => 'Tests (PHP)'] as $cat => $label) {
    $set = array_values(array_filter($rows, fn ($r) => $r['category'] === $cat && ! $r['binary']));
    usort($set, fn ($a, $b) => $b['total'] <=> $a['total']);
    $set = array_slice($set, 0, 30);
    $php = in_array($cat, ['php', 'livewire']);
    $md .= "\n### Top ".count($set)." $label\n\n".($php
        ? "| lines | comment | file | class | pub/pro/pri | imports (pkg) | test files |\n|--:|--:|---|---|---|---|--:|\n"
        : ($cat === 'blade' ? "| lines | file | test files naming the view |\n|--:|---|--:|\n" : "| lines | comment | file |\n|--:|--:|---|\n"));
    foreach ($set as $r) {
        if ($php) {
            $md .= "| {$r['total']} | {$r['comment']} | {$r['path']} | ".(isset($r['class']) ? basename(str_replace('\\', '/', $r['class']))." ({$r['kind']})" : '-').' | '.(isset($r['methods']) ? implode('/', $r['methods']) : '-').' | '.(isset($r['imports']) ? "{$r['imports']} ({$r['package_imports']})" : '-').' | '.($r['tests'] ?? '-')." |\n";
        } elseif ($cat === 'blade') {
            $md .= "| {$r['total']} | {$r['path']} | ".($r['tests'] ?? '-')." |\n";
        } else {
            $md .= "| {$r['total']} | {$r['comment']} | {$r['path']} |\n";
        }
    }
}
$untested = array_values(array_filter($rows, fn ($r) => in_array($r['category'], ['php', 'livewire']) && isset($r['tests']) && $r['tests'] === 0));
$md .= "\n### src classes named by no test file (".count($untested).")\n\n".implode("\n", array_map(fn ($r) => "- {$r['path']}", $untested))."\n";
file_put_contents("$out/inventory-tables.md", $md);
echo $md;
