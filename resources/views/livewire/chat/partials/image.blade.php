@php
    $imageWidth = (int) data_get($attachment?->meta, 'image.width', 0);
    $imageHeight = (int) data_get($attachment?->meta, 'image.height', 0);
    $imageOrientation = data_get($attachment?->meta, 'image.orientation');

    if (! in_array($imageOrientation, ['portrait', 'landscape'], true)) {
        $imageOrientation = $imageHeight > $imageWidth ? 'portrait' : 'landscape';
    }

    // With known dimensions the frame takes the shape of the image, so there are no
    // bars around it, and its space is still reserved before the image has loaded.
    $imageFrame = null;

    if ($imageWidth > 0 && $imageHeight > 0) {
        $ratio = $imageWidth / $imageHeight;
        $frameWidth = $imageOrientation === 'portrait' ? 24 * $ratio : min(14.625 * $ratio, 26);
        // Set on the image, not the frame: a replaced element with max-width may shrink
        // below this width inside the message bubble.
        $imageFrame = sprintf('width: %.3Frem; height: auto; aspect-ratio: %d / %d', $frameWidth, $imageWidth, $imageHeight);
    }
@endphp

<span @class([
    'inline-flex max-w-full overflow-hidden rounded-xl bg-black/5 dark:bg-black/20',
    'h-[24rem]' => $imageOrientation === 'portrait',
    'h-[14.625rem] sm:max-w-[26rem]' => $imageOrientation !== 'portrait',
]) @if ($imageFrame) style="height: auto" @endif>
    <img
        class="block h-full w-auto max-w-full shrink-0 object-contain"
        loading="lazy"
        @if ($imageWidth > 0) width="{{ $imageWidth }}" @endif
        @if ($imageHeight > 0) height="{{ $imageHeight }}" @endif
        @if ($imageFrame) style="{{ $imageFrame }}" @endif
        src="{{ $attachment?->url }}"
        alt="{{ __('wirechat::chat.labels.attachment') }}"
    >
</span>
