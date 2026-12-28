<?php

namespace App\Moderation;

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

    /** @return list<string> */
    public static function codes(): array
    {
        $codes = [];

        foreach (self::CATALOGUE as $category => [$items]) {
            foreach ($items as $item) {
                $codes[] = "{$category}.{$item}";
            }
        }

        return $codes;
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
        $item = __('account::reasons.items.'.$code, locale: $locale);

        return $name === $item ? $name : "{$name}: {$item}";
    }

    /**
     * The catalogue in the current language, by category, narrowed to what
     * contains the needle.
     *
     * @return array<string, array<string, string>> category name => [code => item name]
     */
    public static function grouped(string $needle = ''): array
    {
        $needle = mb_strtolower(trim($needle));
        $groups = [];

        foreach (self::codes() as $code) {
            if ($needle === '' || str_contains(mb_strtolower(self::label($code).' '.$code), $needle)) {
                [$category] = explode('.', $code, 2);
                $groups[__('account::reasons.categories.'.$category)][$code] = __('account::reasons.items.'.$code);
            }
        }

        return $groups;
    }

    /** 1 (nuisance) to 3 (serious): how urgent a report of this reason is. */
    public static function severity(string $code): int
    {
        return self::CATALOGUE[explode('.', $code, 2)[0]][1] ?? 1;
    }

    /** @return int|null The suggested length in days; null is for good. */
    public static function suggestedDays(string $code): ?int
    {
        return self::CATALOGUE[explode('.', $code, 2)[0]][2] ?? null;
    }
}
