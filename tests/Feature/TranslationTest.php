<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Support\Arr;
use Symfony\Component\Finder\Finder;

$root = dirname(__DIR__, 2);

it('has the same keys and placeholders in every language', function (string $file) use ($root) {
    $english = Arr::dot(require "$root/lang/en/$file");

    foreach (array_diff(array_keys(SetLocale::LOCALES), ['en']) as $locale) {
        $lines = Arr::dot(require "$root/lang/$locale/$file");

        expect(array_keys(array_diff_key($english, $lines)))->toBe([], "missing in $locale/$file");

        // Laravel also replaces :Name and :NAME, which some languages use.
        foreach (array_intersect_key($english, $lines) as $key => $line) {
            $placeholders = function ($text): array {
                preg_match_all('/:[a-z_]+|\{[a-z_]+\}/i', is_string($text) ? $text : '', $matches);
                $names = array_unique(array_map('strtolower', $matches[0]));
                sort($names);

                return $names;
            };

            expect($placeholders($lines[$key]))->toBe($placeholders($line), "placeholders of $key in $locale/$file");
        }
    }
})->with(['auth.php', 'chat.php', 'chats.php', 'errors.php', 'new.php', 'pages.php', 'validation.php', 'widgets.php']);

it('uses only language keys that exist', function () use ($root) {
    $missing = [];

    foreach (Finder::create()->files()->in(["$root/app", "$root/resources/views"])->name('*.php') as $file) {
        preg_match_all('/wirechat::(errors|chat)\.([a-z0-9_.]+)(?=[\'"])/', $file->getContents(), $keys, PREG_SET_ORDER);

        foreach ($keys as [, $group, $key]) {
            if (! str_ends_with($key, '.') && ! Arr::has(require "$root/lang/en/$group.php", $key)) {
                $missing[] = "$group.$key in {$file->getRelativePathname()}";
            }
        }
    }

    expect($missing)->toBe([]);
});

it('picks the right plural form', function (string $locale, array $expected) use ($root) {
    $used = [];

    foreach (Finder::create()->files()->in(["$root/app", "$root/resources/views"])->name('*.php') as $file) {
        preg_match_all('/trans_choice\(\s*[\'"]wirechat::([a-z0-9_]+)\.([a-z0-9_.]+)[\'"]/', $file->getContents(), $matches, PREG_SET_ORDER);

        foreach ($matches as [, $group, $key]) {
            $used["$group.$key"] = [$group, $key];
        }
    }

    expect($used)->not->toBeEmpty();

    foreach ($used as [$group, $key]) {
        // Read the file itself: a missing line would silently fall back to English.
        $line = Arr::get(require "$root/lang/$locale/$group.php", $key);

        expect($line)->toBeString("$group.$key in $locale");

        $forms = explode('|', $line);

        expect($forms)->toHaveCount(3, "$group.$key in $locale")
            ->and(preg_grep('/^\s*[{\[]/', $forms))->toBe([], "$group.$key in $locale");

        foreach ($expected as $count => $form) {
            expect(trans_choice("wirechat::$group.$key", $count, ['count' => $count], $locale))
                ->toBe(trim(str_replace(':count', (string) $count, $forms[$form])), "$group.$key in $locale for $count");
        }
    }
})->with([
    'Russian' => ['ru', [1 => 0, 2 => 1, 5 => 2, 11 => 2, 21 => 0, 22 => 1]],
    'Ukrainian' => ['uk', [1 => 0, 2 => 1, 5 => 2, 11 => 2, 21 => 0, 22 => 1]],
    'Polish' => ['pl', [1 => 0, 2 => 1, 5 => 2, 12 => 2, 21 => 2, 22 => 1]],
    'Czech' => ['cs', [1 => 0, 2 => 1, 4 => 1, 5 => 2, 22 => 2]],
    'Slovak' => ['sk', [1 => 0, 2 => 1, 4 => 1, 5 => 2, 22 => 2]],
    'Latvian' => ['lv', [0 => 0, 1 => 1, 2 => 2, 11 => 2, 21 => 1]],
    'Romanian' => ['ro', [1 => 0, 2 => 1, 19 => 1, 20 => 2, 101 => 1]],
    'Lithuanian' => ['lt', [1 => 0, 2 => 1, 10 => 2, 11 => 2, 21 => 0, 22 => 1]],
]);

it('keeps the messages of the banned list, the link list and the page titles translatable', function () use ($root) {
    foreach (['Chat/Group/Members/Banned', 'Chat/Group/Links/ListLinks', 'Pages/Chats', 'Pages/Chat'] as $component) {
        $source = file_get_contents("$root/app/Livewire/$component.php");

        expect($source)->not->toContain('You do not have permission')->not->toContain("Title('Chats')");
    }
});
