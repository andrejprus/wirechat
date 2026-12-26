<?php

// Usage: php F-i18n-audit.php REPO_ROOT  -> JSON report for the package's lang/ directory.
$root = rtrim($argv[1], '/');
$flat = function (array $a, string $p = '') use (&$flat): array {
    $out = [];
    foreach ($a as $k => $v) {
        is_array($v) ? $out += $flat($v, "$p$k.") : $out["$p$k"] = $v;
    }

    return $out;
};
$locales = array_map('basename', glob("$root/lang/*", GLOB_ONLYDIR));
$data = [];
foreach ($locales as $l) {
    foreach (glob("$root/lang/$l/*.php") as $f) {
        foreach ($flat(require $f) as $k => $v) {
            $data[$l][basename($f, '.php').'.'.$k] = $v;
        }
    }
}
$ph = function (string $s): array {
    preg_match_all('/(?<![\w]):([a-zA-Z_]+)/', $s, $m);
    $x = array_unique(array_map('strtolower', $m[1]));
    sort($x);

    return $x;
};
$report = ['locales' => []];
$en = $data['en'];
foreach ($locales as $l) {
    $d = $data[$l];
    $mism = $same = $plural = $empty = [];
    foreach ($d as $k => $v) {
        if (trim((string) $v) === '') {
            $empty[] = $k;
        }
        if (! isset($en[$k]) || $l === 'en') {
            continue;
        }
        if ($ph($en[$k]) !== $ph($v)) {
            $mism[$k] = [$ph($en[$k]), $ph($v)];
        }
        if (substr_count($en[$k], '|') !== substr_count($v, '|')) {
            $plural[] = $k;
        }
        if ($v === $en[$k]) {
            $same[] = $k;
        }
    }
    $report['locales'][$l] = [
        'keys' => count($d),
        'coverage_of_en' => count(array_intersect_key($en, $d)).'/'.count($en),
        'missing' => array_keys(array_diff_key($en, $d)),
        'extra' => array_keys(array_diff_key($d, $en)),
        'placeholder_mismatch' => $mism,
        'plural_segment_mismatch' => $plural,
        'identical_to_en' => $same,
        'empty' => $empty,
    ];
}
// Usage of keys in package code.
$used = $dynamic = [];
foreach (['src', 'resources/views', 'routes'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() !== 'php') {
            continue;
        }
        $rel = substr($f->getPathname(), strlen($root) + 1);
        foreach (file($f->getPathname()) as $n => $line) {
            preg_match_all('/([\'"`])wirechat::([a-z_]+\.[^\'"`]*)\1/', $line, $m);
            foreach ($m[2] as $key) {
                if (! preg_match('/^(chat|chats|errors|new|pages|validation|widgets)\./', $key)) {
                    continue;
                }
                // `wirechat::pages.*` is also a view name; skip the views that exist.
                if (is_file("$root/resources/views/".str_replace('.', '/', $key).'.blade.php')) {
                    continue;
                }
                if (str_contains($key, '$') || str_contains($key, '{') || str_ends_with($key, '.')) {
                    $dynamic[] = "$rel:".($n + 1)." $key";
                } else {
                    $used[$key][] = "$rel:".($n + 1);
                }
            }
        }
    }
}
$isGroup = fn ($k) => (bool) array_filter(array_keys($en), fn ($e) => str_starts_with($e, "$k."));
$report['used_keys'] = count($used);
$report['used_but_undefined_in_en'] = array_filter($used, fn ($v, $k) => ! isset($en[$k]) && ! $isGroup($k), ARRAY_FILTER_USE_BOTH);
$report['dynamic_key_sites'] = $dynamic;
$report['defined_in_en_without_literal_use'] = array_values(array_filter(array_keys($en), function ($k) use ($used) {
    if (isset($used[$k])) {
        return false;
    }
    foreach ($used as $u => $_) {
        if (str_starts_with($k, "$u.")) {
            return false;
        }
    }

    return true;
}));
$prefixes = array_unique(array_map(fn ($d) => preg_replace('/^\S+ |\{.*$/', '', $d), $dynamic));
$report['unused_not_under_a_dynamic_prefix'] = array_values(array_filter($report['defined_in_en_without_literal_use'], function ($k) use ($prefixes) {
    foreach ($prefixes as $p) {
        if ($p !== '' && $p !== 'errors.' && str_starts_with($k, $p)) {
            return false;
        }
    }

    return ! str_starts_with($k, 'errors.');
}));
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
