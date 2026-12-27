<div class="bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] min-h-screen w-full">
    <section class="flex gap-3 z-10  items-center px-4 py-3 sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]   ">
        <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.close') }}" wire:click="$dispatch('closeChatDrawer')" class="cursor-pointer rounded-full p-1.5 transition-colors hover:bg-zinc-100 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
            <x-wirechat::glyph name="x" bare class="size-5" stroke="1.8" />
        </x-wirechat::button>
        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-[15px] font-semibold">{{__('wirechat::chat.group.permissions.heading.label')}} </h3>
    </section>


    <div class="">
        <section >

            <h5 class="w-full text-start py-4 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)] px-4">

                {{__('wirechat::chat.group.permissions.labels.members_can')}}:
            </h5>

            <ul class="space-y-2">
                {{-- Edit Group Settings  --}}
                <li class="w-full flex items-center p-5">
                    <span class="w-12">
                        <x-wirechat::icons.grp-pencil class="size-6 w-5 h-5" />

                    </span>

                    <span class="w-full text-start">
                        <h5 class="font-medium">{{__('wirechat::chat.group.permissions.actions.edit_group_information.label')}}</h5>
                        <p>@lang('wirechat::chat.group.permissions.actions.edit_group_information.helper_text')</p>
                    </span>



                    <span class="w-12 flex">

                        <x-wirechat::checkbox-switch aria-label="{{ __('wirechat::chat.group.permissions.actions.edit_group_information.label') }}" wire:model.live.debounce="allow_members_to_edit_group_info" />

                    </span>

                </li>

                {{-- Send Messages --}}
                <li class="w-full flex items-center p-5">
                    <span class="w-12">
                        <x-wirechat::icons.grp-chat-dots class="size-6 w-5 h-5" />
                    </span>

                    <span class="w-full text-start">
                        <h5 class="font-medium">@lang('wirechat::chat.group.permissions.actions.send_messages.label')</h5>
                    </span>


                    <span class="w-12 flex">

                        <x-wirechat::checkbox-switch aria-label="{{ __('wirechat::chat.group.permissions.actions.send_messages.label') }}" wire:model.live.debounce="allow_members_to_send_messages" />

                    </span>

                </li>

                  {{-- Add other members --}}
                  <li class="w-full flex items-center p-5">
                    <span class="w-12">

                        <x-wirechat::icons.user-add class="size-6 w-6 h-6 !text-gray-500 dark:!text-white/90" />

                    </span>

                    <span class="w-full text-start">
                        <h5 class="font-medium">@lang('wirechat::chat.group.permissions.actions.add_other_members.label')</h5>
                    </span>



                    <span class="w-12 flex">

                        <x-wirechat::checkbox-switch aria-label="{{ __('wirechat::chat.group.permissions.actions.add_other_members.label') }}" wire:model.live.debounce="allow_members_to_add_others" />

                    </span>

                </li>

                {{-- Invite other members via link --}}
                <li class="w-full flex items-center p-5">
                    <span class="w-12">
                        <x-wirechat::icons.link class="size-5" />
                    </span>

                    <span class="w-full text-start">
                        <h5 class="font-medium">@lang('wirechat::chat.group.permissions.actions.invite_others_via_link.label')</h5>
                        <p>@lang('wirechat::chat.group.permissions.actions.invite_others_via_link.helper_text')</p>
                    </span>

                    <span class="w-12 flex">
                        <x-wirechat::checkbox-switch aria-label="{{ __('wirechat::chat.group.permissions.actions.invite_others_via_link.label') }}" wire:model.live.debounce="allow_members_to_invite_others_via_link" />
                    </span>

                </li>
 

            </ul>
        </section>



          <section >

            <h5 class="w-full text-start py-4 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)] px-4">

                {{__('wirechat::chat.group.permissions.labels.admins_can')}}:
            </h5>


       <ul class="space-y-2">
                <li class="w-full flex items-center p-5">
                    <span class="w-12">
                        <x-wirechat::icons.grp-lock class="size-6 w-5 h-5" />
                    </span>

                    <span class="w-full text-start">
                        <h5 class="font-medium">@lang('wirechat::chat.group.permissions.actions.admin_approval.label')</h5>
                        <p>@lang('wirechat::chat.group.permissions.actions.admin_approval.helper_text')</p>
                    </span>

                    <span class="w-12 flex">
                        <x-wirechat::checkbox-switch aria-label="{{ __('wirechat::chat.group.permissions.actions.admin_approval.label') }}" wire:model.live.debounce="admins_must_approve_new_members" />
                    </span>
                </li>
            </ul>


         </section>
    </div>

    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
