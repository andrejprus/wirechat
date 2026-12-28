
<span @class([
    'inline-flex max-w-full overflow-hidden rounded-xl bg-black/5 dark:bg-black/20',
    'h-[24rem]' => $imageOrientation === 'portrait',
    'h-[14.625rem] sm:max-w-[26rem]' => $imageOrientation !== 'portrait',
]) @if ($imageFrame) style="height: auto" @endif
    @if ($attachment?->getKey()) role="button" tabindex="0" data-wc-view="{{ $attachment->getKey() }}" aria-label="{{ __('wirechat::media.open_photo') }}" @endif>
    <img
        class="block h-full w-auto max-w-full shrink-0 object-contain"
        loading="lazy"
        draggable="false"
        @if ($imageWidth > 0) width="{{ $imageWidth }}" @endif
        @if ($imageHeight > 0) height="{{ $imageHeight }}" @endif
        @if ($imageFrame) style="{{ $imageFrame }}" @endif
        src="{{ $imageSource }}"
        alt="{{ __('wirechat::chat.labels.attachment') }}"
    >
</span>
@include('wirechat::livewire.chat.partials.photo-tags')
