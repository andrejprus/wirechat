<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Enums\UserSetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\PrivacyException;
use Wirechat\Wirechat\Models\PrivacyRule;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Queries\PresenceAudience;
use Wirechat\Wirechat\Support\MorphPairs;

/**
 * Blocked people and who a person lets through. A block comes first, then the
 * "never" and "always" exceptions, then the audience of the setting.
 */
class Privacy
{
    public const string BLOCKED = 'blocked';

    /** @var array<string, array<string, true>> Blocks of the signed-in people, either way. */
    private array $blocks = [];

    /** @var array<string, array{rules: array<string, string>, exceptions: array<string, bool>}> */
    private array $photos = [];

    /** @var array<string, bool> */
    private array $photoAnswers = [];

    /** @var array<string, bool> */
    private array $profileAnswers = [];

    public function enabled(): bool
    {
        return array_any(app(PanelRegistry::class)->all(), fn (Panel $panel): bool => $panel->hasPrivacySettings());
    }

    /**
     * Whether either of the two blocked the other. Lists ask about one row
     * after another, so the signed-in person's blocks are read together.
     */
    public function blocked(Model $one, Model $other): bool
    {
        if (! $this->enabled() || $one->is($other)) {
            return false;
        }

        $viewer = auth()->user();

        if ($viewer instanceof Model && ($viewer->is($one) || $viewer->is($other))) {
            return isset($this->blocksOf($viewer)[$this->key($viewer->is($one) ? $other : $one)]);
        }

        return PrivacyException::query()->forSetting(self::BLOCKED)->between($one, $other)->exists();
    }

    /** Whether the owner's setting lets this person through. */
    public function allows(Model $owner, Model $peer, PrivacySetting $setting): bool
    {
        return $this->allowedAmong(new Collection([$owner]), $peer, $setting)[$this->key($owner)];
    }

    /**
     * The same for many owners and one person, in a fixed number of queries.
     *
     * @param  Collection<int, Model>  $owners
     * @return array<string, bool> Keyed by "morph class|key".
     */
    public function allowedAmong(Collection $owners, Model $peer, PrivacySetting $setting): array
    {
        $answers = [];
        foreach ($owners as $owner) {
            $answers[$this->key($owner)] = true;
        }

        $others = $owners->reject(fn (Model $owner): bool => $owner->is($peer))->values();

        if (! $this->enabled() || $others->isEmpty()) {
            return $answers;
        }

        $exceptions = PrivacyException::query()->forSetting($setting->value)->withPeer($peer);
        MorphPairs::constrain($exceptions, $others, 'owner');
        $exceptions = $exceptions->get()->keyBy(fn (PrivacyException $row): string => $row->owner_type.'|'.$row->owner_id);

        $rules = PrivacyRule::query()->forSetting($setting->value);
        MorphPairs::constrain($rules, $others, 'owner');
        $rules = $rules->get()->keyBy(fn (PrivacyRule $row): string => $row->owner_type.'|'.$row->owner_id);

        // The older switch "others may add me to groups" still counts.
        $settings = $setting === PrivacySetting::GROUPS ? Wirechat::settingsManager()->forMany($others) : [];
        $contacts = new PresenceAudience($peer, $others, new Collection);
        // "Contacts" of a profile are confirmed friends, which is stricter.
        $friends = null;

        foreach ($others as $owner) {
            $key = $this->key($owner);
            $audience = isset($settings[$key]) && ! $settings[$key]->groups_can_add_me
                ? LastSeenVisibility::NOBODY
                : ($rules->get($key)->audience ?? $setting->defaultAudience());

            $answers[$key] = ! $this->blocked($owner, $peer) && ($exceptions->get($key)->allowed ?? match ($audience) {
                LastSeenVisibility::EVERYBODY => true,
                LastSeenVisibility::CONTACTS => $setting->countsFriendsOnly()
                    ? ($friends ??= $this->friendsAmong($peer, $others))->has($key)
                    : $contacts->hasContact($owner, $peer),
                LastSeenVisibility::NOBODY => false,
            });
        }

        return $answers;
    }

    /**
     * The person's friends, reading only the chats they share with the people
     * asked about, not every private chat they have.
     *
     * @param  Collection<int, Model>  $people
     * @return Collection<string, array{id: mixed, conversation: Conversation, first: mixed}>
     */
    private function friendsAmong(Model $person, Collection $people): Collection
    {
        // Without scopes, as Friends reads the other side: who left or removed the chat still counts.
        $theirs = Wirechat::participantModelClass()::query()->withoutGlobalScopes()->select('conversation_id');
        MorphPairs::constrain($theirs, $people, 'participantable');

        return app(Friends::class)->of($person, static fn (Builder $chats) => $chats->whereIn($chats->getModel()->getQualifiedKeyName(), $theirs));
    }

