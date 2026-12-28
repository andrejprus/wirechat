@if (! $conversation->isSelf())
    <x-wirechat::info.card>
        <x-wirechat::actions.open-modal component="app.report" :conversation="$conversation->getKey()" :widget="$this->isWidget()" :panel="$this->panel"
            :arguments="['kind' => $conversation->isGroup() ? 'group' : 'user']">
            <x-wirechat::info.row danger dusk="report_button">
                <x-wirechat::glyph name="flag" />
                {{ __('account::reports.report') }}
            </x-wirechat::info.row>
        </x-wirechat::actions.open-modal>
    </x-wirechat::info.card>
@endif
