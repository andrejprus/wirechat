<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Presence;
use Wirechat\Wirechat\Services\Privacy;

/**
 * What the "Security & Privacy" window shows: one row per setting with its
 * current value, and what its panel holds. It only reads.
 */
class PrivacyWindow
{
    public const string LAST_SEEN = 'last-seen';

    /**
     * Who may be asked first, in the order the rows appear, by section.
     * The section "reach" is about who can get to the person, "visibility"
     * about what others see.
     */
    private const array SECTIONS = [
        'reach' => ['messages', 'voice_messages', 'groups'],
        'visibility' => [self::LAST_SEEN, 'profile', 'marital_status', 'profile_photo', 'forwarded_messages'],
    ];

    public function __construct(private readonly Panel $panel, private readonly Model $owner) {}

    /**
     * What the panel's user search finds, without the user.
     *
     * @return Collection<string, Model>
     */
    public function peopleMatching(mixed $search): Collection
    {
        $needle = is_string($search) ? trim($search) : '';

        if ($needle === '') {
            return collect();
        }

        return collect($this->panel->searchUsers($needle)->collection)
            ->map(fn ($resource) => $resource->resource)
            ->reject(fn (Model $model): bool => $model->is($this->owner))
            ->take(10)
            ->keyBy(fn (Model $model): string => MorphClassResolver::encode($model->getMorphClass()).'.'.$model->getKey());
    }

    /**
     * The view's variables. Published copies of earlier views read the older
     * keys, so these keep their names and shapes.
     *
     * @return array<string, mixed>
     */
    public function viewData(string $lastSeenVisibility, mixed $lastSeenSearch, string $privacyList, mixed $privacySearch): array
    {
        $hasPresence = $this->panel->hasPresence();
        $exceptions = $hasPresence ? app(Presence::class)->exceptions($this->owner)->load('peer') : collect();
        $lastSeenLists = [
            'always' => $exceptions->where('allowed', true),
            'never' => $exceptions->where('allowed', false),
        ];
        $privacy = $this->privacyData($privacyList, $privacySearch);

        return [
            'hasPresence' => $hasPresence,
            'lastSeenChoices' => array_column(LastSeenVisibility::cases(), 'value'),
            'lastSeenLists' => $lastSeenLists,
            'lastSeenResults' => $hasPresence ? $this->names($this->peopleMatching($lastSeenSearch)) : collect(),
            'lastSeenSearching' => is_string($lastSeenSearch) && trim($lastSeenSearch) !== '',
            ...$privacy,
            'privacySections' => $this->sections($privacy['privacyRules'] ?? [], $hasPresence, $lastSeenVisibility, $lastSeenLists),
            'blockedCount' => isset($privacy['blockedPeople']) ? $privacy['blockedPeople']->count() : 0,
        ];
    }

