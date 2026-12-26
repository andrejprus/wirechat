<?php

// Read-only input for verify.py. Uses the installed class loader, without booting an app.
use Livewire\Component;
use Livewire\Drawer\Utils;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__, 3);
require $root.'/vendor/autoload.php';

function attributesOf(ReflectionClass|ReflectionMethod|ReflectionProperty $target): array
{
    $result = [];
    foreach ($target->getAttributes() as $attribute) {
        $result[class_basename($attribute->getName())][] = $attribute->getArguments();
    }

    return $result;
}

$classes = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/app/Livewire')) as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $source = file_get_contents($file->getPathname());
    preg_match('/^namespace ([^;]+);/m', $source, $ns);
    $class = new ReflectionClass($ns[1].'\\'.$file->getBasename('.php'));
    $path = substr($file->getPathname(), strlen($root) + 1);
    $kind = match (true) {
        $class->isTrait() => 'trait',
        ! $class->isSubclassOf(Component::class) => 'other',
        $class->isAbstract() => 'base',
        default => 'component',
    };
    $traits = class_uses_recursive($class->name);
    $properties = $methods = $candidates = [];
    if ($kind === 'component') {
        $instance = $class->newInstanceWithoutConstructor();
        $candidates = array_diff(Utils::getPublicMethodsDefinedBySubClass($instance), ['render', 'with']);
    }

    foreach ($class->getProperties() as $property) {
        if ($property->isStatic() || $property->getDeclaringClass()->name === Component::class) {
            continue;
        }
        $owner = $property->getDeclaringClass()->name;
        foreach ($traits as $trait) {
            if (property_exists($trait, $property->name)) {
                $owner = $trait;
            }
        }
        $properties[$property->name] = [
            'owner' => $owner, 'public' => $property->isPublic(),
            'type' => (string) $property->getType(), 'initialized' => $property->hasDefaultValue(),
            'attributes' => (object) attributesOf($property),
        ];
    }
    foreach ($class->getMethods() as $method) {
        if ($method->getDeclaringClass()->name === Component::class) {
            continue;
        }
        $methods[$method->name] = [
            'file' => substr($method->getFileName(), strlen($root) + 1),
            'line' => $method->getStartLine(), 'public' => $method->isPublic(),
            'static' => $method->isStatic(), 'candidate' => in_array($method->name, $candidates, true),
            'attributes' => (object) attributesOf($method),
        ];
    }
    $classes[$class->name] = [
        'file' => $path, 'kind' => $kind, 'parent' => $class->getParentClass()->name ?? null,
        'attributes' => (object) attributesOf($class), 'traits' => array_values($traits),
        'properties' => (object) $properties, 'methods' => (object) $methods,
    ];
}
ksort($classes);
echo json_encode($classes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
