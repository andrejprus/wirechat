<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Settings\UserSettings;

final readonly class Directory
{
    /** @var array<int, array<string, string>> */
    public array $people;

    public function __construct(public Dataset $spec)
    {
        $lines = file(__DIR__.'/people.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $header = explode('|', array_shift($lines));
        $original = [];
        foreach ($lines as $index => $line) {
            $original[$index + 1] = array_combine($header, explode('|', $line));
        }

        $people = [];
        $suffix = $spec->name === 'vilnius' ? '' : '.'.$spec->name;
        $names = [];
        for ($i = 1; $i <= $spec->users; $i++) {
            $source = ($i - 1) % count($original) + 1;
            $person = $original[$source];
            // Larger load fixtures reuse occupations and interests as a unit.
            // Combine first and last names within the same writing system.
            if ($i > count($original)) {
                $gender = self::male($source);
                $cyrillic = preg_match('/\p{Cyrillic}/u', $person['name']);
                $options = array_filter($original, fn ($other, $key) => self::male($key) === $gender
                    && preg_match('/\p{Cyrillic}/u', $other['name']) === $cyrillic, ARRAY_FILTER_USE_BOTH);
                $pool = array_values($options);
                $offset = $spec->number("family:{$source}", count($pool)) + intdiv($i - 1, 100);
                $family = $pool[$offset % count($pool)];
                $given = $i <= 100 * count($pool) ? $person : $pool[($source + intdiv($i, 100)) % count($pool)];
                $person['name'] = explode(' ', $given['name'], 2)[0].' '.explode(' ', $family['name'], 2)[1];
                $person['username'] = explode('.', $given['username'])[0].'.'.explode('.', $family['username'], 2)[1];
            }

            $key = $person['username'];
            $serial = $names[$key] = ($names[$key] ?? 0) + 1;
            $person['username'] = $key.($serial > 1 ? '.'.$serial : '').$suffix;
            $person['email'] = $person['username'].'@example.test';
            [$person['country_code'], $person['timezone']] = match ($person['city']) {
                'Rīga', 'Jelgava' => ['LV', 'Europe/Riga'],
                'Tartu', 'Tallinn' => ['EE', 'Europe/Tallinn'],
                'Warszawa', 'Białystok' => ['PL', 'Europe/Warsaw'],
                'Porto', 'Lisboa' => ['PT', 'Europe/Lisbon'],
                default => ['LT', 'Europe/Vilnius'],
            };
            $people[$i] = $person;
        }
        $this->people = $people;
    }

    private static function male(int $index): bool
    {
        return $index >= 13 && $index <= 20 ? $index % 2 === 0 : $index % 2 === 1;
    }

    public function validate(?Manifest $existing): void
    {
        foreach ($this->people as $i => $person) {
            Dataset::ensure((bool) filter_var($person['email'], FILTER_VALIDATE_EMAIL)
                && strlen($person['username']) <= 64 && mb_check_encoding($person['name'], 'UTF-8'), "Invalid identity #{$i}.");
            Dataset::ensure(! (new User(['email' => $person['email']]))->isAdministrator(), "Refusing an ADMIN_EMAILS match for account #{$i}.");
        }
        foreach (array_chunk($this->people, 300) as $chunk) {
            $emails = User::query()->whereIn(DB::raw('lower(trim(email))'), array_column($chunk, 'email'));
            $profiles = UserProfile::query()->whereIn(DB::raw('lower(trim(username))'), array_column($chunk, 'username'));
            if ($existing) {
                $emails->whereNotIn('id', $existing->ids('user'));
                $profiles->whereNotIn('id', $existing->ids('profile'));
            }
            Dataset::ensure(! $emails->exists() && ! $profiles->exists(), 'An email or username already belongs to someone else. Use a different --dataset.');
        }
    }

    /** Fixed privacy personas within each 100, seeded rank for the rest. */
    public function settings(int $id): UserSettings
    {
        $slot = ($id - 1) % 100 + 1;
        $data = [];
        $flags = array_keys((new UserSettings)->toArray());
        foreach ([85, 90, 75, 70, 65, 85, 80] as $i => $enabled) {
            // 1 has all defaults, 2 has maximum privacy. 3–9 each opt out
            // of just one setting. Each further rank occurs exactly once.
            $rank = (($slot - 10) * 17 + $this->spec->number("settings:{$i}", 91)) % 91;
            $data[$flags[$i]] = $slot < 10 ? $slot !== 2 && $slot !== $i + 3 : $rank < $enabled - 7;
        }

        return UserSettings::fromArray($data);
    }

    public function topics(int $id): array
    {
        return array_map(fn ($digit) => (int) $digit ?: 10, str_split($this->people[$id]['topics']));
    }
}
