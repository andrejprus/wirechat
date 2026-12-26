<?php

test('wirechat translations are published without application messages', function () {
    wirechat_create_filesystem_sandbox();

    $this->artisan('vendor:publish', ['--tag' => 'wirechat-translations', '--force' => true])
        ->assertSuccessful();

    foreach (['de', 'en', 'fr', 'lt', 'ru', 'tr'] as $locale) {
        foreach (['chat', 'chats', 'errors', 'new', 'pages', 'validation', 'widgets'] as $group) {
            $path = "{$locale}/{$group}.php";
            expect(require lang_path('vendor/wirechat/'.$path))->toBe(require __DIR__.'/../../../lang/'.$path);
        }

        expect(lang_path("vendor/wirechat/{$locale}/auth.php"))->not->toBeFile()
            ->and(lang_path("vendor/wirechat/{$locale}.json"))->not->toBeFile();
    }
});
