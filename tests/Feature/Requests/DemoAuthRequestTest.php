<?php

use App\Providers\DemoAuthServiceProvider;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\from;
use function Pest\Laravel\post;

beforeEach(function () {
    app()->register(DemoAuthServiceProvider::class);
    Route::getRoutes()->refreshNameLookups();
});

it('reports the translated messages of the demo', function (string $url, array $input, array $fields) {
    app()->setLocale('de');

    $errors = from($url)->post($url, $input)->assertRedirect($url)
        ->assertSessionHasErrors($fields)
        ->getSession()->get('errors');

    foreach ($fields as $field) {
        expect($errors->first($field))->toBe(__('demo::auth.validation.required', [
            'attribute' => trans('demo::auth.attributes')[$field],
        ]));
    }
})->with([
    'login' => ['/login', [], ['email', 'password']],
    'register' => ['/register', [], ['name', 'email', 'password']],
    'forgot' => ['/forgot-password', [], ['email']],
    'reset' => ['/reset-password', ['token' => 't'], ['email', 'password']],
]);

it('keeps the normalized address in the old input', function (string $url) {
    from($url)->post($url, ['email' => ' Jane@Example.TEST '])->assertRedirect($url);

    expect(session()->getOldInput('email'))->toBe('jane@example.test')
        ->and(session()->getOldInput('password'))->toBeNull();
})->with(['/login', '/register', '/reset-password']);

it('counts a login attempt only once the input is valid', function () {
    foreach (range(1, 6) as $attempt) {
        post('/login', ['email' => 'jane@example.test'])->assertSessionDoesntHaveErrors('throttle');
    }
});

it('refuses a throttled form before validating it', function () {
    foreach (range(1, 5) as $attempt) {
        post('/register', []);
    }

    post('/register', [])
        ->assertSessionHasErrors('throttle')
        ->assertSessionDoesntHaveErrors(['name', 'email', 'password']);
});
