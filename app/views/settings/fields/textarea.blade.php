<x-wirechat::textarea id="{{ $field['id'] }}" rows="3" maxlength="{{ $field['max'] }}" dir="auto" class="app-field p-3" :attributes="$field['attributes']"
    x-on:keydown.ctrl.enter.prevent="saveProfile()" x-on:keydown.meta.enter.prevent="saveProfile()"></x-wirechat::textarea>
<p class="mt-1 text-end text-xs tabular-nums text-zinc-600 dark:text-zinc-400" aria-hidden="true" dusk="settings-profile-count"
    data-max="{{ $field['max'] }}"
    x-text="($wire.details.bio ?? '').length + ' / ' + $el.dataset.max">{{ $field['length'] }} / {{ $field['max'] }}</p>
