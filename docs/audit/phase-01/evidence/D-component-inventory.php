<?php

/*
 * Phase 01 audit (agent D): writes inventories/components.json from reflection.
 * Run from the repository root:
 *   AUDIT_OUT=/abs/path/components.json php vendor/bin/pest tests/Feature/AuditInventoryTest.php
 */

use Illuminate\Support\Facades\File;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

test('writes the component inventory', function () {
    $root = getcwd();
    $provider = file_get_contents($root.'/src/WirechatServiceProvider.php');
    preg_match_all("/Livewire::component\('([^']+)',\s*([A-Za-z]+)::class\)/", $provider, $m, PREG_SET_ORDER);
    preg_match_all('/^use ([^;]+?)(?: as (\w+))?;/m', $provider, $u, PREG_SET_ORDER);
    $imports = [];
    foreach ($u as $x) {
        $imports[$x[2] ?? class_basename($x[1])] = $x[1];
    }
    $aliases = [];
    foreach ($m as [, $alias, $short]) {
        $aliases[$imports[$short] ?? $short][] = $alias;
    }

    $attrs = fn ($r) => array_map(fn ($a) => ['name' => class_basename($a->getName()), 'args' => array_values($a->getArguments())], $r->getAttributes());
    $rel = fn ($f) => str_replace($root.'/', '', $f);
    $tests = collect(File::allFiles($root.'/tests'))->filter(fn ($f) => str_ends_with($f->getFilename(), 'Test.php') && ! str_starts_with($f->getFilename(), 'Audit'));
    $allPhp = collect(File::allFiles($root.'/src'))->merge(File::allFiles($root.'/resources/views'));

    $out = [];
    foreach (File::allFiles($root.'/src/Livewire') as $file) {
        $class = 'Wirechat\\Wirechat\\Livewire\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        if (! class_exists($class) || ! is_subclass_of($class, Component::class)) {
            continue;
        }
        $r = new ReflectionClass($class);
        $own = fn (string $declaring) => str_starts_with($declaring, 'Wirechat\\');
        $props = [];
        foreach ($r->getProperties() as $p) {
            if ($p->isStatic() || ! $own($p->getDeclaringClass()->getName())) {
                continue;
            }
            $props[] = [
                'name' => $p->getName(),
                'visibility' => $p->isPublic() ? 'public' : ($p->isProtected() ? 'protected' : 'private'),
                'type' => (string) $p->getType() ?: null,
                'locked' => $p->getAttributes(Locked::class) !== [],
                'attributes' => $attrs($p),
            ];
        }
        $methods = [];
        foreach ($r->getMethods() as $fn) {
            if (! $own($fn->getDeclaringClass()->getName()) || ! str_starts_with((string) $fn->getFileName(), $root.'/src')) {
                continue;
            }
            $src = implode('', array_slice(file($fn->getFileName()), $fn->getStartLine() - 1, $fn->getEndLine() - $fn->getStartLine() + 1));
            preg_match_all('/->dispatch\(\s*[\'"]([^\'"]+)[\'"]/', $src, $d);
            preg_match_all('/abort(?:_if|_unless)?\(|Access::\w+\(|->authorize\(|->can\w+\(/', $src, $az);
            $methods[] = [
                'name' => $fn->getName(),
                'visibility' => $fn->isPublic() ? 'public' : ($fn->isProtected() ? 'protected' : 'private'),
                'at' => $rel($fn->getFileName()).':'.$fn->getStartLine(),
                'attributes' => $attrs($fn),
                'dispatches' => array_values(array_unique($d[1])),
                'validates' => str_contains($src, '->validate(') || str_contains($src, '->validateOnly('),
                'authorizationCalls' => array_values(array_unique($az[0])),
            ];
        }
        $named = fn (string $re) => array_values(array_filter(array_column($methods, 'name'), fn ($n) => preg_match($re, $n)));
        $source = file_get_contents($r->getFileName());
        preg_match_all("/view\('wirechat::([a-z0-9_.\-]+)'/i", $source, $v);
        $views = array_map(fn ($n) => 'resources/views/'.str_replace('.', '/', $n).'.blade.php', array_unique($v[1]));
        $children = [];
        foreach ($views as $view) {
            if (! is_file($root.'/'.$view)) {
                continue;
            }
            $queue = [$view];
            while ($queue !== []) {
                $current = array_shift($queue);
                $blade = file_get_contents($root.'/'.$current);
                preg_match_all('/<livewire:([a-z0-9.\-]+)|@livewire\(\s*[\'"]([a-z0-9.\-]+)/', $blade, $c);
                array_push($children, ...array_filter(array_merge($c[1], $c[2])));
                preg_match_all("/@include(?:When|If)?\(\s*(?:[^,'\"]+,\s*)?'wirechat::([a-z0-9_.\-]+)'/", $blade, $inc);
                foreach ($inc[1] as $n) {
                    $next = 'resources/views/'.str_replace('.', '/', $n).'.blade.php';
                    if (is_file($root.'/'.$next)) {
                        $queue[] = $next;
                    }
                }
            }
        }
        $mine = $aliases[$class] ?? [];
        $openedBy = $allPhp->filter(function ($f) use ($mine) {
            $c = $f->getContents();
            foreach ($mine as $a) {
                if ($f->getFilename() !== 'WirechatServiceProvider.php' && preg_match('/(?<![\w:])[\'"<:]'.preg_quote($a, '/').'(?=[\'"\s>\/])/', $c)) {
                    return true;
                }
            }

            return false;
        })->map(fn ($f) => $rel($f->getPathname()))->values()->all();

        $out[] = [
            'class' => $class,
            'file' => $rel($r->getFileName()),
            'lines' => count(file($r->getFileName())),
            'parent' => $r->getParentClass()->getName(),
            'aliases' => $mine,
            'views' => array_values($views),
            'childComponents' => array_values(array_unique($children)),
            'referencedBy' => $openedBy,
            'traits' => array_values(class_uses_recursive($class)),
            'classAttributes' => $attrs($r),
            'properties' => $props,
            'computed' => array_values(array_column(array_filter($methods, fn ($x) => in_array('Computed', array_column($x['attributes'], 'name'))), 'name')),
            'listeners' => array_values(array_filter(array_map(fn ($x) => ($on = array_values(array_filter($x['attributes'], fn ($a) => $a['name'] === 'On'))) ? ['method' => $x['name'], 'events' => array_column(array_column($on, 'args'), 0)] : null, $methods))),
            'dynamicListeners' => in_array('getListeners', array_column($methods, 'name')),
            'lifecycleHooks' => $named('/^(boot|mount|hydrate|dehydrate|updating|updated|rendering|rendered|exception)/'),
            'publicMethods' => array_values(array_column(array_filter($methods, fn ($x) => $x['visibility'] === 'public'), 'name')),
            'methods' => $methods,
            'tests' => $tests->filter(fn ($f) => preg_match('/use '.preg_quote($class, '/').'(;| as )|\\\\?'.preg_quote($class, '/').'::class/', $f->getContents())
                || collect($mine)->contains(fn ($a) => preg_match('/[\'"]'.preg_quote($a, '/').'[\'"]/', $f->getContents())))
                ->map(fn ($f) => $rel($f->getPathname()))->values()->all(),
        ];
    }
    usort($out, fn ($a, $b) => $a['file'] <=> $b['file']);
    file_put_contents(getenv('AUDIT_OUT'), json_encode(['commit' => 'b7e36f471ae90a238f90cfc2d9514b4a860e9d72', 'generator' => 'evidence/D-component-inventory.php', 'components' => $out], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    expect($out)->not->toBeEmpty();
});
