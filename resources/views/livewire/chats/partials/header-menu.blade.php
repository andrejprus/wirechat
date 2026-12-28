{{-- The entries of the list's menu, or its only action. --}}
 {{-- Settings --}}
 @if ($hasSettings)
     <x-wirechat::actions.open-chats-drawer component="wirechat.chats.settings" widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
         <x-wirechat::dropdown-item icon="wirechat::icons.cog-6-tooth" id="{{ $this->wirechatElementId('open-settings-drawer-button') }}" dusk="open-settings-drawer-button">
             <span>{{ __('wirechat::chats.settings.actions.open.label') }}</span>
         </x-wirechat::dropdown-item>
     </x-wirechat::actions.open-chats-drawer>
 @endif

 {{-- Message Requests --}}
@if ($hasMessageRequests)
 <x-wirechat::actions.open-chats-drawer component="wirechat.chats.requests" widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
         <x-wirechat::dropdown-item icon="wirechat::icons.user"  id="{{ $this->wirechatElementId('open-requests-drawer-button') }}">
         <span>{{ __('wirechat::chats.requests.actions.open.label') }}</span>
             @if ($pendingMessageRequestsCount > 0)
                 <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-zinc-900 px-1.5 py-0.5 text-xs font-semibold text-white dark:bg-zinc-100 dark:text-zinc-900">
                     {{ $pendingMessageRequestsCount }}
                 </span>
             @endif
     </x-wirechat::dropdown-item>
 </x-wirechat::actions.open-chats-drawer>
 @endif

 @if ($hasContactLists ?? false)
     <x-wirechat::actions.open-chats-drawer component="wirechat.chats.lists" widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
         <x-wirechat::dropdown-item id="{{ $this->wirechatElementId('open-contact-lists-button') }}" dusk="open-contact-lists-button">
             <x-wirechat::glyph name="list" />
             <span>{{ __('wirechat::lists.title') }}</span>
         </x-wirechat::dropdown-item>
     </x-wirechat::actions.open-chats-drawer>
 @endif

 {{-- New Group Action --}}
 @if ($canCreateGroups)
     <x-wirechat::actions.new-group widget="{{$this->isWidget()}}" panel="{{$this->panel}}">
             <x-wirechat::dropdown-item  dusk="open_new_group_modal_button_in_header" icon="wirechat::icons.untitledui-users-plus"  id="{{ $this->wirechatElementId('open-new-group-modal-button') }}">
                     <span>{{ __('wirechat::chats.actions.new_group.label') }}</span>
             </x-wirechat::dropdown-item>
     </x-wirechat::actions.new-group>
 @endif
