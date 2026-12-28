<?php

namespace App\Moderation;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The catalogue of reasons. A restriction stores the code, "category.item", and
 * the text is translated when shown (app/lang/<locale>/reasons.php).
 */
class Reasons
{
    public const string OTHER = 'other.other';

    /** Category => items, the severity and the suggested length in days (null: for good). */
    private const array CATALOGUE = [
        'spam' => [['mass', 'ads', 'bait_links', 'inflation', 'bots', 'invites', 'repeats'], 1, 7],
        'fraud' => [['phishing', 'pyramid', 'crypto', 'fake_sales', 'codes', 'romance', 'fundraising'], 3, null],
        'harassment' => [['insults', 'stalking', 'threats', 'intimidation', 'blackmail', 'brigading', 'after_refusal'], 2, 30],
        'hate' => [['race', 'nationality', 'religion', 'gender', 'orientation', 'disability', 'age', 'symbols'], 2, 30],
        'violence' => [['calls', 'life_threat', 'glorification', 'graphic', 'animals'], 3, 90],
        'extremism' => [['propaganda', 'recruitment', 'financing', 'praising_terror'], 3, null],
        'children' => [['sexualisation', 'grooming', 'unsafe_contact', 'underage'], 3, null],
        'sexual' => [['unsolicited', 'explicit_files', 'nonconsensual', 'services', 'sextortion'], 2, 30],
        'self_harm' => [['encouragement', 'promotion', 'challenges'], 3, 30],
        'goods' => [['drugs', 'weapons', 'explosives', 'forged_documents', 'stolen', 'medicines'], 3, 90],
        'privacy' => [['address', 'phone', 'documents', 'correspondence', 'surveillance'], 2, 30],
        'impersonation' => [['person', 'company', 'staff', 'fake_profile'], 2, 30],
        'intellectual' => [['piracy', 'counterfeit', 'trademark'], 1, 7],
        'malware' => [['viruses', 'hacking', 'account_theft', 'attacks', 'api_abuse', 'scraping'], 3, null],
        'evasion' => [['ban_evasion', 'multiple_accounts', 'false_reports', 'manipulation'], 2, 30],
        'misinformation' => [['health', 'elections', 'emergency', 'fake_media'], 1, 7],
        'account' => [['compromised', 'suspicious_sign_in', 'owner_request', 'deceased'], 1, null],
        'law' => [['court', 'authorities', 'sanctions'], 3, null],
        'rules' => [['group_rules', 'repeated'], 1, 7],
        'other' => [['other'], 1, 7],
    ];

    private const string CACHE = 'reason-settings';

