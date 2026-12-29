@if ($this->panel()->hasChatLocks())
    <x-wirechat::actions.open-modal component="wirechat.chat.lock-settings" :conversation="$conversation->getKey()"
        :widget="$this->isWidget()" :panel="$this->panel()->getId()">
        <x-wirechat::info.card>
            <x-wirechat::info.row dusk="chat-lock-open">
                <x-wirechat::glyph name="lock" flush class="size-5" />
                <span class="min-w-0 flex-1 truncate font-semibold">{{ __('wirechat::chat_lock.title') }}</span>
                <x-wirechat::glyph name="next" :mirror="true" flush class="text-zinc-400" />
            </x-wirechat::info.row>
        </x-wirechat::info.card>
    </x-wirechat::actions.open-modal>
@endif
