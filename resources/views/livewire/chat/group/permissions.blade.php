<div class="bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] min-h-screen w-full">
    <x-wirechat::drawer-header :title="__('wirechat::chat.group.permissions.heading.label')" :title-id="'wc-title-'.$this->getId()" />

    <div class="">
        <section >

            <h5 class="w-full text-start py-4 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)] px-4">

                {{__('wirechat::chat.group.permissions.labels.members_can')}}:
            </h5>

            <ul class="space-y-2">
                <x-wirechat::permission-row :label="__('wirechat::chat.group.permissions.actions.edit_group_information.label')" :helper="__('wirechat::chat.group.permissions.actions.edit_group_information.helper_text')" model="allow_members_to_edit_group_info">
                    <x-slot:icon>
                        <x-wirechat::icons.grp-pencil class="size-6 w-5 h-5" />
                    </x-slot:icon>
                </x-wirechat::permission-row>
                <x-wirechat::permission-row :label="__('wirechat::chat.group.permissions.actions.send_messages.label')" model="allow_members_to_send_messages">
                    <x-slot:icon>
                        <x-wirechat::icons.grp-chat-dots class="size-6 w-5 h-5" />
                    </x-slot:icon>
                </x-wirechat::permission-row>
                  <x-wirechat::permission-row :label="__('wirechat::chat.group.permissions.actions.add_other_members.label')" model="allow_members_to_add_others">
                    <x-slot:icon>
                        <x-wirechat::icons.user-add class="size-6 w-6 h-6 !text-gray-500 dark:!text-white/90" />
                    </x-slot:icon>
                </x-wirechat::permission-row>
                <x-wirechat::permission-row :label="__('wirechat::chat.group.permissions.actions.invite_others_via_link.label')" :helper="__('wirechat::chat.group.permissions.actions.invite_others_via_link.helper_text')" model="allow_members_to_invite_others_via_link">
                    <x-slot:icon>
                        <x-wirechat::icons.link class="size-5" />
                    </x-slot:icon>
                </x-wirechat::permission-row>
 

            </ul>
        </section>

          <section >

            <h5 class="w-full text-start py-4 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)] px-4">

                {{__('wirechat::chat.group.permissions.labels.admins_can')}}:
            </h5>

       <ul class="space-y-2">
                <x-wirechat::permission-row :label="__('wirechat::chat.group.permissions.actions.admin_approval.label')" :helper="__('wirechat::chat.group.permissions.actions.admin_approval.helper_text')" model="admins_must_approve_new_members">
                    <x-slot:icon>
                        <x-wirechat::icons.grp-lock class="size-6 w-5 h-5" />
                    </x-slot:icon>
                </x-wirechat::permission-row>
            </ul>

         </section>
    </div>

    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