    /** @return list<string> every code a stored record may carry */
    public static function codes(): array
    {
        $codes = [];

        foreach (self::CATALOGUE as $category => [$items]) {
            foreach ($items as $item) {
                $codes[] = "{$category}.{$item}";
            }
        }

        foreach (self::settings() as $code => $setting) {
            if ($setting['custom']) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /** @return list<string> the codes that can be chosen now */
    public static function available(): array
    {
        return array_values(array_filter(self::codes(), static fn (string $code): bool => self::setting($code)['enabled'] ?? true));
    }

    /** @return list<string> */
    public static function categories(): array
    {
        return array_keys(self::CATALOGUE);
    }

    public static function has(string $code): bool
    {
        return in_array($code, self::codes(), true);
    }

    /** "Category: item", or the category alone when the item only repeats it. */
    public static function label(string $code, ?string $locale = null): string
    {
        [$category] = explode('.', $code, 2);
        $name = __('account::reasons.categories.'.$category, locale: $locale);
        $item = self::name($code, $locale);

        return $name === $item ? $name : "{$name}: {$item}";
    }

    public static function name(string $code, ?string $locale = null): string
    {
        $names = self::setting($code)['names'] ?? [];
        $own = $names[$locale ?? app()->getLocale()] ?? null;

        if (filled($own)) {
            return $own;
        }

        if (self::setting($code)['custom'] ?? false) {
            return (string) ($names[(string) config('app.fallback_locale')] ?? reset($names) ?: $code);
        }

        return __('account::reasons.items.'.$code, locale: $locale);
    }

    /** What the restricted account is told besides the name, when written. */
    public static function text(string $code, ?string $locale = null): ?string
    {
        $texts = self::setting($code)['texts'] ?? [];

        return ($texts[$locale ?? app()->getLocale()] ?? $texts[(string) config('app.fallback_locale')] ?? null) ?: null;
    }

    /**
     * The reasons that can be chosen, in the current language, by category,
     * narrowed to what contains the needle.
     *
     * @return array<string, array<string, string>> category name => [code => item name]
     */
    public static function grouped(string $needle = ''): array
    {
        $needle = mb_strtolower(trim($needle));
        $codes = self::available();
        usort($codes, static fn (string $a, string $b): int => (self::setting($a)['position'] ?? 0) <=> (self::setting($b)['position'] ?? 0));
        $groups = [];

        // Categories keep the order of the catalogue.
        foreach (self::categories() as $category) {
            foreach ($codes as $code) {
                if (explode('.', $code, 2)[0] !== $category) {
                    continue;
                }

                if ($needle === '' || str_contains(mb_strtolower(self::label($code).' '.$code.' '.(self::setting($code)['keywords'] ?? '')), $needle)) {
                    $groups[__('account::reasons.categories.'.$category)][$code] = self::name($code);
                }
            }
        }

        return $groups;
    }

    /** 1 (nuisance) to 3 (serious): how urgent a report of this reason is. */
    public static function severity(string $code): int
    {
        return (int) (self::setting($code)['severity'] ?? self::CATALOGUE[explode('.', $code, 2)[0]][1] ?? 1);
    }

    /** @return int|null The suggested length in days; null is for good. */
    public static function suggestedDays(string $code): ?int
    {
        $type = self::setting($code)['type'] ?? null;

        if ($type !== null) {
            return $type === RestrictionType::Permanent->value ? null : (self::setting($code)['days'] ?? 7);
        }

        return self::setting($code)['days'] ?? self::CATALOGUE[explode('.', $code, 2)[0]][2] ?? null;
    }

    public static function suggestedType(string $code): string
    {
        return self::setting($code)['type'] ?? (self::suggestedDays($code) === null ? RestrictionType::Permanent->value : RestrictionType::Temporary->value);
    }

    public static function commentRequired(string $code): bool
    {
        return $code === self::OTHER || (self::setting($code)['comment_required'] ?? false);
    }

    public static function appealable(string $code): bool
    {
        return self::setting($code)['appealable'] ?? true;
    }

    /** @return array<string, mixed>|null what an administrator changed */
    public static function setting(string $code): ?array
    {
        return self::settings()[$code] ?? null;
    }

    public static function forget(): void
    {
        Cache::memo()->forget(self::CACHE);
        DB::afterCommit(static fn () => Cache::memo()->forget(self::CACHE));
    }

    /** @return array<string, array<string, mixed>> */
    private static function settings(): array
    {
        return rescue(static function (): array {
            // Asked for hundreds of times a page: the store is read once a request or job.
            $settings = Cache::memo()->get(self::CACHE);

            if ($settings === null) {
                if (! Schema::hasTable('reason_settings')) {
                    return [];
                }

                $settings = DB::table('reason_settings')->get()->mapWithKeys(static fn (object $row): array => [$row->code => [
                    'names' => json_decode((string) $row->names, true) ?: [],
                    'texts' => json_decode((string) $row->texts, true) ?: [],
                    'keywords' => $row->keywords,
                    'severity' => $row->severity,
                    'type' => $row->type,
                    'days' => $row->days,
                    'comment_required' => (bool) $row->comment_required,
                    'appealable' => (bool) $row->appealable,
                    'enabled' => (bool) $row->enabled,
                    'position' => (int) $row->position,
                    'custom' => (bool) $row->custom,
                ]])->all();
                Cache::memo()->forever(self::CACHE, $settings);
            }

            return $settings;
        }, [], false);
    }
}