    /**
     * Whether the signed-in person may see the owner's profile photo. Without
     * one (a queued job) the answer is yes: the photo's route asks again.
     */
    public function showsPhoto(Model $owner): bool
    {
        $viewer = auth()->user();

        if (! $viewer instanceof Model || $viewer->is($owner) || ! $this->enabled()) {
            return true;
        }

        $me = $this->key($viewer);
        $key = $this->key($owner);

        return $this->photoAnswers[$me.'>'.$key] ??= (function () use ($viewer, $owner, $me, $key): bool {
            // Few people restrict their photo, so all of them are read once.
            $this->photos[$me] ??= [
                'rules' => PrivacyRule::query()->forSetting(PrivacySetting::PROFILE_PHOTO->value)
                    ->restricting()->toBase()->get()
                    ->mapWithKeys(fn (object $row): array => [$row->owner_type.'|'.$row->owner_id => (string) $row->audience])->all(),
                'exceptions' => PrivacyException::query()->forSetting(PrivacySetting::PROFILE_PHOTO->value)
                    ->withPeer($viewer)->toBase()->get()
                    ->mapWithKeys(fn (object $row): array => [$row->owner_type.'|'.$row->owner_id => (bool) $row->allowed])->all(),
            ];

            if ($this->blocked($owner, $viewer)) {
                return false;
            }

            return $this->photos[$me]['exceptions'][$key] ?? match (LastSeenVisibility::tryFrom($this->photos[$me]['rules'][$key] ?? 'everybody')) {
                LastSeenVisibility::EVERYBODY => true,
                LastSeenVisibility::CONTACTS => app(Presence::class)->hasContact($owner, $viewer),
                default => false,
            };
        })();
    }

    /**
     * Whether the signed-in person may see what the owner says about itself.
     * Lists ask row after row, so each answer is kept for the request.
     */
    public function showsProfile(Model $owner): bool
    {
        $viewer = auth()->user();

        if (! $viewer instanceof Model || $viewer->is($owner) || ! $this->enabled()) {
            return true;
        }

        return $this->profileAnswers[$this->key($viewer).'>'.$this->key($owner)] ??= $this->allows($owner, $viewer, PrivacySetting::PROFILE);
    }

    /**
     * Reads showsProfile() for a whole list at once, in as many queries as for one.
     *
     * @param  Collection<int, Model>  $owners
     */
    public function preloadProfiles(Collection $owners): void
    {
        $viewer = auth()->user();

        if (! $viewer instanceof Model || $owners->isEmpty()) {
            return;
        }

        foreach ($this->allowedAmong($owners, $viewer, PrivacySetting::PROFILE) as $owner => $allowed) {
            $this->profileAnswers[$this->key($viewer).'>'.$owner] = $allowed;
        }
    }

    public function audience(Model $owner, PrivacySetting $setting): LastSeenVisibility
    {
        $rule = PrivacyRule::query()
            ->ownedBy($owner)
            ->forSetting($setting->value)->first();

        if ($setting === PrivacySetting::GROUPS && ! Wirechat::settings($owner)->groups_can_add_me) {
            return LastSeenVisibility::NOBODY;
        }

        return $rule->audience ?? $setting->defaultAudience();
    }

    public function setAudience(Model $owner, PrivacySetting $setting, LastSeenVisibility $audience): void
    {
        PrivacyRule::query()->updateOrCreate(
            ['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey(), 'setting' => $setting->value],
            ['audience' => $audience],
        );

        $this->forget();

        if ($setting === PrivacySetting::GROUPS) {
            app(WirechatSettingsManager::class)->updateFor($owner, [
                UserSetting::GROUPS_CAN_ADD_ME->value => $audience !== LastSeenVisibility::NOBODY,
            ]);
        }
    }

    /**
     * "Always allow" or "Never allow" one person. They replace each other.
     *
     * @param  PrivacySetting|null  $setting  null blocks the person
     */
    public function setException(Model $owner, Model $peer, ?PrivacySetting $setting, bool $allowed = false): void
    {
        if ($owner->is($peer)) {
            return;
        }

        PrivacyException::query()->updateOrCreate([
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
            'setting' => $setting->value ?? self::BLOCKED,
            'peer_type' => $peer->getMorphClass(),
            'peer_id' => $peer->getKey(),
        ], ['allowed' => $setting !== null && $allowed]);

        $this->forget();
    }

    /** Removes an exception or unblocks. Another person's row stays. */
    public function removeException(Model $owner, int $id): void
    {
        PrivacyException::query()
            ->ownedBy($owner)
            ->whereKey($id)->delete();

        $this->forget();
    }

    /**
     * Every exception and blocked person of the owner, oldest first.
     *
     * @return EloquentCollection<int, PrivacyException>
     */
    public function exceptions(Model $owner): EloquentCollection
    {
        return PrivacyException::query()
            ->ownedBy($owner)
            ->orderBy('id')->get();
    }

    /** @return array<string, true> */
    private function blocksOf(Model $viewer): array
    {
        return $this->blocks[$this->key($viewer)] ??= PrivacyException::query()->forSetting(self::BLOCKED)
            ->involving($viewer)
            ->toBase()->get()
            ->mapWithKeys(fn (object $row): array => [
                $row->owner_type === $viewer->getMorphClass() && (string) $row->owner_id === (string) $viewer->getKey()
                    ? $row->peer_type.'|'.$row->peer_id : $row->owner_type.'|'.$row->owner_id => true,
            ])->all();
    }

    private function forget(): void
    {
        $this->blocks = $this->photos = $this->photoAnswers = $this->profileAnswers = [];
    }

    private function key(Model $person): string
    {
        return $person->getMorphClass().'|'.$person->getKey();
    }
}
