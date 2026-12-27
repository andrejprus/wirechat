<div id="{{ $this->wirechatElementId('info-modal') }}" data-wc-presence-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}"
    class="bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]      min-h-screen">


    <section class="flex gap-3 z-10 items-center px-7 py-3 sticky top-0 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]">
        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.close') }}" wire:click="$dispatch('closeChatDrawer')" class="cursor-pointer rounded-full p-1.5 transition-colors hover:bg-zinc-100 dark:hover:bg-zinc-800 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"> <svg class="size-5"
                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg> </button>
        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-[15px] font-semibold">{{ __('wirechat::chat.info.heading.label') }}</h3>
    </section>
    {{-- Details --}}

    <header>

            <div class="flex  flex-col items-center gap-5 ">

                <div class="mx-auto items-center justify-center grid">

                    {{-- Same target as the named link below. --}}
                    <a href="{{ $receiver?->wirechat_profile_url }}" tabindex="-1" aria-hidden="true">
                        <x-wirechat::avatar :src="$wirechat_avatar_url" class=" h-32 w-32 mx-auto" />
                    </a>
                </div>

                <div class=" grid  ">

                    <a class="px-8 py-5 text-center" @dusk="receiver_name" href="{{ $receiver?->wirechat_profile_url }}">
                        <h5 class="text-xl font-semibold">{{ $receiver?->wirechat_name }}</h5>

                        @if (filled($receiver?->wirechat_subtitle))
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $receiver?->wirechat_subtitle }}</p>
                        @endif
                        {{-- Short words an application may give a person, such as interests. --}}
                        @if (filled($receiver?->getAttributes()['wirechat_tags'] ?? null))
                            <ul class="mt-2 flex flex-wrap justify-center gap-1.5">
                                @foreach ($receiver->getAttributes()['wirechat_tags'] as $tag)
                                    <li class="max-w-full truncate rounded-full bg-zinc-100 px-2.5 py-1 text-xs text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" dir="auto">{{ $tag }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </a>
                    <div class="-mt-4 px-8 pb-3 [&_span]:text-center [&_span>span]:mx-auto">
                        @include('wirechat::livewire.chat.partials.status')
                    </div>
                </div>

            </div>

    </header>



    <x-wirechat::divider />

    @include('wirechat::livewire.chat.partials.shared-media')
    <x-wirechat::divider />

    {{-- Footer section --}}
    <section class="flex flex-col justify-start w-full">

        {{-- Only show if is not group --}}
        @if ($this->panel()->hasDeleteChatAction())
            <button wire:confirm="{{ __('wirechat::chat.info.actions.delete_chat.confirmation_message') }}" wire:click="deleteChat"
                class=" w-full cursor-pointer py-5 px-8 hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)] transition  flex gap-3 items-center text-red-700 dark:text-red-400">


                 <x-wirechat::icon
                                :icon="$this->panel()->deleteChatActionIcon()"
                                 default="wirechat::icons.trash"
                                :icon-attributes="$this->panel()->deleteChatActionIconAttributes()->merge(['class' => 'size-6 text-red-500 dark:text-red-500'])" 
                            />
                <span>{{ __('wirechat::chat.info.actions.delete_chat.label') }}</span>
            </button>
        @endif

    </section>
</div>
