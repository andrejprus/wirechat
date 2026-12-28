{{-- Opens the list of the viewer's own important messages from an info panel. --}}
@if ($this->panel()->hasImportantMessages())
    <x-wirechat::actions.open-chat-drawer component="wirechat.chat.important" :conversation="$conversation->getKey()"
        :widget="$this->isWidget()" :panel="$this->panel()->getId()">
        <x-wirechat::info.card>
            <x-wirechat::info.row dusk="important-open">
                <x-wirechat::glyph name="star" class="me-0! size-5!" />
                <span class="min-w-0 flex-1 truncate font-semibold">{{ __('wirechat::chat.important.title') }}</span>
                <x-wirechat::glyph name="next" :mirror="true" class="me-0! text-zinc-400" />
            </x-wirechat::info.row>
        </x-wirechat::info.card>
    </x-wirechat::actions.open-chat-drawer>
@endif
