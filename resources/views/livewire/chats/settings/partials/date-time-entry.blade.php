@if ($this->panel()->offersDateTimeFormats())
    <x-wirechat::actions.open-chats-drawer component="wirechat.chats.settings.date-and-time" :widget="$this->isWidget()" :panel="$this->panel"
        x-show="!term || matches($el.firstElementChild)">
        <x-wirechat::settings-link icon="calendar" dusk="settings-date-time" data-wc-opens="wirechat.chats.settings.date-and-time"
            x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)" :label="__('wirechat::dates.title')"
            :keywords="__('wirechat::dates.date.label').' '.__('wirechat::dates.time.label')"
            :description="__('wirechat::dates.description')" />
    </x-wirechat::actions.open-chats-drawer>
@endif
