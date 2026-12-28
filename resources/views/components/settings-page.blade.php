{{-- The one template of a settings section: a fixed header and, below it, the slot with a
     scrolling ".wc-settings-body" and, where there are actions, an "x-wirechat::settings-footer". A page
     outside the list's drawer names the event that closes it in "close". --}}
@props(['title', 'titleId', 'headingDusk' => null, 'home' => false, 'close' => 'closeChatListDrawer'])

<div {{ $attributes->class('wc-settings-page') }}>
    <x-wirechat::settings-header :home="$home" :close="$close" :title="$title" :title-id="$titleId" :dusk="$headingDusk" />

    {{ $slot }}
</div>
