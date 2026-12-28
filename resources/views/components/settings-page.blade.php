@props(['title', 'titleId', 'headingDusk' => null, 'home' => false, 'close' => 'closeChatListDrawer'])

<div {{ $attributes->class('wc-settings-page') }}>
    <x-wirechat::settings-header :home="$home" :close="$close" :title="$title" :title-id="$titleId" :dusk="$headingDusk" />

    {{ $slot }}
</div>
