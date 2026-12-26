<?php

use App\Models\User;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;

/*
 * "Container class dependency resolution" (Laravel 12 guide) and "Container::call
 * and nullable class defaults" (Laravel 13 guide): the container now passes null
 * where it used to build an object. Livewire calls mount(), boot() and actions,
 * the queue calls handle() and the router calls controllers through it.
 */
test('nothing the container calls relies on an object being built for a nullable parameter', function () {
    $checked = 0;
    $offenders = [];

    foreach (['Livewire', 'Jobs', 'Console', 'Http/Controllers', 'Middleware'] as $directory) {
        foreach (File::allFiles(dirname(__DIR__, 3).'/app/'.$directory) as $file) {
            if (! str_contains($file->getContents(), 'namespace Wirechat\\Wirechat\\')) {
                continue;
            }

            $class = 'Wirechat\\Wirechat\\'.str_replace(['/', '.php'], ['\\', ''], $directory.'/'.$file->getRelativePathname());

            if (! class_exists($class)) {
                continue;
            }

            $checked++;

            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                // Methods of the package only, not those of framework traits.
                if (! str_starts_with((string) $method->getFileName(), dirname(__DIR__, 3).'/app/')) {
                    continue;
                }

                foreach ($method->getParameters() as $parameter) {
                    $type = $parameter->getType();

                    if ($type instanceof ReflectionNamedType && ! $type->isBuiltin() && $type->allowsNull()
                        && $parameter->isDefaultValueAvailable() && $parameter->getDefaultValue() === null) {
                        $offenders[] = $class.'::'.$method->getName().'($'.$parameter->getName().')';
                    }
                }
            }
        }
    }

    expect($checked)->toBeGreaterThan(20)
        // Null is what canPostMessages() expects; the test below pins it.
        ->and($offenders)->toBe([Chat::class.'::canPostMessages($participant)']);
});

test('a browser call of canPostMessages without an argument answers for the signed-in member', function () {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Group');

    $component = Livewire::actingAs($owner)->test(Chat::class, ['conversation' => $conversation->id])
        ->call('canPostMessages');

    expect($component->effects['returns'][0])->toBeTrue();
});
