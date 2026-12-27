{{-- A link that was revoked, ran out or was used up. --}}
@extends($pageLayout)

@section('content')
    <div data-wc-wallpaper class="wc-error-screen min-h-full w-full">
        <x-wirechat::error-state icon="link" :title="__('wirechat::errors.invite_link_inactive')" :text="__('wirechat::errors.invite_inactive_hint')" class="wc-error-card wc-fade-in">
            @if ($home !== null)
                <x-wirechat::link :href="$home" icon="chat" class="wc-error-action wc-error-action-primary wc-gradient">{{ __('wirechat::errors.invite_inactive_home') }}</x-wirechat::link>
            @endif
        </x-wirechat::error-state>
    </div>
@endsection
