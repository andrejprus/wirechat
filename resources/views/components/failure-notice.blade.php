{{-- What a failed request leaves behind: a pane inside a widget, or over the page. --}}
@props(['page' => false])
<div x-data="wirechatFailure" x-on:wc-failure.window="fail($event)" class="contents"
    @if ($page) x-on:wc-panel-denied.window="denied($event)" x-on:offline.window="setOnline(false)" x-on:online.window="setOnline(true)" @endif
    data-forbidden="{{ __('wirechat::errors.action_forbidden') }}"
    data-gone="{{ __('wirechat::errors.action_unavailable') }}"
    data-incomplete="{{ __('wirechat::errors.action_incomplete') }}"
    data-busy="{{ __('wirechat::errors.pages.429.text') }}"
    data-offline="{{ __('wirechat::errors.offline') }}"
    data-unexpected="{{ __('wirechat::errors.unexpected') }}">
    <div x-cloak x-show="kind === 'expired'" role="alert" @class(['wc-failure wc-fade-in', 'wc-failure-page' => $page])>
        <x-wirechat::error-state size="panel" icon="clock" :title="__('wirechat::errors.pages.419.title')" :text="__('wirechat::errors.pages.419.text')">
            <x-wirechat::button variant="plain" icon="reset" x-on:click="reload()" dusk="failure-reload" class="wc-error-action wc-error-action-primary wc-gradient">{{ __('wirechat::errors.actions.reload') }}</x-wirechat::button>
        </x-wirechat::error-state>
    </div>
    <div x-cloak x-show="kind === 'unavailable' || kind === 'denied'" role="alert" @class(['wc-failure wc-fade-in', 'wc-failure-page' => $page])>
        <x-wirechat::error-state size="panel" icon="lock" :title="__('wirechat::errors.pages.403.title')" :text="__('wirechat::errors.pages.403.text')">
            <x-wirechat::button variant="plain" icon="previous" x-show="kind === 'unavailable'" x-on:click="close()" dusk="failure-close" class="wc-error-action wc-gradient-neutral">{{ __('wirechat::errors.actions.back') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" icon="reset" x-show="kind === 'denied'" x-on:click="reload()" class="wc-error-action wc-gradient-neutral">{{ __('wirechat::errors.actions.reload') }}</x-wirechat::button>
        </x-wirechat::error-state>
    </div>
    @if ($page)
        <p x-cloak x-show="offline" role="status" dusk="offline-notice" class="wc-offline wc-fade-in">
            <x-wirechat::glyph name="offline" />{{ __('wirechat::errors.offline') }}
        </p>
    @endif
</div>
