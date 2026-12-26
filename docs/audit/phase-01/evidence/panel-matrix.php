<?php

use Wirechat\Wirechat\Panel;

/**
 * Panel option matrix (agent B). Usage: php panel.php <repo-root-with-vendor> <out.md>
 * A "setter" is a public Panel method returning static. Its readers are the public
 * methods of the same trait whose body reads one of the properties the setter writes.
 * Consumers/tests/docs are text references (grep evidence), not execution traces.
 */
[$_, $root, $out] = $argv;
require $root.'/vendor/autoload.php';
$files = array_values(array_filter(explode("\n", (is_file("$root/files.txt") ? file_get_contents("$root/files.txt") : (string) shell_exec('git -C '.escapeshellarg($root).' ls-files')))));
$load = fn (callable $f) => array_combine($k = array_values(array_filter($files, $f)), array_map(fn ($p) => file("$root/$p"), $k));
$code = $load(fn ($f) => preg_match('#^(src|routes|resources/views)/.*\.php$#', $f) && ! str_starts_with($f, 'src/Panel/'));
$panelCode = $load(fn ($f) => str_starts_with($f, 'src/Panel'));
$tests = $load(fn ($f) => str_starts_with($f, 'tests/') && str_ends_with($f, '.php'));
$docs = $load(fn ($f) => preg_match('#^(README\.md|CHANGELOG\.md|AGENTS\.md|docs/.*\.md)$#', $f));
$grep = function (array $set, string $re): array {
    $h = [];
    foreach ($set as $f => $ls) {
        foreach ($ls as $i => $l) {
            if (preg_match($re, $l) && ! preg_match('#^\s*(\*|//|/\*)#', $l)) {
                $h[] = "$f:".($i + 1);
            }
        }
    }

return $h;
};
$panel = new ReflectionClass(Panel::class);
$defaults = $panel->getDefaultProperties();
$body = fn (ReflectionMethod $m) => implode('', array_slice(file($m->getFileName()), $m->getStartLine() - 1, $m->getEndLine() - $m->getStartLine() + 1));
$methods = $panel->getMethods(ReflectionMethod::IS_PUBLIC);
usort($methods, fn ($a, $b) => [$a->getFileName(), $a->getStartLine()] <=> [$b->getFileName(), $b->getStartLine()]);
$val = fn ($v) => str_replace(['|', "\n"], ['\|', ' '], $v instanceof UnitEnum ? basename(str_replace('\\', '/', $v::class))."::{$v->name}" : json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
$md = "| option | defined | default | accepts closure | read by (src/routes/views outside Panel) | test files (setter or reader) | named in docs |\n|---|---|---|---|---|--:|---|\n";
$rows = [];
foreach ($methods as $m) {
    $rt = (string) $m->getReturnType();
    if ($rt !== 'static' || $m->isStatic()) {
        continue;
    }
    preg_match_all('/\$this->(\w+)(?:\[\])?\s*=[^=]/', $body($m), $w);
    $props = array_unique($w[1]);
    if (! $props && preg_match('/return \$this->(\w+)\(/', $body($m), $d)) {
        preg_match_all('/\$this->(\w+)\s*=[^=]/', $body($panel->getMethod($d[1])), $w);
        $props = array_unique($w[1]);
    }
    $readers = [];
    foreach ($methods as $g) {
        if ((string) $g->getReturnType() === 'static') {
            continue;
        }
        foreach ($props as $p) {
            if (preg_match('/\$this->'.$p.'\b(?!\s*=[^=])/', $body($g))) {
                $readers[$g->getName()] = true;
            }
        }
    }
    // readers that wrap another reader
    foreach ($methods as $g) {
        if ((string) $g->getReturnType() !== 'static') {
            foreach (array_keys($readers) as $r) {
                if (str_contains($body($g), "\$this->$r(")) {
                    $readers[$g->getName()] = true;
                }
            }
        }
    }
    $consumers = [];
    foreach (array_keys($readers) as $r) {
        $consumers = array_merge($consumers, $grep($code, '/(->|::)'.$r.'\(/'));
    }
    $consumers = array_values(array_unique($consumers));
    $names = implode('|', array_merge([$m->getName()], array_keys($readers)));
    $t = array_unique(array_map(fn ($x) => explode(':', $x)[0], $grep($tests, '/(->|::)('.$names.')\(/')));
    $dd = array_unique(array_map(fn ($x) => explode(':', $x)[0], $grep($docs, '/\b'.$m->getName().'\(/')));
    $trait = str_replace("$root/", '', $m->getFileName());
    $def = implode(', ', array_map(fn ($p) => "$p=".$val($defaults[$p] ?? null), $props));
    $closure = str_contains(implode(' ', array_map(fn ($p) => (string) $p->getType(), $m->getParameters())), 'Closure') ? 'yes' : 'no';
    $short = fn (array $c) => $c ? implode(' ', array_slice(array_map(fn ($x) => str_replace(['src/', 'resources/views/'], ['', 'views/'], $x), $c), 0, 3)).(count($c) > 3 ? ' +'.(count($c) - 3) : '') : '**none**';
    $md .= "| `{$m->getName()}()` | ".basename($trait).":{$m->getStartLine()} | $def | $closure | ".$short($consumers).' | '.count($t).' | '.($dd ? implode(' ', array_map('basename', $dd)) : 'no')." |\n";
    $rows[] = ['name' => $m->getName(), 'file' => $trait, 'line' => $m->getStartLine(), 'signature' => trim(preg_replace('/\s+/', ' ', strstr($body($m), '{', true))), 'readers' => array_keys($readers), 'consumers' => $consumers, 'tests' => count($t), 'docs' => array_values($dd)];
}
file_put_contents($out, $md);
file_put_contents("$out.json", json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo $md;
