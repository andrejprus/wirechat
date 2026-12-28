{{-- What a person says about themselves. An application gives it as rows ("wirechat_details") or as one subtitle.
     Rows that name the same "section" share a card under that heading. --}}
@if (filled($receiver?->getAttributes()['wirechat_details'] ?? null) || filled($receiver?->getAttributes()['wirechat_tags'] ?? null) || filled($receiver?->wirechat_visible_subtitle))
    <div class="flex flex-col gap-3" dusk="info-profile">
        @if (filled($receiver->getAttributes()['wirechat_details'] ?? null))
            @foreach (collect($receiver->getAttributes()['wirechat_details'])->groupBy('section') as $heading => $details)
                <x-wirechat::info.card>
                    @if ($heading !== '')
                        <h6 class="px-4 pb-1 pt-2 text-sm font-semibold text-zinc-900 dark:text-white" dir="auto">{{ $heading }}</h6>
                    @endif
                    <dl>
                        @foreach ($details as $detail)
                            <x-wirechat::info.detail :label="$detail['label']" :icon="$detail['icon'] ?? null">
                                {{-- A row may be a link to another site. --}}
                                @if (filled($detail['url'] ?? null))
                                    <x-wirechat::link href="{{ $detail['url'] }}" target="_blank" rel="noopener noreferrer nofollow" dusk="profile-link"
                                        class="wrap-anywhere text-primary-600 underline dark:text-primary-400">{{ $detail['value'] }}</x-wirechat::link>
                                @else
                                    <span class="wrap-anywhere block whitespace-pre-line" dir="auto">{{ $detail['value'] }}</span>
                                @endif
                            </x-wirechat::info.detail>
                        @endforeach
                    </dl>
                </x-wirechat::info.card>
            @endforeach
        @elseif (filled($receiver->wirechat_visible_subtitle))
            <x-wirechat::info.card>
                <p class="wrap-anywhere whitespace-pre-line px-4 py-2 text-[15px] dark:text-white" dir="auto">{{ $receiver->wirechat_visible_subtitle }}</p>
            </x-wirechat::info.card>
        @endif
        {{-- Short words an application may give a person, such as interests. --}}
        @if (filled($receiver->getAttributes()['wirechat_tags'] ?? null))
            <x-wirechat::info.card>
                @if (filled($receiver->getAttributes()['wirechat_tags_heading'] ?? null))
                    <h6 class="px-4 pb-1 pt-2 text-sm font-semibold text-zinc-900 dark:text-white" dir="auto">{{ $receiver->getAttributes()['wirechat_tags_heading'] }}</h6>
                @endif
                <ul class="flex flex-wrap gap-1.5 px-4 py-2">
                    @foreach ($receiver->getAttributes()['wirechat_tags'] as $tag)
                        <li class="max-w-full truncate rounded-full bg-zinc-100 px-3 py-1 text-[13px] text-zinc-700 dark:bg-zinc-700 dark:text-zinc-100" dir="auto">{{ $tag }}</li>
                    @endforeach
                </ul>
            </x-wirechat::info.card>
        @endif
    </div>
@endif
