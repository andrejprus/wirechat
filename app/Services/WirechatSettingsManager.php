<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Setting;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\MorphPairs;

class WirechatSettingsManager
{
    public function for(Model $owner): UserSettings
    {
        return $this->rowFor($owner)->typed_data ?? new UserSettings;
    }

    /**
     * The settings of many owners in one query.
     *
     * @param  iterable<Model>  $owners
     * @return array<string, UserSettings> Keyed by "morph class|key".
     */
    public function forMany(iterable $owners): array
    {
        $owners = collect($owners)->keyBy(fn (Model $owner): string => $owner->getMorphClass().'|'.$owner->getKey());

        // A subclass may resolve settings its own way, so ask it for each owner.
        if ($owners->isEmpty() || static::class !== self::class) {
            return $owners->map(fn (Model $owner): UserSettings => $this->for($owner))->all();
        }

        $query = Wirechat::settingModel()->newQuery();
        MorphPairs::constrain($query, $owners, 'owner');

        $rows = $query
            ->get()
            ->keyBy(fn (Setting $row): string => $row->owner_type.'|'.$row->owner_id);

        return $owners
            ->map(fn (Model $owner, string $key): UserSettings => $rows->get($key)->typed_data ?? new UserSettings)
            ->all();
    }

    public function rowFor(Model $owner): ?Setting
    {
        return $this->queryFor($owner)->first();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function updateFor(Model $owner, array $values): UserSettings
    {
        $current = $this->for($owner);
        $next = UserSettings::fromArray(array_merge($current->toArray(), $values));

        if ($next->toArray() === $current->toArray()) {
            return $current;
        }

        return $this->saveFor($owner, $next);
    }

    /**
     * Stores all the settings. What the row holds besides them, such as the quick reaction, stays.
     */
    public function saveFor(Model $owner, UserSettings|array $settings): UserSettings
    {
        $settings = is_array($settings) ? UserSettings::fromArray($settings) : $settings;
        $current = collect($this->rowFor($owner)?->data)->all();
        $data = array_merge(array_diff_key($current, $settings->toArray()), $this->changedData($settings));

        if ($data === []) {
            $this->queryFor($owner)->delete();

            return $settings;
        }

        Wirechat::settingModel()->newQuery()->updateOrCreate(
            [
                'owner_type' => $owner->getMorphClass(),
                'owner_id' => $owner->getKey(),
            ],
            ['data' => $data]
        );

        return $settings;
    }

    /**
     * @return Builder<Setting>
     */
    protected function queryFor(Model $owner): Builder
    {
        return Wirechat::settingModel()->newQuery()
            ->ownedBy($owner);
    }

    /**
     * @return array<string, bool|string>
     */
    protected function changedData(UserSettings $settings): array
    {
        return $settings->changed();
    }
}
