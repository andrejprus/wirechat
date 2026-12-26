<?php

use Wirechat\Wirechat\Panel;

// Usage: php F-docs-check.php REPO_ROOT_WITH_VENDOR  -> claims in AGENTS.md / README / docs checked against the code.
$root = rtrim($argv[1], '/');
chdir($root);
require "$root/vendor/autoload.php";
$agents = file_get_contents('AGENTS.md');
preg_match('/Important panel options currently include:(.*?)When changing panel behavior/s', $agents, $m);
preg_match_all('/- `(\w+)\(/', $m[1], $methods);
$panel = new ReflectionClass(Panel::class);
$public = array_map(fn ($x) => $x->getName(), $panel->getMethods(ReflectionMethod::IS_PUBLIC));
echo 'AGENTS panel methods listed: ', count($methods[1]), '; missing on Panel: ', json_encode(array_values(array_diff($methods[1], $public))), "\n";
$fluent = array_values(array_filter($panel->getMethods(ReflectionMethod::IS_PUBLIC), fn ($x) => (string) $x->getReturnType() === 'static'));
$undoc = array_values(array_diff(array_map(fn ($x) => $x->getName(), $fluent), $methods[1]));
echo 'Fluent (: static) Panel methods: ', count($fluent), '; not listed in AGENTS.md (', count($undoc), '): ', implode(', ', $undoc), "\n";
$config = require 'config/wirechat.php';
echo 'config/wirechat.php top-level keys: ', implode(', ', array_keys($config)), "\n";
$md = array_merge(['README.md', 'AGENTS.md', 'CHANGELOG.md', 'TASKS.md', 'GATES.md'], glob('docs/*.md'), glob('docs/livewire/*.md'));
$paths = $links = [];
foreach ($md as $file) {
    $text = file_get_contents($file);
    preg_match_all('/\]\((?!https?:|mailto:|#)([^)#\s]+)(#[^)\s]*)?\)/', $text, $l);
    foreach ($l[1] as $target) {
        if (! file_exists(dirname($file).'/'.$target)) {
            $links[] = "$file -> $target";
        }
    }
    if (in_array($file, ['AGENTS.md', 'README.md', 'docs/COMPONENTS.md', 'docs/DESIGN_SYSTEM.md', 'docs/livewire/HOSTING.md'], true)) {
        preg_match_all('#`((?:src|tests|app|resources|routes|config|database|docs|lang|dist|stubs|scripts|bootstrap)/[^`\s]*)`#', $text, $p);
        foreach (array_unique($p[1]) as $path) {
            if (! (str_contains($path, '*') ? glob(rtrim($path, '/')) : file_exists($path))) {
                $paths[] = "$file -> $path";
            }
        }
    }
}
echo 'Broken relative links in ', count($md), ' files: ', json_encode($links, JSON_UNESCAPED_SLASHES), "\n";
echo 'Backticked repo paths that do not exist: ', json_encode($paths, JSON_UNESCAPED_SLASHES), "\n";
$provider = file_get_contents('src/WirechatServiceProvider.php');
preg_match_all('/Livewire::component\(\s*[\'"]([\w.-]+)/', $provider, $c);
preg_match_all('/- `(wirechat[\w.\-*]*)`/', $agents, $a);
echo 'Livewire aliases registered: ', implode(', ', $c[1]), "\nAGENTS aliases: ", implode(', ', $a[1]), "\n";
