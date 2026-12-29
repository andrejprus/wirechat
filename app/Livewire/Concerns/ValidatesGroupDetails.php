<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/** The messages of GroupDetails, for the forms that create or edit a group. */
trait ValidatesGroupDetails
{
    /**
     * @param  string  $nameField  The property that holds the group's name.
     * @return array<string, string>
     */
    protected function groupDetailMessages(string $nameField): array
    {
        $attribute = static fn (string $field): array => ['attribute' => __("wirechat::chat.group.info.inputs.{$field}.label")];

        return [
            "{$nameField}.required" => __('wirechat::validation.required', $attribute('name')),
            "{$nameField}.max" => __('wirechat::validation.max.string', $attribute('name')),
            'description.max' => __('wirechat::validation.max.string', $attribute('description')),
            'photo.max' => __('wirechat::validation.max.file', $attribute('photo')),
            'photo.image' => __('wirechat::validation.image', $attribute('photo')),
            'photo.mimes' => __('wirechat::validation.mimes', $attribute('photo')),
        ];
    }
}