    /** @return array<string, mixed> */
    private function privacyData(string $privacyList, mixed $privacySearch): array
    {
        if (! $this->panel->hasPrivacySettings()) {
            return ['hasPrivacy' => false];
        }

        $privacy = app(Privacy::class);
        $exceptions = $privacy->exceptions($this->owner)->load('peer')->groupBy('setting');

        $rules = [];
        foreach (PrivacySetting::cases() as $setting) {
            if ($setting === PrivacySetting::VOICE_MESSAGES && ! $this->panel->hasVoiceMessages() && ! $this->panel->hasVideoMessages()) {
                continue;
            }
            if ($setting === PrivacySetting::FORWARDS && ! $this->panel->hasMessageForwarding()) {
                continue;
            }
            if ($setting === PrivacySetting::PROFILE && ! $this->panel->hasProfilePrivacy()) {
                continue;
            }

            if ($setting === PrivacySetting::MARITAL_STATUS && ! $this->panel->hasMaritalStatusPrivacy()) {
                continue;
            }

            $list = $exceptions->get($setting->value, collect());
            $rules[$setting->value] = [
                'anchor' => match ($setting) {
                    PrivacySetting::MESSAGES => 'messages',
                    PrivacySetting::VOICE_MESSAGES => 'voice-messages',
                    PrivacySetting::GROUPS => 'add-me',
                    PrivacySetting::PROFILE_PHOTO => 'profile-photo',
                    PrivacySetting::FORWARDS => 'forwarded-messages',
                    PrivacySetting::PROFILE => 'profile',
                    PrivacySetting::MARITAL_STATUS => 'marital-status',
                },
                'audience' => $privacy->audience($this->owner, $setting)->value,
                // Telegram has no "nobody" for who may write first.
                'choices' => in_array($setting, [PrivacySetting::MESSAGES, PrivacySetting::PROFILE], true)
                    ? ['everybody', 'contacts'] : ['everybody', 'contacts', 'nobody'],
                // A profile's contacts are confirmed friends, and are called so.
                'labels' => $setting->countsFriendsOnly() ? ['contacts' => __('wirechat::privacy.profile.friends')] : [],
                'hints' => $setting->countsFriendsOnly() ? ['contacts' => __('wirechat::privacy.profile.friends_hint')] : [],
                'always' => $list->where('allowed', true),
                'never' => $list->where('allowed', false),
            ];
        }

        return [
            'hasPrivacy' => true,
            'privacyRules' => $rules,
            'blockedPeople' => $exceptions->get(Privacy::BLOCKED, collect()),
            'privacyResults' => $privacyList === '' ? collect() : $this->names($this->peopleMatching($privacySearch)),
            'privacySearching' => is_string($privacySearch) && trim($privacySearch) !== '',
        ];
    }

    /**
     * The rows of each section that the panel offers.
     *
     * @param  array<string, array<string, mixed>>  $rules
     * @param  array<string, Collection<int, Model>>  $lastSeenLists
     * @return array<string, list<array<string, mixed>>>
     */
    private function sections(array $rules, bool $hasPresence, string $lastSeenVisibility, array $lastSeenLists): array
    {
        $sections = [];
        foreach (self::SECTIONS as $section => $keys) {
            foreach ($keys as $key) {
                if ($key === self::LAST_SEEN) {
                    if ($hasPresence) {
                        $sections[$section][] = [
                            'key' => $key,
                            'anchor' => $key,
                            'title' => 'wirechat::presence.settings.heading',
                            'value' => $this->summary($lastSeenVisibility, $lastSeenLists),
                        ];
                    }
                } elseif (isset($rules[$key])) {
                    $sections[$section][] = [
                        'key' => $key,
                        'anchor' => $rules[$key]['anchor'],
                        'title' => 'wirechat::privacy.'.$key.'.heading',
                        'value' => $this->summary($rules[$key]['audience'], $rules[$key], $rules[$key]['labels']),
                    ];
                }
            }
        }

        return $sections;
    }

    /**
     * The audience with how many people are let through or kept out in spite
     * of it, such as "My contacts (+2, −1)".
     *
     * @param  array<string, mixed>  $lists  with the exceptions under "always" and "never"
     * @param  array<string, string>  $labels  names of audiences that the setting calls otherwise
     */
    private function summary(string $audience, array $lists, array $labels = []): string
    {
        $counts = array_filter([
            $lists['always']->count() > 0 ? '+'.$lists['always']->count() : null,
            $lists['never']->count() > 0 ? '−'.$lists['never']->count() : null,
        ]);

        return ($labels[$audience] ?? __('wirechat::presence.settings.'.$audience)).($counts === [] ? '' : ' ('.implode(', ', $counts).')');
    }

    /**
     * @param  Collection<string, Model>  $people
     * @return Collection<string, string>
     */
    private function names(Collection $people): Collection
    {
        return $people->map(fn (Model $model): string => (string) ($model->wirechat_name ?? ''));
    }
}
