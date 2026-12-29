@props(['own' => false, 'none' => false])
@if ($own)
    <x-wirechat::empty-state icon="user" dusk="own_account_search">{{ __('wirechat::search.own_account') }}</x-wirechat::empty-state>
@elseif ($none)
    <x-wirechat::empty-state icon="users" dusk="people_search_empty" :title="__('wirechat::lists.none_found')" :hint="__('wirechat::search.people_hint')" />
@endif
