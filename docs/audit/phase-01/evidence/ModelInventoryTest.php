<?php

/**
 * Audit evidence (Phase 01): reflection inventory of src/Models. Writes models.json.
 *   AUDIT_OUT=<dir> vendor/bin/pest tests/Audit/ModelInventoryTest.php
 */

require_once __DIR__.'/QueryAuditCase.php';

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

uses(QueryAuditCase::class);

it('inventories models', function () {
    $root = realpath(__DIR__.'/../..');
    $rel = fn (string $p) => ltrim(str_replace($root, '', $p), '/');
    $out = [];
    foreach (glob("$root/src/Models/*.php") as $file) {
        $class = 'Wirechat\\Wirechat\\Models\\'.basename($file, '.php');
        $ref = new ReflectionClass($class);
        $m = new $class;
        $own = array_filter($ref->getMethods(), fn ($r) => $r->getFileName() && str_starts_with($r->getFileName(), "$root/src") && $r->getDeclaringClass()->getName() === $class);
        $relations = $scopes = $accessors = [];
        foreach ($own as $method) {
            $name = $method->getName();
            $type = (string) $method->getReturnType();
            $source = implode('', array_slice(file($method->getFileName()), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
            if (preg_match('/^scope[A-Z]/', $name)) {
                $scopes[] = lcfirst(substr($name, 5)).':'.$method->getStartLine();
            } elseif ($method->getNumberOfRequiredParameters() === 0 && ! $method->isStatic()
                && ((class_exists($type) && is_a($type, Relation::class, true)) || preg_match('/return \$this->(hasOne|hasMany|belongsTo|belongsToMany|morphTo|morphOne|morphMany)\b/', $source))) {
                preg_match('/->(hasOne|hasMany|belongsTo|belongsToMany|morphTo|morphOne|morphMany)\b/', $source, $k);
                $relations[] = ['name' => $name, 'type' => $k[1] ?? null, 'line' => $method->getStartLine()];
            } elseif (preg_match('/^get\w+Attribute$/', $name) || str_ends_with($type, '\\Attribute') || preg_match('/^set\w+Attribute$/', $name)) {
                $accessors[] = $name.':'.$method->getStartLine();
            }
        }
        $events = [];
        foreach (file($file) as $n => $line) {
            if (preg_match('/^\s*static::(creating|created|updating|updated|saving|saved|deleting|deleted|addGlobalScope)\(/', $line, $k)) {
                $events[] = $k[1].':'.($n + 1);
            }
        }
        $public = count(array_filter($own, fn ($r) => $r->isPublic()));
        $out[class_basename($class)] = [
            'class' => $class,
            'path' => $rel($file),
            'lines' => count(file($file)),
            'public_methods_declared' => $public,
            'table' => $m->getTable(),
            'key' => ['name' => $m->getKeyName(), 'type' => $m->getKeyType(), 'incrementing' => $m->getIncrementing()],
            'traits' => array_values(array_map(fn ($t) => class_basename($t), class_uses_recursive($class))),
            'fillable' => $m->getFillable(),
            'casts' => $m->getCasts(),
            'timestamps' => $m->usesTimestamps(),
            'soft_deletes' => method_exists($m, 'trashed'),
            'with' => (fn () => $this->with)->call($m),
            'with_count' => (fn () => $this->withCount)->call($m),
            'appends' => $m->getAppends(),
            'global_scopes' => array_map(fn ($k) => class_basename($k), array_keys($m->getGlobalScopes())),
            'local_scopes' => $scopes,
            'relations' => $relations,
            'accessors_mutators' => $accessors,
            'boot_hooks' => $events,
            'config_override_key' => config('wirechat.models.'.\Illuminate\Support\Str::snake(class_basename($class))) ?: null,
        ];
    }
    file_put_contents(getenv('AUDIT_OUT').'/models.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    expect($out)->not->toBeEmpty();
});
