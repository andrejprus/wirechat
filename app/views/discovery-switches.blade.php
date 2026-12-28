<div>
    @if ($switches)
        <div class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800">
            @foreach ($switches as $key => $on)
                <x-wirechat::label data-wc-setting="{{ $key }}" wire:key="discovery-{{ $key }}" tabindex="-1" class="wc-settings-row cursor-pointer">
                    <span class="min-w-0 flex-1">
                        {{ __('account::discovery.settings.'.$key.'.label') }}
                        <small id="wc-{{ $this->getId() }}-{{ $key }}">{{ __('account::discovery.settings.'.$key.'.description') }}</small>
                    </span>
                    <x-wirechat::switch :on="$on" :wire:click="'toggle(\''.$key.'\')'" wire:loading.attr="disabled" wire:target="toggle"
                        dusk="discovery-{{ $key }}-toggle" aria-describedby="wc-{{ $this->getId() }}-{{ $key }}"
                        aria-label="{{ __('account::discovery.settings.'.$key.'.label') }}" />
                </x-wirechat::label>
            @endforeach
        </div>
    @endif
</div>
