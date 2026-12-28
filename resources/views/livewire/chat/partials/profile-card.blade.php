{{-- What a person says about themselves. An application gives it as rows ("wirechat_details") or as one subtitle. --}}
@if (filled($receiver?->getAttributes()['wirechat_details'] ?? null) || filled($receiver?->getAttributes()['wirechat_tags'] ?? null) || filled($receiver?->wirechat_visible_subtitle))
    <x-wirechat::info.card dusk="info-profile">
        <dl>
            @if (filled($receiver->getAttributes()['wirechat_details'] ?? null))
                @foreach ($receiver->getAttributes()['wirechat_details'] as $detail)
                    <div class="flex flex-col-reverse px-4 py-2">
                        <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ $detail['label'] }}</dt>
                        <dd class="flex items-start gap-1.5 text-[15px] dark:text-white" dir="auto">
                            {{-- A row may name an icon of its own, or draw one: a 24 by 24 path and its colour. --}}
                            @if (($detail['icon'] ?? '') === 'map-pin')
                                <x-wirechat::icons.map-pin class="mt-0.5 size-4.5 shrink-0" />
                            @elseif (is_array($detail['icon'] ?? null))
                                <x-wirechat::icons.sprite class="mt-0.5 size-4.5 shrink-0 text-[color:oklch(var(--wc-tone)_var(--wc-chroma)_var(--wc-hue))] [--wc-tone:0.55] dark:[--wc-tone:0.77]"
                                    style="--wc-hue: {{ $detail['icon']['hue'] }}; --wc-chroma: {{ $detail['icon']['chroma'] }}" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="{{ $detail['icon']['path'] }}" />
                                </x-wirechat::icons.sprite>
                            @endif
                            {{-- A row may be a link to another site. --}}
                            @if (filled($detail['url'] ?? null))
                                <x-wirechat::link href="{{ $detail['url'] }}" target="_blank" rel="noopener noreferrer nofollow" dusk="profile-link"
                                    class="wrap-anywhere min-w-0 text-primary-600 underline dark:text-primary-400">{{ $detail['value'] }}</x-wirechat::link>
                            @else
                                <span class="wrap-anywhere min-w-0 whitespace-pre-line">{{ $detail['value'] }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            @elseif (filled($receiver->wirechat_visible_subtitle))
                <div class="px-4 py-2">
                    <dd class="wrap-anywhere whitespace-pre-line text-[15px] dark:text-white" dir="auto">{{ $receiver->wirechat_visible_subtitle }}</dd>
                </div>
            @endif
        </dl>
        {{-- Short words an application may give a person, such as interests. --}}
        @if (filled($receiver->getAttributes()['wirechat_tags'] ?? null))
            <ul class="flex flex-wrap gap-1.5 px-4 py-2">
                @foreach ($receiver->getAttributes()['wirechat_tags'] as $tag)
                    <li class="max-w-full truncate rounded-full bg-zinc-100 px-2.5 py-1 text-xs text-zinc-700 dark:bg-zinc-700 dark:text-zinc-100" dir="auto">{{ $tag }}</li>
                @endforeach
            </ul>
        @endif
    </x-wirechat::info.card>
@endif
