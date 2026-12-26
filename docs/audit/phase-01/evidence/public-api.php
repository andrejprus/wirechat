<?php

/** Public API inventory generator (agent B). Usage: php api.php <root-with-vendor> <out.json> */
[$_, $root, $out] = $argv;
require $root.'/vendor/autoload.php';
$files = array_values(array_filter(explode("\n", (is_file("$root/files.txt") ? file_get_contents("$root/files.txt") : (string) shell_exec('git -C '.escapeshellarg($root).' ls-files')))));
$text = [];
foreach ($files as $f) {
    if (preg_match('#^(src|tests|routes|config|resources/views)/.*\.(php)$#', $f) || preg_match('#^(README|CHANGELOG|AGENTS)\.md$|^docs/.*\.md$#', $f)) {
        $text[$f] = file_get_contents("$root/$f");
    }
}
$docs = array_filter($text, fn ($k) => str_ends_with($k, '.md'), ARRAY_FILTER_USE_KEY);
$tests = array_filter($text, fn ($k) => str_starts_with($k, 'tests/'), ARRAY_FILTER_USE_KEY);
$has = function (array $set, string $re) {
    foreach ($set as $s) {
        if (preg_match($re, $s)) {
            return true;
        }
    }

return false;
};
$word = fn (string $w) => '/(?<![\w.-])'.preg_quote($w, '/').'(?![\w-])/';
$item = function (string $kind, string $name, string $file, ?string $sig, array $needles, string $sens, string $intent) use ($docs, $tests, $has, $word) {
    $d = $t = false;
    foreach ($needles as $n) {
        $d = $d || $has($docs, $word($n));
        $t = $t || $has($tests, $word($n));
    }

    return ['kind' => $kind, 'name' => $name, 'file' => $file, 'signature' => $sig, 'documented' => $d, 'tested' => $t, 'sensitivity' => $sens, 'intent' => $intent];
};
$sig = function (ReflectionMethod $m) {
    $l = file($m->getFileName());
    $s = '';
    for ($i = $m->getStartLine() - 1; $i < $m->getEndLine(); $i++) {
        $s .= $l[$i];
        if (str_contains($l[$i], '{') || str_contains($l[$i], ';')) {
            break;
        }
    }

    return trim(preg_replace('/\s+/', ' ', explode('{', $s)[0]));
};
$items = [];
$src = array_values(array_filter($files, fn ($f) => str_starts_with($f, 'src/') && str_ends_with($f, '.php')));
foreach ($src as $f) {
    $code = $text[$f];
    if (! preg_match('/^(?:(?:final|abstract|readonly)\s+)*(class|trait|interface|enum)\s+(\w+)/m', $code, $d)) {
        continue;
    }
    $fq = 'Wirechat\\Wirechat\\'.str_replace('/', '\\', substr($f, 4, -4));
    $r = new ReflectionClass($fq);
    [$intent, $sens] = match (true) {
        (bool) preg_match('#^src/(Contracts|Facades)/|^src/(Panel|PanelProvider)\.php|^src/Traits/(InteractsWithWirechat|Chatable)\.php#', $f) => ['intentional', 'high'],
        (bool) preg_match('#^src/(Models|Policies|Events|Enums)/|^src/Services/WirechatService|^src/Support/helpers|^src/Http/Resources#', $f) => ['intentional', 'high'],
        (bool) preg_match('#^src/(Panel/Concerns|Livewire|Jobs|Middleware|Notifications|Exceptions|Settings|Console)/#', $f) => ['incidental-but-reachable', 'medium'],
        default => ['incidental', 'low'],
    };
    if (str_contains($code, '@internal')) {
        [$intent, $sens] = ['internal', 'low'];
    }
    $methods = [];
    foreach ($r->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
        if ($m->getFileName() === $r->getFileName()) {
            $methods[] = ['name' => $m->getName(), 'line' => $m->getStartLine(), 'signature' => $sig($m), 'static' => $m->isStatic(), 'tested' => $has($tests, '/(->|::)'.$m->getName().'\(/'), 'documented' => $has($docs, '/\b'.$m->getName().'\b/')];
        }
    }
    $props = [];
    foreach ($r->getProperties(ReflectionProperty::IS_PUBLIC) as $p) {
        if ($p->class === $fq) {
            $props[] = $p->getName();
        }
    }
    $items[] = $item($d[1], $fq, $f, null, [$r->getShortName()], $sens, $intent) + ['public_methods' => $methods, 'public_properties' => $props];
}
// helpers
foreach (['wirechat', 'wirechatColor'] as $h) {
    $rf = new ReflectionFunction($h);
    $items[] = $item('helper', "$h()", 'src/Support/helpers.php', "function $h(): ".$rf->getReturnType(), ["$h()"], 'medium', 'intentional');
}
// panel methods
$panel = new ReflectionClass('Wirechat\\Wirechat\\Panel');
foreach ($panel->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
    $items[] = $item('panel-method', $m->getName(), str_replace("$root/", '', $m->getFileName()).':'.$m->getStartLine(), $sig($m), [$m->getName()], 'high', 'intentional');
}
// commands
foreach ($src as $f) {
    if (str_starts_with($f, 'src/Console/') && preg_match('/\$signature = \'([^\']+)\'/', $text[$f], $m)) {
        $items[] = $item('command', strtok($m[1], ' '), $f, $m[1], [strtok($m[1], ' ')], 'high', 'intentional');
    }
}
// Livewire components
$sp = $text['src/WirechatServiceProvider.php'];
preg_match_all('/^use ([\w\\\\]+?)(?: as (\w+))?;/m', $sp, $u, PREG_SET_ORDER);
$uses = [];
foreach ($u as $x) {
    $p = explode('\\', $x[1]);
    $uses[($x[2] ?? '') ?: end($p)] = $x[1];
}
preg_match_all("/Livewire::component\('([^']+)',\s*(\w+)::class\)/", $sp, $m, PREG_SET_ORDER);
$seen = [];
foreach ($m as $x) {
    $fq = $uses[$x[2]];
    $r = new ReflectionClass($fq);
    $actions = [];
    foreach ($r->getMethods(ReflectionMethod::IS_PUBLIC) as $mm) {
        if (str_starts_with($mm->getDeclaringClass()->getName(), 'Wirechat\\') && ! $mm->isStatic() && ! preg_match('/^(__|mount|hydrate|dehydrate|boot|render|updat|placeholder|getListeners)/', $mm->getName())) {
            $actions[] = $mm->getName();
        }
    }
    $props = [];
    foreach ($r->getProperties(ReflectionProperty::IS_PUBLIC) as $p) {
        if (str_starts_with($p->class, 'Wirechat\\') && ! $p->isStatic()) {
            $props[] = ['name' => $p->getName(), 'locked' => (bool) $p->getAttributes('Livewire\\Attributes\\Locked')];
        }
    }
    $items[] = $item('component-alias', $x[1], 'src/WirechatServiceProvider.php', $fq, [$x[1]], 'high', isset($seen[$fq]) ? 'compatibility-alias' : 'intentional') + ['class' => $fq, 'public_actions' => $actions, 'public_properties' => $props];
    $seen[$fq] = true;
}
// Livewire + browser events
$ev = [];
foreach ($text as $f => $c) {
    if (str_starts_with($f, 'tests/') || str_ends_with($f, '.md')) {
        continue;
    }
    foreach (['livewire-dispatch' => '/(?:->|\$wire\.|Livewire\.)dispatch(?:To|Self)?\(\s*[\'"]([\w:.-]+)[\'"](?:\s*,\s*[\'"]([\w:.-]+)[\'"])?/', 'alpine-dispatch' => '/\$dispatch\(\s*[\'"]([\w:.-]+)[\'"]/', 'browser-event' => '/new CustomEvent\(\s*[\'"]([\w:.-]+)[\'"]/', 'livewire-listen' => '/(?:#\[On\(|Livewire\.on\(|\$wire\.on\()\s*[\'"]([\w:.{}-]+)[\'"]/', 'window-listen' => '/(?:x-on:|@)([a-z][\w-]*)\.window/'] as $k => $re) {
        preg_match_all($re, $c, $mm, PREG_SET_ORDER);
        foreach ($mm as $x) {
            $name = ($k === 'livewire-dispatch' && str_contains($x[0], 'dispatchTo') && isset($x[2])) ? $x[2] : $x[1];
            $ev[$name]['roles'][$k] = true;
            $ev[$name]['files'][$f] = true;
        }
    }
    if (preg_match_all('/\'([a-z][\w-]*)\'\s*=>\s*\'[$\w]+\',?/', preg_match('/function getListeners\(\).*?\n    \}/s', $c, $g) ? $g[0] : '', $mm)) {
        foreach ($mm[1] as $n) {
            $ev[$n]['roles']['livewire-listen'] = true;
            $ev[$n]['files'][$f] = true;
        }
    }
}
ksort($ev);
foreach ($ev as $n => $e) {
    $items[] = $item('ui-event', $n, implode(', ', array_keys($e['files'])), implode(', ', array_keys($e['roles'])), [$n], isset($e['roles']['livewire-listen']) ? 'high' : 'medium', 'intentional-or-incidental: undeclared');
}
// broadcast events
foreach ($src as $f) {
    if (str_starts_with($f, 'src/Events/')) {
        $fq = 'Wirechat\\Wirechat\\'.str_replace('/', '\\', substr($f, 4, -4));
        $r = new ReflectionClass($fq);
        $items[] = $item('broadcast-event', $fq, $f, 'broadcast name = '.($r->hasMethod('broadcastAs') ? 'broadcastAs()' : 'FQCN').'; '.implode(' ', array_map(fn ($i) => basename(str_replace('\\', '/', $i)), array_filter($r->getInterfaceNames(), fn ($i) => str_contains($i, 'Broadcast')))), [$r->getShortName()], 'high', 'intentional');
    }
}
foreach (['{panelId}.conversation.{conversationId}', '{panelId}.participant.{encodedType}.{id}'] as $ch) {
    $items[] = $item('channel', $ch, 'routes/channels.php', null, [explode('}.', $ch)[1] ? strtok(explode('}.', $ch)[1], '.') : $ch], 'high', 'intentional');
}
// routes
foreach ([['wirechat.attachment', 'GET /wirechat/attachments/{attachment}'], ['wirechat.attachment.image', 'GET /wirechat/attachments/{attachment}/{size}'], ['wirechat.{path}.chats', 'GET /{path}'], ['wirechat.{path}.chat', 'GET /{path}/{conversation}'], ['wirechat.{path}.invite.show', 'GET /{path}/invites/{token}'], ['wirechat.{path}.invite.join', 'POST /{path}/invites/{token}/join']] as [$n, $s]) {
    $items[] = $item('route', $n, 'routes/web.php', $s, [str_replace('wirechat.{path}.', '', $n)], 'high', 'intentional');
}
foreach (['belongsToConversation', 'wirechat.setPanel', 'wirechat.panelAccess'] as $n) {
    $items[] = $item('middleware-alias', $n, 'src/WirechatServiceProvider.php', null, [$n], 'high', 'intentional');
}
$items[] = $item('rate-limiter', 'wirechat-invite', 'src/WirechatServiceProvider.php', null, ['wirechat-invite'], 'medium', 'incidental');
foreach ($files as $f) {
    if (preg_match('#^resources/views/components/(.*)\.blade\.php$#', $f, $m)) {
        $n = 'x-wirechat::'.str_replace('/', '.', $m[1]);
        $used = false;
        $items[] = $item('blade-component', $n, $f, preg_match('/@props\(\[(.*?)\]\)/s', file_get_contents("$root/$f"), $p) ? '@props(['.trim(preg_replace('/\s+/', ' ', $p[1])).'])' : null, [$n], 'medium', 'incidental-but-reachable');
    }
}
foreach (['wirechatAssets', 'wirechatStyles'] as $n) {
    $items[] = $item('blade-directive', "@$n", 'src/WirechatServiceProvider.php', '(Panel|string|null $panel = null)', [$n], 'high', 'intentional');
}
$items[] = $item('view-namespace', 'wirechat::', 'resources/views', count(preg_grep('#^resources/views/.*\.blade\.php$#', $files)).' views, overridable via resources/views/vendor/wirechat', ['wirechat-views'], 'high', 'intentional');
$items[] = $item('translation-namespace', 'wirechat::', 'lang', 'locales: '.implode(',', array_unique(array_map(fn ($f) => explode('/', $f)[1], preg_grep('#^lang/#', $files)))), ['wirechat-translations'], 'high', 'intentional');
// config keys
$cfg = require "$root/config/wirechat.php";
$walk = function (array $a, string $p) use (&$walk, &$items, $item, $text) {
    foreach ($a as $k => $v) {
        $key = "$p.$k";
        if (is_array($v) && ! array_is_list($v)) {
            $walk($v, $key);

            continue;
        }
        $readers = array_keys(array_filter($text, fn ($c, $f) => ! str_starts_with($f, 'tests/') && ! str_ends_with($f, '.md') && $f !== 'config/wirechat.php' && str_contains($c, "'$key'"), ARRAY_FILTER_USE_BOTH));
        $items[] = $item('config-key', $key, 'config/wirechat.php', 'literal readers: '.($readers ? implode(', ', $readers) : 'none'), [$key], 'high', 'intentional');
    }
};
$walk($cfg, 'wirechat');
// keys read but not shipped
$shipped = fn (string $k) => data_get(['wirechat' => $cfg], $k, '__no__') !== '__no__';
$unshipped = [];
foreach ($text as $f => $c) {
    if (preg_match('#^(src|routes|resources)/#', $f) && preg_match_all('/config\(\s*\'(wirechat\.[\w.]+)\'/', $c, $mm)) {
        foreach ($mm[1] as $k) {
            if (! $shipped($k)) {
                $unshipped[$k][$f] = true;
            }
        }
    }
}
foreach ($unshipped as $k => $fs) {
    $items[] = $item('config-key-unshipped', $k, implode(', ', array_keys($fs)), 'read by code, absent from config/wirechat.php', [$k], 'medium', 'legacy-fallback');
}
preg_match_all('/publishes\(\[\s*(.*?)\s*=>.*?\],\s*(\[[^\]]+\]|\'[^\']+\')\)/s', $sp, $pm, PREG_SET_ORDER);
foreach ($pm as $p) {
    foreach (preg_match_all("/'([^']+)'/", $p[2], $tg) ? $tg[1] : [] as $tag) {
        $items[] = $item('publish-tag', $tag, 'src/WirechatServiceProvider.php', trim($p[1]), [$tag], 'high', 'intentional');
    }
}
$sum = [];
foreach ($items as $i) {
    $k = $i['kind'];
    $sum[$k] ??= ['count' => 0, 'documented' => 0, 'tested' => 0];
    $sum[$k]['count']++;
    $sum[$k]['documented'] += $i['documented'];
    $sum[$k]['tested'] += $i['tested'];
}
file_put_contents($out, json_encode(['commit' => 'b7e36f471ae90a238f90cfc2d9514b4a860e9d72', 'generator' => 'docs/audit/phase-01/evidence/public-api.php', 'notes' => ['documented/tested = the name appears in an in-repo markdown file / test file (text evidence, not behaviour coverage)', 'the external documentation site was not checked'], 'summary' => $sum, 'items' => $items], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
echo json_encode($sum, JSON_PRETTY_PRINT), "\n";
foreach ($items as $i) {
    if (in_array($i['kind'], ['config-key', 'config-key-unshipped', 'publish-tag', 'ui-event', 'component-alias'])) {
        echo $i['kind'], ' ', $i['name'], ' | ', $i['kind'] === 'component-alias' ? count($i['public_actions']).' actions '.count($i['public_properties']).' props' : $i['signature'], ' | d', (int) $i['documented'], ' t', (int) $i['tested'], "\n";
    }
}
