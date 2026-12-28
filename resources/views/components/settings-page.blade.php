{{-- The one template of a settings section: a fixed header and, below it, the slot with a
     scrolling ".wc-settings-body" and, where there are actions, an "x-wirechat::settings-footer". --}}
@props(['title', 'titleId', 'headingDusk', 'home' => false])

<div {{ $attributes->class('wc-settings-page') }}>
    <x-wirechat::settings-header :home="$home" :title="$title" :title-id="$titleId" :dusk="$headingDusk" />

    {{ $slot }}
</div>
