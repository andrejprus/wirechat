<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use JsonSerializable;

/** The serialized specification doubles as the resume contract. */
final readonly class Dataset implements JsonSerializable
{
    public const array LANGUAGES = ['ru' => 75, 'lt' => 15, 'en' => 8, 'pl' => 1, 'uk' => 1];

    // users, groups, ordinary pairs, saved threads, messages, history in days
    private const array SIZES = [
        'small' => [20, 3, 30, 3, 1000, 180],
        'standard' => [100, 10, 250, 15, 27000, 180],
        'large' => [500, 30, 2000, 60, 150000, 270],
        'stress' => [2000, 100, 10000, 200, 1000000, 365],
    ];

    public function __construct(
        public string $name,
        public string $profile,
        public int $users,
        public int $groups,
        public int $private,
        public int $saved,
        public int $messages,
        public int $days,
        public int $seed,
        public CarbonImmutable $reference,
        public bool $media,
        public ?string $directory,
        public array $locales,
        public int $reactions,
        public int $replies,
        public int $read,
        public bool $moderation,
        public int $batch,
        public bool $profiling,
    ) {}

    public static function name(array $input): string
    {
        $name = $input['dataset'] ?? 'vilnius';
        self::ensure(is_string($name) && preg_match('/\A[a-z](?:[a-z0-9-]{0,19}[a-z0-9])?\z/', $name), 'Use a lowercase dataset name, up to 21 letters, digits or internal hyphens.');

        return $name;
    }

    public static function from(array $input, ?array $stored = null): self
    {
        $profile = $input['profile'] ?? $stored['profile'] ?? 'standard';
        self::ensure(isset(self::SIZES[$profile]), 'Unknown profile. Choose small, standard, large or stress.');
        if (($stored['profile'] ?? $profile) !== $profile) {
            $stored = null;
        }
        [$users, $groups, $private, $saved, $messages, $days] = self::SIZES[$profile];

        $integer = static function (string $key, int $default, int $min = 1, int $max = 2147483647) use ($input, $stored): int {
            $value = $input[$key] ?? $stored[$key] ?? $default;
            self::ensure((is_int($value) || is_string($value)) && filter_var($value, FILTER_VALIDATE_INT) !== false
                && $value >= $min && $value <= $max, "Invalid --{$key}. Use an integer from {$min} to {$max}.");

            return (int) $value;
        };

        $users = $integer('users', $users, 4);
        $groups = $integer('groups', $groups);
        $private = $integer('private', $private);
        $messages = $integer('messages', $messages);
        $saved = min($users, $saved);
        $days = $integer('days', $days, 2, 36500);
        self::ensure($private <= intdiv($users * ($users - 1), 2), 'Too many unique private pairs for the selected user count.');
        self::ensure($messages >= 8 * ($private + $groups + $saved), 'Allow at least one eight-turn thread per conversation.');
        self::ensure($users <= $groups * 100, 'Not enough group places for every account. Increase --groups.');
        self::ensure(! (($input['resume'] ?? false) && ($input['refresh'] ?? false)), '--refresh and --resume are mutually exclusive.');

        $at = $input['reference'] ?? $stored['reference'] ?? null;
        if ($at !== null) {
            self::ensure(is_string($at) && preg_match('/\A(\d{4})-(\d{2})-(\d{2})(?:[T ](?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)?)?\z/', $at, $match)
                && checkdate((int) $match[2], (int) $match[3], (int) $match[1]), 'Use a valid ISO 8601 reference date.');
        }
        $reference = CarbonImmutable::parse($at, 'Europe/Vilnius')->setTimezone(config('app.timezone'))->startOfSecond();
        self::ensure(! $reference->isFuture(), 'Reference time must be in the past or present.');
        $directory = $input['media-dir'] ?? ($stored === null ? config('demo.media_directory') : $stored['directory']);
        // A stored input collection is needed only for a write. Reading and
        // safely removing a dataset must survive disconnection of the source.
        if ($directory !== null && ($stored === null || isset($input['media-dir']))) {
            self::ensure(is_string($directory) && $directory !== '' && ! str_contains($directory, '://') && is_dir($directory), 'Use a readable local --media-dir.');

            $directory = realpath($directory);
            self::ensure(is_string($directory), 'Cannot resolve the media directory.');
        }
        $media = ! ($input['without-media'] ?? false) && ($stored['media'] ?? true);
        $locales = $stored['locales'] ?? self::LANGUAGES;
        if (isset($input['locales'])) {
            $locales = [];
            foreach (explode(',', $input['locales']) as $entry) {
                self::ensure(preg_match('/\A(ru|lt|en|pl|uk)=(\d{1,3})\z/', trim($entry), $pair)
                    && ! isset($locales[$pair[1]]), 'Use distinct comma-separated locale percentages such as ru=80,lt=20.');
                $locales[$pair[1]] = (int) $pair[2];
            }
            self::ensure(array_sum($locales) === 100, 'Locale percentages must total 100.');
        }

        return new self(self::name($input), $profile, $users, $groups, $private, $saved, $messages, $days,
            $integer('seed', 2026, 0), $reference, $media, $directory, $locales,
            $integer('reactions', 24, 0, 100), $integer('replies', 17, 0, 100), $integer('read', 72, 0, 100),
            ! ($input['without-moderation'] ?? false) && ($stored['moderation'] ?? true),
            $integer('batch', 400, 8, 5000), ($input['profiling'] ?? false) || ($stored['profiling'] ?? false));
    }

    public function jsonSerialize(): array
    {
        return [...get_object_vars($this), 'reference' => $this->reference->toIso8601String()];
    }

    public function originalSize(): bool
    {
        return [$this->users, $this->groups, $this->private, $this->saved, $this->messages] === array_slice(self::SIZES[$this->profile], 0, 5);
    }

    public function usesBundledScenes(): bool
    {
        return $this->media && ($this->directory === null || ! is_dir($this->directory.'/Scenes'));
    }

    /** Independent indexed choices remain stable when earlier steps are skipped. */
    public function number(string $key, int $range): int
    {
        return unpack('N', hash('xxh3', $this->seed.'|'.$key, true))[1] % $range;
    }

    public function locale(string $key): string
    {
        $value = $this->number('language:'.$key, 100);
        foreach ($this->locales as $locale => $weight) {
            if (($value -= $weight) < 0) {
                return $locale;
            }
        }

        throw new InvalidArgumentException('Invalid language distribution.');
    }

    public static function ensure(bool $condition, string $reason): void
    {
        if (! $condition) {
            throw new InvalidArgumentException($reason);
        }
    }
}
