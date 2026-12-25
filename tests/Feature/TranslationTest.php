<?php

use Illuminate\Support\Arr;
use Symfony\Component\Finder\Finder;

$root = dirname(__DIR__, 2);

it('has the same keys and placeholders in every language', function (string $file) use ($root) {
    $english = Arr::dot(require "$root/lang/en/$file");

    foreach (['de', 'fr', 'tr'] as $locale) {
        $lines = Arr::dot(require "$root/lang/$locale/$file");

        expect(array_keys(array_diff_key($english, $lines)))->toBe([], "missing in $locale/$file");

        // Laravel also replaces :Name and :NAME, which some languages use.
        foreach (array_intersect_key($english, $lines) as $key => $line) {
            $placeholders = function ($text): array {
                preg_match_all('/:([a-z_]+)/i', is_string($text) ? $text : '', $matches);
                $names = array_unique(array_map('strtolower', $matches[1]));
                sort($names);

                return $names;
            };

            expect($placeholders($lines[$key]))->toBe($placeholders($line), "placeholders of $key in $locale/$file");
        }
    }
})->with(['chat.php', 'chats.php', 'errors.php', 'new.php', 'pages.php', 'validation.php', 'widgets.php']);

it('uses only language keys that exist', function () use ($root) {
    $missing = [];

    foreach (Finder::create()->files()->in(["$root/src", "$root/resources/views"])->name('*.php') as $file) {
        preg_match_all('/wirechat::(errors|chat)\.([a-z0-9_.]+)(?=[\'"])/', $file->getContents(), $keys, PREG_SET_ORDER);

        foreach ($keys as [, $group, $key]) {
            if (! str_ends_with($key, '.') && ! Arr::has(require "$root/lang/en/$group.php", $key)) {
                $missing[] = "$group.$key in {$file->getRelativePathname()}";
            }
        }
    }

    expect($missing)->toBe([]);
});

it('keeps the messages of the banned list, the link list and the page titles translatable', function () use ($root) {
    foreach (['Chat/Group/Members/Banned', 'Chat/Group/Links/ListLinks', 'Pages/Chats', 'Pages/Chat'] as $component) {
        $source = file_get_contents("$root/src/Livewire/$component.php");

        expect($source)->not->toContain('You do not have permission')->not->toContain("Title('Chats')");
    }
});
